<x-intranet.page title="Intranet Antikor">
    <x-slot:actions>
        <div class="flex gap-5 font-semibold text-vert-900">
            <a class="hover:underline" href="{{ route('formations.index') }}">Formations</a>
            <a class="hover:underline" href="{{ route('profile.edit') }}">Mon profil</a>
        </div>
    </x-slot:actions>
    <nav aria-label="Rubriques de l’intranet" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @role('antikor')
            <x-intranet.card :href="route('administration')" title="Administration" icon="fa-users-gear" color="bg-indigo-50 text-indigo-800">
                Gérer les comptes utilisateurs et les données d’alimentation.
            </x-intranet.card>
        @endrole
        @hasanyrole(\App\Models\User::INTRANET_ROLES)
            <x-intranet.card :href="route('aroma')" title="Phytothérapie" icon="fa-seedling">
                Consulter les produits et retrouver les préparations des formations.
            </x-intranet.card>
        @endhasanyrole
        <x-intranet.card :href="route('front.alim')" title="Alimentation" icon="fa-wheat-awn" color="bg-amber-50 text-amber-800">
            Calculer les apports en minéraux et en vitamines.
        </x-intranet.card>
        <x-intranet.card :href="route('front.reproduction')" title="Reproduction" icon="fa-venus" color="bg-rose-50 text-rose-800">
            Explorer le cycle ovarien de la vache avec l’animation interactive.
        </x-intranet.card>
        <x-intranet.card :href="route('qualite-lait')" title="Qualité du lait" icon="fa-droplet" color="bg-sky-50 text-sky-800">
            Retrouver les formations sur la santé de la mamelle et la qualité du lait.
        </x-intranet.card>
    </nav>
</x-intranet.page>
