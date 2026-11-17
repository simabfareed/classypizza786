@php
    $user = auth()->user();
    $activeOrders = \App\Models\Order::active()->count();
    $nav = [
        ['Overview', [
            ['admin.dashboard', 'Dashboard', 'dashboard', 'admin.dashboard'],
            ['admin.orders.index', 'Orders', 'receipt', 'admin.orders.*', $activeOrders],
            ['admin.customers', 'Customers', 'users', 'admin.customers'],
        ]],
        ['Menu', [
            ['admin.menu.items', 'Menu Items', 'pizza', 'admin.menu.items'],
            ['admin.menu.modifiers', 'Options & Toppings', 'sliders', 'admin.menu.modifiers'],
            ['admin.categories', 'Categories', 'layers', 'admin.categories'],
        ]],
        ['Marketing', [
            ['admin.offers', 'Offers & Deals', 'megaphone', 'admin.offers'],
            ['admin.coupons', 'Coupons', 'ticket', 'admin.coupons'],
            ['admin.testimonials', 'Testimonials', 'quote', 'admin.testimonials'],
            ['admin.subscribers', 'Subscribers', 'mail', 'admin.subscribers'],
        ]],
        ['Store', array_values(array_filter([
            $user->isAdmin() ? ['admin.settings', 'Store Settings', 'settings', 'admin.settings'] : null,
            $user->isAdmin() ? ['admin.team', 'Team', 'shield', 'admin.team'] : null,
            ['admin.profile', 'My Profile', 'user', 'admin.profile'],
        ]))],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ isset($title) ? $title.' · ' : '' }}Admin · {{ settings('store_name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="h-full" x-data="{ sidebar: false }">
<div class="min-h-full lg:pl-72">
    {{-- Mobile backdrop --}}
    <div x-cloak x-show="sidebar" x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-40 bg-char-950/60 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col overflow-y-auto overscroll-contain bg-char-900 transition-transform duration-200 lg:translate-x-0"
           :class="sidebar && 'translate-x-0'">
        <div class="flex h-16 shrink-0 items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}" wire:navigate><x-logo compact /></a>
            <button type="button" class="a-icon-btn text-white/60 hover:bg-white/10 hover:text-white lg:hidden" @click="sidebar = false">
                <x-icon name="x" />
            </button>
        </div>

        <nav class="flex-1 space-y-6 px-3 py-4">
            @foreach ($nav as [$section, $links])
                <div>
                    <p class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/35">{{ $section }}</p>
                    <div class="space-y-1">
                        @foreach ($links as $link)
                            <a href="{{ route($link[0]) }}" wire:navigate @class(['a-nav-link', 'is-active' => request()->routeIs($link[3])])>
                                <x-icon :name="$link[2]" class="size-[18px]" />
                                <span class="flex-1">{{ $link[1] }}</span>
                                @if (! empty($link[4]))
                                    <span class="rounded-full bg-saffron-400 px-2 py-0.5 text-[11px] font-bold text-char-900">{{ $link[4] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <a href="{{ route('home') }}" target="_blank" class="a-nav-link">
                <x-icon name="external" class="size-[18px]" /> View website
            </a>
        </nav>

        {{-- Business information (kept at the bottom of the sidebar) --}}
        <div class="m-3 shrink-0 rounded-2xl bg-white/5 p-4 text-xs text-white/60 ring-1 ring-white/10">
            <div class="flex items-center justify-between">
                <p class="font-semibold text-white">{{ settings('store_name') }}</p>
                @if (settings()->bool('accepting_orders'))
                    <span class="flex items-center gap-1 text-[10px] font-semibold uppercase text-basil-500"><span class="size-1.5 rounded-full bg-basil-500"></span>Online</span>
                @else
                    <span class="flex items-center gap-1 text-[10px] font-semibold uppercase text-rose-400"><span class="size-1.5 rounded-full bg-rose-400"></span>Paused</span>
                @endif
            </div>
            <p class="mt-2 flex gap-2"><x-icon name="map-pin" class="mt-0.5 size-3.5 shrink-0" />{{ settings()->fullAddress() }}</p>
            <p class="mt-1.5 flex gap-2"><x-icon name="phone" class="mt-0.5 size-3.5 shrink-0" />{{ settings('phone_primary') }}</p>
        </div>
    </aside>

    {{-- Top bar --}}
    <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-cream-200 bg-white/85 px-4 backdrop-blur sm:px-6 lg:px-8">
        <button type="button" class="a-icon-btn lg:hidden" @click="sidebar = true"><x-icon name="menu" /></button>
        <p class="hidden text-xs text-slate-500 sm:block">{{ now()->format('l, F j · g:i A') }}</p>

        <div class="ml-auto flex items-center gap-2">
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" wire:navigate class="a-icon-btn relative" title="Pending orders">
                <x-icon name="bell" class="size-[18px]" />
                @if ($activeOrders)
                    <span class="absolute right-1 top-1 size-2 rounded-full bg-tomato-600 ring-2 ring-white"></span>
                @endif
            </a>

            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="flex items-center gap-2.5 rounded-xl py-1 pl-1 pr-2 transition hover:bg-cream-100">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-tomato-600 text-xs font-bold text-white">{{ $user->initials() }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block text-xs font-semibold leading-tight text-char-900">{{ $user->name }}</span>
                        <span class="block text-[11px] capitalize leading-tight text-slate-500">{{ $user->role }}</span>
                    </span>
                    <x-icon name="chevron-down" class="size-4 text-slate-400" />
                </button>
                <div x-cloak x-show="open" x-transition.origin.top.right class="absolute right-0 mt-2 w-52 overflow-hidden rounded-xl border border-cream-200 bg-white py-1 shadow-lg">
                    <a href="{{ route('admin.profile') }}" wire:navigate class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-cream-50"><x-icon name="user" class="size-4" /> My profile</a>
                    <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-2 px-4 py-2 text-sm hover:bg-cream-50"><x-icon name="external" class="size-4" /> View website</a>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-cream-100">
                        @csrf
                        <button class="flex w-full items-center gap-2 px-4 py-2 text-sm text-rose-600 hover:bg-rose-50"><x-icon name="logout" class="size-4" /> Sign out</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        {{ $slot }}
    </main>
</div>

<x-admin.toasts />
</body>
</html>
