<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SellerPage;
use App\Models\User;
use App\Services\SmartBasketRoutingService;
use Illuminate\Http\Request;

class BlinkitCommerceController extends Controller
{
    /**
     * 1. Live GPS / Pincode Nearest Store & Delivery ETA ("⚡ 20-30 Min Delivery").
     */
    public function nearestStore(Request $request, SmartBasketRoutingService $routing)
    {
        $lat = $request->filled('lat') ? (float)$request->query('lat') : null;
        $lng = $request->filled('lng') ? (float)$request->query('lng') : null;
        $city = trim((string)$request->query('city', ''));
        $pincode = trim((string)$request->query('pincode', ''));
        $sellerPageId = $request->filled('seller_page_id') ? (int)$request->query('seller_page_id') : null;

        // If called inside a Mini-Website, compute live ETA for THAT specific shop
        if ($sellerPageId) {
            $page = SellerPage::with('user.sellerProfile')->find($sellerPageId);
            if (!$page) {
                return response()->json(['success' => false]);
            }
            $profile = $page->user?->sellerProfile;
            $distanceKm = null;
            $etaMins = 25;

            if ($lat && $lng && $profile && $profile->latitude && $profile->longitude) {
                $distanceKm = $routing->calculateDistanceKm($lat, $lng, (float)$profile->latitude, (float)$profile->longitude);
                $etaMins = max(12, min(90, (int)round(12 + ($distanceKm * 5))));
            } elseif ($pincode && $page->pincode && $pincode === $page->pincode) {
                $distanceKm = 1.1;
                $etaMins = 20;
            }

            return response()->json([
                'success' => true,
                'store_name' => $page->page_title,
                'slug' => $page->slug,
                'city' => $page->city ?: ($profile?->city ?: 'Local'),
                'distance_km' => $distanceKm,
                'eta_minutes' => $etaMins,
                'badge_text' => $distanceKm !== null
                    ? "⚡ डिलीवरी {$etaMins} मिनट में • {$page->page_title} ({$distanceKm} km)"
                    : "⚡ एक्सप्रेस डिलीवरी {$etaMins}-35 मिनट में • {$page->page_title}",
            ]);
        }

        // Marketplace-wide: find nearest active store
        $sellers = User::whereHas('sellerPage')->with(['sellerPage', 'sellerProfile'])->get();
        $best = null;
        $bestScore = -1;

        foreach ($sellers as $seller) {
            $page = $seller->sellerPage;
            $profile = $seller->sellerProfile;
            $dist = 3.5;
            $score = 10;

            if ($lat && $lng && $profile?->latitude && $profile?->longitude) {
                $dist = $routing->calculateDistanceKm($lat, $lng, (float)$profile->latitude, (float)$profile->longitude);
                $score = max(1, 200 - $dist);
            } elseif ($pincode && $page->pincode === $pincode) {
                $dist = 1.0;
                $score = 150;
            } elseif ($city && $page->city && str_contains(strtolower($page->city), strtolower($city))) {
                $dist = 2.2;
                $score = 120;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $eta = max(15, min(60, (int)round(15 + ($dist * 4))));
                $best = [
                    'store_name' => $page->page_title,
                    'slug' => $page->slug,
                    'city' => $page->city ?: ($profile?->city ?: 'Local'),
                    'distance_km' => $dist,
                    'eta_minutes' => $eta,
                    'store_url' => route('minisite.show', $page->slug),
                    'badge_text' => "⚡ {$eta} मिनट में डिलीवरी • {$page->page_title} ({$dist} km)",
                ];
            }
        }

        return response()->json([
            'success' => (bool)$best,
            'store' => $best,
        ]);
    }

    /**
     * 2. Instant Search Auto-Suggest (Live Photo + Price + Stock on every keystroke).
     */
    public function instantSearch(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        $sellerId = $request->filled('seller_id') ? (int)$request->query('seller_id') : null;
        $slug = trim((string)$request->query('slug', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        $query = Product::with(['seller.sellerPage', 'category'])
            ->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%");
            });

        if ($sellerId) {
            $query->where('user_id', $sellerId);
        }

        $products = $query->orderByDesc('views_count')->take(8)->get();

        $items = $products->map(function ($p) use ($slug) {
            $storeSlug = $slug ?: ($p->seller?->sellerPage?->slug);
            $url = $storeSlug
                ? route('minisite.product', ['sellerPage' => $storeSlug, 'product' => $p->id])
                : route('public.product', $p->id);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => (float)$p->price,
                'mrp' => (float)($p->mrp ?? 0),
                'image_url' => $p->image_url ?: '/images/placeholder-product.png',
                'stock_quantity' => $p->stock_quantity,
                'in_stock' => $p->track_inventory ? ($p->stock_quantity > 0) : true,
                'store_name' => $p->seller?->sellerPage?->page_title ?? 'VyaparIndia Store',
                'url' => $url,
            ];
        });

        return response()->json(['items' => $items]);
    }

    /**
     * 3. Smart Cart Cross-Sell ("ये भी साथ लें / Frequently Bought Together").
     */
    public function cartAddons(Request $request)
    {
        $productIds = array_map('intval', (array)$request->input('product_ids', []));
        $sellerId = $request->filled('seller_id') ? (int)$request->input('seller_id') : null;

        if (empty($productIds)) {
            return response()->json(['addons' => []]);
        }

        $cartProducts = Product::whereIn('id', $productIds)->get();
        $combinedText = strtolower($cartProducts->pluck('name')->implode(' '));

        // Detect complementary hardware/plumbing/grocery keywords
        $addonKeywords = [];
        if (str_contains($combinedText, 'pipe') || str_contains($combinedText, 'elbow') || str_contains($combinedText, 'tee') || str_contains($combinedText, 'cpvc') || str_contains($combinedText, 'upvc') || str_contains($combinedText, 'swr')) {
            $addonKeywords = ['solvent', 'cement', 'teflon', 'tape', 'clip', 'clamp', 'valve', 'cap'];
        } elseif (str_contains($combinedText, 'cistern') || str_contains($combinedText, 'seat') || str_contains($combinedText, 'basin') || str_contains($combinedText, 'tap')) {
            $addonKeywords = ['angle', 'connection', 'teflon', 'waste', 'cock', 'valve'];
        } else {
            $addonKeywords = ['tape', 'solvent', 'valve', 'clip'];
        }

        $query = Product::whereNotIn('id', $productIds)->where('price', '>', 0);
        if ($sellerId) {
            $query->where('user_id', $sellerId);
        }

        $query->where(function ($q) use ($addonKeywords) {
            foreach ($addonKeywords as $kw) {
                $q->orWhere('name', 'like', "%{$kw}%");
            }
        });

        $addons = $query->orderByDesc('views_count')->take(4)->get();

        // Fallback to popular affordable items from same seller if keyword match is empty
        if ($addons->isEmpty() && $sellerId) {
            $addons = Product::where('user_id', $sellerId)
                ->whereNotIn('id', $productIds)
                ->where('price', '>', 0)
                ->where('price', '<=', 500)
                ->orderByDesc('views_count')
                ->take(4)
                ->get();
        }

        return response()->json([
            'addons' => $addons->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => (float)$p->price,
                'mrp' => (float)($p->mrp ?? 0),
                'image_url' => $p->image_url ?: '/images/placeholder-product.png',
            ]),
        ]);
    }
}
