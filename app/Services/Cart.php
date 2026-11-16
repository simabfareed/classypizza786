<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\MenuItem;
use App\Models\Modifier;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Session-backed shopping cart. Only IDs and quantities are stored in the
 * session; prices are always re-read from the database so the cart can never
 * be tampered with and always reflects current menu prices.
 */
class Cart
{
    private const KEY = 'cart';

    public function __construct(private Settings $settings) {}

    /* ---------------------------------------------------------------------
     | Mutations
     * -------------------------------------------------------------------*/

    /**
     * @param  list<int>  $modifierIds
     *
     * @throws ValidationException
     */
    public function add(MenuItem $item, ?int $variantId, array $modifierIds = [], int $quantity = 1, ?string $instructions = null): void
    {
        $item->loadMissing(['variants', 'modifierGroups.modifiers']);

        if (! $item->is_available) {
            throw ValidationException::withMessages(['item' => "{$item->name} is currently unavailable."]);
        }

        $variant = $variantId ? $item->variants->firstWhere('id', $variantId) : $item->variants->first();

        if (! $variant) {
            throw ValidationException::withMessages(['variant' => 'Please choose a size / option.']);
        }

        $modifierIds = $this->validateModifiers($item, $modifierIds);
        $instructions = filled($instructions) ? mb_substr(trim($instructions), 0, 250) : null;
        $quantity = max(1, min(50, $quantity));

        $key = md5(json_encode([$item->id, $variant->id, $modifierIds, $instructions]));
        $lines = $this->rawLines();

        if (isset($lines[$key])) {
            $lines[$key]['quantity'] = min(50, $lines[$key]['quantity'] + $quantity);
        } else {
            $lines[$key] = [
                'menu_item_id' => $item->id,
                'variant_id' => $variant->id,
                'modifier_ids' => $modifierIds,
                'quantity' => $quantity,
                'special_instructions' => $instructions,
            ];
        }

        $this->put('lines', $lines);
    }

    public function updateQuantity(string $key, int $quantity): void
    {
        $lines = $this->rawLines();

        if (! isset($lines[$key])) {
            return;
        }

        if ($quantity < 1) {
            unset($lines[$key]);
        } else {
            $lines[$key]['quantity'] = min(50, $quantity);
        }

        $this->put('lines', $lines);
    }

    public function remove(string $key): void
    {
        $this->updateQuantity($key, 0);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /* ---------------------------------------------------------------------
     | Fulfillment & coupon
     * -------------------------------------------------------------------*/

    public function fulfillment(): string
    {
        $type = session(self::KEY.'.fulfillment', 'pickup');
        $available = $this->availableFulfillments();

        return in_array($type, $available, true) ? $type : ($available[0] ?? 'pickup');
    }

    public function setFulfillment(string $type): void
    {
        if (in_array($type, ['pickup', 'delivery'], true)) {
            $this->put('fulfillment', $type);
        }
    }

    /** @return list<string> */
    public function availableFulfillments(): array
    {
        return array_values(array_filter([
            $this->settings->bool('pickup_enabled') ? 'pickup' : null,
            $this->settings->bool('delivery_enabled') ? 'delivery' : null,
        ]));
    }

    public function couponCode(): ?string
    {
        return session(self::KEY.'.coupon');
    }

    /** @throws ValidationException */
    public function applyCoupon(string $code): Coupon
    {
        $coupon = Coupon::findByCode($code);

        if (! $coupon) {
            throw ValidationException::withMessages(['coupon' => 'That coupon code is not valid.']);
        }

        if ($reason = $coupon->rejectionReason($this->subtotal(), $this->fulfillment())) {
            throw ValidationException::withMessages(['coupon' => $reason]);
        }

        $this->put('coupon', $coupon->code);

        return $coupon;
    }

    public function removeCoupon(): void
    {
        session()->forget(self::KEY.'.coupon');
    }

    /* ---------------------------------------------------------------------
     | Reading
     * -------------------------------------------------------------------*/

    /**
     * Resolved cart lines with live prices. Lines whose item, variant or
     * modifiers no longer exist (or became unavailable) are dropped.
     *
     * @return Collection<string, array<string, mixed>>
     */
    public function lines(): Collection
    {
        $raw = $this->rawLines();

        if (! $raw) {
            return collect();
        }

        $items = MenuItem::with(['variants', 'modifierGroups'])
            ->whereIn('id', array_column($raw, 'menu_item_id'))
            ->get()
            ->keyBy('id');

        $modifiers = Modifier::with('group')
            ->whereIn('id', collect($raw)->pluck('modifier_ids')->flatten()->unique())
            ->get()
            ->keyBy('id');

        $resolved = collect();
        $stale = false;

        foreach ($raw as $key => $line) {
            $item = $items->get($line['menu_item_id']);
            $variant = $item?->variants->firstWhere('id', $line['variant_id']);
            $mods = collect($line['modifier_ids'])->map(fn ($id) => $modifiers->get($id));

            if (! $item || ! $item->is_available || ! $variant || $mods->contains(fn ($m) => ! $m || ! $m->is_available)) {
                $stale = true;

                continue;
            }

            $unit = (float) $variant->price + $mods->sum(fn ($m) => (float) $m->price);

            $resolved->put($key, [
                'key' => $key,
                'item' => $item,
                'menu_item_id' => $item->id,
                'name' => $item->name,
                'image' => $item->image_url,
                'variant_name' => $item->variants->count() > 1 || $variant->name !== 'Standard' ? $variant->name : null,
                'modifiers' => $mods->map(fn ($m) => [
                    'group' => $m->group->name,
                    'name' => $m->name,
                    'price' => (float) $m->price,
                ])->values()->all(),
                'special_instructions' => $line['special_instructions'],
                'quantity' => (int) $line['quantity'],
                'unit_price' => round($unit, 2),
                'line_total' => round($unit * $line['quantity'], 2),
            ]);
        }

        if ($stale) {
            $this->put('lines', array_intersect_key($raw, $resolved->all()));
        }

        return $resolved;
    }

    public function count(): int
    {
        return (int) array_sum(array_column($this->rawLines(), 'quantity'));
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum('line_total'), 2);
    }

