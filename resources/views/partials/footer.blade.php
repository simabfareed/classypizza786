@php
    $store = settings();
    $hours = app(\App\Services\StoreHours::class);
@endphp
<footer class="torn-top relative mt-0 bg-char-900 pt-20 text-cream-200">
    <div class="mx-auto grid max-w-7xl grid-cols-2 gap-x-4 gap-y-8 px-4 pb-14 sm:px-6 md:grid-cols-2 md:gap-12 lg:grid-cols-4 lg:px-8">
        <div class="min-w-0 space-y-5">
            <x-logo />
            <p class="max-w-xs text-sm leading-relaxed text-cream-200/70">
                We combine our passion for food with fresh, high-quality ingredients — hand-stretched pizza, crispy wings,
                donair and comfort classics, made to order in Calgary.
            </p>
            @if ($socials = $store->socialLinks())
                <div class="flex gap-2">
                    @foreach ($socials as $label => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ $label }}"
                           class="grid size-10 place-items-center rounded-full bg-white/5 text-cream-100 transition hover:bg-saffron-400 hover:text-char-900">
                            <x-icon name="{{ strtolower($label) }}" class="size-[18px]" />
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="min-w-0">
            <h3 class="font-display text-xl uppercase tracking-wide text-white">Contact</h3>
            <ul class="mt-5 min-w-0 space-y-4 text-sm">
                <li class="flex gap-3">
                    <x-icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-saffron-400" />
                    <a href="{{ $store->mapsUrl() }}" target="_blank" rel="noopener" class="hover:text-white">{{ $store->fullAddress() }}</a>
                </li>
                @foreach (['phone_primary', 'phone_secondary'] as $phoneKey)
                    @if (filled($store->get($phoneKey)))
                        <li class="flex gap-3">
                            <x-icon name="phone" class="mt-0.5 size-4 shrink-0 text-saffron-400" />
                            <a href="{{ $store->telLink($phoneKey) }}" class="hover:text-white">{{ $store->get($phoneKey) }}</a>
                        </li>
                    @endif
                @endforeach
                @if (filled($store->get('email')))
                    <li class="flex min-w-0 gap-3">
                        <x-icon name="mail" class="mt-0.5 size-4 shrink-0 text-saffron-400" />
                        <a href="mailto:{{ $store->get('email') }}" class="break-all hover:text-white sm:break-normal">{{ $store->get('email') }}</a>
                    </li>
                @endif
            </ul>
        </div>

        <div class="min-w-0">
            <h3 class="font-display text-xl uppercase tracking-wide text-white">Opening Hours</h3>
            <ul class="mt-5 space-y-2.5 text-sm">
                @foreach ($hours->summary() as $days => $time)
                    <li class="flex justify-start gap-2 border-b border-white/5 pb-2.5">
                        <span class="text-cream-200/70">{{ $days }}</span>
                        <span class="font-medium text-white">{{ $time }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 inline-flex items-center gap-2 text-xs">
                <span @class(['size-2 rounded-full', 'bg-basil-500' => $hours->isOpen(), 'bg-tomato-500' => ! $hours->isOpen()])></span>
                {{ $hours->isOpen() ? 'Open now' : 'Closed now' }}
            </p>
        </div>

        <div class="min-w-0">
            <h3 class="font-display text-xl uppercase tracking-wide text-white">Order Online</h3>
            <p class="mt-5 text-sm text-cream-200/70">Pickup or delivery — straight from our kitchen to you.</p>
            <ul class="mt-4 space-y-2 text-sm">
                <li><a href="{{ route('menu') }}" wire:navigate class="inline-flex items-center gap-2 hover:text-saffron-300"><x-icon name="chevron-right" class="size-3.5" />Full menu</a></li>
                <li><a href="{{ route('orders.track') }}" wire:navigate class="inline-flex items-center gap-2 hover:text-saffron-300"><x-icon name="chevron-right" class="size-3.5" />Track your order</a></li>
                <li><a href="{{ auth()->check() ? route('account') : route('login') }}" wire:navigate class="inline-flex items-center gap-2 hover:text-saffron-300"><x-icon name="chevron-right" class="size-3.5" />My account</a></li>
                <li><a href="{{ route('contact') }}" wire:navigate class="inline-flex items-center gap-2 hover:text-saffron-300"><x-icon name="chevron-right" class="size-3.5" />Contact & directions</a></li>
            </ul>
        </div>
    </div>

    <div class="border-t border-white/5">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-6 text-xs text-cream-200/50 sm:flex-row sm:px-6 lg:px-8">
            <p>&copy; {{ now()->year }} {{ $store->get('store_name') }}. All rights reserved.</p>
            <p>Prices in CAD{{ $store->float('gst_rate') > 0 ? ' · '.rtrim(rtrim(number_format($store->float('gst_rate'), 2), '0'), '.').'% GST applied at checkout' : '' }}</p>
        </div>
    </div>
</footer>
