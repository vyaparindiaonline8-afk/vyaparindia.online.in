<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BasketBid extends Model
{
    use HasFactory;

    protected $fillable = [
        'basket_rfq_id',
        'seller_id',
        'seller_store_name',
        'distance_km',
        'itemized_prices',
        'base_total',
        'extra_discount',
        'delivery_charge',
        'final_bid_amount',
        'delivery_eta_minutes',
        'seller_note',
        'status',
    ];

    protected $casts = [
        'itemized_prices' => 'array',
        'distance_km' => 'float',
        'base_total' => 'decimal:2',
        'extra_discount' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'final_bid_amount' => 'decimal:2',
        'delivery_eta_minutes' => 'integer',
    ];

    public function rfq()
    {
        return $this->belongsTo(BasketRfq::class, 'basket_rfq_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}
