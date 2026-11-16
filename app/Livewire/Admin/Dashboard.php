<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public const RANGES = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'all' => 'All time'];

    #[Url]
    public string $range = '7d';

    public function updatedRange(): void
    {
        if (! array_key_exists($this->range, self::RANGES)) {
            $this->range = '7d';
        }
    }

    private function from(): ?CarbonImmutable
    {
        return match ($this->range) {
            'today' => CarbonImmutable::today(),
            '7d' => CarbonImmutable::today()->subDays(6),
            '30d' => CarbonImmutable::today()->subDays(29),
            default => null,
        };
    }

    private function inRange(): Builder
    {
        return Order::query()->when($this->from(), fn ($q, $from) => $q->where('created_at', '>=', $from));
    }

    #[Computed]
    public function kpis(): array
    {
        $orders = (clone $this->inRange())->count();
        $revenueQuery = (clone $this->inRange())->revenue();
        $revenue = (float) (clone $revenueQuery)->sum('total');
        $paidOrders = (clone $revenueQuery)->count();

        $split = (clone $this->inRange())
            ->selectRaw('fulfillment_type, COUNT(*) as c')
            ->groupBy('fulfillment_type')
            ->pluck('c', 'fulfillment_type');

        $phones = (clone $this->inRange())->revenue()->distinct()->pluck('customer_phone');
        $repeat = $phones->isEmpty() ? 0 : Order::query()->revenue()
            ->whereIn('customer_phone', $phones)
            ->select('customer_phone')
            ->groupBy('customer_phone')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        return [
            'revenue' => $revenue,
            'orders' => $orders,
            'aov' => $paidOrders ? $revenue / $paidOrders : 0,
            'cancelled' => (clone $this->inRange())->where('status', OrderStatus::Cancelled->value)->count(),
            'active' => Order::active()->count(),
            'pickup' => (int) ($split['pickup'] ?? 0),
            'delivery' => (int) ($split['delivery'] ?? 0),
            'customers' => $phones->count(),
            'repeat' => $repeat,
            'new' => $phones->count() - $repeat,
        ];
    }

    /** Revenue for each of the last 14 days. */
    #[Computed]
    public function chart(): Collection
    {
        $start = CarbonImmutable::today()->subDays(13);

        $rows = Order::query()->revenue()
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('day')
            ->get()
            ->keyBy(fn ($r) => (string) $r->day);

        return collect(range(0, 13))->map(function ($i) use ($start, $rows) {
            $day = $start->addDays($i);
            $row = $rows->get($day->toDateString());

            return [
                'label' => $day->format('D'),
                'date' => $day->format('M j'),
                'revenue' => (float) ($row->revenue ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ];
        });
    }

    #[Computed]
    public function topItems(): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->when($this->from(), fn ($q, $from) => $q->where('orders.created_at', '>=', $from))
            ->selectRaw('order_items.name, SUM(order_items.quantity) as qty, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.name')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function recentOrders(): Collection
    {
        return Order::query()->withCount('items')->latest()->limit(6)->get();
    }

    #[Computed]
    public function alerts(): array
    {
        $alerts = [];

        if (! settings()->bool('accepting_orders')) {
            $alerts[] = ['type' => 'error', 'text' => 'Online ordering is paused — customers cannot place orders.', 'link' => route('admin.settings'), 'cta' => 'Open settings'];
        }

        $stale = Order::where('status', OrderStatus::Pending->value)->where('created_at', '<', now()->subMinutes(10))->count();
        if ($stale) {
            $alerts[] = ['type' => 'warning', 'text' => "{$stale} pending ".str('order')->plural($stale).' waiting more than 10 minutes.', 'link' => route('admin.orders.index', ['status' => 'pending']), 'cta' => 'Review'];
        }

        $unavailable = MenuItem::where('is_available', false)->count();
        if ($unavailable) {
            $alerts[] = ['type' => 'info', 'text' => "{$unavailable} menu ".str('item')->plural($unavailable).' marked unavailable.', 'link' => route('admin.menu.items', ['availability' => 'unavailable']), 'cta' => 'View'];
        }

        return $alerts;
    }

    public function render()
    {
        return view('livewire.admin.dashboard');
    }
}
