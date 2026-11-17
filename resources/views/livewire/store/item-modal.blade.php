<div>
    <div x-data="{ open: $wire.entangle('open') }" x-show="open" x-cloak
         x-init="$watch('open', value => document.documentElement.classList.toggle('overflow-hidden', value))"
         @keydown.escape.window="open = false"
         class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true">
        <div x-show="open" x-transition.opacity class="absolute inset-0 bg-char-950/70 backdrop-blur-sm" @click="open = false"></div>

        @if ($this->item)
            @php($item = $this->item)
            <div x-show="open"
                 x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-8 opacity-0 sm:scale-95"
                 class="relative grid h-[min(92dvh,52rem)] max-h-[92vh] w-full max-w-2xl grid-rows-[minmax(0,1fr)_auto] overflow-clip rounded-t-[2rem] bg-cream-50 shadow-2xl sm:rounded-[2rem]">
                <button type="button" @click="open = false" class="absolute right-4 top-4 z-10 grid size-10 place-items-center rounded-full bg-white/90 text-char-900 shadow hover:bg-white" aria-label="Close customizer">
                    <x-icon name="x" />
                </button>

                <div class="min-h-0 overflow-y-auto overscroll-contain">
                    {{-- Header --}}
                    <div class="splatter relative flex flex-col items-center gap-5 bg-tomato-600 px-6 pb-8 pt-10 text-center text-white sm:flex-row sm:text-left">
                        <div class="size-40 shrink-0 overflow-hidden rounded-full bg-tomato-700 ring-8 ring-white/10 pizza-shadow sm:size-44">
                            @if ($item->image_url)
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="size-full object-cover">
                            @else
                                <div class="grid size-full place-items-center text-saffron-300"><x-icon name="pizza" class="size-16" stroke="1.5" /></div>
                            @endif
                        </div>
                        <div>
                            @if ($item->badge)
                                <span class="chip bg-saffron-400 text-char-900">{{ $item->badge }}</span>
                            @endif
                            <h2 class="display-title mt-2 text-4xl">{{ $item->name }}</h2>
                            @if ($item->description)
                                <p class="mt-2 text-sm leading-relaxed text-white/80">{{ $item->description }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-7 px-6 py-7">
                        {{-- Sizes / variants --}}
                        @if ($item->variants->count() > 1)
                            <fieldset>
                                <legend class="flex w-full items-center justify-between">
                                    <span class="font-display text-xl uppercase tracking-wide text-char-900">Choose size</span>
                                    <span class="chip bg-tomato-50 text-tomato-700">Required</span>
                                </legend>
                                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    @foreach ($item->variants as $variant)
                                        <label wire:key="v-{{ $variant->id }}" class="cursor-pointer">
                                            <input type="radio" wire:model.live="variantId" value="{{ $variant->id }}" class="peer sr-only">
                                            <span class="flex flex-col rounded-2xl border-2 border-cream-300 bg-white px-4 py-3 transition peer-checked:border-tomato-600 peer-checked:bg-tomato-50 peer-focus-visible:ring-4 peer-focus-visible:ring-tomato-100 hover:border-tomato-300">
                                                <span class="text-sm font-semibold text-char-900">{{ $variant->name }}</span>
                                                <span class="text-sm font-medium text-tomato-600">{{ money($variant->price) }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('variant') <p class="field-error">{{ $message }}</p> @enderror
                            </fieldset>
                        @endif

                        {{-- Modifier groups --}}
                        @foreach ($item->modifierGroups as $group)
                            <fieldset wire:key="g-{{ $group->id }}"
                                      @if (! $group->isSingleChoice() && $group->max_selections)
                                          x-data="{ max: {{ $group->max_selections }}, get count() { return ($wire.selected[{{ $group->id }}] || []).length } }"
                                      @endif>
                                <legend class="flex w-full items-center justify-between gap-3">
                                    <span class="font-display text-xl uppercase tracking-wide text-char-900">{{ $group->name }}</span>
                                    <span @class(['chip', 'bg-tomato-50 text-tomato-700' => $group->isRequired(), 'bg-cream-200 text-char-700' => ! $group->isRequired()])>
                                        {{ $group->ruleLabel() }}
                                    </span>
                                </legend>
                                @if (! $group->isSingleChoice() && $group->max_selections)
                                    <p class="mt-1 text-xs text-char-700/70"><span x-text="count"></span> of {{ $group->max_selections }} selected</p>
                                @endif
                                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                    @foreach ($group->modifiers as $modifier)
                                        <label wire:key="m-{{ $modifier->id }}" class="cursor-pointer">
                                            @if ($group->isSingleChoice())
                                                <input type="radio" wire:model.live="selected.{{ $group->id }}" value="{{ $modifier->id }}" class="peer sr-only">
                                            @else
                                                <input type="checkbox" wire:model.live="selected.{{ $group->id }}" value="{{ $modifier->id }}" class="peer sr-only"
                                                       @if ($group->max_selections) x-bind:disabled="count >= max && !($wire.selected[{{ $group->id }}] || []).includes('{{ $modifier->id }}')" @endif>
                                            @endif
                                            <span class="flex items-center justify-between gap-3 rounded-2xl border-2 border-cream-300 bg-white px-4 py-3 text-sm transition peer-checked:border-tomato-600 peer-checked:bg-tomato-50 peer-disabled:cursor-not-allowed peer-disabled:opacity-40 peer-focus-visible:ring-4 peer-focus-visible:ring-tomato-100 hover:border-tomato-300">
                                                <span class="font-medium text-char-900">{{ $modifier->name }}</span>
                                                <span class="shrink-0 text-xs font-semibold text-char-700/70">{{ (float) $modifier->price > 0 ? '+'.money($modifier->price) : 'Free' }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('group_'.$group->id) <p class="field-error">{{ $message }}</p> @enderror
                            </fieldset>
                        @endforeach
                        @error('modifiers') <p class="field-error">{{ $message }}</p> @enderror
                        @error('item') <p class="field-error">{{ $message }}</p> @enderror

                        @if ($item->accepts_special_requests)
                            <div>
                                <label for="instructions" class="font-display text-xl uppercase tracking-wide text-char-900">Special instructions</label>
                                <textarea id="instructions" wire:model="instructions" rows="2" maxlength="250" class="field mt-3 resize-none" placeholder="Allergies, well done, extra sauce..."></textarea>
                                @error('instructions') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Footer --}}
                <div class="flex min-w-0 items-center gap-3 border-t border-cream-200 bg-white px-6 py-4">
                    <div class="inline-flex items-center rounded-full bg-cream-100 p-1">
                        <button type="button" wire:click="decrement" class="grid size-10 place-items-center rounded-full bg-white shadow-sm hover:text-tomato-600" aria-label="Decrease quantity"><x-icon name="minus" class="size-4" /></button>
                        <span class="w-10 text-center font-semibold">{{ $quantity }}</span>
                        <button type="button" wire:click="increment" class="grid size-10 place-items-center rounded-full bg-white shadow-sm hover:text-tomato-600" aria-label="Increase quantity"><x-icon name="plus" class="size-4" /></button>
                    </div>
                    <button type="button" wire:click="addToCart" wire:loading.attr="disabled" class="btn-tomato flex-1">
                        <span wire:loading.remove wire:target="addToCart">Add to order · {{ money($this->unitPrice * $quantity) }}</span>
                        <span wire:loading wire:target="addToCart">Adding…</span>
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>
