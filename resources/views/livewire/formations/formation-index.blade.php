<div>
    @role('antikor')
        <a class="btn btn-success" href="{{ route('formations.create') }}">
            <i class="fa-solid fa-square-plus" aria-hidden="true"></i> Ajouter
        </a>
    @endrole

    <x-titres.titre icone="formations_light.svg">@lang('titres.liste_formations')</x-titres.titre>

    <x-formations.liste-formations :formations="$formations" route="formations.show" />
</div>
