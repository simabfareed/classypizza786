@props(['title', 'subtitle' => null, 'close' => 'closeModal', 'width' => 'max-w-2xl'])
{{-- Render inside @if($showModal) … @endif; $close is the Livewire method that closes it. --}}
<div class="fixed inset-0 z-[60] overflow-y-auto" x-data x-on:keydown.escape.window="$wire.{{ $close }}()" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-char-950/50 backdrop-blur-[2px]" wire:click="{{ $close }}"></div>
    <div class="relative flex min-h-full items-start justify-center p-4 sm:items-center sm:p-6">
        <div class="relative w-full {{ $width }} animate-fade-up rounded-2xl bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-cream-200 px-6 py-4">
                <div>
                    <h3 class="text-base font-semibold text-char-900">{{ $title }}</h3>
                    @if ($subtitle)<p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>@endif
                </div>
                <button type="button" class="a-icon-btn -mr-2" wire:click="{{ $close }}"><x-icon name="x" class="size-4" /></button>
            </div>
            <div class="max-h-[calc(100vh-12rem)] overflow-y-auto px-6 py-5">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="flex items-center justify-end gap-2 rounded-b-2xl border-t border-cream-200 bg-cream-50 px-6 py-3.5">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
