<div>
    <x-page-hero eyebrow="Where's my pizza?" title="Track Your Order" />

    <div class="mx-auto max-w-xl px-4 pb-24 pt-6 sm:px-6">
        <form wire:submit="track" class="card space-y-5 p-6 sm:p-8">
            @if (session('track_error'))
                <p class="rounded-xl bg-tomato-50 px-4 py-3 text-sm text-tomato-700">{{ session('track_error') }}</p>
            @endif
            <p class="text-sm text-char-700/70">Enter your <strong>order number</strong> or the <strong>phone number</strong> you ordered with — either one works.</p>
            <div>
                <label for="orderNumber" class="field-label">Order number</label>
                <input id="orderNumber" type="text" wire:model="orderNumber" placeholder="e.g. CP-1001" class="field uppercase">
                @error('orderNumber') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-center gap-3 text-xs font-semibold uppercase tracking-wider text-char-700/50">
                <span class="h-px flex-1 bg-cream-200"></span> or <span class="h-px flex-1 bg-cream-200"></span>
            </div>
            <div>
                <label for="phone" class="field-label">Phone number</label>
                <input id="phone" type="tel" wire:model="phone" placeholder="e.g. (403) 555-0123" class="field">
                @error('phone') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn-tomato w-full" wire:loading.attr="disabled">
                <x-icon name="search" class="size-4" /> Find my order
            </button>
        </form>

        @if ($results->isNotEmpty())
            <div class="mt-8">
                <h2 class="font-display text-xl uppercase tracking-wide">Orders for this phone</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($results as $order)
                        <li>
                            <a href="{{ $order->trackingUrl() }}" wire:navigate class="flex items-center justify-between gap-3 rounded-2xl bg-white p-4 text-sm shadow-card hover:ring-2 hover:ring-tomato-200">
                                <span>
                                    <span class="font-semibold">{{ $order->order_number }}</span> · {{ $order->created_at->format('M j, g:i A') }}
                                    <span class="block text-xs text-char-700/60">{{ $order->fulfillmentLabel() }} · {{ money($order->total) }}</span>
                                </span>
                                <span class="chip shrink-0 ring-1 {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($recent->isNotEmpty())
            <div class="mt-8">
                <h2 class="font-display text-xl uppercase tracking-wide">Your recent orders</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($recent as $order)
                        <li>
                            <a href="{{ $order->trackingUrl() }}" wire:navigate class="flex items-center justify-between rounded-2xl bg-white p-4 text-sm shadow-card hover:ring-2 hover:ring-tomato-200">
                                <span><span class="font-semibold">{{ $order->order_number }}</span> · {{ $order->created_at->format('M j, g:i A') }}</span>
                                <span class="chip ring-1 {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
