<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BasketRfq extends Model
{
    use HasFactory;

    protected $fillable = [
        'rfq_number',
        'buyer_user_id',
        'customer_name',
        'customer_phone',
        'customer_address',
        'city',
        'pincode',
        'latitude',
        'longitude',
        'order_mode',
        'items',
        'reference_total',
        'assigned_seller_id',
        'winning_bid_id',
        'converted_order_id',
        'status',
        'bidding_ends_at',
        'accepted_at',
        'delivered_at',
    ];

    protected $casts = [
        'items' => 'array',
        'reference_total' => 'decimal:2',
        'latitude' => 'float',
        'longitude' => 'float',
        'bidding_ends_at' => 'datetime',
        'accepted_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function bids()
    {
        return $this->hasMany(BasketBid::class, 'basket_rfq_id')->orderBy('final_bid_amount', 'asc');
    }

    public function winningBid()
    {
        return $this->belongsTo(BasketBid::class, 'winning_bid_id');
    }

    public function assignedSeller()
    {
        return $this->belongsTo(User::class, 'assigned_seller_id');
    }

    public function convertedOrder()
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }
}
