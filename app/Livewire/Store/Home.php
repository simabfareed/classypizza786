<?php

namespace App\Livewire\Store;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\MenuItemVariant;
use App\Models\Offer;
use App\Models\Testimonial;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Home extends Component
{
    #[Computed]
    public function categories()
    {
        return Category::active()->ordered()->withCount(['menuItems' => fn ($q) => $q->where('is_available', true)])->get();
    }

    #[Computed]
    public function bestSellers()
    {
        $featured = MenuItem::with(['variants', 'category'])->visible()->available()->where('is_featured', true)
            ->orderBy('sort_order')->limit(4)->get();

        // Fall back to the first menu items if fewer than 4 are featured.
        if ($featured->count() < 4) {
            $featured = $featured->concat(
                MenuItem::with(['variants', 'category'])->visible()->available()
                    ->whereNotIn('id', $featured->pluck('id'))
                    ->orderBy('sort_order')->limit(4 - $featured->count())->get()
            );
        }

        return $featured;
    }

    #[Computed]
    public function offers()
    {
        return Offer::live()->with('menuItem')->limit(6)->get();
    }

    #[Computed]
    public function testimonials()
    {
        return Testimonial::active()->limit(6)->get();
    }

    #[Computed]
    public function heroItem(): ?MenuItem
    {
        return MenuItem::where('slug', 'pepperoni')->first()
            ?? MenuItem::whereNotNull('image')->orderBy('sort_order')->first();
    }

    #[Computed]
    public function pizzasFrom(): float
    {
        return (float) MenuItemVariant::whereHas('menuItem', fn ($q) => $q->where('category_id', $this->heroItem?->category_id))->min('price');
    }

    #[Computed]
    public function buildYourOwn(): ?MenuItem
    {
        return MenuItem::where('slug', 'create-your-own-pizza')->first();
    }

    public function render()
    {
        return view('livewire.store.home');
    }
}
