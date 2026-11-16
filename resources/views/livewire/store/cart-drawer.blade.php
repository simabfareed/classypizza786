<div x-data="{ open: false }"
     @open-cart.window="open = true"
     @keydown.escape.window="open = false"
     x-init="$watch('open', value => document.documentElement.classList.toggle('overflow-hidden', value))">
    {{-- Backdrop --}}
    <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-50 bg-char-950/60 backdrop-blur-sm"></div>

    <aside x-show="open" x-cloak
           x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full"
           x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="translate-x-full"
           class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col bg-cream-50 shadow-2xl"
           role="dialog" aria-modal="true" aria-label="Your cart">
        <div class="flex items-center justify-between bg-tomato-600 px-6 py-5 text-white">
            <h2 class="font-display text-2xl uppercase tracking-wide">Your Order</h2>
            <button type="button" @click="open = false" class="grid size-9 place-items-center rounded-full hover:bg-white/10" aria-label="Close cart">
                <x-icon name="x" />
            </button>
        </div>

        @if (count($fulfillments) > 1)
            <div class="grid grid-cols-2 gap-2 border-b border-cream-200 bg-white p-3">
                @foreach (['delivery' => ['truck', 'Delivery'], 'pickup' => ['store', 'Pickup']] as $type => [$icon, $label])
                    <button type="button" wire:click="setFulfillment('{{ $type }}')"
                            @class([
                                'flex items-center justify-center gap-2 rounded-xl py-2.5 text-sm font-semibold transition',
                                'bg-char-900 text-white' => $fulfillment === $type,
                                'bg-cream-100 text-char-700 hover:bg-cream-200' => $fulfillment !== $type,
                            ])>
                        <x-icon :name="$icon" class="size-4" /> {{ $label }}
                    </button>
                @endforeach
            </div>
        @endif

        <div class="flex-1 overflow-y-auto px-5 py-4" wire:loading.class="opacity-60">
            @forelse ($lines as $line)
                <div wire:key="line-{{ $line['key'] }}" class="flex gap-4 border-b border-cream-200 py-4 last:border-0">
                    <div class="size-16 shrink-0 overflow-hidden rounded-full bg-cream-200 ring-4 ring-white">
                        @if ($line['image'])
                            <img src="{{ $line['image'] }}" alt="" class="size-full object-cover" loading="lazy">
                        @else
                            <div class="grid size-full place-items-center text-tomato-600"><x-icon name="pizza" /></div>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-semibold leading-tight text-char-900">{{ $line['name'] }}</p>
                            <p class="shrink-0 font-semibold text-tomato-600">{{ money($line['line_total']) }}</p>
                        </div>
                        @if ($line['variant_name'])
                            <p class="text-xs font-medium text-char-700">{{ $line['variant_name'] }}</p>
                        @endif
                        @if ($line['modifiers'])
                            <p class="mt-0.5 text-xs text-char-700/70">{{ collect($line['modifiers'])->pluck('name')->implode(', ') }}</p>
                        @endif
                        @if ($line['special_instructions'])
                            <p class="mt-0.5 text-xs italic text-char-700/70">“{{ $line['special_instructions'] }}”</p>
                        @endif
                        <div class="mt-2 flex items-center justify-between">
                            <div class="inline-flex items-center rounded-full bg-white ring-1 ring-cream-300">
                                <button type="button" wire:click="decrement('{{ $line['key'] }}')" class="grid size-8 place-items-center rounded-full hover:text-tomato-600" aria-label="Decrease quantity">
                                    <x-icon name="minus" class="size-3.5" />
                                </button>
                                <span class="w-6 text-center text-sm font-semibold">{{ $line['quantity'] }}</span>
                                <button type="button" wire:click="increment('{{ $line['key'] }}')" class="grid size-8 place-items-center rounded-full hover:text-tomato-600" aria-label="Increase quantity">
                                    <x-icon name="plus" class="size-3.5" />
                                </button>
                            </div>
                            <button type="button" wire:click="remove('{{ $line['key'] }}')" class="text-xs font-medium text-char-700/60 hover:text-tomato-600">Remove</button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="flex h-full flex-col items-center justify-center py-16 text-center">
                    <div class="grid size-20 place-items-center rounded-full bg-cream-200 text-tomato-600">
                        <x-icon name="pizza" class="size-9" />
                    </div>
                    <p class="mt-5 font-display text-2xl uppercase text-char-900">Your cart is empty</p>
                    <p class="mt-1 text-sm text-char-700/70">Hungry? Let's fix that.</p>
                    <a href="{{ route('menu') }}" wire:navigate @click="open = false" class="btn-tomato mt-6">Browse the menu</a>
                </div>
            @endforelse
        </div>

        @if ($lines->isNotEmpty())
            <div class="space-y-3 border-t border-cream-200 bg-white px-6 py-5">
                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-char-700">Subtotal</dt><dd class="font-semibold">{{ money($totals['subtotal']) }}</dd></div>
                    @if ($totals['discount'] > 0)
                        <div class="flex justify-between text-basil-600"><dt>Discount ({{ $totals['coupon']->code }})</dt><dd>-{{ money($totals['discount']) }}</dd></div>
                    @endif
                    @if ($fulfillment === 'delivery')
                        <div class="flex justify-between"><dt class="text-char-700">Delivery</dt><dd>{{ $totals['delivery_fee'] > 0 ? money($totals['delivery_fee']) : 'Free' }}</dd></div>
                    @endif
                    @if ($totals['tax'] > 0)
                        <div class="flex justify-between"><dt class="text-char-700">GST</dt><dd>{{ money($totals['tax']) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-dashed border-cream-300 pt-2 text-base"><dt class="font-semibold">Total</dt><dd class="font-bold text-tomato-600">{{ money($totals['total']) }}</dd></div>
                </dl>
                @unless ($totals['meets_minimum'])
                    <p class="rounded-xl bg-saffron-50 px-3 py-2 text-xs text-saffron-700">
                        Minimum order is {{ money($totals['min_order']) }} — add {{ money($totals['min_order'] - $totals['subtotal']) }} more to check out.
                    </p>
                @endunless
                <a href="{{ route('checkout') }}" wire:navigate @click="open = false" class="btn-tomato w-full">
                    Checkout <x-icon name="arrow-right" class="size-4" />
                </a>
                <button type="button" @click="open = false" class="w-full text-center text-xs font-semibold uppercase tracking-wide text-char-700/70 hover:text-char-900">Continue shopping</button>
            </div>
        @endif
    </aside>
</div>
