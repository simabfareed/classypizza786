<?php

namespace App\Livewire\Store;

use App\Models\MenuItem;
use App\Services\Cart;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Global "customise & add to cart" dialog. Any page can dispatch:
 *   add-item  {id}  → adds straight away when the item has no options, otherwise opens the dialog
 *   open-item {id}  → always opens the dialog
 */
class ItemModal extends Component
{
    public bool $open = false;

    public ?int $itemId = null;

    public ?int $variantId = null;

    /** @var array<int|string, mixed> groupId => modifierId (single choice) or list of IDs (multi) */
    public array $selected = [];

    public int $quantity = 1;

    public string $instructions = '';

    #[Computed]
    public function item(): ?MenuItem
    {
        return $this->itemId
            ? MenuItem::with(['variants', 'modifierGroups.modifiers' => fn ($q) => $q->where('is_available', true)])->find($this->itemId)
            : null;
    }

    #[On('open-item')]
    public function openItem(int $id): void
    {
        $item = MenuItem::with(['variants', 'modifierGroups.modifiers'])->find($id);

        if (! $item || ! $item->is_available) {
            $this->dispatch('toast', message: 'Sorry, that item is unavailable right now.', type: 'error');

            return;
        }

        $this->resetErrorBag();
        $this->itemId = $item->id;
        $this->variantId = $item->variants->first()?->id;
        $this->quantity = 1;
        $this->instructions = '';
        $this->selected = $item->modifierGroups->mapWithKeys(function ($group) {
            $defaults = $group->modifiers->where('is_default', true)->where('is_available', true)->pluck('id');

            return [$group->id => $group->isSingleChoice() ? ($defaults->first() ? (string) $defaults->first() : '') : $defaults->map(fn ($id) => (string) $id)->all()];
        })->all();

        unset($this->item);
        $this->open = true;
    }

    #[On('add-item')]
    public function quickAdd(int $id, Cart $cart): void
    {
        $item = MenuItem::with('variants')->withCount('modifierGroups')->find($id);

        if (! $item) {
            return;
        }

        if ($item->needsOptions()) {
            $this->openItem($id);

            return;
        }

        try {
            $cart->add($item, $item->variants->first()?->id);
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first(), type: 'error');

            return;
        }

        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: "{$item->name} added to your order", action: 'cart');
    }

    public function increment(): void
    {
        $this->quantity = min(50, $this->quantity + 1);
    }

    public function decrement(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
    }

    /** Live price for the current selection. */
    #[Computed]
    public function unitPrice(): float
    {
        $item = $this->item;

        if (! $item) {
            return 0;
        }

        $variant = $item->variants->firstWhere('id', $this->variantId) ?? $item->variants->first();
        $ids = $this->selectedIds();
        $mods = $item->modifierGroups->flatMap->modifiers->whereIn('id', $ids);

        return (float) ($variant?->price ?? 0) + (float) $mods->sum('price');
    }

    public function addToCart(Cart $cart): void
    {
        $item = $this->item;

        if (! $item) {
            return;
        }

        $this->validate([
            'quantity' => 'required|integer|min:1|max:50',
            'instructions' => 'nullable|string|max:250',
        ]);

        try {
            $cart->add($item, $this->variantId, $this->selectedIds(), $this->quantity, $this->instructions);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator?->errors() ?? $e->errors());

            return;
        }

        $this->open = false;
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: ($this->quantity > 1 ? "{$this->quantity} × " : '')."{$item->name} added to your order", action: 'cart');
    }

    /** @return list<int> */
    private function selectedIds(): array
    {
        return collect($this->selected)
            ->flatten()
            ->filter(fn ($id) => filled($id))
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.store.item-modal');
    }
}
