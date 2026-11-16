<div>
    <x-admin.page-header title="Menu items" subtitle="Dishes, sizes, prices and the options customers can choose.">
        <a href="{{ route('admin.menu.modifiers') }}" wire:navigate class="a-btn-secondary"><x-icon name="sliders" class="size-4" /> Options & toppings</a>
        <button type="button" wire:click="create" class="a-btn-primary"><x-icon name="plus" class="size-4" /> Add item</button>
    </x-admin.page-header>

    <div class="a-card">
        <div class="flex flex-col gap-3 border-b border-cream-200 p-4 lg:flex-row">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search menu items…" class="a-input pl-10">
            </div>
            <select wire:model.live="category" class="a-select lg:w-56">
                <option value="">All categories</option>
                @foreach ($this->categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->menu_items_count }})</option>@endforeach
            </select>
            <select wire:model.live="availability" class="a-select lg:w-48">
                <option value="">Any status</option>
                <option value="available">Available</option>
                <option value="unavailable">Sold out / hidden</option>
                <option value="featured">Best sellers</option>
            </select>
        </div>

        @if ($this->items->isEmpty())
            <x-admin.empty icon="pizza" title="No menu items found" text="Adjust your filters or add a new item.">
                <button type="button" wire:click="create" class="a-btn-primary a-btn-sm mt-4"><x-icon name="plus" class="size-3.5" /> Add item</button>
            </x-admin.empty>
        @else
            <div class="overflow-x-auto">
                <table class="a-table">
                    <thead><tr><th>Item</th><th>Category</th><th>Price</th><th class="text-center">Available</th><th class="text-center">Best seller</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($this->items as $item)
                        <tr wire:key="item-{{ $item->id }}" @class(['opacity-60' => ! $item->is_available])>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="size-12 shrink-0 overflow-hidden rounded-xl bg-cream-100">
                                        @if ($item->image_url)<img src="{{ $item->image_url }}" alt="" class="size-full object-cover" loading="lazy">@else<div class="flex size-full items-center justify-center text-slate-300"><x-icon name="image" class="size-5" /></div>@endif
                                    </div>
                                    <div class="min-w-0">
                                        <button type="button" wire:click="edit({{ $item->id }})" class="font-semibold text-char-900 hover:text-tomato-600">{{ $item->name }}</button>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                            @if ($item->badge)<span class="a-pill bg-saffron-50 text-saffron-700 ring-saffron-200">{{ $item->badge }}</span>@endif
                                            {{ $item->variants->count() }} {{ str('size')->plural($item->variants->count()) }}
                                            @if ($item->modifier_groups_count) · {{ $item->modifier_groups_count }} option {{ str('group')->plural($item->modifier_groups_count) }}@endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-slate-600">{{ $item->category->name }}</td>
                            <td class="whitespace-nowrap font-semibold">
                                {{ money($item->min_price) }}@if ($item->max_price > $item->min_price)<span class="font-normal text-slate-400"> – {{ money($item->max_price) }}</span>@endif
                            </td>
                            <td class="text-center"><x-admin.switch :on="$item->is_available" wire:click="toggleAvailable({{ $item->id }})" /></td>
                            <td class="text-center">
                                <button type="button" wire:click="toggleFeatured({{ $item->id }})" class="a-icon-btn {{ $item->is_featured ? 'text-saffron-500' : 'text-slate-300' }}" title="Show in Best Sellers">
                                    <x-icon name="star" class="size-5 {{ $item->is_featured ? 'fill-current' : '' }}" />
                                </button>
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <button type="button" wire:click="edit({{ $item->id }})" class="a-icon-btn" title="Edit"><x-icon name="pencil" class="size-4" /></button>
                                    <button type="button" wire:click="duplicate({{ $item->id }})" class="a-icon-btn" title="Duplicate"><x-icon name="copy" class="size-4" /></button>
                                    <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Delete “{{ $item->name }}”? Past orders keep their details." class="a-icon-btn hover:text-rose-600" title="Delete"><x-icon name="trash" class="size-4" /></button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-cream-200 px-4 py-3">{{ $this->items->links() }}</div>
        @endif
    </div>

    @if ($showModal)
        <x-admin.modal :title="$editingId ? 'Edit menu item' : 'New menu item'" width="max-w-3xl">
            <form wire:submit="save" id="item-form" class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="a-label">Name</label>
                        <input type="text" wire:model.live.blur="form.name" class="a-input" placeholder="e.g. Pepperoni Pizza">
                        @error('form.name') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">URL slug</label>
                        <input type="text" wire:model.blur="form.slug" class="a-input font-mono text-xs">
                        @error('form.slug') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Category</label>
                        <select wire:model="form.category_id" class="a-select">
                            @foreach ($this->categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                        </select>
                        @error('form.category_id') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="a-label">Description</label>
                        <textarea wire:model="form.description" rows="2" class="a-input" placeholder="Ingredients or a short description"></textarea>
                        @error('form.description') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Badge <span class="font-normal text-slate-400">(optional)</span></label>
                        <input type="text" wire:model="form.badge" class="a-input uppercase" placeholder="POPULAR, NEW, SPICY…" maxlength="40">
                        @error('form.badge') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="a-label">Sort order</label>
                        <input type="number" wire:model="form.sort_order" class="a-input" min="0">
                        @error('form.sort_order') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <x-admin.image-input :upload="$upload" :current="$form['image_url']" label="Photo">
                    @if ($upload || $form['image_url'])
                        <button type="button" wire:click="removeImage" class="text-xs font-semibold text-rose-600 hover:underline">Remove photo</button>
                    @endif
                </x-admin.image-input>

                {{-- Variants --}}
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <div>
                            <span class="a-label mb-0">Sizes & prices</span>
                            <p class="text-xs text-slate-500">Use one row named “Standard” for single-price items.</p>
                        </div>
                        <button type="button" wire:click="addVariant" class="a-btn-secondary a-btn-sm"><x-icon name="plus" class="size-3.5" /> Add size</button>
                    </div>
                    <div class="space-y-2 rounded-xl bg-cream-50 p-3">
                        @foreach ($variants as $i => $variant)
                            <div class="flex items-start gap-2" wire:key="variant-{{ $i }}-{{ $variant['id'] ?? 'new' }}">
                                <div class="flex flex-col">
                                    <button type="button" wire:click="moveVariant({{ $i }}, -1)" class="text-slate-400 hover:text-char-900 disabled:opacity-30" @disabled($loop->first)><x-icon name="chevron-up" class="size-4" /></button>
                                    <button type="button" wire:click="moveVariant({{ $i }}, 1)" class="text-slate-400 hover:text-char-900 disabled:opacity-30" @disabled($loop->last)><x-icon name="chevron-down" class="size-4" /></button>
                                </div>
                                <div class="flex-1">
                                    <input type="text" wire:model="variants.{{ $i }}.name" class="a-input" placeholder="Size name (e.g. Large)">
                                    @error("variants.$i.name") <p class="a-error">{{ $message }}</p> @enderror
                                </div>
                                <div class="w-36">
                                    <div class="relative">
                                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">$</span>
                                        <input type="number" step="0.01" min="0" wire:model="variants.{{ $i }}.price" class="a-input pl-7" placeholder="0.00">
                                    </div>
                                    @error("variants.$i.price") <p class="a-error">{{ $message }}</p> @enderror
                                </div>
                                <button type="button" wire:click="removeVariant({{ $i }})" class="a-icon-btn mt-1.5 hover:text-rose-600" @disabled(count($variants) === 1)><x-icon name="trash" class="size-4" /></button>
                            </div>
                        @endforeach
                    </div>
                    @error('variants') <p class="a-error">{{ $message }}</p> @enderror
                </div>

                {{-- Modifier groups --}}
                <div>
                    <span class="a-label">Options & toppings</span>
                    <p class="mb-2 text-xs text-slate-500">Choose which option groups customers see for this item (e.g. wing flavour, extra toppings). Order is the order shown.</p>
                    @if ($groupIds)
                        <ol class="mb-3 space-y-1.5">
                            @foreach ($groupIds as $i => $gid)
                                @php $group = $this->modifierGroups->firstWhere('id', $gid); @endphp
                                @continue(! $group)
                                <li class="flex items-center gap-2 rounded-xl border border-tomato-200 bg-tomato-50/60 px-3 py-2" wire:key="sel-group-{{ $gid }}">
                                    <span class="text-xs font-bold text-tomato-700">{{ $i + 1 }}</span>
                                    <span class="flex-1 font-medium">{{ $group->name }} <span class="text-xs font-normal text-slate-500">· {{ $group->ruleLabel() }} · {{ $group->modifiers_count }} options</span></span>
                                    <button type="button" wire:click="moveGroup({{ $i }}, -1)" class="a-icon-btn size-7" @disabled($loop->first)><x-icon name="chevron-up" class="size-4" /></button>
                                    <button type="button" wire:click="moveGroup({{ $i }}, 1)" class="a-icon-btn size-7" @disabled($loop->last)><x-icon name="chevron-down" class="size-4" /></button>
                                    <button type="button" wire:click="toggleGroup({{ $gid }})" class="a-icon-btn size-7 hover:text-rose-600"><x-icon name="x" class="size-4" /></button>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @foreach ($this->modifierGroups->whereNotIn('id', $groupIds) as $group)
                            <button type="button" wire:click="toggleGroup({{ $group->id }})" wire:key="avail-group-{{ $group->id }}" class="inline-flex items-center gap-1 rounded-full border border-dashed border-cream-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:border-tomato-400 hover:text-tomato-700">
                                <x-icon name="plus" class="size-3" /> {{ $group->name }}
                            </button>
                        @endforeach
                        @if ($this->modifierGroups->isEmpty())
                            <p class="text-xs text-slate-500">No option groups yet — <a href="{{ route('admin.menu.modifiers') }}" class="font-semibold text-tomato-600 hover:underline" wire:navigate>create one</a>.</p>
                        @endif
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (['is_available' => ['Available', 'Customers can order it'], 'is_featured' => ['Best seller', 'Shown on the home page'], 'accepts_special_requests' => ['Special requests', 'Allow notes per item']] as $field => [$label, $hint])
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-cream-200 p-3 hover:bg-cream-50">
                            <input type="checkbox" wire:model="form.{{ $field }}" class="a-checkbox mt-0.5">
                            <span><span class="block text-sm font-semibold">{{ $label }}</span><span class="text-xs text-slate-500">{{ $hint }}</span></span>
                        </label>
                    @endforeach
                </div>
            </form>

            <x-slot:footer>
                <button type="button" wire:click="closeModal" class="a-btn-secondary">Cancel</button>
                <button type="submit" form="item-form" class="a-btn-primary" wire:loading.attr="disabled" wire:target="save,upload">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Save changes' : 'Create item' }}</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
