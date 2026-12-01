<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalogCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryCharge extends Model
{
    use FlushesCatalogCache, HasFactory;

    protected $fillable = [
        'name',
        'charge',
        'minimum_order',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];
}
