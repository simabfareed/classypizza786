<?php

namespace App\Livewire\Admin\Menu;

use App\Livewire\Admin\Concerns\ManagesImages;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\ModifierGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts::admin')]
#[Title('Menu items')]
class Items extends Component
{
    use ManagesImages, WithFileUploads, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $availability = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public array $form = [];

    /** @var list<array{id: ?int, name: string, price: string|float}> */
    public array $variants = [];

    /** @var list<int> ordered modifier group ids */
    public array $groupIds = [];

    public $upload = null;

    public bool $slugTouched = false;

    public function updated($property): void
    {
        if (in_array($property, ['search', 'category', 'availability'], true)) {
            $this->resetPage();
        }
    }

    public function updatedFormName(string $value): void
    {
        if (! $this->slugTouched) {
            $this->form['slug'] = Str::slug($value);
        }
    }

    public function updatedFormSlug(): void
    {
        $this->slugTouched = true;
    }

    /* ----------------------------------------------------------------- */

    public function create(): void
    {
        $this->resetForm();
        $this->form['category_id'] = $this->category ?: Category::ordered()->value('id');
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $item = MenuItem::with(['variants', 'modifierGroups'])->findOrFail($id);

        $this->resetForm();
        $this->editingId = $item->id;
        $this->slugTouched = true;
        $this->form = [
            'name' => $item->name,
            'slug' => $item->slug,
            'category_id' => $item->category_id,
            'description' => (string) $item->description,
            'badge' => (string) $item->badge,
            'is_available' => $item->is_available,
            'is_featured' => $item->is_featured,
            'accepts_special_requests' => $item->accepts_special_requests,
            'sort_order' => $item->sort_order,
            'image' => $item->image,
            'image_url' => $item->image_url,
        ];
        $this->variants = $item->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'price' => number_format((float) $v->price, 2, '.', '')])->all();
        $this->groupIds = $item->modifierGroups->pluck('id')->all();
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
        $this->slugTouched = false;
        $this->form = [
            'name' => '', 'slug' => '', 'category_id' => null, 'description' => '', 'badge' => '',
            'is_available' => true, 'is_featured' => false, 'accepts_special_requests' => true,
            'sort_order' => (int) MenuItem::max('sort_order') + 1, 'image' => null, 'image_url' => null,
        ];
        $this->variants = [['id' => null, 'name' => 'Standard', 'price' => '']];
        $this->groupIds = [];
    }

    public function addVariant(): void
    {
        $this->variants[] = ['id' => null, 'name' => '', 'price' => ''];
    }

    public function removeVariant(int $index): void
    {
        if (count($this->variants) > 1) {
            unset($this->variants[$index]);
            $this->variants = array_values($this->variants);
        }
    }

    public function moveVariant(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (isset($this->variants[$index], $this->variants[$target])) {
            [$this->variants[$index], $this->variants[$target]] = [$this->variants[$target], $this->variants[$index]];
        }
    }

    public function toggleGroup(int $groupId): void
    {
        $this->groupIds = in_array($groupId, $this->groupIds, true)
            ? array_values(array_diff($this->groupIds, [$groupId]))
            : [...$this->groupIds, $groupId];
    }

    public function moveGroup(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (isset($this->groupIds[$index], $this->groupIds[$target])) {
            [$this->groupIds[$index], $this->groupIds[$target]] = [$this->groupIds[$target], $this->groupIds[$index]];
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
        $this->form['slug'] = Str::slug($this->form['slug'] ?: $this->form['name']);

        $this->validate([
            'form.name' => 'required|string|max:120',
            'form.slug' => ['required', 'string', 'max:140', Rule::unique('menu_items', 'slug')->ignore($this->editingId)],
            'form.category_id' => 'required|exists:categories,id',
            'form.description' => 'nullable|string|max:1000',
            'form.badge' => 'nullable|string|max:40',
            'form.sort_order' => 'required|integer|min:0|max:100000',
            'form.is_available' => 'boolean',
            'form.is_featured' => 'boolean',
            'form.accepts_special_requests' => 'boolean',
            'variants' => 'required|array|min:1',
            'variants.*.name' => 'required|string|max:60|distinct:ignore_case',
            'variants.*.price' => 'required|numeric|min:0|max:9999',
            'groupIds' => 'array',
            'groupIds.*' => 'integer|exists:modifier_groups,id',
            'upload' => $this->imageRules(),
        ], [
            'variants.*.name.required' => 'Each size/option needs a name.',
            'variants.*.name.distinct' => 'Size names must be unique.',
            'variants.*.price.required' => 'Each size/option needs a price.',
        ]);

        DB::transaction(function () {
            $item = $this->editingId ? MenuItem::findOrFail($this->editingId) : new MenuItem;
            $oldImage = $item->image;
            $image = $this->form['image'];

            if ($this->upload) {
                $image = $this->storeImage($this->upload, 'menu');
            }

            $item->fill([
                'name' => $this->form['name'],
                'slug' => $this->form['slug'],
                'category_id' => $this->form['category_id'],
                'description' => $this->form['description'] ?: null,
                'badge' => $this->form['badge'] ? Str::upper($this->form['badge']) : null,
                'is_available' => (bool) $this->form['is_available'],
                'is_featured' => (bool) $this->form['is_featured'],
                'accepts_special_requests' => (bool) $this->form['accepts_special_requests'],
                'sort_order' => (int) $this->form['sort_order'],
                'image' => $image,
            ])->save();

            // Update variants in place so carts referencing variant ids stay valid.
            $keep = [];
            foreach (array_values($this->variants) as $i => $row) {
                $variant = $row['id'] ? $item->variants()->find($row['id']) : null;
                $variant ??= $item->variants()->make();
                $variant->fill(['name' => trim($row['name']), 'price' => $row['price'], 'sort_order' => $i])->save();
                $keep[] = $variant->id;
            }
            $item->variants()->whereNotIn('id', $keep)->delete();

            $item->modifierGroups()->sync(
                collect($this->groupIds)->values()->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->all()
            );

            if ($oldImage && $oldImage !== $image) {
                $this->deleteImageIfUnused($oldImage);
            }
        });

        $this->dispatch('toast', message: $this->editingId ? 'Menu item updated' : 'Menu item created');
        $this->closeModal();
    }

    public function toggleAvailable(int $id): void
    {
        $item = MenuItem::findOrFail($id);
        $item->update(['is_available' => ! $item->is_available]);
        $this->dispatch('toast', message: $item->name.($item->is_available ? ' is available' : ' marked sold out'));
    }

    public function toggleFeatured(int $id): void
    {
        $item = MenuItem::findOrFail($id);
        $item->update(['is_featured' => ! $item->is_featured]);
        $this->dispatch('toast', message: $item->name.($item->is_featured ? ' added to Best Sellers' : ' removed from Best Sellers'));
    }

    public function duplicate(int $id): void
    {
        $item = MenuItem::with(['variants', 'modifierGroups'])->findOrFail($id);

        DB::transaction(function () use ($item) {
            $copy = $item->replicate(['external_id']);
            $copy->name = 'Copy of '.$item->name;
            $base = Str::slug($copy->name);
            $slug = $base;
            for ($i = 2; MenuItem::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $copy->slug = $slug;
            $copy->is_available = false;
            $copy->is_featured = false;
            $copy->save();

            foreach ($item->variants as $variant) {
                $copy->variants()->create($variant->only(['name', 'price', 'sort_order']));
            }

            $copy->modifierGroups()->sync($item->modifierGroups->mapWithKeys(fn ($g) => [$g->id => ['sort_order' => $g->pivot->sort_order]])->all());
        });

        $this->dispatch('toast', message: 'Item duplicated (hidden until you make it available)');
    }

    public function delete(int $id): void
    {
        $item = MenuItem::findOrFail($id);
        $image = $item->image;
        $item->delete();
        $this->deleteImageIfUnused($image);
        $this->dispatch('toast', message: "{$item->name} deleted");
    }

    /* ----------------------------------------------------------------- */

    #[Computed]
    public function items(): LengthAwarePaginator
    {
        return MenuItem::query()
            ->with(['category', 'variants'])
            ->withCount('modifierGroups')
            ->when(trim($this->search), fn ($q, $term) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")))
            ->when($this->category, fn ($q) => $q->where('category_id', $this->category))
            ->when($this->availability === 'available', fn ($q) => $q->where('is_available', true))
            ->when($this->availability === 'unavailable', fn ($q) => $q->where('is_available', false))
            ->when($this->availability === 'featured', fn ($q) => $q->where('is_featured', true))
            ->orderBy(Category::select('sort_order')->whereColumn('categories.id', 'menu_items.category_id'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::ordered()->withCount('menuItems')->get();
    }

    #[Computed]
    public function modifierGroups(): Collection
    {
        return ModifierGroup::withCount('modifiers')->orderBy('name')->get();
    }

    public function render()
    {
        return view('livewire.admin.menu.items');
    }
}
