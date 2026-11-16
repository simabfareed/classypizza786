<?php

namespace App\Livewire\Store;

use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Order lookup by order number, phone number, or both.
 *  - Order number (with or without phone) → straight to that order's tracking page.
 *  - Phone only → list of that phone's recent orders to choose from.
 */
#[Title('Track Your Order')]
class TrackOrder extends Component
{
    private const PHONE_RESULTS = 10;

    public string $orderNumber = '';

    public string $phone = '';

    /** @var list<int> Order ids found by a phone-only lookup. */
    public array $matches = [];

    public bool $searched = false;

    public function track()
    {
        $this->matches = [];
        $this->searched = false;

        $this->validate([
            'orderNumber' => 'nullable|string|max:20|required_without:phone',
            'phone' => 'nullable|string|max:30|required_without:orderNumber',
        ], [
            'orderNumber.required_without' => 'Enter your order number or phone number.',
            'phone.required_without' => 'Enter your phone number or order number.',
        ], ['orderNumber' => 'order number']);

        $key = 'track:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('orderNumber', 'Too many attempts. Please wait a minute and try again.');

            return null;
        }

        RateLimiter::hit($key, 60);

        $phoneDigits = self::digits($this->phone);

        if (filled($this->phone) && strlen($phoneDigits) < 10) {
            $this->addError('phone', 'Enter the full 10-digit phone number you ordered with.');

            return null;
        }

        if (filled($this->orderNumber)) {
            return $this->trackByNumber($phoneDigits);
        }

        $this->matches = $this->ordersForPhone($phoneDigits)->pluck('id')->all();
        $this->searched = true;

        if (count($this->matches) === 1) {
            return $this->redirect(Order::find($this->matches[0])->trackingUrl(), navigate: true);
        }

        if ($this->matches === []) {
            $this->addError('phone', 'No orders found for that phone number. Please double-check and try again.');
        }

        return null;
    }

    private function trackByNumber(string $phoneDigits)
    {
        $number = strtoupper(trim($this->orderNumber));
        $number = str_starts_with($number, 'CP-') ? $number : 'CP-'.ltrim($number, '#');

        $order = Order::where('order_number', $number)->first();

        if (! $order || ($phoneDigits !== '' && self::digits($order->customer_phone) !== $phoneDigits)) {
            $this->addError('orderNumber', $phoneDigits !== ''
                ? 'No order matches that number and phone. Please double-check and try again.'
                : 'No order found with that number. Please double-check and try again.');

            return null;
        }

        return $this->redirect($order->trackingUrl(), navigate: true);
    }

    /** @return Collection<int, Order> */
    private function ordersForPhone(string $digits): Collection
    {
        // Phones are stored as typed (e.g. "(587) 555-0123"), so narrow by the
        // last 4 digits in SQL, then compare the full 10 digits in PHP.
        return Order::query()
            ->where('customer_phone', 'like', '%'.substr($digits, -4))
            ->latest()
            ->limit(200)
            ->get()
            ->filter(fn (Order $order) => self::digits($order->customer_phone) === $digits)
            ->take(self::PHONE_RESULTS)
            ->values();
    }

    private static function digits(?string $value): string
    {
        return substr(preg_replace('/\D/', '', (string) $value), -10);
    }

    public function render()
    {
        return view('livewire.store.track-order', [
            'results' => $this->matches
                ? Order::whereIn('id', $this->matches)->latest()->get()
                : collect(),
            'recent' => auth()->check()
                ? auth()->user()->orders()->latest()->limit(3)->get()
                : collect(),
        ]);
    }
}
