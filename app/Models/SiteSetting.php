<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalogCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Key/value store for site-wide content edited from the admin panel (e.g. the footer).
 */
class SiteSetting extends Model
{
    use FlushesCatalogCache;

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    public static function getValue(string $key, array $default = []): array
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function putValue(string $key, array $value): self
    {
        return static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
