<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ManagesImages;
use App\Models\MenuItem;
use App\Models\Offer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
#[Title('Offers & deals')]
class Offers extends Component
{
    use ManagesImages, WithFileUploads;

    /** Preview colours per theme: [background, text, accent]. */
    public const THEME_STYLES = [
        'red' => ['bg-tomato-600', 'text-white', 'text-saffron-300'],
        'gold' => ['bg-saffron-400', 'text-char-900', 'text-tomato-700'],
        'brown' => ['bg-espresso-700', 'text-white', 'text-saffron-300'],
        'cream' => ['bg-cream-100', 'text-char-900', 'text-tomato-600'],
        'green' => ['bg-basil-600', 'text-white', 'text-saffron-200'],
        'dark' => ['bg-char-900', 'text-white', 'text-saffron-400'],
    ];

    public bool $showModal = false;

    public ?int $editingId = null;

    public array $form = [];

    public $upload = null;

    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $offer = Offer::findOrFail($id);
        $this->resetForm();
        $this->editingId = $offer->id;
        $this->form = [
            'title' => $offer->title,
            'eyebrow' => (string) $offer->eyebrow,
            'subtitle' => (string) $offer->subtitle,
            'description' => (string) $offer->description,
            'price_label' => (string) $offer->price_label,
            'badge_text' => (string) $offer->badge_text,
            'coupon_code' => (string) $offer->coupon_code,
            'theme' => $offer->theme,
            'menu_item_id' => $offer->menu_item_id,
            'is_active' => $offer->is_active,
            'starts_at' => $offer->starts_at?->format('Y-m-d\TH:i') ?? '',
            'ends_at' => $offer->ends_at?->format('Y-m-d\TH:i') ?? '',
            'image' => $offer->image,
            'image_url' => $offer->image_url,
        ];
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->upload = null;
        $this->form = [
            'title' => '', 'eyebrow' => '', 'subtitle' => '', 'description' => '', 'price_label' => '',
            'badge_text' => '', 'coupon_code' => '', 'theme' => 'red', 'menu_item_id' => null,
            'is_active' => true, 'starts_at' => '', 'ends_at' => '', 'image' => null, 'image_url' => null,
        ];
    }

    public function useItemImage(): void
    {
        $item = MenuItem::find($this->form['menu_item_id']);

        if ($item?->image) {
            $this->upload = null;
            $this->form['image'] = $item->image;
            $this->form['image_url'] = $item->image_url;
        }
    }

    public function removeImage(): void
    {
        $this->upload = null;
        $this->form['image'] = null;
        $this->form['image_url'] = null;
    }

    public function save(): void
    {
        $this->validate([
            'form.title' => 'required|string|max:60',
            'form.eyebrow' => 'nullable|string|max:60',
            'form.subtitle' => 'nullable|string|max:120',
            'form.description' => 'nullable|string|max:255',
            'form.price_label' => 'nullable|string|max:30',
            'form.badge_text' => 'nullable|string|max:30',
            'form.coupon_code' => 'nullable|string|max:40|exists:coupons,code',
            'form.theme' => ['required', Rule::in(array_keys(Offer::THEMES))],
            'form.menu_item_id' => 'nullable|exists:menu_items,id',
            'form.is_active' => 'boolean',
            'form.starts_at' => 'nullable|date',
            'form.ends_at' => 'nullable|date|after:form.starts_at',
            'upload' => $this->imageRules(),
        ], ['form.coupon_code.exists' => 'No coupon with this code exists — create it under Coupons first.']);

        $offer = $this->editingId ? Offer::findOrFail($this->editingId) : new Offer(['sort_order' => (int) Offer::max('sort_order') + 1]);
        $old = $offer->image;
        $image = $this->upload ? $this->storeImage($this->upload, 'offers') : $this->form['image'];

        $offer->fill([
            'title' => $this->form['title'],
            'eyebrow' => $this->form['eyebrow'] ?: null,
            'subtitle' => $this->form['subtitle'] ?: null,
            'description' => $this->form['description'] ?: null,
            'price_label' => $this->form['price_label'] ?: null,
            'badge_text' => $this->form['badge_text'] ?: null,
            'coupon_code' => $this->form['coupon_code'] ? strtoupper($this->form['coupon_code']) : null,
            'theme' => $this->form['theme'],
            'menu_item_id' => $this->form['menu_item_id'] ?: null,
            'is_active' => (bool) $this->form['is_active'],
            'starts_at' => $this->form['starts_at'] ? Carbon::parse($this->form['starts_at']) : null,
            'ends_at' => $this->form['ends_at'] ? Carbon::parse($this->form['ends_at']) : null,
            'image' => $image,
        ])->save();

        if ($old && $old !== $image) {
            $this->deleteImageIfUnused($old);
        }

        $this->dispatch('toast', message: $this->editingId ? 'Offer updated' : 'Offer created');
        $this->closeModal();
    }

    public function toggleActive(int $id): void
    {
        $offer = Offer::findOrFail($id);
        $offer->update(['is_active' => ! $offer->is_active]);
    }

    public function move(int $id, int $direction): void
    {
        $list = Offer::orderBy('sort_order')->orderByDesc('id')->get()->values()->all();
        $index = collect($list)->search(fn ($o) => $o->id === $id);
        $target = $index + $direction;

        if ($index === false || ! isset($list[$target])) {
            return;
        }

        [$list[$index], $list[$target]] = [$list[$target], $list[$index]];

        foreach ($list as $i => $offer) {
            $offer->update(['sort_order' => $i]);
        }
    }

    public function delete(int $id): void
    {
        $offer = Offer::findOrFail($id);
        $image = $offer->image;
        $offer->delete();
        $this->deleteImageIfUnused($image);
        $this->dispatch('toast', message: 'Offer deleted');
    }

    #[Computed]
    public function offers(): Collection
    {
        return Offer::with('menuItem:id,name')->orderBy('sort_order')->orderByDesc('id')->get();
    }

    #[Computed]
    public function menuItems(): Collection
    {
        return MenuItem::orderBy('name')->get(['id', 'name']);
    }

    public function render()
    {
        return view('livewire.admin.offers');
    }
}
