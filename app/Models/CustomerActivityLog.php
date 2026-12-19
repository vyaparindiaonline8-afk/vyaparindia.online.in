<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'visitor_token',
        'user_id',
        'event_type',
        'seller_page_id',
        'product_id',
        'category_id',
        'color',
        'brand',
        'url',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
}
