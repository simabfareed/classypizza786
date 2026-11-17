<div>
    <x-page-hero eyebrow="Fresh from our oven" title="Our Menu">
        <p class="mx-auto mt-3 max-w-xl text-white/80">Specialty pizzas, combos, wings, donair and more — pick your favourites and order for pickup or delivery.</p>
    </x-page-hero>

    {{-- Category tabs + search --}}
    <div class="sticky top-0 z-30 border-b border-cream-200 bg-cream-100/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-3 sm:px-6 md:flex-row md:items-center lg:px-8">
            <div class="scrollbar-none -mx-4 flex flex-1 gap-2 overflow-x-auto px-4 md:mx-0 md:px-0">
                <button type="button" wire:click="$set('category', '')"
                        @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-tomato-600 text-white shadow-pop' => $category === '', 'bg-white text-char-700 hover:bg-cream-200' => $category !== ''])>
                    All
                </button>
                @foreach ($this->categories as $cat)
                    <button type="button" wire:click="selectCategory('{{ $cat->slug }}')" wire:key="tab-{{ $cat->id }}"
                            @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-tomato-600 text-white shadow-pop' => $category === $cat->slug, 'bg-white text-char-700 hover:bg-cream-200' => $category !== $cat->slug])>
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>
            <label class="relative block md:w-72">
                <span class="sr-only">Search the menu</span>
                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-char-700/40" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search pizzas, wings…" class="field rounded-full py-2.5 pl-11">
            </label>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 pb-24 pt-10 sm:px-6 lg:px-8" wire:loading.class="opacity-60" wire:target="category,search,selectCategory">
        @forelse ($this->sections as $section)
            <section wire:key="section-{{ $section->id }}" id="{{ $section->slug }}" class="scroll-mt-28 pt-10 first:pt-0">
                <div class="flex flex-col items-center text-center">
                    <h2 class="section-title swoosh">{{ $section->label ?: $section->name }}</h2>
                    @if ($section->description)
                        <p class="mt-6 max-w-lg text-sm text-char-700/70">{{ $section->description }}</p>
                    @endif
                </div>
                <div class="mt-10 grid grid-cols-2 gap-x-3 gap-y-5 sm:gap-x-4 sm:gap-y-6 lg:grid-cols-4">
                    @foreach ($section->menuItems as $item)
                        <x-menu-card :item="$item" wire:key="item-{{ $item->id }}" class="rounded-3xl bg-white/60" />
                    @endforeach
                </div>
            </section>
        @empty
            <div class="card mx-auto max-w-md p-10 text-center">
                <div class="mx-auto grid size-16 place-items-center rounded-full bg-cream-200 text-tomato-600"><x-icon name="search" class="size-7" /></div>
                <p class="mt-4 font-display text-2xl uppercase">No matches</p>
                <p class="mt-1 text-sm text-char-700/70">We couldn't find anything for “{{ $search }}”.</p>
                <button type="button" wire:click="clearFilters" class="btn-tomato btn-sm mt-6">Show full menu</button>
            </div>
        @endforelse
    </div>
</div>
