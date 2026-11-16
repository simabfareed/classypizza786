@php $s = $this->summary; @endphp
<div>
    <x-admin.page-header title="Customers" subtitle="Everyone who has ordered — guests and registered accounts, grouped by phone number." />

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['Customers', $s['total'], 'users'], ['Repeat customers', $s['repeat'], 'refresh'], ['High value', $s['high_value'], 'star'], ['Repeat rate', $s['repeat_rate'].'%', 'trending-up']] as [$label, $value, $icon])
            <div class="a-card flex items-center gap-4 p-5">
                <span class="flex size-10 items-center justify-center rounded-xl bg-tomato-50 text-tomato-600"><x-icon :name="$icon" class="size-[18px]" /></span>
                <div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p><p class="text-xl font-bold">{{ $value }}</p></div>
            </div>
        @endforeach
    </div>

    <div class="a-card">
        <div class="flex flex-col gap-3 border-b border-cream-200 p-4 lg:flex-row">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.350ms="search" placeholder="Search name, phone or email…" class="a-input pl-10">
            </div>
            <select wire:model.live="filter" class="a-select lg:w-64">
                @foreach (\App\Livewire\Admin\Customers::FILTERS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
            </select>
            <select wire:model.live="sort" class="a-select lg:w-48">
                <option value="last_order_at">Most recent</option>
                <option value="orders_count">Most orders</option>
                <option value="total_spent">Highest spend</option>
                <option value="name">Name A–Z</option>
            </select>
        </div>

        @if ($this->customers->isEmpty())
            <x-admin.empty icon="users" title="No customers found" text="Customers appear here once they place an order." />
        @else
            <div class="overflow-x-auto">
                <table class="a-table">
                    <thead><tr><th>Customer</th><th>Contact</th><th class="text-right">Orders</th><th class="text-right">Spent</th><th class="text-right">Avg. order</th><th>Last order</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($this->customers as $c)
                        <tr wire:key="c-{{ md5($c->customer_phone) }}" class="cursor-pointer" wire:click="show(@js($c->customer_phone))">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 items-center justify-center rounded-full bg-cream-100 text-xs font-bold text-slate-600">{{ collect(explode(' ', $c->name))->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') }}</span>
                                    <div>
                                        <p class="font-semibold text-char-900">{{ $c->name }}</p>
                                        <div class="mt-0.5 flex gap-1">
                                            @if ($c->user_id)<span class="a-pill bg-sky-50 text-sky-700 ring-sky-200">Account</span>@else<span class="a-pill bg-cream-100 text-slate-500 ring-cream-200">Guest</span>@endif
                                            @if ($c->orders_count >= 3 && $c->total_spent >= 100)<span class="a-pill bg-saffron-50 text-saffron-700 ring-saffron-200">VIP</span>@elseif ($c->orders_count > 1)<span class="a-pill bg-emerald-50 text-emerald-700 ring-emerald-200">Repeat</span>@endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><p>{{ $c->customer_phone }}</p><p class="text-xs text-slate-500">{{ $c->email ?: '—' }}</p></td>
                            <td class="text-right font-semibold">{{ $c->orders_count }}</td>
                            <td class="text-right font-semibold">{{ money($c->total_spent) }}</td>
                            <td class="text-right">{{ money($c->orders_count ? $c->total_spent / $c->orders_count : 0) }}</td>
                            <td class="whitespace-nowrap text-xs text-slate-600">{{ \Illuminate\Support\Carbon::parse($c->last_order_at)->format('M j, Y') }}</td>
                            <td class="text-right"><x-icon name="chevron-right" class="size-4 text-slate-400" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-cream-200 px-4 py-3">{{ $this->customers->links() }}</div>
        @endif
    </div>

    {{-- Slide-over --}}
    @if ($selectedPhone)
        @php $orders = $this->selectedOrders; $first = $orders->first(); @endphp
        <div class="fixed inset-0 z-[60]" x-data x-on:keydown.escape.window="$wire.closePanel()">
            <div class="absolute inset-0 bg-char-950/40" wire:click="closePanel"></div>
            <aside class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl">
                <div class="flex items-start justify-between border-b border-cream-200 px-6 py-5">
                    <div>
                        <h3 class="text-lg font-semibold text-char-900">{{ $first?->customer_name }}</h3>
                        <p class="text-sm text-slate-500">{{ $selectedPhone }} @if ($first?->customer_email) · {{ $first->customer_email }}@endif</p>
                        <p class="mt-2 text-xs text-slate-600"><b>{{ $orders->count() }}</b> orders · <b>{{ money($orders->where('status', '!=', \App\Enums\OrderStatus::Cancelled)->sum('total')) }}</b> spent</p>
                    </div>
                    <button type="button" class="a-icon-btn" wire:click="closePanel"><x-icon name="x" class="size-4" /></button>
                </div>
                <ul class="flex-1 divide-y divide-cream-100 overflow-y-auto">
                    @foreach ($orders as $order)
                        <li>
                            <a href="{{ route('admin.orders.show', $order) }}" wire:navigate class="flex items-center justify-between gap-3 px-6 py-4 hover:bg-cream-50">
                                <div>
                                    <p class="font-semibold">{{ $order->order_number }} <span class="text-xs font-normal text-slate-500">· {{ $order->fulfillmentLabel() }}</span></p>
                                    <p class="text-xs text-slate-500">{{ $order->created_at->format('M j, Y g:i A') }} · {{ $order->items_count }} items</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold">{{ money($order->total) }}</p>
                                    <x-admin.status-pill :status="$order->status" />
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </div>
    @endif
</div>
