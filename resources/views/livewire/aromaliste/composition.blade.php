<div>
    <div class="sticky top-0 z-20 p-3 bg-brique-900/80 text-white flex flex-row justify-between items-center">
        <p class="h3">{{ ucfirst($preparation->name) }}</p>
        <button type="button" wire:click="closeEdit" aria-label="Fermer la composition">
            <i aria-hidden="true" class="fa-regular fa-rectangle-xmark text-xl"></i>
        </button>
    </div>

    <form wire:submit.prevent class="p-3">
        @if ($errors->any())
            <p role="alert" class="my-2 text-brique-900">{{ $errors->first() }}</p>
        @endif
        <p class="my-2">Saisissez 0 pour retirer un produit.</p>
        <div class="flex flex-row justify-between">
        </div>

        <table class="w-full my-3">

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
                                            wire:key = "{{ $produit->id }}"
                                            wire:model.live.change = "liste_produits.{{$produit->id}}"
                                            >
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
                                                name="quantites[{{ $produit->id }}]"
                                                wire:key = "{{ $produit->id }}"
                                                wire:model.live.change = "liste_produits.{{$produit->id}}"
                                                >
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

</div>
