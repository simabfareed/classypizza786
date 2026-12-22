<?php

namespace App\Livewire\Store;

use App\Models\Category;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Pizza Menu & Prices in Calgary')]
class Menu extends Component
{
    #[Url(as: 'category', except: '')]
    public string $category = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function selectCategory(string $slug): void
    {
        $this->category = $this->category === $slug ? '' : $slug;
    }

    public function clearFilters(): void
    {
        $this->reset('category', 'search');
    }

    #[Computed]
    public function categories()
    {
        return Category::active()->ordered()->get(['id', 'name', 'slug', 'label', 'description', 'image']);
    }

    /** Categories with their (filtered) items, ready for display. */
    #[Computed]
    public function sections()
    {
        $term = trim($this->search);

        return Category::active()->ordered()
            ->when($this->category, fn ($q) => $q->where('slug', $this->category))
            ->with(['menuItems' => function ($q) use ($term) {
                $q->with(['variants', 'category'])
                    ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")));
            }])
            ->get()
            ->filter(fn ($category) => $category->menuItems->isNotEmpty());
    }

    public function render()
    {
        return view('livewire.store.menu');
    }
}
