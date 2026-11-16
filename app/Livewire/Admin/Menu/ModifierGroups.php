<?php

namespace App\Livewire\Admin\Menu;

use App\Models\ModifierGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Options & toppings')]
class ModifierGroups extends Component
{
    public string $search = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public array $form = [];

    /** @var list<array{id: ?int, name: string, price: string|float, is_default: bool, is_available: bool}> */
    public array $modifiers = [];

    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $group = ModifierGroup::with('modifiers')->findOrFail($id);
        $this->resetForm();
        $this->editingId = $group->id;
        $this->form = [
            'name' => $group->name,
            'admin_note' => (string) $group->admin_note,
            'min_selections' => $group->min_selections,
            'max_selections' => $group->max_selections === null ? '' : $group->max_selections,
        ];
        $this->modifiers = $group->modifiers->map(fn ($m) => [
            'id' => $m->id, 'name' => $m->name, 'price' => number_format((float) $m->price, 2, '.', ''),
            'is_default' => $m->is_default, 'is_available' => $m->is_available,
        ])->all();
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
        $this->form = ['name' => '', 'admin_note' => '', 'min_selections' => 0, 'max_selections' => ''];
        $this->modifiers = [['id' => null, 'name' => '', 'price' => '0.00', 'is_default' => false, 'is_available' => true]];
    }

    public function addModifier(): void
    {
        $this->modifiers[] = ['id' => null, 'name' => '', 'price' => '0.00', 'is_default' => false, 'is_available' => true];
    }

    public function removeModifier(int $index): void
    {
        if (count($this->modifiers) > 1) {
            unset($this->modifiers[$index]);
            $this->modifiers = array_values($this->modifiers);
        }
    }

    public function moveModifier(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (isset($this->modifiers[$index], $this->modifiers[$target])) {
            [$this->modifiers[$index], $this->modifiers[$target]] = [$this->modifiers[$target], $this->modifiers[$index]];
        }
    }

    /** Quick presets for the selection rule. */
    public function preset(string $preset): void
    {
        [$min, $max] = match ($preset) {
            'one' => [1, 1],
            'optional_one' => [0, 1],
            'any' => [0, ''],
            default => [$this->form['min_selections'], $this->form['max_selections']],
        };
        $this->form['min_selections'] = $min;
        $this->form['max_selections'] = $max;
    }

    public function save(): void
    {
        $this->validate([
            'form.name' => 'required|string|max:80',
            'form.admin_note' => 'nullable|string|max:255',
            'form.min_selections' => 'required|integer|min:0|max:50',
            'form.max_selections' => 'nullable|integer|min:1|max:50|gte:form.min_selections',
            'modifiers' => 'required|array|min:1',
            'modifiers.*.name' => 'required|string|max:80|distinct:ignore_case',
            'modifiers.*.price' => 'required|numeric|min:0|max:999',
            'modifiers.*.is_default' => 'boolean',
            'modifiers.*.is_available' => 'boolean',
        ], [
            'form.max_selections.gte' => 'Maximum must be greater than or equal to the minimum.',
            'modifiers.*.name.required' => 'Each option needs a name.',
            'modifiers.*.name.distinct' => 'Option names must be unique.',
        ]);

        if ((int) $this->form['min_selections'] > count($this->modifiers)) {
            $this->addError('form.min_selections', 'Minimum can’t be more than the number of options.');

            return;
        }

        DB::transaction(function () {
            $group = $this->editingId ? ModifierGroup::findOrFail($this->editingId) : new ModifierGroup;
            $group->fill([
                'name' => $this->form['name'],
                'admin_note' => $this->form['admin_note'] ?: null,
                'min_selections' => (int) $this->form['min_selections'],
                'max_selections' => $this->form['max_selections'] === '' || $this->form['max_selections'] === null ? null : (int) $this->form['max_selections'],
            ])->save();

            $keep = [];
            foreach (array_values($this->modifiers) as $i => $row) {
                $modifier = $row['id'] ? $group->modifiers()->find($row['id']) : null;
                $modifier ??= $group->modifiers()->make();
                $modifier->fill([
                    'name' => trim($row['name']),
                    'price' => $row['price'],
                    'is_default' => (bool) $row['is_default'],
                    'is_available' => (bool) $row['is_available'],
                    'sort_order' => $i,
                ])->save();
                $keep[] = $modifier->id;
            }
            $group->modifiers()->whereNotIn('id', $keep)->delete();
        });

        $this->dispatch('toast', message: $this->editingId ? 'Option group updated' : 'Option group created');
        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $group = ModifierGroup::findOrFail($id);
        $group->delete();
        $this->dispatch('toast', message: "“{$group->name}” deleted");
    }

    #[Computed]
    public function groups(): Collection
    {
        return ModifierGroup::query()
            ->with(['modifiers', 'menuItems:menu_items.id,menu_items.name'])
            ->when(trim($this->search), fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->orderBy('name')
            ->get();
    }

    public function render()
    {
        return view('livewire.admin.menu.modifier-groups');
    }
}
