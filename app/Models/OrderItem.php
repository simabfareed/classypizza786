<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'menu_item_id', 'name', 'variant_name', 'modifiers',
        'special_instructions', 'unit_price', 'quantity', 'line_total',
    ];

    protected $casts = [
        'modifiers' => 'array',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
        'quantity' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    /** Modifiers grouped for display: ["Flavour" => "Hot", "Toppings" => "Bacon, Ham"]. */
    public function modifierSummary(): array
    {
        return collect($this->modifiers ?? [])
            ->groupBy('group')
            ->map(fn ($mods) => $mods->pluck('name')->implode(', '))
            ->all();
    }
}
