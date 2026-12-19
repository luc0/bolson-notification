{{-- resources/views/houses/index.blade.php --}}
@php
    [$availableHouses, $unavailableHouses] = $houses->partition(fn ($house) => $house->active);

    $sections = [
        ['title' => 'Casas en venta', 'subtitle' => null, 'houses' => $availableHouses],
        ['title' => 'No disponibles', 'subtitle' => 'Vendidas o dadas de baja por la inmobiliaria.', 'houses' => $unavailableHouses],
    ];
@endphp
<x-app-layout>
    <div class="min-h-screen">
        <div class="px-4 sm:px-6 lg:px-8 py-6">
            <div class="mb-3 flex items-baseline justify-between gap-3">
                <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">Casas en venta en la Comarca Andina</h1>
                <x-sort-menu :options="$filterChips['sort']" />
            </div>

            {{-- One row of chips that slides sideways: each chip is a link --}}
            <nav class="filter-row mt-2" aria-label="Filtros">
                @foreach($filterChips['cities'] as $chip) <x-filter-chip :chip="$chip" /> @endforeach
                <span class="filter-divider" aria-hidden="true"></span>
                @foreach($filterChips['include_inactive'] as $chip) <x-filter-chip :chip="$chip" /> @endforeach
            </nav>

            <div class="mt-8 space-y-10">
                @forelse(collect($sections)->filter(fn ($section) => $section['houses']->isNotEmpty()) as $section)
                    <section>
                        <div class="mb-6">
                            <h2 @class([
                                'text-2xl font-bold',
                                'text-gray-900 dark:text-gray-100' => $loop->first,
                                'text-gray-500 dark:text-gray-400' => !$loop->first,
                            ])>
                                {{ $section['title'] }}
                                <span class="text-base font-medium text-gray-400">({{ $section['houses']->count() }})</span>
                            </h2>
                            @if($section['subtitle'])
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $section['subtitle'] }}</p>
                            @endif
                        </div>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($section['houses'] as $house)
                                @include('houses.card', ['house' => $house])
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="text-center py-8">
                        <p class="text-gray-600 dark:text-gray-400 text-lg font-medium">No hay casas disponibles en este momento.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
