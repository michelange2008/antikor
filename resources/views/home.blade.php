<x-app-layout>
    <h1 class="h1 my-4">Intranet Antikor</h1>
    <nav aria-label="Raccourcis de l’intranet" class="flex flex-wrap gap-3">
        @role('webmin')
            <a class="btn btn-success" href="{{ route('users') }}">Gérer les utilisateurs</a>
        @endrole
        @role('antikor')
            <a class="btn btn-success" href="{{ route('preparations') }}">Préparations</a>
            <a class="btn btn-success" href="{{ route('produits') }}">Produits</a>
        @endrole
        <a class="btn btn-neutre" href="{{ route('formations.index') }}">Formations</a>
        <a class="btn btn-neutre" href="{{ route('profile.edit') }}">Mon profil</a>
    </nav>
</x-app-layout>
