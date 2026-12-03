<?php

namespace App\Services;

use App\Models\BasketBid;
use App\Models\BasketRfq;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

class SmartBasketRoutingService
{
    /**
     * Haversine distance in kilometers between two GPS points.
     */
    public function calculateDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadius * $c, 2);
    }

    /**
     * Find nearby sellers and run AI Price Comparison across their live catalogs for the full basket.
     */
    public function findAndCompareNearbyStores(array $items, ?string $city = null, ?string $pincode = null, ?float $lat = null, ?float $lng = null, int $limit = 10): array
    {
        $sellers = User::where(function ($q) {
            $q->whereHas('sellerPage')
              ->orWhereHas('sellerProfile');
        })->with(['sellerPage', 'sellerProfile', 'products'])->get();

        $results = [];
        $cleanCity = strtolower(trim((string)$city));
        $cleanPin = trim((string)$pincode);

        foreach ($sellers as $seller) {
            $page = $seller->sellerPage;
            $profile = $seller->sellerProfile;

            $storeName = $page?->page_title ?: ($profile?->company_name ?: $seller->name);
            $sellerCity = strtolower(trim((string)($page?->city ?: $profile?->city ?: '')));
            $sellerPin = trim((string)($page?->pincode ?: ''));
            $sellerLat = $profile?->latitude ? (float)$profile->latitude : null;
            $sellerLng = $profile?->longitude ? (float)$profile->longitude : null;

            // Compute distance
            $distanceKm = 5.0;
            $locationMatchScore = 0;

            if ($lat && $lng && $sellerLat && $sellerLng) {
                $distanceKm = $this->calculateDistanceKm($lat, $lng, $sellerLat, $sellerLng);
                $maxRadius = (float)($profile?->dispatch_radius ?: 25);
                if ($distanceKm <= $maxRadius) {
                    $locationMatchScore = 100 - min(90, $distanceKm);
                }
            } elseif ($cleanPin && $sellerPin && $cleanPin === $sellerPin) {
                $distanceKm = 1.2;
                $locationMatchScore = 95;
            } elseif ($cleanCity && $sellerCity && (str_contains($sellerCity, $cleanCity) || str_contains($cleanCity, $sellerCity))) {
                $distanceKm = 2.8;
                $locationMatchScore = 80;
            } else {
                $distanceKm = 12.0;
                $locationMatchScore = 20;
            }

            // Match each basket item against this seller's live Product catalog
            $sellerProducts = $seller->products ?? collect();
            $baseTotal = 0.0;
            $matchedCount = 0;
            $itemized = [];

            foreach ($items as $item) {
                $qty = max(1, (float)($item['qty'] ?? $item['quantity'] ?? 1));
                $itemName = trim((string)($item['name'] ?? $item['item_name'] ?? 'Item'));
                $estRate = (float)($item['estimated_rate'] ?? $item['unit_price'] ?? 0);

                $matchedProd = $this->matchItemInSellerProducts($itemName, $sellerProducts);
                if ($matchedProd && (float)$matchedProd->price > 0) {
                    $unitRate = (float)$matchedProd->price;
                    $matchedCount++;
                    $matched = true;
                    $prodTitle = $matchedProd->name;
                } else {
                    $unitRate = $estRate > 0 ? $estRate : 100.0;
                    $matched = false;
                    $prodTitle = $itemName;
                }

                $lineTotal = round($unitRate * $qty, 2);
                $baseTotal += $lineTotal;

                $itemized[] = [
                    'requested_name' => $itemName,
                    'matched_name' => $prodTitle,
                    'qty' => $qty,
                    'unit' => $item['unit'] ?? 'pcs',
                    'unit_rate' => $unitRate,
                    'line_total' => $lineTotal,
                    'in_catalog' => $matched,
                ];
            }

            $results[] = [
                'seller_id' => $seller->id,
                'store_name' => $storeName,
                'slug' => $page?->slug,
                'city' => $page?->city ?: ($profile?->city ?: 'Local'),
                'whatsapp' => $page?->whatsapp_number ?: $profile?->whatsapp_number,
                'distance_km' => $distanceKm,
                'location_score' => $locationMatchScore,
                'matched_count' => $matchedCount,
                'total_items' => count($items),
                'base_total' => round($baseTotal, 2),
                'itemized_prices' => $itemized,
            ];
        }

        // Sort: prioritize location match + lowest total bill
        usort($results, function ($a, $b) {
            if ($a['location_score'] >= 70 && $b['location_score'] < 70) return -1;
            if ($b['location_score'] >= 70 && $a['location_score'] < 70) return 1;
            if (abs($a['distance_km'] - $b['distance_km']) > 5) {
                return $a['distance_km'] <=> $b['distance_km'];
            }
            return $a['base_total'] <=> $b['base_total'];
        });

        return array_slice($results, 0, $limit);
    }

    /**
     * Match a requested item name against a seller's Product collection.
     */
    protected function matchItemInSellerProducts(string $itemName, $products): ?Product
    {
        if ($products->isEmpty()) return null;

        $needle = strtolower(trim($itemName));
        $words = array_values(array_filter(explode(' ', preg_replace('/[^a-z0-9\s]/', ' ', $needle)), fn($w) => strlen($w) >= 3));

        $bestProd = null;
        $bestScore = 0;

        foreach ($products as $prod) {
            $haystack = strtolower($prod->name . ' ' . ($prod->sku ?? '') . ' ' . ($prod->brand ?? ''));
            if ($haystack === $needle) return $prod;

            $score = 0;
            foreach ($words as $w) {
                if (str_contains($haystack, $w)) {
                    $score++;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestProd = $prod;
            }
        }

        return ($bestScore >= 1) ? $bestProd : null;
    }

    /**
     * Create a new Basket RFQ and route it (Nearest Express OR Reverse Bidding).
     */
    public function createAndRouteRfq(array $data): BasketRfq
    {
        $items = $data['items'] ?? [];
        $orderMode = $data['order_mode'] ?? 'nearest_express';

        // Compute reference total
        $refTotal = 0.0;
        foreach ($items as &$it) {
            $qty = max(1, (float)($it['qty'] ?? 1));
            $rate = (float)($it['estimated_rate'] ?? 0);
            if ($rate <= 0) {
                $rate = 100.0;
                $it['estimated_rate'] = $rate;
            }
            $refTotal += ($qty * $rate);
        }
        unset($it);

        $nearbyStores = $this->findAndCompareNearbyStores(
            $items,
            $data['city'] ?? null,
            $data['pincode'] ?? null,
            $data['latitude'] ?? null,
            $data['longitude'] ?? null,
            8
        );

        $rfqNumber = 'RFQ-' . date('Y') . '-' . strtoupper(Str::random(5));

        $nearestStore = $nearbyStores[0] ?? null;

        $rfq = BasketRfq::create([
            'rfq_number' => $rfqNumber,
            'buyer_user_id' => $data['buyer_user_id'] ?? null,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'customer_address' => $data['customer_address'] ?? '',
            'city' => $data['city'] ?? null,
            'pincode' => $data['pincode'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'order_mode' => $orderMode,
            'items' => $items,
            'reference_total' => round($refTotal, 2),
            'assigned_seller_id' => ($orderMode === 'nearest_express' && $nearestStore) ? $nearestStore['seller_id'] : null,
            'status' => ($orderMode === 'nearest_express') ? 'open' : 'bidding',
            'bidding_ends_at' => ($orderMode === 'reverse_bid') ? now()->addMinutes(30) : null,
        ]);

        // Seed initial AI-computed store bids for top nearby stores so customer sees instant comparison
        if ($orderMode === 'reverse_bid') {
            foreach (array_slice($nearbyStores, 0, 4) as $store) {
                BasketBid::create([
                    'basket_rfq_id' => $rfq->id,
                    'seller_id' => $store['seller_id'],
                    'seller_store_name' => $store['store_name'],
                    'distance_km' => $store['distance_km'],
                    'itemized_prices' => $store['itemized_prices'],
                    'base_total' => $store['base_total'],
                    'extra_discount' => 0,
                    'delivery_charge' => 0,
                    'final_bid_amount' => $store['base_total'],
                    'delivery_eta_minutes' => $store['distance_km'] <= 3 ? 35 : 60,
                    'seller_note' => 'AI Catalog Estimate (व्यापारी इसमें और छूट दे सकते हैं)',
                    'status' => 'pending',
                ]);
            }
        } elseif ($nearestStore) {
            // Create direct nearest express assignment bid
            BasketBid::create([
                'basket_rfq_id' => $rfq->id,
                'seller_id' => $nearestStore['seller_id'],
                'seller_store_name' => $nearestStore['store_name'],
                'distance_km' => $nearestStore['distance_km'],
                'itemized_prices' => $nearestStore['itemized_prices'],
                'base_total' => $nearestStore['base_total'],
                'extra_discount' => 0,
                'delivery_charge' => 0,
                'final_bid_amount' => $nearestStore['base_total'],
                'delivery_eta_minutes' => 30,
                'seller_note' => 'Nearest Shop Express — Retailer Self-Delivery',
                'status' => 'pending',
            ]);
        }

        return $rfq;
    }
}
