@php
    $store = settings();
    $hours = app(\App\Services\StoreHours::class);
    $isOpen = $hours->isOpen();
    $themes = [
        'red' => ['bg-tomato-600 text-white', 'text-saffron-300', 'bg-saffron-400 text-char-900'],
        'gold' => ['bg-saffron-400 text-char-900', 'text-tomato-600', 'bg-tomato-600 text-white'],
        'brown' => ['bg-espresso-700 text-white', 'text-saffron-300', 'bg-saffron-400 text-char-900'],
        'cream' => ['bg-cream-50 text-char-900', 'text-tomato-600', 'bg-tomato-600 text-white'],
        'green' => ['bg-basil-600 text-white', 'text-saffron-200', 'bg-white text-basil-700'],
        'dark' => ['bg-char-900 text-white', 'text-saffron-300', 'bg-saffron-400 text-char-900'],
    ];
@endphp
<div>
    {{-- ================= HERO ================= --}}
    <section class="torn-bottom splatter relative -mt-px overflow-hidden bg-tomato-600 pb-24 text-white" style="background-position: 85% 20%; background-size: 900px;">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 pt-8 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pt-14">
            <div class="relative z-10 animate-fade-up text-center lg:text-left">
                <p class="font-script text-4xl text-saffron-400 sm:text-5xl">{{ $store->get('hero_eyebrow') }}</p>
                <h1 class="display-title mt-2 text-[4.2rem] text-white sm:text-8xl xl:text-[7.5rem]">{{ $store->get('hero_title') }}</h1>
                <p class="mx-auto mt-5 max-w-md text-lg font-light text-white/85 lg:mx-0">{{ $store->get('hero_subtitle') }}</p>

                <div class="mt-8 flex flex-wrap items-center justify-center gap-3 lg:justify-start">
                    <a href="{{ route('menu') }}" wire:navigate class="btn-saffron px-8">Order now</a>
                    <a href="{{ route('menu', ['category' => 'combos']) }}" wire:navigate class="btn border-2 border-white/30 text-white hover:border-white hover:bg-white/10">See combo deals</a>
                </div>

                <ul class="mt-10 flex flex-wrap justify-center gap-x-6 gap-y-3 text-sm text-white/85 lg:justify-start">
                    <li class="inline-flex items-center gap-2">
                        <span @class(['size-2 rounded-full', 'bg-basil-500 shadow-[0_0_0_4px_rgb(106_164_67/0.3)]' => $isOpen, 'bg-saffron-400' => ! $isOpen])></span>
                        {{ $isOpen ? 'Open now · '.$hours->todayLabel() : 'Closed now — order ahead' }}
                    </li>
                    @if ($store->bool('pickup_enabled'))
                        <li class="inline-flex items-center gap-2"><x-icon name="store" class="size-4 text-saffron-300" /> Pickup in {{ $store->get('pickup_eta') }} min</li>
                    @endif
                    @if ($store->bool('delivery_enabled'))
                        <li class="inline-flex items-center gap-2"><x-icon name="truck" class="size-4 text-saffron-300" /> Delivery available</li>
                    @endif
                </ul>
            </div>

            <div class="relative mx-auto w-full max-w-[34rem] sm:pt-14">
                {{-- Handwritten note + doodle arrow --}}
                @if (filled($store->get('hero_note')))
                    <div class="absolute -top-6 right-0 z-10 hidden max-w-[19rem] -rotate-3 text-right sm:block">
                        <p class="font-script text-2xl leading-tight text-white">{{ $store->get('hero_note') }}</p>
                        <svg viewBox="0 0 60 50" class="ml-auto mr-24 h-9 w-11 text-saffron-300" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                            <path d="M50 4C48 22 30 34 10 40"/><path d="M18 30 9 40l13 3"/>
                        </svg>
                    </div>
                @endif

                <div class="relative aspect-square">
                    <div class="absolute inset-[6%] rounded-full bg-tomato-800/40 blur-2xl"></div>
                    @if ($this->heroItem?->image_url)
                        <img src="{{ $this->heroItem->image_url }}" alt="Fresh {{ $this->heroItem->name }} pizza from {{ $store->get('store_name') }}"
                             class="pizza-shadow relative size-full animate-spin-slow rounded-full object-cover ring-[14px] ring-tomato-700/60">
                    @endif

                    {{-- Floating garnish --}}
                    <svg class="absolute -left-2 top-[18%] w-16 animate-float text-basil-500 sm:w-20" viewBox="0 0 64 40" aria-hidden="true">
                        <path d="M4 30C14 4 44 -2 60 8 46 30 22 40 4 30Z" fill="currentColor"/><path d="M6 29C24 22 40 14 58 9" stroke="#44702a" stroke-width="2" fill="none"/>
                    </svg>
                    <svg class="absolute bottom-[12%] right-[2%] w-14 animate-float text-basil-600 [animation-delay:-3s] sm:w-16" viewBox="0 0 64 40" aria-hidden="true">
                        <path d="M60 30C50 4 20 -2 4 8 18 30 42 40 60 30Z" fill="currentColor"/><path d="M58 29C40 22 24 14 6 9" stroke="#2f5a1d" stroke-width="2" fill="none"/>
                    </svg>
                    <span class="absolute bottom-[4%] left-[14%] size-10 animate-float rounded-full bg-tomato-500 shadow-lg ring-4 ring-tomato-400/60 [animation-delay:-1.5s]" aria-hidden="true"></span>
                    <span class="absolute right-[10%] top-[8%] size-6 animate-float rounded-full bg-saffron-300 shadow [animation-delay:-4s]" aria-hidden="true"></span>

                    <div class="absolute -bottom-3 left-1/2 flex -translate-x-1/2 items-center gap-3 whitespace-nowrap rounded-full bg-white px-5 py-3 text-char-900 shadow-xl sm:left-auto sm:right-[6%] sm:translate-x-0">
                        <span class="grid size-9 place-items-center rounded-full bg-saffron-400"><x-icon name="flame" class="size-5" /></span>
                        <span class="text-left leading-tight">
                            <span class="block text-[11px] font-semibold uppercase tracking-wider text-char-700/70">Pizzas from</span>
                            <span class="block font-display text-xl">{{ money($this->pizzasFrom) }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= MENU CATEGORIES ================= --}}
    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
        <h2 class="section-title swoosh mx-auto block w-fit">Classy Pizza Menu</h2>

        <div class="scrollbar-none -mx-4 mt-8 flex snap-x gap-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:mt-12 sm:grid sm:grid-cols-4 sm:overflow-visible sm:px-0 sm:pb-4 lg:grid-cols-7">
            @foreach ($this->categories as $category)
                <a href="{{ route('menu', ['category' => $category->slug]) }}" wire:navigate wire:key="cat-{{ $category->id }}"
                   @class([
                       'group flex min-h-36 w-32 shrink-0 snap-start flex-col items-center justify-center gap-2 rounded-3xl px-3 pb-2 pt-3 text-center shadow-card transition duration-300 hover:-translate-y-1 hover:bg-tomato-600 sm:min-h-0 sm:w-auto sm:gap-3 sm:pb-5 sm:pt-6',
                       'bg-tomato-600' => $loop->first,
                       'bg-white' => ! $loop->first,
                   ])>
                    <span class="size-20 overflow-hidden rounded-full bg-cream-200 ring-4 ring-cream-100 transition duration-500 group-hover:rotate-12">
                        @if ($category->image_url)
                            <img src="{{ $category->image_url }}" alt="" class="size-full object-cover" loading="lazy">
                        @else
                            <span class="grid size-full place-items-center text-tomato-600"><x-icon name="utensils" class="size-8" /></span>
                        @endif
                    </span>
                    <span @class([
                        'flex min-h-[2.5em] items-center justify-center font-display text-sm uppercase tracking-wide transition group-hover:text-white',
                        'text-white' => $loop->first,
                        'text-char-900' => ! $loop->first,
                    ])>{{ $category->name }}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ================= PROMO GRID ================= --}}
    <section id="deals" class="mx-auto max-w-7xl scroll-mt-8 px-4 pb-14 pt-6 sm:px-6 sm:py-14 lg:px-8">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-1 sm:gap-5 lg:grid-cols-12">
            {{-- Pickup & delivery hotline --}}
            <div class="splatter relative isolate overflow-hidden rounded-3xl bg-tomato-600 p-3 text-white sm:p-8 lg:col-span-5" style="background-size: 520px; background-position: -40px 20px;">
                <div class="absolute -bottom-10 -left-10 -z-10 hidden size-52 rounded-full bg-tomato-700/70 sm:block"></div>
                <x-icon name="truck" class="absolute bottom-8 left-8 -z-10 hidden size-28 text-saffron-400 sm:block" stroke="1.4" />
                <div class="text-left sm:ml-auto sm:max-w-[15rem]">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-saffron-300">Pickup &amp; delivery</p>
                    <h3 class="display-title mt-2 text-3xl sm:text-5xl">Fast &amp; Fresh</h3>
                    <p class="mt-3 text-xs text-white/80 sm:text-sm">Order online and pick up in {{ $store->get('pickup_eta') }} minutes, or get it delivered hot to your door.</p>
                    <p class="mt-4 text-[10px] font-bold uppercase tracking-[0.2em] text-saffron-300 sm:mt-6 sm:text-[11px]">Hotline</p>
                    <a href="{{ $store->telLink() }}" class="whitespace-nowrap font-display text-lg tracking-wide hover:text-saffron-300 sm:text-3xl">{{ $store->get('phone_primary') }}</a>
                </div>
            </div>

            {{-- Build your own --}}
            <div class="relative isolate overflow-hidden rounded-3xl bg-saffron-400 p-3 text-char-900 sm:p-8 lg:col-span-7">
                <div class="relative z-10 max-w-xs">
                    <h3 class="display-title text-3xl leading-[0.95] text-char-900 sm:text-5xl">Make pizza <br><span class="text-tomato-600">your way</span></h3>
                    <ol class="mt-3 space-y-1 font-display text-sm uppercase tracking-wide sm:mt-5 sm:space-y-1.5 sm:text-lg">
                        <li><span class="text-tomato-600">1.</span> Pick your size</li>
                        <li><span class="text-tomato-600">2.</span> Choose your toppings</li>
                        <li><span class="text-tomato-600">3.</span> We bake it fresh</li>
                    </ol>
                    @if ($this->buildYourOwn)
                        <button type="button" @click="$dispatch('open-item', { id: {{ $this->buildYourOwn->id }} })" class="btn-tomato btn-sm mt-4 px-3 text-[10px] sm:mt-6 sm:px-4 sm:text-xs">Build yours <x-icon name="arrow-right" class="size-4" /></button>
                    @endif
                </div>
                @if ($this->buildYourOwn?->image_url)
                    <img src="{{ $this->buildYourOwn->image_url }}" alt="" class="pizza-shadow absolute -right-5 top-1/2 size-10 -translate-y-1/2 rounded-full object-cover ring-4 ring-saffron-300 sm:-right-6 sm:size-80 sm:ring-8" loading="lazy">
                @endif
            </div>

            {{-- Offers from the admin panel --}}
            @foreach ($this->offers as $offer)
                @php([$bg, $accent, $button] = $themes[$offer->theme] ?? $themes['red'])
                <div wire:key="offer-{{ $offer->id }}" class="relative isolate flex h-full min-h-48 flex-col overflow-hidden rounded-3xl p-3 sm:min-h-72 sm:p-7 lg:col-span-4 {{ $bg }}">
                    @if ($offer->price_label)
                        <span class="absolute left-2 top-2 grid size-12 -rotate-12 place-items-center rounded-full bg-saffron-400 text-center leading-none text-char-900 shadow-lg sm:left-5 sm:top-5 sm:size-20">
                            <span><span class="block text-[8px] font-bold uppercase sm:text-[10px]">Only</span><span class="font-display text-sm sm:text-2xl">{{ $offer->price_label }}</span></span>
                        </span>
                    @endif
                    <div @class(['relative z-10', 'ml-auto max-w-[62%] text-right sm:max-w-[58%]' => $offer->price_label, 'max-w-[62%]' => ! $offer->price_label])>
                        @if ($offer->eyebrow)
                            <p class="font-script text-base sm:text-xl {{ $accent }}">{{ $offer->eyebrow }}</p>
                        @endif
                        <h3 class="display-title text-2xl sm:text-4xl">{{ $offer->title }}</h3>
                        @if ($offer->subtitle)
                            <p class="mt-2 text-xs opacity-80 sm:text-sm">{{ $offer->subtitle }}</p>
                        @endif
                    </div>
                    <div class="relative z-10 mt-auto flex max-w-[75%] flex-wrap items-center gap-1 pt-4 sm:max-w-[70%] sm:gap-2 sm:pt-6">
                        @if ($offer->menuItem)
                            <button type="button" @click="$dispatch('open-item', { id: {{ $offer->menu_item_id }} })" class="btn btn-sm px-2 text-[9px] sm:px-4 sm:text-xs {{ $button }}">Order now</button>
                        @endif
                        @if ($offer->badge_text)
                            <span class="chip bg-black/15">{{ $offer->badge_text }}</span>
                        @endif
                    </div>
                    @if ($offer->image_url)
                        <img src="{{ $offer->image_url }}" alt="" class="absolute -bottom-16 -right-12 size-44 rounded-full object-cover shadow-2xl ring-8 ring-white/10" loading="lazy">
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- ================= BEST SELLERS ================= --}}
    <section class="torn-top bg-white pb-20 pt-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="section-title swoosh mx-auto block w-fit">Our Best Sellers</h2>
            <div class="mt-14 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
                @foreach ($this->bestSellers as $item)
                    <x-menu-card :item="$item" :highlight="$loop->index === 1" wire:key="best-{{ $item->id }}" />
                @endforeach
            </div>
            <div class="mt-10 text-center">
                <a href="{{ route('menu') }}" wire:navigate class="btn-dark btn-sm px-6">View full menu</a>
            </div>
        </div>
    </section>

    {{-- ================= GUARANTEE BAND ================= --}}
    <section class="torn-both relative -mt-8 overflow-hidden bg-char-900 py-28 text-white">
        <img src="{{ asset('images/site/dark-pizza.jpg') }}" alt="" class="absolute inset-0 size-full object-cover object-right opacity-90" loading="lazy">
        <div class="absolute inset-0 bg-gradient-to-r from-char-900 via-char-900/85 to-transparent"></div>
        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-lg">
                <p class="font-script text-3xl text-saffron-400">{{ $store->get('guarantee_eyebrow') }}</p>
                <h2 class="display-title mt-1 text-6xl sm:text-7xl">{{ $store->get('guarantee_title') }}</h2>
                <p class="mt-4 text-white/75">{{ $store->get('guarantee_text') }}</p>
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('menu') }}" wire:navigate class="btn-saffron">Start your order</a>
                    <a href="{{ route('orders.track') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-semibold text-white/80 hover:text-white">
                        Track an order <x-icon name="arrow-right" class="size-4" />
                    </a>
                </div>
                <dl class="mt-12 grid max-w-md grid-cols-3 gap-4 border-t border-white/10 pt-6">
                    <div><dt class="text-xs uppercase tracking-wider text-white/50">Pickup</dt><dd class="font-display text-2xl">{{ $store->get('pickup_eta') }}<span class="text-sm"> min</span></dd></div>
                    <div><dt class="text-xs uppercase tracking-wider text-white/50">Menu items</dt><dd class="font-display text-2xl">{{ $this->categories->sum('menu_items_count') }}+</dd></div>
                    <div><dt class="text-xs uppercase tracking-wider text-white/50">Made</dt><dd class="font-display text-2xl">Fresh</dd></div>
                </dl>
            </div>
        </div>
    </section>

    {{-- ================= TESTIMONIALS ================= --}}
    @if ($this->testimonials->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:px-8">
            <h2 class="section-title swoosh mx-auto block w-fit">What Our Customers Say</h2>
            <div class="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->testimonials as $testimonial)
                    <figure wire:key="t-{{ $testimonial->id }}" @class([
                        'card h-full p-6 transition duration-300 hover:rotate-0',
                        'lg:-rotate-2' => $loop->index % 3 === 0,
                        'lg:translate-y-6 lg:rotate-1' => $loop->index % 3 === 1,
                        'lg:-rotate-1' => $loop->index % 3 === 2,
                    ])>
                        <div class="flex items-center gap-3">
                            @if ($testimonial->image_url)
                                <img src="{{ $testimonial->image_url }}" alt="" class="size-12 rounded-full object-cover" loading="lazy">
                            @else
                                <span class="grid size-12 place-items-center rounded-full bg-tomato-100 font-display text-lg text-tomato-700">{{ mb_substr($testimonial->name, 0, 1) }}</span>
                            @endif
                            <figcaption>
                                <p class="font-display text-lg uppercase tracking-wide text-char-900">{{ $testimonial->name }}</p>
                                <p class="flex gap-0.5 text-saffron-400" aria-label="{{ $testimonial->rating }} out of 5 stars">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <x-icon name="star" class="size-3.5 {{ $i <= $testimonial->rating ? 'fill-current' : 'text-cream-300' }}" />
                                    @endfor
                                </p>
                            </figcaption>
                        </div>
                        <blockquote class="mt-4 text-sm leading-relaxed text-char-700">“{{ $testimonial->content }}”</blockquote>
                        @if ($testimonial->location)
                            <p class="mt-3 text-xs text-char-700/60">{{ $testimonial->location }}</p>
                        @endif
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= SUBSCRIBE ================= --}}
    <section class="mx-auto max-w-3xl px-4 pb-24 pt-16 text-center sm:px-6">
        <h2 class="display-title text-4xl text-tomato-600 sm:text-6xl">Subscribe &amp; get <span class="text-saffron-500">the deals</span></h2>
        <p class="mt-3 text-sm text-char-700">Be the first to hear about new menu items, promotions and much more.</p>
        <livewire:store.newsletter-form />
    </section>
</div>
