@props(['icon' => 'info', 'title' => 'Nothing here yet', 'text' => null])
<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <div class="flex size-12 items-center justify-center rounded-2xl bg-cream-100 text-slate-400"><x-icon :name="$icon" /></div>
    <p class="mt-3 font-semibold text-char-900">{{ $title }}</p>
    @if ($text)<p class="mt-1 max-w-sm text-xs text-slate-500">{{ $text }}</p>@endif
    {{ $slot }}
</div>
