<x-intranet.page title="Phytothérapie">
    <nav aria-label="Outils de phytothérapie" class="grid gap-5 sm:grid-cols-2">
        <x-intranet.card :href="route('produits')" title="Produits" icon="fa-flask">
            Consulter le catalogue des produits.
        </x-intranet.card>
        <x-intranet.card :href="route('preparations')" title="Préparations" icon="fa-mortar-pestle">
            Consulter les préparations et leur composition.
        </x-intranet.card>
        <x-intranet.card :href="route('formapreparations')" title="Formations – Préparations" icon="fa-clipboard-list">
            Retrouver les préparations à réaliser pour chaque formation.
        </x-intranet.card>
        <x-intranet.card :href="route('formaproduits')" title="Formations – Produits" icon="fa-scale-balanced">
            Calculer les quantités de produits selon le nombre de stagiaires.
        </x-intranet.card>
    </nav>
</x-intranet.page>
