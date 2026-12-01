<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'variant_id',
        'quantity',
        'price',
        'total',
        'is_selected',
    ];

    protected $attributes = [
        'is_selected' => false,
    ];

    protected $casts = [
        'is_selected' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function getEffectivePriceAttribute()
    {
        if ($this->variant) {
            return $this->variant->unitPrice();
        }

        return $this->product ? $this->product->unitPrice() : $this->price;
    }

    public function getEffectiveStockAttribute()
    {
        if ($this->variant) {
            return $this->variant->stock;
        }

        return $this->product?->stock;
    }
}
