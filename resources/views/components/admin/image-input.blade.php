@props(['upload' => null, 'current' => null, 'model' => 'upload', 'label' => 'Image', 'rounded' => 'rounded-xl'])
{{-- $upload: TemporaryUploadedFile|null, $current: existing image URL --}}
<div>
    <span class="a-label">{{ $label }}</span>
    <div class="flex items-center gap-4">
        <div class="relative size-20 shrink-0 overflow-hidden {{ $rounded }} bg-cream-100 ring-1 ring-cream-200">
            @if ($upload && method_exists($upload, 'isPreviewable') && $upload->isPreviewable())
                <img src="{{ $upload->temporaryUrl() }}" class="size-full object-cover" alt="">
            @elseif ($current)
                <img src="{{ $current }}" class="size-full object-cover" alt="">
            @else
                <div class="flex size-full items-center justify-center text-slate-400"><x-icon name="image" /></div>
            @endif
            <div wire:loading wire:target="{{ $model }}" class="absolute inset-0 flex items-center justify-center bg-white/80 text-[10px] font-semibold text-slate-500">Uploading…</div>
        </div>
        <div class="space-y-1.5">
            <label class="a-btn-secondary a-btn-sm cursor-pointer">
                <x-icon name="upload" class="size-3.5" /> Choose file
                <input type="file" class="sr-only" wire:model="{{ $model }}" accept="image/png,image/jpeg,image/webp">
            </label>
            <p class="text-[11px] text-slate-500">JPG, PNG or WEBP · max 4 MB</p>
            {{ $slot }}
        </div>
    </div>
    @error($model) <p class="a-error">{{ $message }}</p> @enderror
</div>
