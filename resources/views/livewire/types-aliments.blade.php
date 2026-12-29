<div x-data="{ editMode: @entangle('editMode') }">
    <x-titres.titre icone="aliment.svg">{{ $titre }}</x-titres.titre>
    <div class="flex flex-row justify-end">
        <x-buttons.navigate-button route="/intranet/aliments" libelle="Retour aux aliments" fa="rotate-left"/>
    </div>

    <x-forms.input-error :messages="$errors->all()" class="my-2" />
    <form id="new-item" wire:submit="store"></form>
    <table class="w-full">
        <thead class="text-white bg-brique-900">
            @foreach ($libelles as $libelle)
                <th class="py-3 border border-gray-400">{{ $libelle }}</th>
            @endforeach
        </thead>
        <tbody>
            @foreach ($altypes as $type)
                <tr>
                    <td class="p-2 border border-gray-400">
                        <p class="py-2" x-show="editMode != {{ $type->id }}">{{ $type->nom }}</p>
                        <input
                            class="block px-0.5 mt-0 w-full border-0 border-b-2 border-gray-200 focus:ring-0 focus:border-black"
                            x-show="editMode == {{ $type->id }}" type="text" wire:model="editItem.nom">
                    </td>

                    <td class="p-2 text-center border border-gray-400" style="background-color: {{ $type->couleur }}">
                        <input x-show="editMode == {{ $type->id }}" type="color" wire:model="editItem.couleur">

                    </td>

                    <td class="p-2 text-center border border-gray-400">{{ $type->aliments_count }}</td>

                    <td class="p-2 text-center border border-gray-400">
                        <i x-show="editMode != {{ $type->id }}"
                            class="block cursor-pointer text-vert-900 fa-regular fa-pen-to-square"
                            wire:click="edit({{ $type->id }})"></i>
                        <i x-show="editMode == {{ $type->id }}"
                            class="block cursor-pointer fa-regular fa-floppy-disk" wire:click="update()"></i>
                    </td>

                    <td class="p-2 text-center border border-gray-400">
                        @if ($type->aliments_count == 0)
                            <i class="text-brique-700 fa-solid fa-trash" wire:click="destroy({{ $type->id }})"
                                wire:confirm="Confirmer la suppression ?"></i>
                        @endif
                    </td>
                </tr>
            @endforeach
                <tr>
                    <td class="text-center border border-gray-500">
                        <input
                            class="block px-1 mt-0 w-full border-0 border-b-2 border-gray-200 focus:ring-0 focus:border-black"
                            type="text" form="new-item" wire:model="nouvelItem.nom" placeholder="Nom du nouveau type" required>
                    </td>

                    <td class="text-center border border-gray-500">
                        <input class="px-1 w-full h-10" type="color" form="new-item" wire:model="nouvelItem.couleur">
                    </td>
                    <td class="text-center border border-gray-500"></td>
                    <td class="text-center border border-gray-500 text-vert">
                        <button type="submit" form="new-item" aria-label="Ajouter">
                            <i class="fa-solid fa-square-plus"></i>
                        </button>
                    </td>
                    <td class="text-center border border-gray-500"></td>
                </tr>
        </tbody>
    </table>
</div>
