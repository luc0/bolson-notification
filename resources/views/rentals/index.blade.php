{{-- resources/views/rentals/index.blade.php --}}
<x-app-layout>
    <div class="min-h-screen">
        {{-- Contenido principal --}}
        <div class="px-4 sm:px-6 lg:px-8 py-6">
            <h1 class="sr-only">Alquileres en la Comarca Andina</h1>

                @if($freePlanDelayDays !== null)
                    <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
                        <p>Sin suscripción activa ves los alquileres publicados hace {{ $freePlanDelayDays }} días o más.</p>
                        @if($hiddenRecentCount > 0)
                            <p class="mt-1 font-medium">Hay {{ $hiddenRecentCount }} {{ $hiddenRecentCount === 1 ? 'alquiler nuevo' : 'alquileres nuevos' }} de los últimos {{ $freePlanDelayDays }} días que no estás viendo.</p>
                        @endif
                        <p class="mt-1">Pedinos renovar tu suscripción para verlos al instante y recibir los avisos.</p>
                    </div>
                @endif


                @if($canEnableNotifications)
                    {{-- resources/js/push.js shows it only when this browser is not subscribed yet. --}}
                    <button id="enablePush" hidden class="btn-primary mb-4 inline-flex items-center">Activar notificaciones!</button>
                @endif

                {{-- One row of chips (each one a link); the rest in the "Filtros" sheet --}}
                <nav class="filter-row mt-2" aria-label="Filtros">
                    <x-filter-sheet :count="$moreFiltersCount" :results="$rentals->count()">
                        <x-filter-group title="Tipo">
                            @foreach($filterChips['uses'] as $chip) <x-filter-chip :chip="$chip" fragment="filtros" /> @endforeach
                        </x-filter-group>
                        <x-filter-group title="Precio">
                            @foreach($filterChips['price'] as $chip) <x-filter-chip :chip="$chip" fragment="filtros" /> @endforeach
                        </x-filter-group>
                        <x-filter-group title="Ambientes">
                            @foreach($filterChips['rooms'] as $chip) <x-filter-chip :chip="$chip" fragment="filtros" /> @endforeach
                        </x-filter-group>
                        <x-filter-group title="Más">
                            @foreach($filterChips['gas'] as $chip) <x-filter-chip :chip="$chip" fragment="filtros" /> @endforeach
                            @foreach($filterChips['include_inactive'] as $chip) <x-filter-chip :chip="$chip" fragment="filtros" /> @endforeach
                        </x-filter-group>
                    </x-filter-sheet>
                    <span class="filter-divider" aria-hidden="true"></span>
                    @foreach($filterChips['cities'] as $chip) <x-filter-chip :chip="$chip" /> @endforeach
                </nav>

                {{-- Incluir la vista de listado de alquileres --}}
                @include('rentals.list')
            </div>
        </div>
    </div>

</x-app-layout>
