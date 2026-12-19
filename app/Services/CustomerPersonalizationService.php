<?php

namespace App\Services;

use App\Models\CustomerActivityLog;
use App\Models\Product;
use App\Models\SellerPage;
use App\Models\VisitorProfile;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CustomerPersonalizationService
{
    public const COOKIE_NAME = 'vyapar_vid';

    /**
     * Get or generate a persistent visitor token (valid 180 days) and link user_id if logged in.
     */
    public function getOrCreateVisitorToken(Request $request): string
    {
        $token = $request->cookie(self::COOKIE_NAME);
        if (!$token || strlen($token) < 10) {
            $token = 'vp_' . Str::random(28);
            Cookie::queue(self::COOKIE_NAME, $token, 60 * 24 * 180);
        }
        return $token;
    }

    /**
     * Extract dominant color from Product attributes, variants, or name.
     */
    public function detectProductColor(Product $product): ?string
    {
        $attrs = is_array($product->attributes) ? $product->attributes : [];
        if (!empty($attrs['color'])) {
            return ucfirst(strtolower(trim((string)$attrs['color'])));
        }

        if ($product->relationLoaded('variants') && $product->variants) {
            foreach ($product->variants as $v) {
                $vAttrs = is_array($v->attributes) ? $v->attributes : [];
                if (!empty($vAttrs['color'])) {
                    return ucfirst(strtolower(trim((string)$vAttrs['color'])));
                }
            }
        }

        $nameLower = strtolower((string)$product->name . ' ' . (string)$product->description);
        $knownColors = [
            'white', 'black', 'chrome', 'brass', 'silver', 'gold', 'grey', 'gray',
            'blue', 'red', 'green', 'yellow', 'ivory', 'orange', 'pink', 'brown', 'copper',
        ];
        foreach ($knownColors as $color) {
            if (preg_match('/\b' . preg_quote($color, '/') . '\b/i', $nameLower)) {
                return ucfirst($color === 'gray' ? 'grey' : $color);
            }
        }

        return null;
    }

    /**
     * Track customer event (shop_visit, product_view, wishlist_add, cart_add, search, page_view)
     * and update weighted preference scores in VisitorProfile.
     */
    public function trackEvent(Request $request, string $eventType, array $payload = []): void
    {
        try {
            if (!Schema::hasTable('visitor_profiles') || !Schema::hasTable('customer_activity_logs')) {
                return;
            }

            $token = $this->getOrCreateVisitorToken($request);
            $userId = Auth::id();

            /** @var Product|null $product */
            $product = $payload['product'] ?? null;
            /** @var SellerPage|null $sellerPage */
            $sellerPage = $payload['seller_page'] ?? null;

            $categoryId = $payload['category_id'] ?? ($product?->category_id);
            $color = $payload['color'] ?? ($product ? $this->detectProductColor($product) : null);
            $brand = $payload['brand'] ?? ($product?->brand ? ucfirst(strtolower(trim($product->brand))) : null);

            CustomerActivityLog::create([
                'visitor_token' => $token,
                'user_id' => $userId,
                'event_type' => $eventType,
                'seller_page_id' => $sellerPage?->id ?? ($payload['seller_page_id'] ?? null),
                'product_id' => $product?->id ?? ($payload['product_id'] ?? null),
                'category_id' => $categoryId,
                'color' => $color,
                'brand' => $brand,
                'url' => substr($request->fullUrl(), 0, 500),
                'meta' => $payload['meta'] ?? null,
            ]);

            $profile = VisitorProfile::firstOrCreate(
                ['visitor_token' => $token],
                ['user_id' => $userId, 'last_seen_at' => now()]
            );

            if ($userId && !$profile->user_id) {
                $profile->user_id = $userId;
            }

            $weight = match ($eventType) {
                'cart_add' => 6,
                'wishlist_add' => 5,
                'search' => 3,
                'product_view' => 2,
                'shop_visit' => 2,
                default => 1,
            };

            // 1. Update Category affinity
            if ($categoryId) {
                $cats = $profile->preferred_categories ?? [];
                $key = (string)$categoryId;
                $cats[$key] = ($cats[$key] ?? 0) + $weight;
                arsort($cats);
                $profile->preferred_categories = array_slice($cats, 0, 15, true);
            }

            // 2. Update Color affinity
            if ($color) {
                $colors = $profile->preferred_colors ?? [];
                $colors[$color] = ($colors[$color] ?? 0) + $weight;
                arsort($colors);
                $profile->preferred_colors = array_slice($colors, 0, 12, true);
            }

            // 3. Update Brand affinity
            if ($brand) {
                $brands = $profile->preferred_brands ?? [];
                $brands[$brand] = ($brands[$brand] ?? 0) + $weight;
                arsort($brands);
                $profile->preferred_brands = array_slice($brands, 0, 12, true);
            }

            // 4. Update Recently Viewed Products
            if ($product) {
                $recent = $profile->recent_product_ids ?? [];
                $recent = array_values(array_diff($recent, [$product->id]));
                array_unshift($recent, $product->id);
                $profile->recent_product_ids = array_slice($recent, 0, 20);
            }

            // 5. Update Visited Shops
            if ($sellerPage) {
                $shops = $profile->visited_shops ?? [];
                $shops = array_values(array_filter($shops, fn($s) => ($s['seller_page_id'] ?? 0) !== $sellerPage->id));
                $prevCount = 0;
                foreach (($profile->visited_shops ?? []) as $old) {
                    if (($old['seller_page_id'] ?? 0) === $sellerPage->id) {
                        $prevCount = (int)($old['count'] ?? 0);
                    }
                }
                array_unshift($shops, [
                    'seller_page_id' => $sellerPage->id,
                    'slug' => $sellerPage->slug,
                    'title' => $sellerPage->page_title,
                    'city' => $sellerPage->city,
                    'logo_url' => $sellerPage->logo_url,
                    'count' => $prevCount + 1,
                    'last_at' => now()->toIso8601String(),
                ]);
                $profile->visited_shops = array_slice($shops, 0, 10);
            }

            // 6. Update Recent Searches & Location
            if ($eventType === 'search' && !empty($payload['query'])) {
                $qStr = trim((string)$payload['query']);
                $searches = $profile->recent_searches ?? [];
                $searches = array_values(array_diff($searches, [$qStr]));
                array_unshift($searches, $qStr);
                $profile->recent_searches = array_slice($searches, 0, 10);
            }
            if (!empty($payload['location'])) {
                $profile->last_city = substr(trim((string)$payload['location']), 0, 100);
            }

            // 7. Update Wishlist cache
            if ($eventType === 'wishlist_add' && $product) {
                $wl = $profile->wishlist_product_ids ?? [];
                if (!in_array($product->id, $wl)) {
                    array_unshift($wl, $product->id);
                    $profile->wishlist_product_ids = array_slice($wl, 0, 50);
                }
            }

            $profile->last_seen_at = now();
            $profile->save();
        } catch (\Throwable $e) {
            // Never interrupt storefront experience for analytics
        }
    }

    /**
     * Build Personalized Returning Visitor Feed ("Agli baar aane par wahi cheezein dikhana").
     */
    public function getPersonalizedFeed(Request $request, int $limit = 8): array
    {
        $empty = [
            'has_history' => false,
            'recommended_products' => collect(),
            'recently_viewed_products' => collect(),
            'visited_shops' => [],
            'top_colors' => [],
            'top_brands' => [],
            'recent_searches' => [],
        ];

        try {
            if (!Schema::hasTable('visitor_profiles')) {
                return $empty;
            }

            $token = $request->cookie(self::COOKIE_NAME);
            $userId = Auth::id();

            $profile = null;
            if ($userId) {
                $profile = VisitorProfile::where('user_id', $userId)->latest('last_seen_at')->first();
            }
            if (!$profile && $token) {
                $profile = VisitorProfile::where('visitor_token', $token)->first();
            }

            if (!$profile) {
                return $empty;
            }

            $recentIds = $profile->recent_product_ids ?? [];
            $prefCats = $profile->preferred_categories ?? [];
            $prefColors = $profile->preferred_colors ?? [];
            $prefBrands = $profile->preferred_brands ?? [];
            $visitedShops = $profile->visited_shops ?? [];

            if (empty($recentIds) && empty($prefCats) && empty($visitedShops)) {
                return $empty;
            }

            // 1. Recently Viewed Products
            $recentlyViewed = collect();
            if (!empty($recentIds)) {
                $prods = Product::whereIn('id', array_slice($recentIds, 0, 8))
                    ->with(['seller.sellerProfile', 'seller.sellerPage', 'category'])
                    ->get()
                    ->keyBy('id');
                foreach (array_slice($recentIds, 0, 8) as $id) {
                    if (isset($prods[$id])) {
                        $recentlyViewed->push($prods[$id]);
                    }
                }
            }

            // 2. Personalized Recommendations based on Category, Brand, Color, and Wishlist
            $topCatIds = array_map('intval', array_slice(array_keys($prefCats), 0, 5));
            $topBrands = array_slice(array_keys($prefBrands), 0, 4);
            $topColors = array_slice(array_keys($prefColors), 0, 4);

            $recQuery = Product::with(['seller.sellerProfile', 'seller.sellerPage', 'category'])
                ->where(function ($q) use ($topCatIds, $topBrands, $topColors) {
                    if (!empty($topCatIds)) {
                        $q->whereIn('category_id', $topCatIds);
                    }
                    foreach ($topBrands as $b) {
                        $q->orWhere('brand', 'like', "%{$b}%");
                    }
                    foreach ($topColors as $c) {
                        $q->orWhere('name', 'like', "%{$c}%")
                          ->orWhere('description', 'like', "%{$c}%");
                    }
                });

            if (!empty($recentIds)) {
                // Prioritize fresh discoveries alongside familiar tastes
                $recQuery->orderByRaw('CASE WHEN id IN (' . implode(',', array_map('intval', $recentIds)) . ') THEN 1 ELSE 0 END');
            }

            $recommended = $recQuery->latest()->take($limit)->get();

            return [
                'has_history' => ($recentlyViewed->isNotEmpty() || $recommended->isNotEmpty() || !empty($visitedShops)),
                'recommended_products' => $recommended,
                'recently_viewed_products' => $recentlyViewed,
                'visited_shops' => array_slice($visitedShops, 0, 4),
                'top_colors' => $topColors,
                'top_brands' => $topBrands,
                'recent_searches' => array_slice($profile->recent_searches ?? [], 0, 5),
            ];
        } catch (\Throwable $e) {
            return $empty;
        }
    }
}
