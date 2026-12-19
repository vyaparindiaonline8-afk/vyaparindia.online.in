<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VisitorProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'visitor_token',
        'user_id',
        'preferred_categories',
        'preferred_colors',
        'preferred_brands',
        'visited_shops',
        'recent_product_ids',
        'recent_searches',
        'wishlist_product_ids',
        'last_city',
        'last_pincode',
        'last_seen_at',
    ];

    protected $casts = [
        'preferred_categories' => 'array',
        'preferred_colors' => 'array',
        'preferred_brands' => 'array',
        'visited_shops' => 'array',
        'recent_product_ids' => 'array',
        'recent_searches' => 'array',
        'wishlist_product_ids' => 'array',
        'last_seen_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
