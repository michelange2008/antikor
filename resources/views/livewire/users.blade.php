<div x-data="{ updateMode: @entangle('updateMode'), el: -1 }">

    <x-titres.titre icone="public.svg">Utilisateurs</x-titres.titre>

    <div class="grid gap-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:gap-4">
        <div class="min-w-0">
            @foreach ($users as $user)
                <article wire:key="user-{{ $user->id }}" x-show="el == -1 || el == {{ $loop->index }}"
                    class="my-3 grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 bg-gray-300 px-3 py-2 shadow shadow-gray-700">
                    <div class="contents sm:flex sm:flex-col sm:gap-2">
                        <h2 class="wrap-anywhere text-xl leading-6 font-bold">{{ $user->name }}
                            <span class="block sm:text-lg text-sm font-normal text-gray-700 sm:inline"><span class="hidden sm:inline">(</span>{{ $user->email }}<span class="hidden sm:inline">)</span></span>
                        </h2>
                        @if ($user->roles->isNotEmpty())
                            <ul aria-label="Rôles" class="col-span-2 row-start-2 flex flex-wrap gap-1">
                                @foreach ($user->roles as $role)
                                    <li class="rounded-full bg-teal-50 px-2 py-0.5 font-medium wrap-anywhere text-teal-900">{{ $role->name }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="col-start-2 row-start-1 flex gap-2 [&_button]:m-0 [&_button]:size-12 [&_button]:text-base sm:flex-col sm:gap-1 sm:[&_button]:h-8 sm:[&_button]:w-full sm:[&_button]:py-1 sm:[&_button]:text-sm">
                        <div x-cloak x-show="el == {{ $loop->index }}" wire:click="cancel" x-on:click="el = -1">
                            <x-buttons.secondary-button>
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span class="sr-only sm:not-sr-only">Annuler</span>
                            </x-buttons.secondary-button>
                        </div>

                        <div x-cloak x-show="el != {{ $loop->index }}" wire:click="edit({{ $user->id }})"
                            x-on:click="el = {{ $loop->index }}">
                            <x-buttons.success-button>
                                <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                <span class="sr-only sm:not-sr-only">Modifier</span>
                            </x-buttons.success-button>
                        </div>

                        <div wire:click="delete({{ $user->id }})" wire:confirm>
                            <x-buttons.danger-button>
                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                <span class="sr-only sm:not-sr-only">Supprimer</span>
                            </x-buttons.danger-button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="min-w-0">
            <div class="my-3 p-4 shadow shadow-gray-700 bg-gray-300">

                @if ($updateMode)
                    <h1 class="h3">Modification d'un utilisateur</h1>

                    <form wire:submit="update">
                        <x-forms.input-text-save :id="'id'" name="Nom" :model="'name'" />
                        <x-forms.input-text-save id="nouveau_email" name="Email (non modifiable)" :model="'email'"
                            :disabled="true" />

                        <x-toggle-liste :items="$roles" :liste="$rolesUser" titre="Roles" />

                        <div x-on:click = " el = -1 ">
                            <x-buttons.success-button><i class="fa-solid fa-square-pen"></i> Mettre à
                                jour</x-buttons.success-button>
                        </div>
                    </form>
                @else
                    <h1 class="h3">Ajout d'un utilisateur</h1>

                    <form wire:submit="create">
                        <x-forms.input-text-save id="nouveau" name="Nom" :model="'name'" />
                        <x-forms.input-email-save id="nouveau_email" name="Email" :model="'email'" />
                        <x-toggle-liste :items="$roles" :liste="$rolesUser" titre="Roles" />

                        <x-buttons.success-button><i class="fa-solid fa-square-plus"></i>
                            Enregistrer</x-buttons.success-button>
                    </form>
                @endif

            </div>
        </div>
    </div>
</div>
