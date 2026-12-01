<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
<<<<<<< HEAD
        'discount',
        'is_active',
        'expires_at',
        'usage_limit',
        'times_used',
        'min_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    /**
     * Returns an error message if the coupon cannot be used for the given subtotal, otherwise null.
     */
    public function validationError(float $subtotal = 0): ?string
    {
        if (! $this->is_active) {
            return 'This coupon is no longer active';
        }
        if ($this->expires_at && now()->gt($this->expires_at)) {
            return 'This coupon has expired';
        }
        if ($this->usage_limit !== null && $this->times_used >= $this->usage_limit) {
            return 'This coupon has reached its usage limit';
        }
        if ($this->min_order !== null && $subtotal < (float) $this->min_order) {
            return 'Minimum order of '.$this->min_order.' required for this coupon';
        }

        return null;
    }

    public function discountFor(float $subtotal): float
    {
        $amount = $this->type === 'percentage'
            ? $subtotal * ((float) $this->discount) / 100
            : (float) $this->discount;

        return round(min(max($amount, 0), $subtotal), 2);
    }
=======
        'discount'
    ];
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
}
