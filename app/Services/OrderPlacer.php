<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns the session cart into a persisted order (guest or signed-in).
 */
class OrderPlacer
{
    public function __construct(
        private Cart $cart,
        private Settings $settings,
        private StoreHours $hours,
    ) {}

    /**
     * @param  array{name: string, phone: string, email: ?string, fulfillment: string, address?: ?string,
     *     unit?: ?string, postal_code?: ?string, delivery_instructions?: ?string, notes?: ?string,
     *     payment_method: string, scheduled_for?: ?string}  $data
     *
     * @throws ValidationException
     */
    public function place(array $data, ?User $user = null): Order
    {
        $fulfillment = $data['fulfillment'];

        $this->guardStoreState($fulfillment, $data['scheduled_for'] ?? null);

        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $totals = $this->cart->totals($fulfillment);

        if (! $totals['meets_minimum']) {
            throw ValidationException::withMessages([
                'cart' => 'Orders require a minimum of $'.number_format($totals['min_order'], 2).' before tax.',
            ]);
        }

        $order = DB::transaction(function () use ($data, $user, $fulfillment, $lines, $totals) {
            $couponCode = null;

            if ($totals['coupon']) {
                // Lock the coupon row so concurrent orders can't exceed max_uses.
                $coupon = Coupon::whereKey($totals['coupon']->id)->lockForUpdate()->first();

                if ($coupon && ! $coupon->rejectionReason($totals['subtotal'], $fulfillment)) {
                    $coupon->increment('used_count');
                    $couponCode = $coupon->code;
                } else {
                    throw ValidationException::withMessages(['coupon' => 'Your coupon can no longer be applied. Please review your order.']);
                }
            }

            $order = Order::create([
                'user_id' => $user?->id,
                'customer_name' => $data['name'],
                'customer_phone' => $data['phone'],
                'customer_email' => $data['email'] ?? $user?->email,
                'fulfillment_type' => $fulfillment,
                'delivery_address' => $fulfillment === 'delivery' ? ($data['address'] ?? null) : null,
                'delivery_unit' => $fulfillment === 'delivery' ? ($data['unit'] ?? null) : null,
                'delivery_postal_code' => $fulfillment === 'delivery' ? ($data['postal_code'] ?? null) : null,
                'delivery_instructions' => $fulfillment === 'delivery' ? ($data['delivery_instructions'] ?? null) : null,
                'scheduled_for' => filled($data['scheduled_for'] ?? null) ? CarbonImmutable::parse($data['scheduled_for']) : null,
                'notes' => $data['notes'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'delivery_fee' => $totals['delivery_fee'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
                'coupon_code' => $couponCode,
                'status' => OrderStatus::Pending,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'menu_item_id' => $line['menu_item_id'],
                    'name' => $line['name'],
                    'variant_name' => $line['variant_name'],
                    'modifiers' => $line['modifiers'],
                    'special_instructions' => $line['special_instructions'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);
            }

            $order->statusHistory()->create([
                'status' => OrderStatus::Pending->value,
                'note' => 'Order placed online',
                'created_at' => now(),
            ]);

            return $order;
        });

        if ($user && $fulfillment === 'delivery' && blank($user->address)) {
            $user->update([
                'address' => $data['address'] ?? null,
                'address_unit' => $data['unit'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'delivery_instructions' => $data['delivery_instructions'] ?? null,
            ]);
        }

        if ($user && blank($user->phone)) {
            $user->update(['phone' => $data['phone']]);
        }

        $this->cart->clear();

        return $order;
    }

    /** @throws ValidationException */
    private function guardStoreState(string $fulfillment, ?string $scheduledFor): void
    {
        if (! $this->settings->bool('accepting_orders')) {
            throw ValidationException::withMessages(['cart' => 'Sorry — we are not accepting online orders right now. Please call us.']);
        }

        if (! in_array($fulfillment, $this->cart->availableFulfillments(), true)) {
            throw ValidationException::withMessages(['fulfillment' => ucfirst($fulfillment).' is currently unavailable.']);
        }

        if (filled($scheduledFor)) {
            $valid = $this->hours->slots()->flatMap(fn ($times) => array_keys($times))->contains($scheduledFor);

            if (! $valid) {
                throw ValidationException::withMessages(['scheduled_for' => 'Please choose an available time.']);
            }

            return;
        }

        if (! $this->hours->isOpen()) {
            throw ValidationException::withMessages([
                'scheduled_for' => 'We are closed right now — please schedule your order for a later time.',
            ]);
        }
    }
}
