@php($store = settings())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · '.$store->get('store_name') : $store->get('store_name').' — Pizza, Wings & Donair in Calgary' }}</title>
    <meta name="description" content="{{ $store->get('store_name') }} — fresh pizza, wings, donair and combos in Calgary. Order online for pickup or delivery.">
    <meta name="theme-color" content="#b8361b">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" x-data>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full focus:bg-white focus:px-4 focus:py-2">Skip to content</a>

    @if (filled($store->get('announcement')))
        <div class="bg-char-900 px-4 py-2 text-center text-xs font-medium tracking-wide text-cream-100">
            <x-icon name="megaphone" class="mr-1.5 inline size-3.5 -translate-y-px text-saffron-400" />
            {{ $store->get('announcement') }}
        </div>
    @endif

    @include('partials.header')

    <main id="main">
        {{ $slot }}
    </main>

    @include('partials.footer')

    <livewire:store.cart-drawer />
    <livewire:store.item-modal />

    @include('partials.toasts')
</body>
</html>
