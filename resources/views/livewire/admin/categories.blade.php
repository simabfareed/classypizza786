<div>
    <x-admin.page-header title="Categories" subtitle="Sections of your menu. Drag order with the arrows — the website follows this order.">
        <button type="button" wire:click="create" class="a-btn-primary"><x-icon name="plus" class="size-4" /> Add category</button>
    </x-admin.page-header>

    <div class="a-card overflow-hidden">
        @if ($this->categories->isEmpty())
            <x-admin.empty icon="layers" title="No categories yet" />
        @else
            <ul class="divide-y divide-cream-100">
                @foreach ($this->categories as $category)
                    <li class="flex items-center gap-4 px-5 py-3.5" wire:key="cat-{{ $category->id }}">
                        <div class="flex flex-col">
                            <button type="button" wire:click="move({{ $category->id }}, -1)" class="text-slate-400 hover:text-char-900 disabled:opacity-30" @disabled($loop->first)><x-icon name="chevron-up" class="size-4" /></button>
                            <button type="button" wire:click="move({{ $category->id }}, 1)" class="text-slate-400 hover:text-char-900 disabled:opacity-30" @disabled($loop->last)><x-icon name="chevron-down" class="size-4" /></button>
                        </div>
                        <div class="size-14 shrink-0 overflow-hidden rounded-full bg-cream-100 ring-2 ring-white shadow">
                            @if ($category->image_url)<img src="{{ $category->image_url }}" class="size-full object-cover" alt="">@else<div class="flex size-full items-center justify-center text-slate-300"><x-icon name="image" /></div>@endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-char-900">{{ $category->name }} @unless ($category->is_active)<span class="a-pill ml-1 bg-cream-100 text-slate-500 ring-cream-200">Hidden</span>@endunless</p>
                            <p class="truncate text-xs text-slate-500">{{ $category->label }} @if ($category->description)· {{ $category->description }}@endif</p>
                        </div>
                        <a href="{{ route('admin.menu.items', ['category' => $category->id]) }}" wire:navigate class="hidden text-right text-xs text-slate-500 hover:text-tomato-600 sm:block">
                            <span class="block text-base font-bold text-char-900">{{ $category->menu_items_count }}</span>{{ $category->available_items_count }} available
                        </a>
                        <x-admin.switch :on="$category->is_active" wire:click="toggleActive({{ $category->id }})" title="Visible on website" />
                        <div class="flex gap-1">
                            <button type="button" wire:click="edit({{ $category->id }})" class="a-icon-btn"><x-icon name="pencil" class="size-4" /></button>
                            <button type="button" wire:click="delete({{ $category->id }})" @if (! $category->menu_items_count) wire:confirm="Delete category “{{ $category->name }}”?" @endif class="a-icon-btn hover:text-rose-600"><x-icon name="trash" class="size-4" /></button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($showModal)
        <x-admin.modal :title="$editingId ? 'Edit category' : 'New category'" width="max-w-xl">
            <form wire:submit="save" id="cat-form" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="a-label">Name</label>
                        <input type="text" wire:model="form.name" class="a-input" placeholder="e.g. Pizzas">
                        @error('form.name') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">URL slug <span class="font-normal text-slate-400">(auto)</span></label>
                        <input type="text" wire:model="form.slug" class="a-input font-mono text-xs" placeholder="pizzas">
                        @error('form.slug') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="a-label">Heading on menu page</label>
                    <input type="text" wire:model="form.label" class="a-input" placeholder="e.g. Specialty Pizzas">
                    @error('form.label') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="a-label">Short description</label>
                    <input type="text" wire:model="form.description" class="a-input">
                    @error('form.description') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <x-admin.image-input :upload="$upload" :current="$form['image_url']" label="Tile image" rounded="rounded-full">
                    @if ($upload || $form['image_url'])<button type="button" wire:click="removeImage" class="text-xs font-semibold text-rose-600 hover:underline">Remove image</button>@endif
                </x-admin.image-input>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="a-checkbox"> Visible on the website</label>
            </form>
            <x-slot:footer>
                <button type="button" wire:click="closeModal" class="a-btn-secondary">Cancel</button>
                <button type="submit" form="cat-form" class="a-btn-primary">{{ $editingId ? 'Save changes' : 'Create category' }}</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
