@php
    $currentIndex = collect($flow)->search(fn ($s) => $s === $order->status);
    $cancelled = $order->status === \App\Enums\OrderStatus::Cancelled;
    $icons = ['pending' => 'receipt', 'confirmed' => 'check-circle', 'preparing' => 'chef', 'ready' => 'store', 'out_for_delivery' => 'truck', 'completed' => 'heart'];
@endphp
<div @unless ($order->status->isFinal()) wire:poll.20s @endunless>
    <x-page-hero :eyebrow="$placed ? 'Thank you, '.\Illuminate\Support\Str::of($order->customer_name)->before(' ').'!' : 'Order status'" :title="'Order '.$order->order_number">
        <p class="mx-auto mt-3 max-w-xl text-white/80">
            @if ($placed)
                Your order has been received. Bookmark this page to follow its progress.
            @else
                Placed {{ $order->created_at->format('D, M j \a\t g:i A') }}
            @endif
        </p>
    </x-page-hero>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 pb-24 pt-6 sm:px-6 lg:grid-cols-[1fr_22rem] lg:px-8">
        <div class="space-y-6">
            {{-- Progress --}}
            <section class="card p-6 sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-2xl uppercase tracking-wide">{{ $order->fulfillmentLabel() }} order</h2>
                    <span class="chip ring-1 {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                </div>

                @if ($cancelled)
                    <div class="mt-6 flex items-start gap-3 rounded-2xl bg-tomato-50 p-4 text-sm text-tomato-800">
                        <x-icon name="x-circle" class="size-5 shrink-0" />
                        <p>This order was cancelled. If you have questions, please call us at <a href="{{ $store->telLink() }}" class="font-semibold underline">{{ $store->get('phone_primary') }}</a>.</p>
                    </div>
                @else
                    <ol class="mt-8 grid grid-cols-5 gap-1">
                        @foreach ($flow as $i => $step)
                            @php($done = $currentIndex !== false && $i <= $currentIndex)
                            <li class="relative flex flex-col items-center text-center">
                                @if (! $loop->last)
                                    <span @class(['absolute left-1/2 top-6 h-1 w-full rounded-full', 'bg-tomato-600' => $currentIndex !== false && $i < $currentIndex, 'bg-cream-200' => ! ($currentIndex !== false && $i < $currentIndex)])></span>
                                @endif
                                <span @class([
                                    'relative grid size-12 place-items-center rounded-full ring-4 ring-white transition',
                                    'bg-tomato-600 text-white' => $done,
                                    'bg-cream-200 text-char-700/50' => ! $done,
                                    'animate-pulse' => $i === $currentIndex && ! $order->status->isFinal(),
                                ])>
                                    <x-icon :name="$icons[$step->value] ?? 'check'" class="size-5" />
                                </span>
                                <span @class(['mt-2 text-[11px] font-semibold leading-tight sm:text-xs', 'text-char-900' => $done, 'text-char-700/50' => ! $done])>{{ $step->label() }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <p class="mt-8 rounded-2xl bg-cream-100 p-4 text-sm text-char-700">
                        @switch($order->status)
                            @case(\App\Enums\OrderStatus::Pending) We've received your order and will confirm it shortly. @break
                            @case(\App\Enums\OrderStatus::Confirmed) Your order is confirmed and in the queue. @break
                            @case(\App\Enums\OrderStatus::Preparing) Our kitchen is preparing your food right now. @break
                            @case(\App\Enums\OrderStatus::Ready) Your order is ready! Come pick it up at {{ $store->fullAddress() }}. @break
                            @case(\App\Enums\OrderStatus::OutForDelivery) Your order is on its way to you. @break
                            @case(\App\Enums\OrderStatus::Completed) Order complete — enjoy your meal! @break
                        @endswitch
                        @unless ($order->status->isFinal())
                            <span class="mt-1 block text-xs text-char-700/60">This page updates automatically.</span>
                        @endunless
                    </p>
                @endif
            </section>

            {{-- Items --}}
            <section class="card p-6 sm:p-8">
                <h2 class="font-display text-2xl uppercase tracking-wide">Items</h2>
                <ul class="mt-4 divide-y divide-cream-200">
                    @foreach ($order->items as $item)
                        <li class="flex gap-3 py-4">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-tomato-50 text-xs font-bold text-tomato-700">{{ $item->quantity }}×</span>
                            <div class="flex-1 text-sm">
                                <p class="font-semibold">{{ $item->name }} @if ($item->variant_name)<span class="font-normal text-char-700/70">· {{ $item->variant_name }}</span>@endif</p>
                                @foreach ($item->modifierSummary() as $group => $names)
                                    <p class="text-xs text-char-700/70">{{ $group }}: {{ $names }}</p>
                                @endforeach
                                @if ($item->special_instructions)
                                    <p class="text-xs italic text-char-700/70">“{{ $item->special_instructions }}”</p>
                                @endif
                            </div>
                            <span class="text-sm font-semibold">{{ money($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-2 space-y-1.5 border-t border-cream-200 pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-char-700">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
                    @if ((float) $order->discount > 0)
                        <div class="flex justify-between text-basil-600"><dt>Discount ({{ $order->coupon_code }})</dt><dd>-{{ money($order->discount) }}</dd></div>
                    @endif
                    @if ($order->isDelivery())
                        <div class="flex justify-between"><dt class="text-char-700">Delivery fee</dt><dd>{{ (float) $order->delivery_fee > 0 ? money($order->delivery_fee) : 'Free' }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-char-700">GST</dt><dd>{{ money($order->tax) }}</dd></div>
                    <div class="flex justify-between pt-2 text-base font-bold"><dt>Total</dt><dd class="text-tomato-600">{{ money($order->total) }}</dd></div>
                </dl>
            </section>
        </div>

        <aside class="space-y-6">
            <div class="card p-6 text-sm">
                <h3 class="font-display text-xl uppercase tracking-wide">Details</h3>
                <dl class="mt-4 space-y-3">
                    <div><dt class="text-xs uppercase tracking-wider text-char-700/60">When</dt><dd class="font-medium">{{ $order->scheduled_for ? $order->scheduled_for->format('D, M j · g:i A') : 'As soon as possible' }}</dd></div>
                    @if ($order->isDelivery())
                        <div><dt class="text-xs uppercase tracking-wider text-char-700/60">Deliver to</dt><dd class="font-medium">{{ $order->fullDeliveryAddress() }}</dd>
                            @if ($order->delivery_instructions)<dd class="text-xs text-char-700/70">{{ $order->delivery_instructions }}</dd>@endif
                        </div>
                    @else
                        <div><dt class="text-xs uppercase tracking-wider text-char-700/60">Pick up at</dt><dd class="font-medium"><a href="{{ $store->mapsUrl() }}" target="_blank" rel="noopener" class="hover:text-tomato-600">{{ $store->fullAddress() }}</a></dd></div>
                    @endif
                    <div><dt class="text-xs uppercase tracking-wider text-char-700/60">Name</dt><dd class="font-medium">{{ $order->customer_name }} · {{ $order->customer_phone }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wider text-char-700/60">Payment</dt><dd class="font-medium">{{ $order->paymentLabel() }} · {{ $order->payment_status === 'paid' ? 'Paid' : 'Pay on '.($order->isDelivery() ? 'delivery' : 'pickup') }}</dd></div>
                    @if ($order->notes)
                        <div><dt class="text-xs uppercase tracking-wider text-char-700/60">Notes</dt><dd>{{ $order->notes }}</dd></div>
                    @endif
                </dl>
            </div>
            <div class="card bg-char-900 p-6 text-sm text-white">
                <h3 class="font-display text-xl uppercase tracking-wide">Need help?</h3>
                <p class="mt-2 text-white/70">Call us and mention order <strong class="text-white">{{ $order->order_number }}</strong>.</p>
                <a href="{{ $store->telLink() }}" class="btn-saffron btn-sm mt-4 w-full"><x-icon name="phone" class="size-4" /> {{ $store->get('phone_primary') }}</a>
            </div>
            <a href="{{ route('menu') }}" wire:navigate class="btn-ghost w-full">Order something else</a>
        </aside>
    </div>
</div>
