@php($store = settings())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $pageTitle = isset($title) ? $title.' · '.$store->get('store_name') : $store->get('store_name').' — Pizza, Wings & Donair in Calgary';
        $pageDescription = $metaDescription ?? match (request()->path()) {
            'menu' => 'See the Classy Pizza 786 menu in Calgary: loaded, donair, pepperoni and meat lover pizzas from $13.99, wings, combos and more. Order online for pickup or delivery.',
            'contact' => 'Visit Classy Pizza 786 at 6-4527 8 Ave SE, Calgary, AB T2A 0A7. Open daily 10 AM–11 PM. Call +1 (587) 470-5778 for pickup or delivery orders.',
            default => $store->get('store_name').' in Calgary: fresh pizza, wings and donair made to order. Order online for pickup in 20-25 minutes or delivery. Open daily 10 AM–11 PM at 6-4527 8 Ave SE. Call +1 (587) 470-5778.',
        };
        $noindex = $noindex ?? request()->is('track', 'login', 'register', 'checkout', 'account', 'orders/*', 'admin', 'admin/*', 'forgot-password', 'reset-password/*');
        $canonicalUrl = 'https://classypizza786.ca'.(request()->path() === '/' ? '/' : '/'.request()->path());
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    @if (! empty($noindex))
        <meta name="robots" content="noindex, follow">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $store->get('store_name') }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="https://classypizza786.ca/images/site/dark-pizza.jpg">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="https://classypizza786.ca/images/site/dark-pizza.jpg">
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "Restaurant",
        "name": "Classy Pizza 786",
        "url": "https://classypizza786.ca",
        "telephone": "+1-587-470-5778",
        "email": "classypizza7867@gmail.com",
        "servesCuisine": ["Pizza", "Wings", "Donair"],
        "priceRange": "$$",
        "hasMenu": "https://classypizza786.ca/menu",
        "address": {
            "@@type": "PostalAddress",
            "streetAddress": "6-4527 8 Ave SE",
            "addressLocality": "Calgary",
            "addressRegion": "AB",
            "postalCode": "T2A 0A7",
            "addressCountry": "CA"
        },
        "openingHoursSpecification": {
            "@@type": "OpeningHoursSpecification",
            "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
            "opens": "10:00",
            "closes": "23:00"
        },
        "sameAs": [
            "https://facebook.com/classypizza786",
            "https://instagram.com/classypizza786"
        ]
    }
    </script>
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
