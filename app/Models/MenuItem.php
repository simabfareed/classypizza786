<?php

namespace App\Models;

use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasImage;

    protected $fillable = [
        'category_id', 'external_id', 'name', 'slug', 'description', 'image', 'badge',
        'is_available', 'is_featured', 'accepts_special_requests', 'sort_order',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'is_featured' => 'boolean',
        'accepts_special_requests' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(MenuItemVariant::class)->orderBy('sort_order')->orderBy('price');
    }

    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHas('category', fn ($q) => $q->where('is_active', true));
    }

    /** Lowest variant price ("from" price). */
    public function getMinPriceAttribute(): float
    {
        $variants = $this->relationLoaded('variants') ? $this->variants : $this->variants()->get();

        return (float) ($variants->min('price') ?? 0);
    }

    public function getMaxPriceAttribute(): float
    {
        $variants = $this->relationLoaded('variants') ? $this->variants : $this->variants()->get();

        return (float) ($variants->max('price') ?? 0);
    }

    /** True when the customer must pick something before adding to cart. */
    public function needsOptions(): bool
    {
        $variants = $this->relationLoaded('variants') ? $this->variants : $this->variants()->get();

        if ($variants->count() > 1) {
            return true;
        }

        if ($this->relationLoaded('modifierGroups')) {
            return $this->modifierGroups->isNotEmpty();
        }

        return isset($this->modifier_groups_count)
            ? $this->modifier_groups_count > 0
            : $this->modifierGroups()->exists();
    }
}
