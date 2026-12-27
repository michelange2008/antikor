<x-app-layout>
    <h1 class="h1 my-4">La coopérative Antikor</h1>
    <div class="my-3 lg:grid lg:grid-cols-3 lg:gap-3">
        @foreach ($datas as $key => $data)
            <section id="{{ $key }}" class="mb-3 flex scroll-mt-24 flex-col gap-2 lg:mb-0">
                <h2 class="bg-vert-900 p-3 text-xl font-bold text-white">{{ $data->titre }}</h2>
                <img class="w-full" src="{{ url('storage/img/antikor/' . $data->photo) }}" alt="">
                <p>{{ $data->texte->p1 }}</p>
                <p>{{ $data->texte->p2 }}</p>
            </section>
        @endforeach
        @include('antikor.equipe')
        @include('antikor.formations')
        @include('antikor.partenaires')
    </div>
</x-app-layout>
