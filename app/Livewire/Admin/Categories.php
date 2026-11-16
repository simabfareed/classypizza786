<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ManagesImages;
use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
#[Title('Categories')]
class Categories extends Component
{
    use ManagesImages, WithFileUploads;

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
        $category = Category::findOrFail($id);
        $this->resetForm();
        $this->editingId = $category->id;
        $this->form = [
            'name' => $category->name,
            'slug' => $category->slug,
            'label' => (string) $category->label,
            'description' => (string) $category->description,
            'is_active' => $category->is_active,
            'image' => $category->image,
            'image_url' => $category->image_url,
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
        $this->form = ['name' => '', 'slug' => '', 'label' => '', 'description' => '', 'is_active' => true, 'image' => null, 'image_url' => null];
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
            'form.name' => 'required|string|max:60',
            'form.slug' => ['required', 'string', 'max:80', Rule::unique('categories', 'slug')->ignore($this->editingId)],
            'form.label' => 'nullable|string|max:80',
            'form.description' => 'nullable|string|max:255',
            'form.is_active' => 'boolean',
            'upload' => $this->imageRules(),
        ]);

        $category = $this->editingId ? Category::findOrFail($this->editingId) : new Category(['sort_order' => (int) Category::max('sort_order') + 1]);
        $old = $category->image;
        $image = $this->upload ? $this->storeImage($this->upload, 'categories') : $this->form['image'];

        $category->fill([
            'name' => $this->form['name'],
            'slug' => $this->form['slug'],
            'label' => $this->form['label'] ?: null,
            'description' => $this->form['description'] ?: null,
            'is_active' => (bool) $this->form['is_active'],
            'image' => $image,
        ])->save();

        if ($old && $old !== $image) {
            $this->deleteImageIfUnused($old);
        }

        $this->dispatch('toast', message: $this->editingId ? 'Category updated' : 'Category created');
        $this->closeModal();
    }

    public function toggleActive(int $id): void
    {
        $category = Category::findOrFail($id);
        $category->update(['is_active' => ! $category->is_active]);
        $this->dispatch('toast', message: $category->name.($category->is_active ? ' is visible' : ' is hidden from the menu'));
    }

    public function move(int $id, int $direction): void
    {
        $ordered = Category::ordered()->get()->values();
        $index = $ordered->search(fn ($c) => $c->id === $id);
        $target = $index + $direction;

        if ($index === false || ! isset($ordered[$target])) {
            return;
        }

        $list = $ordered->all();
        [$list[$index], $list[$target]] = [$list[$target], $list[$index]];

        DB::transaction(function () use ($list) {
            foreach (array_values($list) as $i => $category) {
                $category->update(['sort_order' => $i + 1]);
            }
        });
    }

    public function delete(int $id): void
    {
        $category = Category::withCount('menuItems')->findOrFail($id);

        if ($category->menu_items_count > 0) {
            $this->dispatch('toast', message: "“{$category->name}” still has {$category->menu_items_count} menu items. Move or delete them first, or hide the category instead.", type: 'error');

            return;
        }

        $image = $category->image;
        $category->delete();
        $this->deleteImageIfUnused($image);
        $this->dispatch('toast', message: "Category “{$category->name}” deleted");
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::ordered()->withCount([
            'menuItems',
            'menuItems as available_items_count' => fn ($q) => $q->where('is_available', true),
        ])->get();
    }

    public function render()
    {
        return view('livewire.admin.categories');
    }
}
