<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Resolves the `image` column to a public URL. The column stores either a path
 * on the "public" disk (e.g. "menu/pepperoni.jpg") or an absolute URL.
 */
trait HasImage
{
    public function getImageUrlAttribute(): ?string
    {
        $path = $this->{$this->imageColumn()};

        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        if (Str::startsWith($path, '/')) {
            return asset(ltrim($path, '/'));
        }

        return Storage::disk('public')->url($path);
    }

    protected function imageColumn(): string
    {
        return 'image';
    }

    /** Delete the stored file when it lives on the public disk. */
    public function deleteImageFile(): void
    {
        $path = $this->{$this->imageColumn()};

        if (filled($path) && ! Str::startsWith($path, ['http://', 'https://', '/'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
