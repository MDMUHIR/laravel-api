<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalogCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use FlushesCatalogCache, HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'short_description',
        'price',
        'offer_price',
        'stock',
        'status',
        'category_id',
    ];

    /** Lets the storefront know whether to render the variant picker. */
    protected $appends = ['has_variants'];

    public function getHasVariantsAttribute(): bool
    {
        return $this->relationLoaded('variants')
            ? $this->variants->isNotEmpty()
            : $this->variants()->exists();
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** Products visible to shoppers. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function unitPrice(): float
    {
        return ProductVariant::resolvePrice($this->price, $this->offer_price);
    }
}
