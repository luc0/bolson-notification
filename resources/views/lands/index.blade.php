{{-- resources/views/lands/index.blade.php --}}
@php
    [$availableLands, $unavailableLands] = $lands->partition(fn ($land) => $land->active);

    $sections = [
        ['title' => 'Terrenos en venta', 'subtitle' => null, 'lands' => $availableLands],
        ['title' => 'No disponibles', 'subtitle' => 'Vendidos o dados de baja por la inmobiliaria.', 'lands' => $unavailableLands],
    ];
@endphp
<x-app-layout>
    <div class="min-h-screen">
        <div class="px-4 sm:px-6 lg:px-8 py-6">
            <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100 mb-3">Terrenos en venta en la Comarca Andina</h1>

            {{-- One row of chips that slides sideways: each chip is a link --}}
            <nav class="filter-row mt-2" aria-label="Filtros">
                @foreach($filterChips['cities'] as $chip) <x-filter-chip :chip="$chip" /> @endforeach
                <span class="filter-divider" aria-hidden="true"></span>
                @foreach($filterChips['include_inactive'] as $chip) <x-filter-chip :chip="$chip" /> @endforeach
            </nav>

            <div class="mt-6 space-y-10">
                @forelse(collect($sections)->filter(fn ($section) => $section['lands']->isNotEmpty()) as $section)
                    <section>
                        <div class="mb-3">
                            <div class="flex items-center justify-between gap-3">
                                <h2 @class([
                                    'text-lg font-bold',
                                    'text-gray-900 dark:text-gray-100' => $loop->first,
                                    'text-gray-500 dark:text-gray-400' => !$loop->first,
                                ])>
                                    {{ $section['title'] }}
                                    <span class="text-sm font-medium text-gray-400">({{ $section['lands']->count() }})</span>
                                </h2>
                                @if($loop->first)
                                    <x-sort-menu :options="$filterChips['sort']" />
                                @endif
                            </div>
                            @if($section['subtitle'])
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $section['subtitle'] }}</p>
                            @endif
                        </div>
                        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($section['lands'] as $land)
                                @include('lands.card', ['land' => $land])
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="text-center py-8">
                        <p class="text-gray-600 dark:text-gray-400 text-lg font-medium">No hay terrenos disponibles en este momento.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
