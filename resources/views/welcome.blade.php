<x-guest-layout>

    <div class="flex flex-col min-h-screen bg-neutral-700">

        <div class="relative bg-center bg-neutral-400 dark:bg-neutral-900">


            @if (Route::has('login'))
                <div class="flex top-0 justify-between items-center px-6 py-3 text-right">
                    <img class="w-48 dark:invert" src="{{ url('storage/img/logo.svg') }}" alt="Logo Antikor">
                    @auth
                        <a href="{{ route('home') }}"
                            class="font-semibold text-gray-600 md:text-lg hover:text-black dark:text-neutral-400 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-xs focus:outline-red-500">Intranet</a>
                    @else
                        <a href="{{ route('login') }}"
                            class="font-semibold text-gray-600 md:text-lg hover:text-black dark:text-gray-400 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-xs focus:outline-red-500">Connexion</a>
                    @endauth
                  </div>
              @endif
            </div>

        <header class="px-4 pt-5 text-center text-white">
            <h1 class="h1 font-bold">Antikor, SCOP de vétérinaires ruraux</h1>
            <p class="mt-2">Dans la Drôme, nous accompagnons les éleveurs de bovins, d’ovins et de caprins.</p>
        </header>

        <div class="flex flex-row flex-wrap justify-center content-center p-1 pb-8 m-auto">
            @foreach ($datas as $data)
                <div class="m-5 text-gray-100 basis-1/4 hover:underline">
                    <a class="flex flex-col items-center" href="{{ route($data->url) }}{{ isset($data->ancre) ? '#'.$data->ancre : '' }}">
                        <img class="m-1 w-64 max-w-sm hover:shadow-xl"
                            src="{{ url('storage/img/' . $data->img) }}" alt="">
                        <p class="">{{ $data->texte }} </p>
                    </a>
                </div>
            @endforeach
        </div>

    </div>

</x-guest-layout>
