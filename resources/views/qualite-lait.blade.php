<x-intranet.page title="Qualité du lait">
    <h2 class="mb-4 text-xl font-semibold text-bleu-900">Formations associées</h2>
    <div class="grid gap-5 sm:grid-cols-2">
        @forelse ($formations as $formation)
            <a href="{{ route('formations.show', $formation) }}" class="rounded-2xl border bg-white p-6 shadow-sm hover:border-vert-500">
                <h3 class="text-xl font-semibold text-bleu-900">{{ $formation->name }}</h3>
                <p class="text-gray-600">{{ $formation->subname }}</p>
                <p class="mt-3">{{ $formation->contexte }}</p>
                <span class="mt-4 inline-block font-semibold text-vert-900">Voir le programme <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
            </a>
        @empty
            <p>Aucune formation sur la qualité du lait n’est disponible pour le moment.</p>
        @endforelse
    </div>
    <a class="mt-6 inline-block text-vert-900 underline" href="{{ route('formations.index') }}">Toutes les formations</a>
</x-intranet.page>
