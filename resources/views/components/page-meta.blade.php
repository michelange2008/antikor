@php
    $formation = request()->route('formation');
    [$titre, $description] = match (request()->route()?->getName()) {
        'front.index' => ['Vétérinaires ruraux dans la Drôme', 'La SCOP Antikor accompagne les éleveurs de ruminants dans la Drôme. Découvrez l’équipe, ses formations et ses outils pour le troupeau.'],
        'front.antikor' => ['La coopérative et son équipe', 'Rencontrez les vétérinaires d’Antikor et découvrez leur travail avec les éleveurs, de la phytothérapie à la formation.'],
        'front.alim' => ['Alimentation minérale', 'Accédez aux outils de calcul des besoins et des apports en macroéléments, oligoéléments et vitamines.'],
        'front.parasitisme' => ['Parasitisme au pâturage', 'Consultez la fiche Antikor sur la maîtrise raisonnée des strongles gastro-intestinaux en élevage.'],
        'front.reproduction' => ['Cycle ovarien de la vache', 'Explorez les étapes du cycle ovarien de la vache avec une animation interactive.'],
        'formations.index' => ['Formations pour les éleveurs', 'Parcourez les formations proposées par Antikor et consultez les programmes, les durées et les espèces concernées.'],
        'formations.show' => [$formation instanceof App\Models\Formation ? $formation->name : 'Détail de la formation', 'Programme, objectifs pédagogiques et modalités de la formation proposée par Antikor.'],
        'macros.outil' => ['Macroéléments et ration', 'Comparez les apports de la ration et les besoins en calcium et en phosphore de votre troupeau.'],
        'oligos.outil' => ['Oligoéléments et vitamines', 'Comparez les apports du minéral et les besoins en oligoéléments et vitamines selon votre atelier.'],
        'oligos.dosages' => ['Dosages des oligoéléments', 'Retrouvez les informations sur les analyses disponibles par oligoélément ou vitamine.'],
        'oligos.avertissement' => ['Limites du calcul des apports', 'Lisez les précautions d’emploi avant d’utiliser le calculateur d’oligoéléments et de vitamines.'],
        'home' => ['Intranet', null],
        'administration' => ['Administration', null],
        'aroma' => ['Phytothérapie', null],
        'qualite-lait' => ['Qualité du lait', null],
        'login' => ['Connexion', null],
        default => ['Espace personnel', null],
    };
@endphp
<title>{{ $titre }} | Antikor</title>
@if ($description)
    <meta name="description" content="{{ $description }}">
@else
    <meta name="robots" content="noindex">
@endif
