<?php

namespace App\Models;

use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    use HasImage;

    public const THEMES = [
        'red' => 'Tomato Red',
        'gold' => 'Saffron Gold',
        'brown' => 'Espresso Brown',
        'cream' => 'Cream',
        'green' => 'Basil Green',
        'dark' => 'Charcoal',
    ];

    protected $fillable = [
        'title', 'eyebrow', 'subtitle', 'description', 'price_label', 'badge_text', 'coupon_code',
        'image', 'theme', 'menu_item_id', 'is_active', 'sort_order', 'starts_at', 'ends_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    /** Active and within its (optional) date window. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }
}
