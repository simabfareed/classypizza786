<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Admin sign in' }} · {{ settings('store_name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-char-900">
    <div class="relative flex min-h-full items-center justify-center overflow-hidden px-4 py-12">
        <div class="pointer-events-none absolute -right-40 -top-40 size-[34rem] rounded-full bg-tomato-600/25 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-48 -left-32 size-[30rem] rounded-full bg-saffron-400/10 blur-3xl"></div>
        <div class="relative w-full max-w-md">
            {{ $slot }}
        </div>
    </div>
    <x-admin.toasts />
</body>
</html>
