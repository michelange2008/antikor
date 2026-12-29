@props(['title'])
<x-app-layout>
    <div class="mx-auto max-w-6xl px-2 py-8 sm:px-5 sm:py-12">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                @unless (request()->routeIs('home'))
                    <a class="mb-3 inline-flex items-center gap-2 text-sm font-semibold text-vert-900 hover:underline" href="{{ route('home') }}">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Accueil intranet
                    </a>
                @endunless
                <h1 class="text-3xl font-semibold text-bleu-900 sm:text-4xl">{{ $title }}</h1>
            </div>
            {{ $actions ?? '' }}
        </header>
        {{ $slot }}
    </div>
</x-app-layout>
