<?php

namespace App\Http\Controllers;

use App\Models\BasketBid;
use App\Models\BasketRfq;
use App\Models\BrandMasterProduct;
use App\Models\Order;
use App\Models\Product;
use App\Services\AISlipScannerService;
use App\Services\SmartBasketRoutingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SmartBasketController extends Controller
{
    /**
     * Show Customer Smart Order & Live Reverse-Bidding Builder.
     */
    public function index(Request $request)
    {
        $catalogSamples = Product::with(['seller.sellerPage'])
            ->where('price', '>', 0)
            ->latest()
            ->take(24)
            ->get();

        $masterSamples = BrandMasterProduct::where('is_active', true)
            ->take(16)
            ->get();

        return view('public.smart_order', compact('catalogSamples', 'masterSamples'));
    }

    /**
     * Submit Smart Basket Order (either Nearest Express or Live Reverse-Bidding).
     */
    public function submit(Request $request, SmartBasketRoutingService $routingService, AISlipScannerService $scanner)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:20',
            'customer_address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:15',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'order_mode' => 'required|in:nearest_express,reverse_bid,auto',
            'raw_list' => 'nullable|string|max:4000',
            'items_json' => 'nullable|string',
        ]);

        $items = [];

        // 1. Parse structured items if sent from UI cart
        if (!empty($validated['items_json'])) {
            $decoded = json_decode($validated['items_json'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $it) {
                    if (!empty($it['name'])) {
                        $items[] = [
                            'name' => trim($it['name']),
                            'qty' => max(1, (float)($it['qty'] ?? 1)),
                            'unit' => $it['unit'] ?? 'pcs',
                            'estimated_rate' => (float)($it['rate'] ?? $it['price'] ?? 100),
                        ];
                    }
                }
            }
        }

        // 2. Also parse raw text list (grocery / plumbing / hardware list) via AI Slip Scanner
        if (!empty($validated['raw_list'])) {
            $parsed = $scanner->parseSlipText($validated['raw_list'], null);
            foreach ($parsed['items'] ?? [] as $pi) {
                $items[] = [
                    'name' => $pi['item_name'] . (!empty($pi['detected_size']) && $pi['detected_size'] !== 'Standard' ? ' ' . $pi['detected_size'] : ''),
                    'qty' => max(1, (float)($pi['quantity'] ?? 1)),
                    'unit' => $pi['unit'] ?? 'pcs',
                    'estimated_rate' => (float)($pi['unit_price'] ?? 100),
                ];
            }
        }

        if (empty($items)) {
            return back()->withInput()->with('error', 'Kripya kam se kam 1 product ya saman ki list dalein.');
        }

        // Auto mode: <= ₹1500 & <= 5 items -> nearest_express; larger -> reverse_bid
        $estTotal = array_sum(array_map(fn($i) => $i['qty'] * $i['estimated_rate'], $items));
        $mode = $validated['order_mode'];
        if ($mode === 'auto') {
            $mode = ($estTotal <= 1500 && count($items) <= 5) ? 'nearest_express' : 'reverse_bid';
        }

        $rfq = $routingService->createAndRouteRfq([
            'buyer_user_id' => Auth::id(),
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'customer_address' => $validated['customer_address'] ?? '',
            'city' => $validated['city'] ?? 'Sarangarh',
            'pincode' => $validated['pincode'] ?? '',
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'order_mode' => $mode,
            'items' => $items,
        ]);

        return redirect()->route('smart_order.track', $rfq->rfq_number)
            ->with('success', $mode === 'nearest_express'
                ? '⚡ Aapka order sabse najdeeki dukan ko bhej diya gaya hai! Retailer ise accept karke deliver karega.'
                : '🏆 Aapki list AI ne compare kar li hai aur aas-paas ke vyapariyon ko Live Bidding ke liye bhej di gayi hai!');
    }

    /**
     * Live Customer Tracking, AI Store Comparison & Reverse-Bidding Acceptance Page.
     */
    public function track(string $rfqNumber)
    {
        $rfq = BasketRfq::where('rfq_number', $rfqNumber)
            ->with(['bids.seller.sellerPage', 'assignedSeller.sellerPage', 'winningBid', 'convertedOrder'])
            ->firstOrFail();

        return view('public.smart_order_track', compact('rfq'));
    }

    /**
     * Customer accepts a specific Seller's Bid -> confirms Order to that single shop for delivery.
     */
    public function acceptBid(Request $request, string $rfqNumber, BasketBid $bid)
    {
        $rfq = BasketRfq::where('rfq_number', $rfqNumber)->firstOrFail();

        if ($bid->basket_rfq_id !== $rfq->id) {
            abort(403);
        }

        if (in_array($rfq->status, ['accepted', 'dispatched', 'delivered'])) {
            return back()->with('error', 'Is order ke liye pehle hi vyapari chuna ja chuka hai.');
        }

        DB::transaction(function () use ($rfq, $bid) {
            // Mark winning bid & reject others
            $bid->update(['status' => 'won']);
            BasketBid::where('basket_rfq_id', $rfq->id)
                ->where('id', '!=', $bid->id)
                ->update(['status' => 'rejected']);

            // Create confirmed Order assigned to this single winning seller
            $order = Order::create([
                'user_id' => $rfq->buyer_user_id ?: $bid->seller_id,
                'seller_id' => $bid->seller_id,
                'total_price' => $bid->final_bid_amount,
                'status' => 'confirmed',
                'customer_name' => $rfq->customer_name,
                'customer_phone' => $rfq->customer_phone,
                'shipping_address' => trim(($rfq->customer_address ?? '') . ' ' . ($rfq->city ?? '') . ' ' . ($rfq->pincode ?? '')),
                'payment_method' => 'cod',
                'notes' => "Smart Basket {$rfq->rfq_number} (Winning Bid #{$bid->id})",
            ]);

            $rfq->update([
                'assigned_seller_id' => $bid->seller_id,
                'winning_bid_id' => $bid->id,
                'converted_order_id' => $order->id,
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);
        });

        return redirect()->route('smart_order.track', $rfq->rfq_number)
            ->with('success', "🎉 Badhai ho! Aapne {$bid->seller_store_name} ka ₹" . number_format($bid->final_bid_amount, 2) . " ka bid accept kar liya hai. Ab yahi dukan aapka poora saman deliver karegi!");
    }
}
