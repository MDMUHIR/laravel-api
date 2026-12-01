<?php

namespace App\Models;

<<<<<<< HEAD
use App\Models\Concerns\FlushesCatalogCache;
use Illuminate\Database\Eloquent\Builder;
=======
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banner extends Model
{
<<<<<<< HEAD
    use FlushesCatalogCache, HasFactory, SoftDeletes;
=======
    use HasFactory, SoftDeletes;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

    protected $fillable = [
        'title',
        'description',
        'image',
        'link',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

<<<<<<< HEAD
    public function scopeActive(Builder $query): Builder
=======
    public function scopeActive($query)
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    {
        return $query->where('is_active', true);
    }

<<<<<<< HEAD
    public function scopeOrdered(Builder $query): Builder
=======
    public function scopeOrdered($query)
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    {
        return $query->orderBy('sort_order');
    }
}
