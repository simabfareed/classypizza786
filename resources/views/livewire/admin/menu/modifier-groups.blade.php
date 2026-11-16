<div>
    <x-admin.page-header title="Options & toppings" subtitle="Reusable choices like wing flavours, pizza toppings, pop selection and combo picks.">
        <a href="{{ route('admin.menu.items') }}" wire:navigate class="a-btn-secondary"><x-icon name="pizza" class="size-4" /> Menu items</a>
        <button type="button" wire:click="create" class="a-btn-primary"><x-icon name="plus" class="size-4" /> New option group</button>
    </x-admin.page-header>

    <div class="mb-4 max-w-md">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search option groups…" class="a-input pl-10">
        </div>
    </div>

    @if ($this->groups->isEmpty())
        <div class="a-card"><x-admin.empty icon="sliders" title="No option groups" text="Create groups such as “Wing Flavour” or “Extra Toppings”, then attach them to menu items." /></div>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($this->groups as $group)
                <div class="a-card flex flex-col p-5" wire:key="group-{{ $group->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-char-900">{{ $group->name }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $group->ruleLabel() }} @if ($group->admin_note)· {{ $group->admin_note }}@endif</p>
                        </div>
                        <div class="flex gap-1">
                            <button type="button" wire:click="edit({{ $group->id }})" class="a-icon-btn"><x-icon name="pencil" class="size-4" /></button>
                            <button type="button" wire:click="delete({{ $group->id }})" wire:confirm="Delete “{{ $group->name }}”? It will be removed from {{ $group->menuItems->count() }} menu item(s)." class="a-icon-btn hover:text-rose-600"><x-icon name="trash" class="size-4" /></button>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($group->modifiers as $mod)
                            <span @class(['inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs', 'bg-cream-100 text-char-800' => $mod->is_available, 'bg-rose-50 text-rose-500 line-through' => ! $mod->is_available])>
                                {{ $mod->name }}@if ((float) $mod->price > 0)<span class="text-slate-500">+{{ money($mod->price) }}</span>@endif
                            </span>
                        @endforeach
                    </div>
                    <p class="mt-4 border-t border-cream-100 pt-3 text-xs text-slate-500">
                        @if ($group->menuItems->isEmpty())
                            Not used by any menu item yet.
                        @else
                            Used by: <span class="text-char-700">{{ $group->menuItems->pluck('name')->implode(', ') }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </div>
    @endif

    @if ($showModal)
        <x-admin.modal :title="$editingId ? 'Edit option group' : 'New option group'" width="max-w-3xl">
            <form wire:submit="save" id="group-form" class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="a-label">Name shown to customers</label>
                        <input type="text" wire:model="form.name" class="a-input" placeholder="e.g. Wing Flavour">
                        @error('form.name') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Internal note <span class="font-normal text-slate-400">(optional)</span></label>
                        <input type="text" wire:model="form.admin_note" class="a-input">
                        @error('form.admin_note') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="rounded-xl bg-cream-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="a-label mb-0">Selection rule</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" wire:click="preset('one')" class="a-btn-secondary a-btn-sm">Required, pick 1</button>
                            <button type="button" wire:click="preset('optional_one')" class="a-btn-secondary a-btn-sm">Optional, up to 1</button>
                            <button type="button" wire:click="preset('any')" class="a-btn-secondary a-btn-sm">Optional, any</button>
                        </div>
                    </div>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="a-label">Minimum choices</label>
                            <input type="number" min="0" wire:model="form.min_selections" class="a-input">
                            <p class="a-hint">0 = optional</p>
                            @error('form.min_selections') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="a-label">Maximum choices</label>
                            <input type="number" min="1" wire:model="form.max_selections" class="a-input" placeholder="Unlimited">
                            <p class="a-hint">Leave blank for unlimited</p>
                            @error('form.max_selections') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <span class="a-label mb-0">Options</span>
                        <button type="button" wire:click="addModifier" class="a-btn-secondary a-btn-sm"><x-icon name="plus" class="size-3.5" /> Add option</button>
                    </div>
                    <div class="space-y-2">
                        <div class="hidden grid-cols-[1.5rem_1fr_7rem_5rem_5rem_2rem] gap-2 px-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400 sm:grid">
                            <span></span><span>Name</span><span>Extra price</span><span class="text-center">Default</span><span class="text-center">In stock</span><span></span>
                        </div>
                        @foreach ($modifiers as $i => $mod)
                            <div class="grid grid-cols-[1.5rem_1fr_7rem_2rem] items-start gap-2 rounded-xl border border-cream-200 p-2 sm:grid-cols-[1.5rem_1fr_7rem_5rem_5rem_2rem] sm:border-0 sm:p-0" wire:key="mod-{{ $i }}-{{ $mod['id'] ?? 'n' }}">
                                <div class="flex flex-col">
                                    <button type="button" wire:click="moveModifier({{ $i }}, -1)" class="text-slate-400 hover:text-char-900" @disabled($loop->first)><x-icon name="chevron-up" class="size-4" /></button>
                                    <button type="button" wire:click="moveModifier({{ $i }}, 1)" class="text-slate-400 hover:text-char-900" @disabled($loop->last)><x-icon name="chevron-down" class="size-4" /></button>
                                </div>
                                <div>
                                    <input type="text" wire:model="modifiers.{{ $i }}.name" class="a-input" placeholder="Option name">
                                    @error("modifiers.$i.name") <p class="a-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">$</span>
                                        <input type="number" step="0.01" min="0" wire:model="modifiers.{{ $i }}.price" class="a-input pl-7">
                                    </div>
                                    @error("modifiers.$i.price") <p class="a-error">{{ $message }}</p> @enderror
                                </div>
                                <label class="order-last col-span-2 flex items-center gap-2 text-xs sm:order-none sm:col-span-1 sm:justify-center sm:pt-3"><input type="checkbox" wire:model="modifiers.{{ $i }}.is_default" class="a-checkbox"> <span class="sm:hidden">Pre-selected</span></label>
                                <label class="order-last col-span-2 flex items-center gap-2 text-xs sm:order-none sm:col-span-1 sm:justify-center sm:pt-3"><input type="checkbox" wire:model="modifiers.{{ $i }}.is_available" class="a-checkbox"> <span class="sm:hidden">In stock</span></label>
                                <button type="button" wire:click="removeModifier({{ $i }})" class="a-icon-btn mt-1.5 hover:text-rose-600" @disabled(count($modifiers) === 1)><x-icon name="trash" class="size-4" /></button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </form>
            <x-slot:footer>
                <button type="button" wire:click="closeModal" class="a-btn-secondary">Cancel</button>
                <button type="submit" form="group-form" class="a-btn-primary">{{ $editingId ? 'Save changes' : 'Create group' }}</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
