<nav aria-label="Navigation principale" class="sticky top-0 z-30 px-2 bg-white border-b border-gray-100 shadow-md shadow-gray-500 dark:bg-gray-800 dark:border-gray-700">
    <!-- Primary Navigation Menu -->

    <div class="flex justify-between h-16">
        <div class="flex min-w-0">
            @hasrole('antikor')
                <div class="flex items-center min-w-0">
                    <a href="{{ route('home') }}" aria-label="Accueil intranet">
                        <img class="ml-2 h-10" src="{{ url('storage/img/icone_AVER.svg') }}" alt="">
                    </a>
                </div>
            @else
                <div class="flex items-center min-w-0">
                    <a href="https://fevec.fr" target="_blank" rel="noopener" title="Site de la FEVEC">
                        <img class="h-12" src="{{ url('storage/img/logo_fevec.png') }}" alt="">
                    </a>
                    <a href="{{ route('front.index') }}" title="Retour à l'accueil">
                        <img class="ml-2 h-10" src="{{ url('storage/img/logo.svg') }}" alt="">
                    </a>
                </div>
            @endhasrole

            <div class="hidden space-x-3 lg:-my-px lg:ml-4 lg:flex 2xl:space-x-8">
                <!-- Navigation Links -->
                @auth
                    <x-nav-link :href="route('home')" :active="request()->routeIs('home')">
                        {{ ucfirst(__('menu.home')) }}
                    </x-nav-link>
                @endauth

                @role('antikor')
                    <x-dropdown-perso id='aroma' :haut="'aromaliste'" :bas="[
                        ['name' => 'produits', 'route' => 'produits'],
                        ['name' => 'preps', 'route' => 'preparations'],
                        ['name' => 'formapreparations', 'route' => 'formapreparations'],
                        ['name' => 'formaproduits', 'route' => 'formaproduits'],
                    ]"></x-dropdown-perso>
                @endrole

                @unlessrole('antikor')
                <x-nav-link :href="route('front.antikor')" wire:navigate :active="request()->routeIs('front.antikor')">
                    {{ ucfirst(__('menu.who')) }}
                </x-nav-link>
                @endunlessrole
                <x-nav-link :href="route('formations.index')" :active="request()->routeIs('formations.index')">
                    {{ ucfirst(__('menu.formations')) }}
                </x-nav-link>

                <x-nav-link :href="route('front.alim')" :active="request()->routeIs('front.alim')">
                    {{ ucfirst(__('menu.alim')) }}
                </x-nav-link>

                <x-nav-link :href="route('front.reproduction')" :active="request()->routeIs('front.reproduction')">
                    {{ ucfirst(__('menu.repro')) }}
                </x-nav-link>

                @role('webmin')
                    <x-dropdown-perso id='admin' :haut="'admin'" :bas="[
                        ['name' => 'users', 'route' => 'users'],
                        ['name' => 'roles', 'route' => 'roles'],
                        ['name' => 'permissions', 'route' => 'permissions'],
                        ['name' => 'aliments', 'route' => 'aliments'],
                        ['name' => 'rations', 'route' => 'rations'],
                    ]"></x-dropdown-perso>
                @endrole

            </div>
        </div>

        <div class="ml-auto flex items-center gap-1">
            @auth
                <details class="relative group" name="navigation" x-data
                    @click.outside="$el.open = false"
                    @keydown.escape.stop="$el.open = false; $refs.account.focus()">
                    <summary x-ref="account" class="flex cursor-pointer list-none items-center gap-1 rounded-md p-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:text-gray-200 [&::-webkit-details-marker]:hidden">
                        <i class="fa-solid fa-user sm:hidden" aria-hidden="true"></i>
                        <span class="max-w-32 truncate max-sm:sr-only 2xl:max-w-52">{{ Auth::user()->name }}</span>
                        <svg class="h-4 w-4 shrink-0 fill-current group-open:rotate-180" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M5 7l5 5 5-5z"/>
                        </svg>
                    </summary>
                    <div class="absolute right-0 z-50 mt-2 w-48 rounded-md bg-white py-1 shadow-lg ring-1 ring-black/5 dark:bg-gray-700">
                        <x-dropdown-link :href="route('profile.edit')">{{ __('profile.Profile') }}</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                                {{ __('auth.Log Out') }}
                            </button>
                        </form>
                    </div>
                </details>
            @else
                <a class="whitespace-nowrap px-2 text-sm" href="{{ route('login') }}">Se connecter</a>
            @endauth

            <details class="lg:hidden" name="navigation" x-data
                @click.outside="$el.open = false"
                @keydown.escape.stop="$el.open = false; $refs.menu.focus()">
                <summary x-ref="menu" aria-label="Menu" class="flex cursor-pointer list-none p-2 [&::-webkit-details-marker]:hidden">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </summary>
                <div class="absolute inset-x-0 top-full max-h-[75vh] overflow-y-auto bg-white py-2 shadow-lg dark:bg-gray-800">
                    @auth
                        <x-responsive-nav-link :href="route('home')">Accueil</x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('profile.edit')">Mon profil</x-responsive-nav-link>
                    @else
                        <x-responsive-nav-link :href="route('front.index')">Accueil</x-responsive-nav-link>
                    @endauth
                    @role('antikor')
                        <p class="px-4 py-2 font-bold">Aromaliste</p>
                        @foreach (['produits' => 'produits', 'preps' => 'preparations', 'formapreparations' => 'formapreparations', 'formaproduits' => 'formaproduits'] as $label => $route)
                            <x-responsive-nav-link :href="route($route)" :active="request()->routeIs($route)">
                                {{ ucfirst(__('menu.'.$label)) }}
                            </x-responsive-nav-link>
                        @endforeach
                    @else
                        <x-responsive-nav-link :href="route('front.antikor')">{{ __('menu.who') }}</x-responsive-nav-link>
                    @endrole
                    @foreach (['formations' => 'formations.index', 'alim' => 'front.alim', 'repro' => 'front.reproduction'] as $label => $route)
                        <x-responsive-nav-link :href="route($route)" :active="request()->routeIs($route)">
                            {{ ucfirst(__('menu.'.$label)) }}
                        </x-responsive-nav-link>
                    @endforeach
                    @role('webmin')
                        <p class="px-4 py-2 font-bold">{{ __('menu.admin') }}</p>
                        @foreach (['users', 'roles', 'permissions', 'aliments', 'rations'] as $route)
                            <x-responsive-nav-link :href="route($route)" :active="request()->routeIs($route)">
                                {{ __('menu.'.$route) }}
                            </x-responsive-nav-link>
                        @endforeach
                    @endrole
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2 text-left">{{ __('auth.Log Out') }}</button>
                        </form>
                    @endauth
                </div>
            </details>
        </div>
    </div>
</nav>
