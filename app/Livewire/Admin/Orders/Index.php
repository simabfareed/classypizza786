<?php

namespace App\Livewire\Admin\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
#[Title('Orders')]
class Index extends Component
{
    use WithPagination;

    private const SORTABLE = ['created_at', 'order_number', 'customer_name', 'total', 'status'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $date = '';

    #[Url(except: 'created_at')]
    public string $sort = 'created_at';

    #[Url(except: 'desc')]
    public string $direction = 'desc';

    public int $perPage = 15;

    /** Highest order id seen — used by the poller to detect new orders. */
    public int $lastSeenId = 0;

    public function mount(): void
    {
        $this->lastSeenId = (int) Order::max('id');
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'type', 'date', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, self::SORTABLE, true)) {
            return;
        }

        $this->direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'type', 'date');
        $this->resetPage();
    }

    /** Called by wire:poll — announces orders placed since the last check. */
    public function checkForNewOrders(): void
    {
        $new = Order::where('id', '>', $this->lastSeenId)->orderBy('id')->get(['id', 'order_number', 'customer_name', 'total']);

        if ($new->isEmpty()) {
            return;
        }

        $this->lastSeenId = (int) $new->max('id');
        $label = $new->count() === 1
            ? "New order {$new->first()->order_number} from {$new->first()->customer_name} (".money($new->first()->total).')'
            : $new->count().' new orders received';

        $this->dispatch('toast', message: $label, type: 'info');
        $this->dispatch('new-order');
    }

    public function updateStatus(int $orderId, string $status): void
    {
        $order = Order::findOrFail($orderId);
        $new = OrderStatus::tryFrom($status);

        if (! $new) {
            return;
        }

        $order->transitionTo($new, 'Updated from order list', auth()->id());
        $this->dispatch('toast', message: "{$order->order_number} marked {$new->label()}");
    }

    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        $sort = in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'created_at';
        $direction = $this->direction === 'asc' ? 'asc' : 'desc';

        return Order::query()
            ->withCount('items')
            ->when(trim($this->search), function ($q, $term) {
                $q->where(function ($q) use ($term) {
                    $q->where('order_number', 'like', "%{$term}%")
                        ->orWhere('customer_name', 'like', "%{$term}%")
                        ->orWhere('customer_phone', 'like', "%{$term}%")
                        ->orWhere('customer_email', 'like', "%{$term}%");
                });
            })
            ->when($this->status === 'active', fn ($q) => $q->active())
            ->when($this->status && $this->status !== 'active', fn ($q) => $q->where('status', $this->status))
            ->when($this->type, fn ($q) => $q->where('fulfillment_type', $this->type))
            ->when($this->date, fn ($q) => $q->whereDate('created_at', $this->date))
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate($this->perPage);
    }

    #[Computed]
    public function statusCounts(): array
    {
        return Order::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status')->all();
    }

    public function render()
    {
        return view('livewire.admin.orders.index');
    }
}
