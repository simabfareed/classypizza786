<?php

namespace App\Livewire\Store;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Your Order')]
class OrderStatus extends Component
{
    #[Locked]
    public ?int $orderId = null;

    #[Url(except: '')]
    public string $token = '';

    #[Url(except: false)]
    public bool $placed = false;

    public function mount(string $order): void
    {
        $model = Order::where('order_number', $order)->first();

        $user = Auth::user();
        $authorized = $model && (
            hash_equals($model->tracking_token, $this->token)
            || ($user && $model->user_id === $user->id)
            || $user?->canAccessAdmin()
        );

        if (! $authorized) {
            session()->flash('track_error', 'We could not find that order. Please check your order number and phone.');
            $this->redirectRoute('orders.track', navigate: true);

            return;
        }

        $this->orderId = $model->id;
    }

    public function render()
    {
        if (! $this->orderId) {
            return view('livewire.store.redirecting');
        }

        $order = Order::with(['items', 'statusHistory'])->findOrFail($this->orderId);

        return view('livewire.store.order-status', [
            'order' => $order,
            'flow' => \App\Enums\OrderStatus::flowFor($order->fulfillment_type),
            'store' => settings(),
        ]);
    }
}
