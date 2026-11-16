@php
    $k = $this->kpis;
    $chart = $this->chart;
    $max = max(1, $chart->max('revenue'));
    $fulfilled = max(1, $k['pickup'] + $k['delivery']);
    $pickupPct = round($k['pickup'] / $fulfilled * 100);
@endphp
<div>
    <x-admin.page-header title="Dashboard" :subtitle="'Welcome back, '.auth()->user()->name.'. Here’s how '.settings('store_name').' is doing.'">
        <div class="flex rounded-xl bg-cream-100 p-1">
            @foreach (\App\Livewire\Admin\Dashboard::RANGES as $key => $label)
                <button type="button" wire:click="$set('range', '{{ $key }}')" @class(['a-tab', 'is-active' => $range === $key])>{{ $label }}</button>
            @endforeach
        </div>
    </x-admin.page-header>

    @if ($this->alerts)
        <div class="mb-6 space-y-2">
            @foreach ($this->alerts as $alert)
                <div @class([
                    'flex flex-col gap-2 rounded-xl px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between',
                    'bg-rose-50 text-rose-800 ring-1 ring-rose-200' => $alert['type'] === 'error',
                    'bg-amber-50 text-amber-900 ring-1 ring-amber-200' => $alert['type'] === 'warning',
                    'bg-sky-50 text-sky-900 ring-1 ring-sky-200' => $alert['type'] === 'info',
                ])>
                    <p class="flex items-center gap-2"><x-icon name="alert" class="size-4 shrink-0" /> {{ $alert['text'] }}</p>
                    <a href="{{ $alert['link'] }}" wire:navigate class="text-xs font-semibold underline underline-offset-2">{{ $alert['cta'] }} &rarr;</a>
                </div>
            @endforeach
        </div>
    @endif

    {{-- KPI cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Revenue', money($k['revenue']), 'trending-up', 'bg-tomato-50 text-tomato-600', 'Excludes cancelled orders'],
            ['Orders', number_format($k['orders']), 'receipt', 'bg-saffron-50 text-saffron-600', $k['cancelled'].' cancelled'],
            ['Avg. order value', money($k['aov']), 'chart', 'bg-sky-50 text-sky-600', 'Per completed/open order'],
            ['Active right now', number_format($k['active']), 'flame', 'bg-basil-500/10 text-basil-600', 'Pending → out for delivery'],
        ] as [$label, $value, $icon, $tone, $hint])
            <div class="a-card p-5">
                <div class="flex items-start justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
                    <span class="flex size-9 items-center justify-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-[18px]" /></span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-char-900">{{ $value }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Revenue chart --}}
        <div class="a-card p-5 xl:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-semibold text-char-900">Revenue · last 14 days</h2>
                    <p class="text-xs text-slate-500">{{ money($chart->sum('revenue')) }} from {{ $chart->sum('orders') }} orders</p>
                </div>
            </div>
            <div class="mt-6 flex h-56 items-end gap-1.5 sm:gap-2.5">
                @foreach ($chart as $day)
                    <div class="group relative flex h-full flex-1 flex-col items-center justify-end">
                        <div class="pointer-events-none absolute -top-1 z-10 hidden -translate-y-full whitespace-nowrap rounded-lg bg-char-900 px-2.5 py-1.5 text-center text-[11px] text-white shadow-lg group-hover:block">
                            <span class="font-semibold">{{ money($day['revenue']) }}</span><br>{{ $day['orders'] }} orders · {{ $day['date'] }}
                        </div>
                        <div class="w-full rounded-t-lg {{ $loop->last ? 'bg-tomato-600' : 'bg-tomato-200 group-hover:bg-tomato-400' }} transition"
                             style="height: {{ max(2, $day['revenue'] / $max * 100) }}%"></div>
                        <span class="mt-2 text-[10px] text-slate-400">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Split + customers --}}
        <div class="a-card space-y-6 p-5">
            <div>
                <h2 class="font-semibold text-char-900">Pickup vs delivery</h2>
                <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-cream-200">
                    <div class="bg-saffron-400" style="width: {{ $k['pickup'] + $k['delivery'] ? $pickupPct : 50 }}%"></div>
                    <div class="flex-1 bg-tomato-600"></div>
                </div>
                <div class="mt-3 flex justify-between text-xs">
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-saffron-400"></span>Pickup <b>{{ $k['pickup'] }}</b></span>
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-tomato-600"></span>Delivery <b>{{ $k['delivery'] }}</b></span>
                </div>
            </div>
            <div class="border-t border-cream-200 pt-5">
                <h2 class="font-semibold text-char-900">Customers</h2>
                <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl bg-cream-50 p-3"><p class="text-xl font-bold">{{ $k['customers'] }}</p><p class="text-[11px] text-slate-500">Total</p></div>
                    <div class="rounded-xl bg-cream-50 p-3"><p class="text-xl font-bold">{{ $k['new'] }}</p><p class="text-[11px] text-slate-500">First-time</p></div>
                    <div class="rounded-xl bg-cream-50 p-3"><p class="text-xl font-bold text-basil-600">{{ $k['repeat'] }}</p><p class="text-[11px] text-slate-500">Returning</p></div>
                </div>
                <a href="{{ route('admin.customers') }}" wire:navigate class="mt-4 inline-flex text-xs font-semibold text-tomato-600 hover:underline">View customers &rarr;</a>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Recent orders --}}
        <div class="a-card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between px-5 py-4">
                <h2 class="font-semibold text-char-900">Recent orders</h2>
                <a href="{{ route('admin.orders.index') }}" wire:navigate class="text-xs font-semibold text-tomato-600 hover:underline">All orders &rarr;</a>
            </div>
            @if ($this->recentOrders->isEmpty())
                <x-admin.empty icon="receipt" title="No orders yet" text="New online orders will appear here." />
            @else
                <div class="overflow-x-auto">
                    <table class="a-table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Type</th><th>Status</th><th class="text-right">Total</th></tr></thead>
                        <tbody>
                        @foreach ($this->recentOrders as $order)
                            <tr class="cursor-pointer" onclick="Livewire.navigate('{{ route('admin.orders.show', $order) }}')">
                                <td><p class="font-semibold text-char-900">{{ $order->order_number }}</p><p class="text-xs text-slate-500">{{ $order->created_at->diffForHumans() }}</p></td>
                                <td><p>{{ $order->customer_name }}</p><p class="text-xs text-slate-500">{{ $order->items_count }} items</p></td>
                                <td><span class="text-xs font-medium">{{ $order->fulfillmentLabel() }}</span></td>
                                <td><x-admin.status-pill :status="$order->status" /></td>
                                <td class="text-right font-semibold">{{ money($order->total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Top items --}}
        <div class="a-card p-5">
            <h2 class="font-semibold text-char-900">Top sellers</h2>
            <p class="text-xs text-slate-500">{{ \App\Livewire\Admin\Dashboard::RANGES[$range] }}</p>
            @forelse ($this->topItems as $i => $item)
                <div class="mt-4 flex items-center gap-3">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-cream-100 text-xs font-bold text-slate-600">{{ $i + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-char-900">{{ $item->name }}</p>
                        <p class="text-xs text-slate-500">{{ (int) $item->qty }} sold</p>
                    </div>
                    <span class="text-sm font-semibold">{{ money($item->revenue) }}</span>
                </div>
            @empty
                <x-admin.empty icon="pizza" title="No sales in this range" />
            @endforelse
        </div>
    </div>
</div>
