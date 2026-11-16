@php
    $sortIcon = fn ($col) => $sort === $col ? ($direction === 'asc' ? 'chevron-up' : 'chevron-down') : null;
    $counts = $this->statusCounts;
@endphp
<div wire:poll.15s="checkForNewOrders"
     x-data="{
        sound: localStorage.getItem('cp-order-sound') === '1',
        beep() {
            if (!this.sound) return;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                [0, 0.25].forEach((t, i) => {
                    const o = ctx.createOscillator(), g = ctx.createGain();
                    o.type = 'sine'; o.frequency.value = i ? 1046 : 784;
                    g.gain.setValueAtTime(0.0001, ctx.currentTime + t);
                    g.gain.exponentialRampToValueAtTime(0.3, ctx.currentTime + t + 0.02);
                    g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + t + 0.22);
                    o.connect(g).connect(ctx.destination); o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + 0.25);
                });
            } catch (e) {}
        }
     }"
     @new-order.window="beep(); $wire.$refresh()">
    <x-admin.page-header title="Orders" subtitle="Live order queue — refreshes automatically every 15 seconds.">
        <button type="button" class="a-btn-secondary a-btn-sm" @click="sound = !sound; localStorage.setItem('cp-order-sound', sound ? '1' : '0'); if (sound) beep()">
            <x-icon name="bell" class="size-3.5" /> <span x-text="sound ? 'Sound on' : 'Sound off'"></span>
        </button>
    </x-admin.page-header>

    {{-- Status tabs --}}
    <div class="mb-4 flex gap-1 overflow-x-auto rounded-xl bg-cream-100 p-1">
        <button type="button" wire:click="$set('status', '')" @class(['a-tab', 'is-active' => $status === ''])>All <span class="text-xs text-slate-400">{{ array_sum($counts) }}</span></button>
        <button type="button" wire:click="$set('status', 'active')" @class(['a-tab', 'is-active' => $status === 'active'])>Active</button>
        @foreach (\App\Enums\OrderStatus::cases() as $case)
            <button type="button" wire:click="$set('status', '{{ $case->value }}')" @class(['a-tab', 'is-active' => $status === $case->value])>
                {{ $case->label() }} <span class="text-xs text-slate-400">{{ $counts[$case->value] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <div class="a-card">
        <div class="flex flex-col gap-3 border-b border-cream-200 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.350ms="search" placeholder="Search order #, name, phone or email…" class="a-input pl-10">
            </div>
            <select wire:model.live="type" class="a-select lg:w-44">
                <option value="">Pickup & delivery</option>
                <option value="pickup">Pickup</option>
                <option value="delivery">Delivery</option>
            </select>
            <input type="date" wire:model.live="date" class="a-input lg:w-44">
            @if ($search || $status || $type || $date)
                <button type="button" wire:click="clearFilters" class="a-btn-secondary a-btn-sm">Clear</button>
            @endif
        </div>

        @if ($this->orders->isEmpty())
            <x-admin.empty icon="receipt" title="No orders found" text="Try a different search or filter." />
        @else
            <div class="overflow-x-auto">
                <table class="a-table">
                    <thead>
                    <tr>
                        @foreach (['order_number' => 'Order', 'customer_name' => 'Customer'] as $col => $label)
                            <th><button wire:click="sortBy('{{ $col }}')" class="inline-flex items-center gap-1 uppercase">{{ $label }} @if ($sortIcon($col))<x-icon :name="$sortIcon($col)" class="size-3" />@endif</button></th>
                        @endforeach
                        <th>Type</th>
                        <th><button wire:click="sortBy('created_at')" class="inline-flex items-center gap-1 uppercase">Placed @if ($sortIcon('created_at'))<x-icon :name="$sortIcon('created_at')" class="size-3" />@endif</button></th>
                        <th><button wire:click="sortBy('total')" class="inline-flex items-center gap-1 uppercase">Total @if ($sortIcon('total'))<x-icon :name="$sortIcon('total')" class="size-3" />@endif</button></th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($this->orders as $order)
                        <tr wire:key="order-{{ $order->id }}" @class(['bg-amber-50/50' => $order->status === \App\Enums\OrderStatus::Pending])>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" wire:navigate class="font-semibold text-char-900 hover:text-tomato-600">{{ $order->order_number }}</a>
                                <p class="text-xs text-slate-500">{{ $order->items_count }} {{ str('item')->plural($order->items_count) }}</p>
                            </td>
                            <td>
                                <p class="font-medium">{{ $order->customer_name }}</p>
                                <p class="text-xs text-slate-500">{{ $order->customer_phone }}</p>
                            </td>
                            <td>
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium">
                                    <x-icon :name="$order->isDelivery() ? 'truck' : 'store'" class="size-4 text-slate-400" /> {{ $order->fulfillmentLabel() }}
                                </span>
                                @if ($order->scheduled_for)
                                    <p class="mt-0.5 text-[11px] font-semibold text-sky-700">For {{ $order->scheduled_for->format('M j, g:i A') }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <p>{{ $order->created_at->format('M j, g:i A') }}</p>
                                <p class="text-xs text-slate-500">{{ $order->created_at->diffForHumans() }}</p>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="font-semibold">{{ money($order->total) }}</p>
                                <p class="text-xs capitalize text-slate-500">{{ $order->payment_method }} · {{ $order->payment_status }}</p>
                            </td>
                            <td>
                                <select wire:change="updateStatus({{ $order->id }}, $event.target.value)"
                                        class="rounded-full border-0 py-1 pl-3 pr-8 text-xs font-semibold ring-1 ring-inset {{ $order->status->badgeClasses() }}">
                                    @foreach ([...\App\Enums\OrderStatus::flowFor($order->fulfillment_type), \App\Enums\OrderStatus::Cancelled] as $option)
                                        <option value="{{ $option->value }}" @selected($order->status === $option)>{{ $option->label() }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('admin.orders.print', $order) }}" target="_blank" class="a-icon-btn" title="Print ticket"><x-icon name="printer" class="size-4" /></a>
                                    <a href="{{ route('admin.orders.show', $order) }}" wire:navigate class="a-icon-btn" title="View"><x-icon name="eye" class="size-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col items-center justify-between gap-3 border-t border-cream-200 px-4 py-3 sm:flex-row">
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    Show
                    <select wire:model.live="perPage" class="rounded-lg border-cream-300 py-1 text-xs">
                        @foreach ([15, 30, 50] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                    </select>
                    per page
                </div>
                <div class="w-full sm:w-auto">{{ $this->orders->links() }}</div>
            </div>
        @endif
    </div>
</div>
