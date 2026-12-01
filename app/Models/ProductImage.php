<?php

namespace App\Models;

<<<<<<< HEAD
use App\Models\Concerns\FlushesCatalogCache;
=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
<<<<<<< HEAD
    use FlushesCatalogCache, HasFactory;
=======
    use HasFactory;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

    protected $fillable = [
        'product_id',
        'url',
        'is_featured',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
