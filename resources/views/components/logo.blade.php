@props(['dark' => false, 'compact' => false])
{{-- Classy Pizza 786 wordmark --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <svg viewBox="0 0 64 64" class="{{ $compact ? 'size-9' : 'size-11' }} shrink-0 -rotate-6 drop-shadow-sm" aria-hidden="true">
        <path d="M32 4 6 56c14 6 38 6 52 0Z" fill="#fdb420"/>
        <path d="M6 56c14 6 38 6 52 0l-3.5-7c-12 4.5-33 4.5-45 0Z" fill="#d77606"/>
        <path d="M32 10 11 52c12 4.4 30 4.4 42 0Z" fill="#ffdd88"/>
        <circle cx="31" cy="27" r="4.5" fill="#b8361b"/><circle cx="23" cy="43" r="4.5" fill="#b8361b"/><circle cx="40" cy="44" r="4.5" fill="#b8361b"/>
        <path d="M34 36c2-1 4 0 4 2" stroke="#44702a" stroke-width="2.4" fill="none" stroke-linecap="round"/>
        <path d="M17 33c-1.6 3-1 6 1 8" stroke="#fff" stroke-opacity=".6" stroke-width="2" fill="none" stroke-linecap="round"/>
    </svg>
    <span class="flex flex-col leading-none">
        <span class="font-display text-[1.35rem] uppercase tracking-wide {{ $dark ? 'text-char-900' : 'text-white' }}">Classy Pizza</span>
        @unless ($compact)
            <span class="mt-0.5 flex items-center gap-1.5 font-script text-[0.95rem] {{ $dark ? 'text-tomato-600' : 'text-saffron-300' }}">
                <span class="h-px w-4 bg-current opacity-60"></span>786<span class="h-px w-4 bg-current opacity-60"></span>
            </span>
        @endunless
    </span>
</span>
