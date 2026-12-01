<?php

namespace App\Models;

<<<<<<< HEAD
use App\Models\Concerns\FlushesCatalogCache;
=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
<<<<<<< HEAD
    use FlushesCatalogCache, HasFactory;
=======
    use HasFactory;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
<<<<<<< HEAD
        'status',
    ];

    public function products()
    {
=======
        'status'
    ];

    public function products() {
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        return $this->hasMany(Product::class);
    }
}
