<x-app-layout>

    <x-titres.titre :class="'mt-5'" icone="modify_light.svg">{{ ucfirst($preparation->name) }}</x-titres.titre>
    <x-titres.titre2 :class="'mb-5'">Modification de la composition</x-titres.titre2>

    <x-flash></x-flash>
    <form action="{{ route('composition.update', $preparation) }}" method="POST">
        @if ($errors->any())
            <p role="alert" class="my-2 text-brique-900">{{ $errors->first() }}</p>
        @endif
        <p class="my-2">Saisissez 0 pour retirer un produit.</p>
        @csrf
        <div class="flex flex-row justify-between">
            <div>
                <x-buttons.success-button><x-icones.save :collapse="true"/> Enregistrer</x-buttons.success-button>
                <x-buttons.reset-button><x-icones.reset :collapse="true" /> Réinitialiser</x-buttons.reset-button>
            </div>
            <div>
                <a href="{{ route('preparations') }}">
                    <x-buttons.secondary-button><x-icones.return collapse="true" /> Retour aux préparations</x-buttons.secondary-button>
                </a>
            </div>
        </div>

        <table class="w-full my-3">
            <thead>
                <tr class="bg-amber-900 text-white text-left">
                    <th class="py-3 px-2">Nom</th>
                    <th class="py-3 px-2">Quantité</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($types as $type)
                    @foreach ($produits as $produit)
                        @if ($produit->phytotype_id == $type->id)
                            @if ($preparation->produits->contains($produit))
                                <tr class="bg-slate-200 hover:bg-slate-300 font-bold">
                                    <td class="p-3 flex gap-3">
                                        <img class="w-6"
                                            src="{{ url('storage/img/produits/' . $produit->phytotype->icone) }}"
                                            alt="{{ $produit->phytotype->icone }}">

                                        {{ $produit->name }}
                                    </td>
                                    <td class="">
                                        <input
                                            class="border-0 bg-transparent hover:bg-slate-100 focus:bg-slate-100 w-32 text-right sm:text-left"
                                            type="number" min="0" max="999999.99" step="0.01" required aria-label="Quantité de {{ $produit->name }}" id="{{ $produit->id }}" name="quantites[{{ $produit->id }}]"
                                            value="{{ $preparation->produits->where('id', $produit->id)->first()->pivot->quantite }}">
                                        <span
                                            class="sm:-ml-16 collapse sm:visible">{{ $produit->phytounite->abbreviation }}</span>
                                    </td>

                                </tr>
                            @endif
                        @endif
                    @endforeach
                @endforeach

                @foreach ($types as $type)
                    @foreach ($produits as $produit)
                        @if ($produit->phytotype_id == $type->id)
                            @if (!$preparation->produits->contains($produit))
                                <tr class=" hover:bg-slate-300">
                                    <td class="p-3 flex gap-3">
                                        <img class="w-6 grayscale"
                                            src="{{ url('storage/img/produits/' . $produit->phytotype->icone) }}"
                                            alt="{{ $produit->phytotype->icone }}">

                                        {{ $produit->name }}
                                    </td>
                                    <td>
                                        <div>
                                            <input
                                                class="border-0 bg-transparent hover:bg-slate-100 focus:bg-slate-100 w-32 text-right sm:text-left"
                                                type="number" min="0" max="999999.99" step="0.01" required aria-label="Quantité de {{ $produit->name }}" id="{{ $produit->id }}"
                                                name="quantites[{{ $produit->id }}]" value=0>
                                            <span class="sm:-ml-16">{{ $produit->phytounite->abbreviation }}</span>
                                        </div>
                                    </td>

                                </tr>
                            @endif
                        @endif
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </form>

</x-app-layout>
