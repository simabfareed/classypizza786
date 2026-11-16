<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ManagesImages;
use App\Models\Testimonial;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
#[Title('Testimonials')]
class Testimonials extends Component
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
        $t = Testimonial::findOrFail($id);
        $this->resetForm();
        $this->editingId = $t->id;
        $this->form = [
            'name' => $t->name, 'location' => (string) $t->location, 'content' => $t->content,
            'rating' => $t->rating, 'is_active' => $t->is_active, 'sort_order' => $t->sort_order,
            'avatar' => $t->avatar, 'avatar_url' => $t->image_url,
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
        $this->form = ['name' => '', 'location' => '', 'content' => '', 'rating' => 5, 'is_active' => true, 'sort_order' => 0, 'avatar' => null, 'avatar_url' => null];
    }

    public function removeImage(): void
    {
        $this->upload = null;
        $this->form['avatar'] = null;
        $this->form['avatar_url'] = null;
    }

    public function save(): void
    {
        $this->validate([
            'form.name' => 'required|string|max:80',
            'form.location' => 'nullable|string|max:80',
            'form.content' => 'required|string|max:600',
            'form.rating' => 'required|integer|between:1,5',
            'form.is_active' => 'boolean',
            'form.sort_order' => 'required|integer|min:0',
            'upload' => $this->imageRules(),
        ]);

        $t = $this->editingId ? Testimonial::findOrFail($this->editingId) : new Testimonial;
        $old = $t->avatar;
        $avatar = $this->upload ? $this->storeImage($this->upload, 'testimonials') : $this->form['avatar'];

        $t->fill([
            'name' => $this->form['name'],
            'location' => $this->form['location'] ?: null,
            'content' => $this->form['content'],
            'rating' => (int) $this->form['rating'],
            'is_active' => (bool) $this->form['is_active'],
            'sort_order' => (int) $this->form['sort_order'],
            'avatar' => $avatar,
        ])->save();

        if ($old && $old !== $avatar) {
            $this->deleteImageIfUnused($old);
        }

        $this->dispatch('toast', message: $this->editingId ? 'Testimonial updated' : 'Testimonial added');
        $this->closeModal();
    }

    public function toggleActive(int $id): void
    {
        $t = Testimonial::findOrFail($id);
        $t->update(['is_active' => ! $t->is_active]);
    }

    public function delete(int $id): void
    {
        $t = Testimonial::findOrFail($id);
        $avatar = $t->avatar;
        $t->delete();
        $this->deleteImageIfUnused($avatar);
        $this->dispatch('toast', message: 'Testimonial deleted');
    }

    #[Computed]
    public function testimonials(): Collection
    {
        return Testimonial::orderBy('sort_order')->latest('id')->get();
    }

    public function render()
    {
        return view('livewire.admin.testimonials');
    }
}
