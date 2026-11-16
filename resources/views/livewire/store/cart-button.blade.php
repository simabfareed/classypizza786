<button type="button" @click="$dispatch('open-cart')"
        class="relative grid size-10 place-items-center rounded-full text-white transition hover:bg-white/10"
        aria-label="Open cart ({{ $count }} items)">
    <x-icon name="cart" />
    @if ($count > 0)
        <span wire:key="count-{{ $count }}"
              class="absolute -right-0.5 -top-0.5 grid min-w-5 animate-[fade-up_.3s_ease-out] place-items-center rounded-full bg-saffron-400 px-1 text-[11px] font-bold leading-5 text-char-900 ring-2 ring-tomato-600">
            {{ $count }}
        </span>
    @endif
</button>