    /**
     * Full price breakdown for the current cart and fulfillment type.
     *
     * @return array{subtotal: float, discount: float, delivery_fee: float, tax: float, total: float,
     *     coupon: ?Coupon, coupon_error: ?string, min_order: float, meets_minimum: bool, gst_rate: float}
     */
    public function totals(?string $fulfillment = null): array
    {
        $fulfillment ??= $this->fulfillment();
        $subtotal = $this->subtotal();

        $coupon = Coupon::findByCode($this->couponCode());
        $couponError = $coupon?->rejectionReason($subtotal, $fulfillment);
        $discount = $coupon && ! $couponError ? $coupon->discountFor($subtotal) : 0.0;

        $deliveryFee = 0.0;
        $minOrder = $this->settings->float('min_order');

        if ($fulfillment === 'delivery') {
            $deliveryFee = $this->settings->float('delivery_fee');
            $freeOver = $this->settings->float('free_delivery_over');

            if ($freeOver > 0 && $subtotal >= $freeOver) {
                $deliveryFee = 0.0;
            }
        }

        $gstRate = $this->settings->float('gst_rate');
        $taxable = max(0, $subtotal - $discount + $deliveryFee);
        $tax = round($taxable * $gstRate / 100, 2);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'delivery_fee' => round($deliveryFee, 2),
            'tax' => $tax,
            'total' => round($taxable + $tax, 2),
            'coupon' => $couponError ? null : $coupon,
            'coupon_error' => $coupon ? $couponError : null,
            'min_order' => $minOrder,
            'meets_minimum' => $subtotal >= $minOrder,
            'gst_rate' => $gstRate,
        ];
    }

    /* ---------------------------------------------------------------------
     | Internals
     * -------------------------------------------------------------------*/

    /** @return array<string, array<string, mixed>> */
    private function rawLines(): array
    {
        return session(self::KEY.'.lines', []);
    }

    private function put(string $key, mixed $value): void
    {
        session()->put(self::KEY.'.'.$key, $value);
    }

    /**
     * Ensure the chosen modifiers belong to the item and satisfy each group's
     * min/max rules. Returns the sorted, de-duplicated modifier IDs.
     *
     * @param  list<int>  $modifierIds
     * @return list<int>
     *
     * @throws ValidationException
     */
    private function validateModifiers(MenuItem $item, array $modifierIds): array
    {
        $chosen = collect($modifierIds)->map(fn ($id) => (int) $id)->unique();
        $allowed = collect();
        $errors = [];

        foreach ($item->modifierGroups as $group) {
            $groupModifiers = $group->modifiers->where('is_available', true);
            $allowed = $allowed->merge($groupModifiers->pluck('id'));

            $count = $chosen->intersect($groupModifiers->pluck('id'))->count();

            if ($count < $group->min_selections) {
                $errors["group_{$group->id}"] = $group->min_selections === 1
                    ? "Please choose an option for “{$group->name}”."
                    : "Please choose at least {$group->min_selections} for “{$group->name}”.";
            } elseif ($group->max_selections !== null && $count > $group->max_selections) {
                $errors["group_{$group->id}"] = "You can choose up to {$group->max_selections} for “{$group->name}”.";
            }
        }

        if ($chosen->diff($allowed)->isNotEmpty()) {
            $errors['modifiers'] = 'One of the selected options is no longer available.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $chosen->sort()->values()->all();
    }
}
