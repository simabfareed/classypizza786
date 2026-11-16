<div>
    <x-admin.page-header title="Testimonials" subtitle="Customer reviews shown on the home page. Only add genuine reviews (e.g. copied from Google with permission).">
        <button type="button" wire:click="create" class="a-btn-primary"><x-icon name="plus" class="size-4" /> Add testimonial</button>
    </x-admin.page-header>

    @if ($this->testimonials->isEmpty())
        <div class="a-card"><x-admin.empty icon="quote" title="No testimonials yet" text="The testimonials section stays hidden on the website until at least one active review is added." /></div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->testimonials as $t)
                <div class="a-card flex flex-col p-5 {{ $t->is_active ? '' : 'opacity-60' }}" wire:key="t-{{ $t->id }}">
                    <div class="flex items-center gap-3">
                        @if ($t->image_url)
                            <img src="{{ $t->image_url }}" class="size-11 rounded-full object-cover" alt="">
                        @else
                            <span class="flex size-11 items-center justify-center rounded-full bg-tomato-100 text-sm font-bold text-tomato-700">{{ mb_substr($t->name, 0, 1) }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-char-900">{{ $t->name }}</p>
                            <p class="text-xs text-slate-500">{{ $t->location }}</p>
                        </div>
                        <x-admin.switch :on="$t->is_active" wire:click="toggleActive({{ $t->id }})" />
                    </div>
                    <div class="mt-3 flex text-saffron-400">
                        @for ($i = 1; $i <= 5; $i++)<x-icon name="star" class="size-4 {{ $i <= $t->rating ? 'fill-current' : 'text-cream-300' }}" />@endfor
                    </div>
                    <p class="mt-2 flex-1 text-sm text-slate-700">“{{ $t->content }}”</p>
                    <div class="mt-4 flex justify-end gap-1 border-t border-cream-100 pt-3">
                        <button type="button" wire:click="edit({{ $t->id }})" class="a-icon-btn"><x-icon name="pencil" class="size-4" /></button>
                        <button type="button" wire:click="delete({{ $t->id }})" wire:confirm="Delete this testimonial?" class="a-icon-btn hover:text-rose-600"><x-icon name="trash" class="size-4" /></button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($showModal)
        <x-admin.modal :title="$editingId ? 'Edit testimonial' : 'New testimonial'" width="max-w-xl">
            <form wire:submit="save" id="t-form" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="a-label">Customer name</label>
                        <input type="text" wire:model="form.name" class="a-input">
                        @error('form.name') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Location / source</label>
                        <input type="text" wire:model="form.location" class="a-input" placeholder="e.g. Google review">
                        @error('form.location') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="a-label">Review</label>
                    <textarea wire:model="form.content" rows="4" class="a-input"></textarea>
                    @error('form.content') <p class="a-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="a-label">Rating</label>
                        <div class="flex gap-1 text-saffron-400">
                            @for ($i = 1; $i <= 5; $i++)
                                <button type="button" wire:click="$set('form.rating', {{ $i }})"><x-icon name="star" class="size-7 {{ $i <= $form['rating'] ? 'fill-current' : 'text-cream-300' }}" /></button>
                            @endfor
                        </div>
                        @error('form.rating') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Sort order</label>
                        <input type="number" min="0" wire:model="form.sort_order" class="a-input">
                    </div>
                </div>
                <x-admin.image-input :upload="$upload" :current="$form['avatar_url']" label="Photo (optional)" rounded="rounded-full">
                    @if ($upload || $form['avatar_url'])<button type="button" wire:click="removeImage" class="text-xs font-semibold text-rose-600 hover:underline">Remove photo</button>@endif
                </x-admin.image-input>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="a-checkbox"> Show on website</label>
            </form>
            <x-slot:footer>
                <button type="button" wire:click="closeModal" class="a-btn-secondary">Cancel</button>
                <button type="submit" form="t-form" class="a-btn-primary">{{ $editingId ? 'Save changes' : 'Add testimonial' }}</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
