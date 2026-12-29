<x-intranet.page title="Administration">
    <x-intranet.card :href="route('users')" title="Utilisateurs" icon="fa-users">
        Créer, modifier ou supprimer des comptes et attribuer un rôle à chaque utilisateur.
    </x-intranet.card>
    <h2 class="mb-4 mt-8 text-xl font-semibold text-bleu-900">Données d’alimentation</h2>
    <nav aria-label="Données d’alimentation" class="flex flex-wrap gap-4">
        @foreach (['aliments' => 'Aliments', 'rations' => 'Rations', 'types' => 'Types d’aliments', 'stades' => 'Stades de récolte'] as $route => $label)
            <a class="rounded-lg border bg-white px-4 py-3 font-semibold text-vert-900 hover:underline" href="{{ route($route) }}">{{ $label }}</a>
        @endforeach
    </nav>
</x-intranet.page>
