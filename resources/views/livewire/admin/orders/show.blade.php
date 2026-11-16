@php
    use App\Enums\OrderStatus;
    $current = $order->status;
    $currentIndex = array_search($current, $flow, true);
    $next = ($currentIndex !== false && ! $current->isFinal()) ? ($flow[$currentIndex + 1] ?? null) : null;
@endphp
<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('admin.orders.index') }}" wire:navigate class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-char-900"><x-icon name="arrow-left" class="size-3.5" /> Orders</a>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <h1 class="a-page-title">{{ $order->order_number }}</h1>
                <x-admin.status-pill :status="$current" class="text-xs" />
                <span class="a-pill bg-cream-100 text-char-700 ring-cream-200">
                    <x-icon :name="$order->isDelivery() ? 'truck' : 'store'" class="size-3.5" /> {{ $order->fulfillmentLabel() }}
                </span>
            </div>
            <p class="a-page-sub">Placed {{ $order->created_at->format('l, M j, Y \a\t g:i A') }} · {{ $order->created_at->diffForHumans() }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $order->trackingUrl() }}" target="_blank" class="a-btn-secondary a-btn-sm"><x-icon name="external" class="size-3.5" /> Customer view</a>
            <a href="{{ route('admin.orders.print', $order) }}" target="_blank" class="a-btn-dark a-btn-sm"><x-icon name="printer" class="size-3.5" /> Print ticket</a>
            @if (auth()->user()->isAdmin())
                <button type="button" wire:click="delete" wire:confirm="Delete order {{ $order->order_number }} permanently? This cannot be undone." class="a-btn-danger a-btn-sm"><x-icon name="trash" class="size-3.5" /> Delete</button>
            @endif
        </div>
    </div>

    {{-- Status stepper --}}
    <div class="a-card mb-6 p-5">
        @if ($current === OrderStatus::Cancelled)
            <div class="flex items-center gap-3 text-rose-700"><x-icon name="x-circle" /> <p class="font-semibold">This order was cancelled {{ $order->cancelled_at?->diffForHumans() }}.</p></div>
        @else
            <ol class="flex items-center">
                @foreach ($flow as $i => $step)
                    @php $done = $currentIndex !== false && $i <= $currentIndex; @endphp
                    <li class="flex flex-1 items-center last:flex-none">
                        <div class="flex flex-col items-center gap-1.5">
                            <span @class([
                                'flex size-9 items-center justify-center rounded-full text-xs font-bold ring-4',
                                'bg-tomato-600 text-white ring-tomato-100' => $done,
                                'bg-cream-100 text-slate-400 ring-white' => ! $done,
                            ])>
                                @if ($done)<x-icon name="check" class="size-4" />@else{{ $i + 1 }}@endif
                            </span>
                            <span class="hidden text-center text-[11px] font-semibold sm:block {{ $done ? 'text-char-900' : 'text-slate-400' }}">{{ $step->label() }}</span>
                        </div>
                        @unless ($loop->last)
                            <div class="mx-2 h-1 flex-1 rounded-full {{ $currentIndex !== false && $i < $currentIndex ? 'bg-tomato-600' : 'bg-cream-200' }}"></div>
                        @endunless
                    </li>
                @endforeach
            </ol>
        @endif

        @unless ($current->isFinal())
            <div class="mt-5 flex flex-col gap-3 border-t border-cream-200 pt-5 lg:flex-row lg:items-center">
                <input type="text" wire:model="statusNote" placeholder="Optional note for this update (e.g. driver name)" class="a-input lg:flex-1">
                <div class="flex flex-wrap gap-2">
                    @if ($next)
                        <button type="button" wire:click="setStatus('{{ $next->value }}')" class="a-btn-primary">Mark {{ $next->label() }} <x-icon name="arrow-right" class="size-4" /></button>
                    @endif
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open" class="a-btn-secondary">Other <x-icon name="chevron-down" class="size-4" /></button>
                        <div x-cloak x-show="open" class="absolute right-0 z-10 mt-2 w-52 rounded-xl border border-cream-200 bg-white py-1 shadow-lg">
                            @foreach ($flow as $step)
                                @continue($step === $current)
                                <button type="button" wire:click="setStatus('{{ $step->value }}')" @click="open = false" class="block w-full px-4 py-2 text-left text-sm hover:bg-cream-50">{{ $step->label() }}</button>
                            @endforeach
                            <button type="button" wire:click="setStatus('cancelled')" wire:confirm="Cancel this order?" @click="open = false" class="block w-full border-t border-cream-100 px-4 py-2 text-left text-sm text-rose-600 hover:bg-rose-50">Cancel order</button>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="mt-4 flex justify-end">
                <button type="button" wire:click="setStatus('pending')" wire:confirm="Re-open this order as Pending?" class="a-btn-secondary a-btn-sm"><x-icon name="refresh" class="size-3.5" /> Re-open order</button>
            </div>
        @endunless
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Items --}}
            <div class="a-card overflow-hidden">
                <div class="border-b border-cream-200 px-5 py-4"><h2 class="font-semibold text-char-900">Items</h2></div>
                <ul class="divide-y divide-cream-100">
                    @foreach ($order->items as $item)
                        <li class="flex gap-4 px-5 py-4">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-tomato-50 text-sm font-bold text-tomato-700">{{ $item->quantity }}×</span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-char-900">{{ $item->name }} @if ($item->variant_name)<span class="font-normal text-slate-500">· {{ $item->variant_name }}</span>@endif</p>
                                @foreach ($item->modifierSummary() as $group => $names)
                                    <p class="mt-0.5 text-xs text-slate-600"><span class="font-medium text-slate-500">{{ $group }}:</span> {{ $names }}</p>
                                @endforeach
                                @if ($item->special_instructions)
                                    <p class="mt-1.5 inline-flex rounded-lg bg-amber-50 px-2 py-1 text-xs text-amber-900">“{{ $item->special_instructions }}”</p>
                                @endif
                            </div>
                            <div class="text-right">
                                <p class="font-semibold">{{ money($item->line_total) }}</p>
                                <p class="text-xs text-slate-500">{{ money($item->unit_price) }} each</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <dl class="space-y-1.5 border-t border-cream-200 bg-cream-50/60 px-5 py-4 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
                    @if ((float) $order->discount > 0)
                        <div class="flex justify-between text-basil-700"><dt>Discount @if ($order->coupon_code)<span class="a-pill ml-1 bg-basil-500/10 text-basil-700 ring-basil-500/20">{{ $order->coupon_code }}</span>@endif</dt><dd>-{{ money($order->discount) }}</dd></div>
                    @endif
                    @if ($order->isDelivery())
                        <div class="flex justify-between"><dt class="text-slate-500">Delivery fee</dt><dd>{{ (float) $order->delivery_fee > 0 ? money($order->delivery_fee) : 'Free' }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">GST</dt><dd>{{ money($order->tax) }}</dd></div>
                    <div class="flex justify-between border-t border-cream-200 pt-2 text-base font-bold text-char-900"><dt>Total</dt><dd>{{ money($order->total) }}</dd></div>
                </dl>
            </div>

            @if ($order->notes)
                <div class="a-card p-5">
                    <h2 class="font-semibold text-char-900">Customer notes</h2>
                    <p class="mt-2 whitespace-pre-line text-slate-700">{{ $order->notes }}</p>
                </div>
            @endif

            {{-- Internal notes --}}
            <div class="a-card p-5">
                <h2 class="font-semibold text-char-900">Internal notes</h2>
                <p class="text-xs text-slate-500">Only visible to staff.</p>
                <textarea wire:model="adminNotes" rows="3" class="a-input mt-3" placeholder="e.g. customer called to add extra sauce"></textarea>
                @error('adminNotes') <p class="a-error">{{ $message }}</p> @enderror
                <div class="mt-3 flex justify-end"><button type="button" wire:click="saveNotes" class="a-btn-secondary a-btn-sm">Save notes</button></div>
            </div>
        </div>

        <div class="space-y-6">
            {{-- Customer --}}
            <div class="a-card p-5">
                <h2 class="font-semibold text-char-900">Customer</h2>
                <p class="mt-3 font-medium">{{ $order->customer_name }}</p>
                <p class="mt-1"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}" class="inline-flex items-center gap-1.5 text-tomato-600 hover:underline"><x-icon name="phone" class="size-3.5" />{{ $order->customer_phone }}</a></p>
                @if ($order->customer_email)
                    <p class="mt-1"><a href="mailto:{{ $order->customer_email }}" class="inline-flex items-center gap-1.5 text-slate-600 hover:underline"><x-icon name="mail" class="size-3.5" />{{ $order->customer_email }}</a></p>
                @endif
                <p class="mt-3">
                    @if ($order->user)
                        <span class="a-pill bg-sky-50 text-sky-700 ring-sky-200">Registered customer</span>
                    @else
                        <span class="a-pill bg-cream-100 text-slate-600 ring-cream-200">Guest checkout</span>
                    @endif
                </p>
                <a href="{{ route('admin.customers', ['search' => $order->customer_phone]) }}" wire:navigate class="mt-3 inline-block text-xs font-semibold text-tomato-600 hover:underline">Order history &rarr;</a>
            </div>

            {{-- Fulfillment --}}
            <div class="a-card p-5">
                <h2 class="font-semibold text-char-900">{{ $order->fulfillmentLabel() }}</h2>
                <p class="mt-3 flex items-center gap-2 text-sm">
                    <x-icon name="clock" class="size-4 text-slate-400" />
                    @if ($order->scheduled_for)
                        <span><b>Scheduled:</b> {{ $order->scheduled_for->format('D, M j \a\t g:i A') }}</span>
                    @else
                        <span>As soon as possible</span>
                    @endif
                </p>
                @if ($order->isDelivery())
                    <p class="mt-2 flex gap-2 text-sm"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-slate-400" /> {{ $order->fullDeliveryAddress() }}</p>
                    @if ($order->delivery_instructions)
                        <p class="mt-2 rounded-lg bg-cream-50 px-3 py-2 text-xs text-slate-700">{{ $order->delivery_instructions }}</p>
                    @endif
                    <a target="_blank" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($order->fullDeliveryAddress().', '.settings('store_city')) }}" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-tomato-600 hover:underline">Open in Maps <x-icon name="external" class="size-3" /></a>
                @endif
            </div>

            {{-- Payment --}}
            <div class="a-card p-5">
                <h2 class="font-semibold text-char-900">Payment</h2>
                <div class="mt-3 flex items-center justify-between">
                    <div>
                        <p class="font-medium">{{ $order->paymentLabel() }}</p>
                        <p class="text-xs text-slate-500">Paid at {{ $order->isDelivery() ? 'the door' : 'pickup' }}</p>
                    </div>
                    <button type="button" wire:click="togglePaid" @class(['a-pill cursor-pointer', 'bg-emerald-50 text-emerald-700 ring-emerald-200' => $order->payment_status === 'paid', 'bg-amber-50 text-amber-800 ring-amber-200' => $order->payment_status !== 'paid'])>
                        {{ ucfirst($order->payment_status) }} · change
                    </button>
                </div>
            </div>

            {{-- History --}}
            <div class="a-card p-5">
                <h2 class="font-semibold text-char-900">History</h2>
                <ol class="mt-4 space-y-4 border-l-2 border-cream-200 pl-5">
                    @foreach ($order->statusHistory as $entry)
                        <li class="relative">
                            <span class="absolute -left-[27px] top-1 size-3 rounded-full bg-white ring-4 {{ $loop->first ? 'ring-tomato-600' : 'ring-cream-300' }}"></span>
                            <p class="text-sm font-semibold text-char-900">{{ $entry->status->label() }}</p>
                            <p class="text-xs text-slate-500">{{ $entry->created_at->format('M j, g:i A') }} · {{ $entry->user?->name ?? 'Customer' }}</p>
                            @if ($entry->note)<p class="mt-1 text-xs text-slate-600">{{ $entry->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</div>
