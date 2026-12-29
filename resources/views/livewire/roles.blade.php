<div>
    <x-titres.titre icone="formations_light.svg">Rôles</x-titres.titre>
    <div class="my-5 grid gap-5 md:grid-cols-2">
        @foreach ($roles as $role)
            <section class="rounded-xl border bg-white p-5">
                <h2 class="h2">{{ $role->name }}</h2>
                <p class="my-3">{{ $role->name === 'antikor'
                    ? 'Administration du site, gestion des comptes et modification des contenus.'
                    : 'Consultation des contenus et utilisation des outils de calcul.' }}</p>
                @if ($role->name === 'fevec')
                    <p class="mb-3">Gestion des aliments, des types d’aliments et des stades de récolte.</p>
                @endif
                <h3 class="font-semibold">Utilisateurs</h3>
                <p>{{ $role->users->pluck('name')->join(', ') ?: 'Aucun utilisateur' }}</p>
            </section>
        @endforeach
    </div>
    <a class="text-vert-900 underline" href="{{ route('users') }}">Attribuer un rôle à un utilisateur</a>
</div>
