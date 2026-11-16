<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\Testimonial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait ManagesImages
{
    /** Store an uploaded image on the public disk and return its path. */
    protected function storeImage(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'public');
    }

    /**
     * Delete a stored image unless it is bundled (starts with "/" or http)
     * or still referenced by another record.
     */
    protected function deleteImageIfUnused(?string $path): void
    {
        if (blank($path) || Str::startsWith($path, ['/', 'http://', 'https://'])) {
            return;
        }

        $inUse = MenuItem::where('image', $path)->exists()
            || Category::where('image', $path)->exists()
            || Offer::where('image', $path)->exists()
            || Testimonial::where('avatar', $path)->exists();

        if (! $inUse) {
            Storage::disk('public')->delete($path);
        }
    }

    protected function imageRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
    }
}
