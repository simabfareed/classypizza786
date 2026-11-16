@php $styles = \App\Livewire\Admin\Offers::THEME_STYLES; @endphp
<div>
    <x-admin.page-header title="Offers & deals" subtitle="Promo cards shown in the “Deals” section of the home page.">
        <button type="button" wire:click="create" class="a-btn-primary"><x-icon name="plus" class="size-4" /> New offer</button>
    </x-admin.page-header>

    @if ($this->offers->isEmpty())
        <div class="a-card"><x-admin.empty icon="megaphone" title="No offers yet" text="Create a deal card to promote combos, coupons or new dishes." /></div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->offers as $offer)
                @php [$bg, $text, $accent] = $styles[$offer->theme] ?? $styles['red']; $live = $offer->is_active && (! $offer->starts_at || $offer->starts_at->isPast()) && (! $offer->ends_at || $offer->ends_at->isFuture()); @endphp
                <div class="a-card overflow-hidden" wire:key="offer-{{ $offer->id }}">
                    <div class="relative flex h-40 items-center overflow-hidden {{ $bg }} {{ $text }} p-5">
                        <div class="relative z-10 max-w-[60%]">
                            @if ($offer->eyebrow)<p class="font-script text-lg {{ $accent }}">{{ $offer->eyebrow }}</p>@endif
                            <p class="font-display text-2xl uppercase leading-none">{{ $offer->title }}</p>
                            @if ($offer->subtitle)<p class="mt-1 text-xs opacity-80">{{ $offer->subtitle }}</p>@endif
                            @if ($offer->price_label)<p class="mt-2 font-display text-xl {{ $accent }}">{{ $offer->price_label }}</p>@endif
                        </div>
                        @if ($offer->image_url)<img src="{{ $offer->image_url }}" class="absolute -right-6 top-1/2 size-36 -translate-y-1/2 rounded-full object-cover shadow-xl" alt="">@endif
                    </div>
                    <div class="flex items-center justify-between gap-2 p-4">
                        <div class="min-w-0 text-xs">
                            <p class="flex items-center gap-1.5 font-semibold">
                                <span class="size-2 rounded-full {{ $live ? 'bg-basil-500' : 'bg-slate-300' }}"></span>{{ $live ? 'Live' : ($offer->is_active ? 'Scheduled / expired' : 'Hidden') }}
                            </p>
                            <p class="mt-0.5 truncate text-slate-500">
                                @if ($offer->coupon_code)Code {{ $offer->coupon_code }} · @endif
                                {{ $offer->menuItem?->name ?? 'Links to menu' }}
                                @if ($offer->ends_at) · ends {{ $offer->ends_at->format('M j') }}@endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <button type="button" wire:click="move({{ $offer->id }}, -1)" class="a-icon-btn" @disabled($loop->first)><x-icon name="chevron-left" class="size-4" /></button>
                            <button type="button" wire:click="move({{ $offer->id }}, 1)" class="a-icon-btn" @disabled($loop->last)><x-icon name="chevron-right" class="size-4" /></button>
                            <x-admin.switch :on="$offer->is_active" wire:click="toggleActive({{ $offer->id }})" />
                            <button type="button" wire:click="edit({{ $offer->id }})" class="a-icon-btn"><x-icon name="pencil" class="size-4" /></button>
                            <button type="button" wire:click="delete({{ $offer->id }})" wire:confirm="Delete this offer?" class="a-icon-btn hover:text-rose-600"><x-icon name="trash" class="size-4" /></button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($showModal)
        @php [$bg, $text, $accent] = $styles[$form['theme']] ?? $styles['red']; $previewImage = $upload && $upload->isPreviewable() ? $upload->temporaryUrl() : $form['image_url']; @endphp
        <x-admin.modal :title="$editingId ? 'Edit offer' : 'New offer'" width="max-w-4xl">
            <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
                <form wire:submit="save" id="offer-form" class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="a-label">Small heading</label>
                            <input type="text" wire:model.live.debounce.400ms="form.eyebrow" class="a-input" placeholder="e.g. Limited time">
                            @error('form.eyebrow') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="a-label">Title</label>
                            <input type="text" wire:model.live.debounce.400ms="form.title" class="a-input" placeholder="e.g. Pizza + Wings">
                            @error('form.title') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="a-label">Subtitle</label>
                        <input type="text" wire:model.live.debounce.400ms="form.subtitle" class="a-input" placeholder="What's included">
                        @error('form.subtitle') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="a-label">Price label</label>
                            <input type="text" wire:model.live.debounce.400ms="form.price_label" class="a-input" placeholder="$46.99">
                            @error('form.price_label') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="a-label">Badge</label>
                            <input type="text" wire:model="form.badge_text" class="a-input" placeholder="Best value">
                            @error('form.badge_text') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="a-label">Coupon code</label>
                            <input type="text" wire:model="form.coupon_code" class="a-input uppercase" placeholder="Optional">
                            @error('form.coupon_code') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="a-label">Colour theme</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Models\Offer::THEMES as $key => $label)
                                <button type="button" wire:click="$set('form.theme', '{{ $key }}')" @class(['flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-medium', 'border-tomato-500 ring-2 ring-tomato-100' => $form['theme'] === $key, 'border-cream-300' => $form['theme'] !== $key])>
                                    <span class="size-4 rounded-full {{ $styles[$key][0] }} ring-1 ring-black/10"></span>{{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="a-label">Links to menu item</label>
                        <div class="flex gap-2">
                            <select wire:model="form.menu_item_id" class="a-select">
                                <option value="">— Menu page —</option>
                                @foreach ($this->menuItems as $mi)<option value="{{ $mi->id }}">{{ $mi->name }}</option>@endforeach
                            </select>
                            <button type="button" wire:click="useItemImage" class="a-btn-secondary shrink-0" title="Use this item's photo"><x-icon name="image" class="size-4" /> Use photo</button>
                        </div>
                        @error('form.menu_item_id') <p class="a-error">{{ $message }}</p> @enderror
                    </div>
                    <x-admin.image-input :upload="$upload" :current="$form['image_url']" label="Image" rounded="rounded-full">
                        @if ($upload || $form['image_url'])<button type="button" wire:click="removeImage" class="text-xs font-semibold text-rose-600 hover:underline">Remove image</button>@endif
                    </x-admin.image-input>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="a-label">Starts <span class="font-normal text-slate-400">(optional)</span></label>
                            <input type="datetime-local" wire:model="form.starts_at" class="a-input">
                            @error('form.starts_at') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="a-label">Ends <span class="font-normal text-slate-400">(optional)</span></label>
                            <input type="datetime-local" wire:model="form.ends_at" class="a-input">
                            @error('form.ends_at') <p class="a-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="a-checkbox"> Active</label>
                </form>

                <div>
                    <span class="a-label">Preview</span>
                    <div class="relative flex h-56 items-center overflow-hidden rounded-2xl {{ $bg }} {{ $text }} p-5 shadow-lg">
                        <div class="relative z-10 max-w-[65%]">
                            <p class="font-script text-lg {{ $accent }}">{{ $form['eyebrow'] ?: 'Small heading' }}</p>
                            <p class="font-display text-3xl uppercase leading-none">{{ $form['title'] ?: 'Offer title' }}</p>
                            <p class="mt-1 text-xs opacity-80">{{ $form['subtitle'] }}</p>
                            @if ($form['price_label'])<p class="mt-2 font-display text-2xl {{ $accent }}">{{ $form['price_label'] }}</p>@endif
                        </div>
                        @if ($previewImage)<img src="{{ $previewImage }}" class="absolute -right-8 top-1/2 size-40 -translate-y-1/2 rounded-full object-cover shadow-xl" alt="">@endif
                    </div>
                    <p class="a-hint">Approximate look — the home page uses the same colours.</p>
                </div>
            </div>
            <x-slot:footer>
                <button type="button" wire:click="closeModal" class="a-btn-secondary">Cancel</button>
                <button type="submit" form="offer-form" class="a-btn-primary">{{ $editingId ? 'Save changes' : 'Create offer' }}</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>
