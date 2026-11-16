@php
    $links = [
        ['label' => 'Home', 'route' => 'home', 'active' => request()->routeIs('home')],
        ['label' => 'Menu', 'route' => 'menu', 'active' => request()->routeIs('menu')],
        ['label' => 'Track Order', 'route' => 'orders.track', 'active' => request()->routeIs('orders.*')],
        ['label' => 'Contact', 'route' => 'contact', 'active' => request()->routeIs('contact')],
    ];
@endphp
<header x-data="{ menuOpen: false }" class="relative z-40 bg-tomato-600">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" wire:navigate aria-label="{{ settings('store_name') }} home">
            <x-logo />
        </a>

        <nav class="hidden items-center gap-8 lg:flex" aria-label="Main">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" wire:navigate
                   @class([
                       'swoosh text-sm font-medium transition hover:text-saffron-300',
                       'text-saffron-300 after:!opacity-100' => $link['active'],
                       'text-white/90 after:opacity-0' => ! $link['active'],
                   ])>{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2 sm:gap-3">
            @auth
                @unless (auth()->user()->canAccessAdmin())
                    <a href="{{ route('account') }}" wire:navigate
                       class="grid size-10 place-items-center rounded-full text-white transition hover:bg-white/10"
                       title="My account">
                        <x-icon name="user" />
                        <span class="sr-only">My account</span>
                    </a>
                @endunless
            @else
                <a href="{{ route('login') }}" wire:navigate class="grid size-10 place-items-center rounded-full text-white transition hover:bg-white/10" title="Sign in">
                    <x-icon name="user" />
                    <span class="sr-only">Sign in</span>
                </a>
            @endauth

            <livewire:store.cart-button />

            <span class="mx-1 hidden h-6 w-px bg-white/25 sm:block"></span>

            <a href="{{ route('menu') }}" wire:navigate class="btn-saffron btn-sm hidden sm:inline-flex">
                <x-icon name="pizza" class="size-4" /> Order now
            </a>

            <button type="button" class="grid size-10 place-items-center rounded-full text-white hover:bg-white/10 lg:hidden"
                    @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-label="Toggle menu">
                <x-icon name="menu" x-show="!menuOpen" />
                <x-icon name="x" x-show="menuOpen" x-cloak />
            </button>
        </div>
    </div>

    {{-- Mobile navigation --}}
    <div x-show="menuOpen" x-cloak x-transition.opacity.duration.150ms @click.outside="menuOpen = false"
         class="absolute inset-x-0 top-full border-t border-white/10 bg-tomato-700 shadow-xl lg:hidden">
        <nav class="mx-auto flex max-w-7xl flex-col px-4 py-3 sm:px-6" aria-label="Mobile">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}" wire:navigate @click="menuOpen = false"
                   @class(['rounded-xl px-4 py-3 font-medium', 'bg-white/10 text-saffron-300' => $link['active'], 'text-white' => ! $link['active']])>
                    {{ $link['label'] }}
                </a>
            @endforeach
            @guest
                <a href="{{ route('login') }}" wire:navigate class="rounded-xl px-4 py-3 font-medium text-white">Sign in / Register</a>
            @endguest
            <a href="{{ route('menu') }}" wire:navigate class="btn-saffron mt-2">Order now</a>
        </nav>
    </div>
</header>
