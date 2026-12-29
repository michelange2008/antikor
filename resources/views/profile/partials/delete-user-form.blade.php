<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('profile.Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('profile.Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <x-buttons.danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('profile.Delete Account') }}</x-buttons.danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                {{ __('profile.Are you sure you want to delete your account?') }}
            </h2>

            <div class="mt-6">
                <x-forms.input-label for="confirmation" value="Saisissez SUPPRIMER pour confirmer cette action définitive." />
                <x-forms.text-input id="confirmation" name="confirmation" class="mt-1 w-full" required autocomplete="off" />
                <x-forms.input-error :messages="$errors->userDeletion->get('confirmation')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-buttons.secondary-button x-on:click="$dispatch('close')">
                    {{ __('commun.Cancel') }}
                </x-secondary-button>

                <x-buttons.danger-button class="ml-3">
                    {{ __('profile.Delete Account') }}
                </x-buttons.danger-button>
            </div>
        </form>
    </x-modal>
</section>
