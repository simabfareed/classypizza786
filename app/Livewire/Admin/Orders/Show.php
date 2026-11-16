<?php

namespace App\Livewire\Admin\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Order details')]
class Show extends Component
{
    public Order $order;

    public string $statusNote = '';

    public string $adminNotes = '';

    public function mount(Order $order): void
    {
        $this->order = $order;
        $this->adminNotes = (string) $order->admin_notes;
    }

    public function setStatus(string $status): void
    {
        $new = OrderStatus::tryFrom($status);

        if (! $new) {
            return;
        }

        $this->validate(['statusNote' => 'nullable|string|max:255']);

        $this->order->transitionTo($new, $this->statusNote ?: null, auth()->id());
        $this->statusNote = '';
        $this->dispatch('toast', message: "Order marked {$new->label()}");
    }

    public function togglePaid(): void
    {
        $this->order->update(['payment_status' => $this->order->payment_status === 'paid' ? 'unpaid' : 'paid']);
        $this->dispatch('toast', message: 'Payment marked '.$this->order->payment_status);
    }

    public function saveNotes(): void
    {
        $this->validate(['adminNotes' => 'nullable|string|max:2000']);
        $this->order->update(['admin_notes' => $this->adminNotes ?: null]);
        $this->dispatch('toast', message: 'Internal notes saved');
    }

    public function delete()
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $number = $this->order->order_number;
        $this->order->delete();

        session()->flash('toast', "Order {$number} deleted");

        return $this->redirectRoute('admin.orders.index', navigate: true);
    }

    public function render()
    {
        $this->order->load(['items', 'user', 'statusHistory.user']);

        return view('livewire.admin.orders.show', [
            'flow' => OrderStatus::flowFor($this->order->fulfillment_type),
        ])->title('Order '.$this->order->order_number);
    }
}
