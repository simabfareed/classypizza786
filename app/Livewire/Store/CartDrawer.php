<?php

namespace App\Livewire\Store;

use App\Services\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

class CartDrawer extends Component
{
    #[On('cart-updated')]
    public function refreshCart(): void
    {
        // Re-render only.
    }

    public function increment(string $key, Cart $cart): void
    {
        $line = $cart->lines()->get($key);

        if ($line) {
            $cart->updateQuantity($key, $line['quantity'] + 1);
            $this->dispatch('cart-updated');
        }
    }

    public function decrement(string $key, Cart $cart): void
    {
        $line = $cart->lines()->get($key);

        if ($line) {
            $cart->updateQuantity($key, $line['quantity'] - 1);
            $this->dispatch('cart-updated');
        }
    }

    public function remove(string $key, Cart $cart): void
    {
        $cart->remove($key);
        $this->dispatch('cart-updated');
    }

    public function setFulfillment(string $type, Cart $cart): void
    {
        $cart->setFulfillment($type);
        $this->dispatch('cart-updated');
    }

    public function render(Cart $cart)
    {
        return view('livewire.store.cart-drawer', [
            'lines' => $cart->lines(),
            'totals' => $cart->totals(),
            'fulfillment' => $cart->fulfillment(),
            'fulfillments' => $cart->availableFulfillments(),
        ]);
    }
}
