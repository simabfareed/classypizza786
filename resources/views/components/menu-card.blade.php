@props(['item', 'highlight' => false])
@php
    $min = $item->min_price;
    $max = $item->max_price;
@endphp
{{-- Round-plate product card. Hover (or $highlight) shows the red brush-stroke treatment. --}}
<article {{ $attributes->merge(['class' => 'group relative isolate flex h-full flex-col items-center px-2 py-4 text-center sm:px-5 sm:py-6']) }}>
    <div @class([
        'brush-card absolute inset-0 -z-10 bg-tomato-600 transition duration-300',
        'opacity-100' => $highlight,
        'opacity-0 group-hover:opacity-100 group-focus-within:opacity-100' => ! $highlight,
    ])></div>

    <button type="button" @click="$dispatch('open-item', { id: {{ $item->id }} })" class="relative block focus:outline-none" aria-label="View {{ $item->name }}">
        <span class="block size-28 overflow-hidden rounded-full bg-cream-200 shadow-[0_18px_30px_-12px_rgb(60_20_0/0.5)] ring-4 ring-white transition duration-500 group-hover:rotate-12 group-hover:scale-105 sm:size-40">
            @if ($item->image_url)
                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="size-full object-cover" loading="lazy">
            @else
                <span class="grid size-full place-items-center text-tomato-600"><x-icon name="pizza" class="size-14" stroke="1.5" /></span>
            @endif
        </span>
        @if ($item->badge)
            <span class="chip absolute -left-2 top-2 -rotate-6 bg-saffron-400 text-char-900 shadow">{{ $item->badge }}</span>
        @endif
    </button>

    <h3 @class([
        'mt-4 min-h-[2.5em] font-display text-sm uppercase tracking-wide transition sm:mt-5 sm:text-lg',
        'text-white' => $highlight,
        'text-char-900 group-hover:text-white group-focus-within:text-white' => ! $highlight,
    ])>{{ $item->name }}</h3>

    <p @class([
        'mt-1 line-clamp-2 min-h-[3.25em] max-w-[16rem] text-xs leading-relaxed transition',
        'text-white/80' => $highlight,
        'text-char-700/70 group-hover:text-white/80 group-focus-within:text-white/80' => ! $highlight,
    ])>{{ $item->description ?: $item->category?->label }}</p>

    <p @class([
        'mt-auto pt-2 text-sm font-semibold transition sm:pt-3 sm:text-base',
        'text-saffron-300' => $highlight,
        'text-tomato-600 group-hover:text-saffron-300 group-focus-within:text-saffron-300' => ! $highlight,
    ])>
        {{ money($min) }}@if ($max > $min)<span class="mx-1 opacity-60">–</span>{{ money($max) }}@endif
    </p>

    @if ($item->is_available)
        <button type="button" @click="$dispatch('add-item', { id: {{ $item->id }} })"
                @class([
                    'btn btn-sm mt-3 px-2 text-[10px] transition sm:mt-4 sm:px-4 sm:text-xs',
                    'bg-basil-500 text-white hover:bg-basil-600' => $highlight,
                    'bg-saffron-400 text-char-900 hover:bg-saffron-300 group-hover:bg-basil-500 group-hover:text-white group-focus-within:bg-basil-500 group-focus-within:text-white' => ! $highlight,
                ])>
            <x-icon name="cart" class="size-3.5" /> Add to cart
        </button>
    @else
        <span class="chip mt-4 bg-char-900/10 text-char-700">Sold out</span>
    @endif
</article>
