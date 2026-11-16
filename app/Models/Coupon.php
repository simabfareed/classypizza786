<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'description', 'discount_type', 'discount_value', 'min_order',
        'max_uses', 'used_count', 'applies_to', 'starts_at', 'expires_at', 'is_active',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'min_order' => 'decimal:2',
        'max_uses' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(fn (Coupon $coupon) => $coupon->code = strtoupper(trim($coupon->code)));
    }

    public static function findByCode(?string $code): ?self
    {
        return filled($code) ? static::where('code', strtoupper(trim($code)))->first() : null;
    }

    /**
     * Returns null when the coupon can be applied, otherwise the reason it can't.
     */
    public function rejectionReason(float $subtotal, string $fulfillment): ?string
    {
        return match (true) {
            ! $this->is_active => 'This coupon is no longer active.',
            $this->starts_at && $this->starts_at->isFuture() => 'This coupon is not active yet.',
            $this->expires_at && $this->expires_at->isPast() => 'This coupon has expired.',
            $this->max_uses !== null && $this->used_count >= $this->max_uses => 'This coupon has reached its usage limit.',
            $this->applies_to !== 'all' && $this->applies_to !== $fulfillment => 'This coupon is only valid for '.$this->applies_to.' orders.',
            $subtotal < (float) $this->min_order => 'Minimum order of $'.number_format((float) $this->min_order, 2).' required for this coupon.',
            default => null,
        };
    }

    public function discountFor(float $subtotal): float
    {
        $discount = $this->discount_type === 'percent'
            ? $subtotal * ((float) $this->discount_value / 100)
            : (float) $this->discount_value;

        return round(min($discount, $subtotal), 2);
    }

    public function label(): string
    {
        return $this->discount_type === 'percent'
            ? rtrim(rtrim(number_format((float) $this->discount_value, 2), '0'), '.').'% off'
            : '$'.number_format((float) $this->discount_value, 2).' off';
    }
}
