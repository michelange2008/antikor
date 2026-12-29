<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('profile.Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <section class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <h2 class="text-lg font-medium">Clés d’accès</h2>
                @passkeyBrowser
                    <p class="mt-1 mb-3 text-sm text-gray-600">Connectez-vous avec le déverrouillage de votre appareil.</p>
                @else
                    <p class="mt-1 mb-3 text-sm text-gray-600">Sous Firefox pour Linux, utilisez le lien par courriel. Vous pouvez toujours révoquer vos clés ici.</p>
                @endpasskeyBrowser
                <a class="underline text-teal-800" href="{{ route('profile.passkeys') }}">Gérer mes clés d’accès</a>
            </section>
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
