@props(['eyebrow' => null, 'title'])
{{-- Red page header with torn bottom edge, used on inner pages. --}}
<section class="torn-bottom splatter -mt-px bg-tomato-600 pb-20 pt-10 text-center text-white" style="background-size: 700px; background-position: 90% 0;">
    <div class="mx-auto max-w-4xl px-4">
        @if ($eyebrow)
            <p class="font-script text-3xl text-saffron-400">{{ $eyebrow }}</p>
        @endif
        <h1 class="display-title text-6xl sm:text-7xl">{{ $title }}</h1>
        {{ $slot }}
    </div>
</section>
