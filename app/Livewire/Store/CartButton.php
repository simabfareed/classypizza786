<?php

namespace App\Livewire\Store;

use App\Services\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

class CartButton extends Component
{
    #[On('cart-updated')]
    public function refreshCount(): void
    {
        // Re-render only.
    }

    public function render(Cart $cart)
    {
        return view('livewire.store.cart-button', ['count' => $cart->count()]);
    }
}
