<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\BasketBid;
use App\Models\BasketRfq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SellerBiddingController extends Controller
{
    /**
     * Seller Hyperlocal Smart Orders & Live Reverse-Bidding Inbox.
     */
    public function index()
    {
        $seller = Auth::user();
        $sellerPage = $seller->sellerPage;
        $sellerProfile = $seller->sellerProfile;
        $sellerCity = strtolower(trim((string)($sellerPage?->city ?: $sellerProfile?->city ?: '')));

        // 1. Direct Nearest Express Orders assigned to this seller
        $expressOrders = BasketRfq::where('assigned_seller_id', $seller->id)
            ->with(['bids' => fn($q) => $q->where('seller_id', $seller->id)])
            ->latest()
            ->take(20)
            ->get();

        // 2. Open Reverse-Bidding RFQs in the seller's area (or all open RFQs if city matches / general)
        $openRfqs = BasketRfq::where('order_mode', 'reverse_bid')
            ->whereIn('status', ['open', 'bidding'])
            ->with(['bids' => fn($q) => $q->orderBy('final_bid_amount', 'asc')])
            ->latest()
            ->take(25)
            ->get();

        return view('seller.smart_orders.index', compact('expressOrders', 'openRfqs', 'seller', 'sellerPage'));
    }

    /**
     * Seller submits or lowers their bid on a Reverse-Bidding RFQ.
     */
    public function submitBid(Request $request, BasketRfq $rfq)
    {
        $seller = Auth::user();
        $validated = $request->validate([
            'base_total' => 'required|numeric|min:1',
            'extra_discount' => 'nullable|numeric|min:0',
            'delivery_charge' => 'nullable|numeric|min:0',
            'delivery_eta_minutes' => 'nullable|integer|min:10|max:1440',
            'seller_note' => 'nullable|string|max:300',
        ]);

        if (in_array($rfq->status, ['accepted', 'dispatched', 'delivered', 'cancelled'])) {
            return back()->with('error', 'Is order ki bidding ab band ho chuki hai.');
        }

        $base = (float)$validated['base_total'];
        $discount = (float)($validated['extra_discount'] ?? 0);
        $delivery = (float)($validated['delivery_charge'] ?? 0);
        $finalAmount = max(1, round($base - $discount + $delivery, 2));

        $storeName = $seller->sellerPage?->page_title ?: ($seller->sellerProfile?->company_name ?: $seller->name);

        BasketBid::updateOrCreate(
            [
                'basket_rfq_id' => $rfq->id,
                'seller_id' => $seller->id,
            ],
            [
                'seller_store_name' => $storeName,
                'base_total' => $base,
                'extra_discount' => $discount,
                'delivery_charge' => $delivery,
                'final_bid_amount' => $finalAmount,
                'delivery_eta_minutes' => (int)($validated['delivery_eta_minutes'] ?? 45),
                'seller_note' => $validated['seller_note'] ?? 'Vyapari Special Competitive Offer',
                'status' => 'pending',
            ]
        );

        return back()->with('success', "🔥 Aapka ₹" . number_format($finalAmount, 2) . " ka naya Bid (₹{$discount} extra discount ke sath) customer ko bhej diya gaya hai!");
    }

    /**
     * Retailer accepts a Nearest Express order or updates delivery status (Self-Delivery).
     */
    public function updateExpressStatus(Request $request, BasketRfq $rfq)
    {
        $seller = Auth::user();
        if ($rfq->assigned_seller_id !== $seller->id) {
            abort(403);
        }

        $status = $request->input('status');
        if (!in_array($status, ['accepted', 'dispatched', 'delivered', 'cancelled'])) {
            return back()->with('error', 'Invalid status.');
        }

        $updates = ['status' => $status];
        if ($status === 'accepted' && !$rfq->accepted_at) {
            $updates['accepted_at'] = now();
        }
        if ($status === 'delivered') {
            $updates['delivered_at'] = now();
        }

        $rfq->update($updates);

        if ($rfq->convertedOrder) {
            $rfq->convertedOrder->update(['status' => $status]);
        }

        return back()->with('success', "✅ Order #{$rfq->rfq_number} ka status '{$status}' update ho gaya!");
    }
}
