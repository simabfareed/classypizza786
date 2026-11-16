@props(['title', 'subtitle' => null])
<div>
    <x-page-hero eyebrow="Classy Pizza account" :title="$title" />
    <div class="mx-auto max-w-md px-4 pb-24 pt-6">
        <div class="card p-6 sm:p-8">
            @if ($subtitle)
                <p class="mb-6 text-center text-sm text-char-700/70">{{ $subtitle }}</p>
            @endif
            @if (session('status'))
                <p class="mb-5 rounded-xl bg-basil-500/10 px-4 py-3 text-sm font-medium text-basil-700">{{ session('status') }}</p>
            @endif
            {{ $slot }}
        </div>
        @isset($footer)
            <div class="mt-6 text-center text-sm text-char-700">{{ $footer }}</div>
        @endisset
    </div>
</div>
