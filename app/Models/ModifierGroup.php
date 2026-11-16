<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModifierGroup extends Model
{
    protected $fillable = ['name', 'admin_note', 'min_selections', 'max_selections'];

    protected $casts = [
        'min_selections' => 'integer',
        'max_selections' => 'integer',
    ];

    public function modifiers(): HasMany
    {
        return $this->hasMany(Modifier::class)->orderBy('sort_order')->orderBy('id');
    }

    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class)->withPivot('sort_order');
    }

    public function isRequired(): bool
    {
        return $this->min_selections > 0;
    }

    public function isSingleChoice(): bool
    {
        return $this->max_selections === 1;
    }

    /** Human readable rule, e.g. "Choose 1", "Choose at least 4", "Optional". */
    public function ruleLabel(): string
    {
        $min = (int) $this->min_selections;
        $max = $this->max_selections;

        return match (true) {
            $min === 1 && $max === 1 => 'Required · choose 1',
            $min > 0 && $max === null => "Required · choose at least {$min}",
            $min > 0 && $max !== null && $min === $max => "Required · choose {$min}",
            $min > 0 => "Required · choose {$min}–{$max}",
            $max === 1 => 'Optional · choose up to 1',
            $max !== null => "Optional · choose up to {$max}",
            default => 'Optional',
        };
    }
}
