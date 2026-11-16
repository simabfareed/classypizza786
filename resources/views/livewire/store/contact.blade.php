<div>
    <x-page-hero eyebrow="Come say hi" title="Contact &amp; Hours" />

    <div class="mx-auto grid max-w-7xl gap-8 px-4 pb-24 pt-6 sm:px-6 lg:grid-cols-3 lg:px-8">
        <div class="space-y-6 lg:col-span-1">
            <div class="card p-6 sm:p-8">
                <h2 class="font-display text-2xl uppercase tracking-wide">Visit us</h2>
                <ul class="mt-5 space-y-4 text-sm">
                    <li class="flex gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-tomato-50 text-tomato-600"><x-icon name="map-pin" class="size-5" /></span>
                        <span><span class="block font-semibold">{{ $store->get('store_name') }}</span>{{ $store->fullAddress() }}<br>
                            <a href="{{ $store->mapsUrl() }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-tomato-600 hover:underline">Get directions <x-icon name="external" class="size-3" /></a></span></li>
                    @foreach (['phone_primary', 'phone_secondary'] as $key)
                        @if (filled($store->get($key)))
                            <li class="flex items-center gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-tomato-50 text-tomato-600"><x-icon name="phone" class="size-5" /></span>
                                <a href="{{ $store->telLink($key) }}" class="font-semibold hover:text-tomato-600">{{ $store->get($key) }}</a></li>
                        @endif
                    @endforeach
                    @if (filled($store->get('email')))
                        <li class="flex items-center gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-tomato-50 text-tomato-600"><x-icon name="mail" class="size-5" /></span>
                            <a href="mailto:{{ $store->get('email') }}" class="font-semibold hover:text-tomato-600">{{ $store->get('email') }}</a></li>
                    @endif
                </ul>
                @if ($socials = $store->socialLinks())
                    <div class="mt-6 flex gap-2 border-t border-cream-200 pt-6">
                        @foreach ($socials as $label => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-full bg-cream-100 text-char-800 transition hover:bg-tomato-600 hover:text-white" aria-label="{{ $label }}">
                                <x-icon name="{{ strtolower($label) }}" class="size-[18px]" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card p-6 sm:p-8">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-2xl uppercase tracking-wide">Hours</h2>
                    <span @class(['chip', 'bg-basil-500/15 text-basil-700' => $hours->isOpen(), 'bg-tomato-50 text-tomato-700' => ! $hours->isOpen()])>{{ $hours->isOpen() ? 'Open now' : 'Closed' }}</span>
                </div>
                <ul class="mt-5 space-y-2 text-sm">
                    @foreach ($hours->schedule() as $day => $h)
                        <li @class(['flex justify-between rounded-xl px-3 py-2', 'bg-saffron-50 font-semibold' => $day === strtolower(now()->englishDayOfWeek)])>
                            <span class="capitalize">{{ $day }}</span>
                            <span>{{ $h['closed'] ? 'Closed' : \Carbon\Carbon::createFromFormat('H:i', $h['open'])->format('g:i A').' – '.\Carbon\Carbon::createFromFormat('H:i', $h['close'])->format('g:i A') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="card min-h-[28rem] overflow-hidden lg:col-span-2">
            <iframe src="{{ $mapEmbed }}" class="size-full min-h-[28rem] border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map to {{ $store->get('store_name') }}"></iframe>
        </div>
    </div>
</div>
