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

<<<<<<< HEAD
    protected $casts = [
        'is_selected' => 'boolean',
    ];

=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

<<<<<<< HEAD
    public function getEffectivePriceAttribute()
    {
        if ($this->variant) {
            return $this->variant->unitPrice();
        }

        return $this->product ? $this->product->unitPrice() : $this->price;
=======
    protected $casts = [
        'is_selected' => 'boolean',
    ];

    public function getEffectivePriceAttribute()
    {
        if ($this->variant && $this->variant->offer_price) {
            return $this->variant->offer_price;
        }
        if ($this->variant) {
            return $this->variant->price;
        }
        return $this->price;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    }

    public function getEffectiveStockAttribute()
    {
        if ($this->variant) {
            return $this->variant->stock;
        }
<<<<<<< HEAD

        return $this->product?->stock;
=======
        return $this->product->stock;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    }
}
