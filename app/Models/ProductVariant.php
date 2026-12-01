<?php

namespace App\Models;

<<<<<<< HEAD
use App\Models\Concerns\FlushesCatalogCache;
=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
<<<<<<< HEAD
    use FlushesCatalogCache, HasFactory;
=======
    use HasFactory;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

    protected $fillable = [
        'product_id',
        'sku',
        'price',
        'offer_price',
        'stock',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function images()
    {
        return $this->hasMany(VariantImage::class, 'variant_id');
    }

    public function attributes()
    {
        return $this->hasMany(VariantAttribute::class, 'variant_id');
    }
<<<<<<< HEAD

    /** The price a customer pays right now (offer price when set and valid). */
    public function unitPrice(): float
    {
        return self::resolvePrice($this->price, $this->offer_price);
    }

    public static function resolvePrice($price, $offer): float
    {
        $price = (float) $price;
        if ($offer !== null && (float) $offer > 0 && (float) $offer <= $price) {
            return (float) $offer;
        }

        return $price;
    }
=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
}
