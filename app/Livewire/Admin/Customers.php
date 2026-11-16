<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
#[Title('Customers')]
class Customers extends Component
{
    use WithPagination;

    public const FILTERS = ['all' => 'All customers', 'repeat' => 'Repeat (2+ orders)', 'high_value' => 'High value (3+ orders, $100+)', 'registered' => 'Registered accounts'];

    private const SORTABLE = ['last_order_at', 'orders_count', 'total_spent', 'name'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $filter = 'all';

    #[Url(except: 'last_order_at')]
    public string $sort = 'last_order_at';

    public ?string $selectedPhone = null;

    public function updated($property): void
    {
        if (in_array($property, ['search', 'filter'], true)) {
            $this->resetPage();
        }
    }

    public function sortBy(string $column): void
    {
        if (in_array($column, self::SORTABLE, true)) {
            $this->sort = $column;
        }
    }

    public function show(string $phone): void
    {
        $this->selectedPhone = $phone;
    }

    public function closePanel(): void
    {
        $this->selectedPhone = null;
    }

    #[Computed]
    public function customers(): LengthAwarePaginator
    {
        $cancelled = OrderStatus::Cancelled->value;
        $sort = in_array($this->sort, self::SORTABLE, true) ? $this->sort : 'last_order_at';

        return Order::query()
            ->selectRaw("customer_phone,
                MAX(customer_name) as name,
                MAX(customer_email) as email,
                MAX(user_id) as user_id,
                COUNT(*) as orders_count,
                SUM(CASE WHEN status <> '{$cancelled}' THEN total ELSE 0 END) as total_spent,
                MIN(created_at) as first_order_at,
                MAX(created_at) as last_order_at")
            ->when(trim($this->search), function ($q, $term) {
                $q->where(fn ($q) => $q->where('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%")
                    ->orWhere('customer_email', 'like', "%{$term}%"));
            })
            ->groupBy('customer_phone')
            ->when($this->filter === 'repeat', fn ($q) => $q->havingRaw('COUNT(*) > 1'))
            ->when($this->filter === 'high_value', fn ($q) => $q->havingRaw("COUNT(*) >= 3 AND SUM(CASE WHEN status <> '{$cancelled}' THEN total ELSE 0 END) >= 100"))
            ->when($this->filter === 'registered', fn ($q) => $q->havingRaw('MAX(user_id) IS NOT NULL'))
            ->orderBy($sort, $sort === 'name' ? 'asc' : 'desc')
            ->paginate(20);
    }

    #[Computed]
    public function summary(): array
    {
        $rows = Order::query()->revenue()
            ->selectRaw('customer_phone, COUNT(*) as c, SUM(total) as spent')
            ->groupBy('customer_phone')
            ->get();

        return [
            'total' => $rows->count(),
            'repeat' => $rows->where('c', '>', 1)->count(),
            'high_value' => $rows->filter(fn ($r) => $r->c >= 3 && $r->spent >= 100)->count(),
            'repeat_rate' => $rows->count() ? round($rows->where('c', '>', 1)->count() / $rows->count() * 100, 1) : 0,
        ];
    }

    #[Computed]
    public function selectedOrders(): Collection
    {
        if (! $this->selectedPhone) {
            return collect();
        }

        return Order::query()->withCount('items')->where('customer_phone', $this->selectedPhone)->latest()->get();
    }

    public function render()
    {
        return view('livewire.admin.customers');
    }
}
