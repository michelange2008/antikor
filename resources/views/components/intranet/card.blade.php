@props(['href', 'title', 'icon', 'color' => 'bg-teal-50 text-vert-900'])
<a href="{{ $href }}" class="group flex min-w-0 flex-col rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-vert-500 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-vert-700 sm:p-6">
    <div class="mb-4 flex items-center justify-between" aria-hidden="true">
        <span class="grid size-12 place-items-center rounded-xl text-xl {{ $color }}">
            <i class="fa-solid {{ $icon }}"></i>
        </span>
        <i class="fa-solid fa-arrow-right text-gray-400 group-hover:text-vert-700 motion-safe:transition-transform motion-safe:group-hover:translate-x-1"></i>
    </div>
    <h2 class="text-xl font-semibold text-bleu-900 group-hover:text-vert-900">{{ $title }}</h2>
    <p class="mt-1 text-gray-600">{{ $slot }}</p>
</a>
