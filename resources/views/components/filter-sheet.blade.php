{{-- "Filtros (n)" chip that opens a sheet from the bottom (centered on desktop) with the filters that don't fit the row.
     The chips inside are links ending in #filtros: the page reloads with the filter applied and the sheet open again.
     count: active filters inside; results: how many listings the current filters show. --}}
@props(['count' => 0, 'results'])

<div x-data="{
        open: window.location.hash === '#filtros',
        close() {
            this.open = false;
            history.replaceState(null, '', window.location.pathname + window.location.search);
        },
    }"
     x-effect="document.body.classList.toggle('overflow-hidden', open)"
     x-on:keydown.escape.window="close()"
     class="contents">
    <button type="button" x-on:click="open = true" @class(['filter-chip gap-1', 'filter-chip-active' => $count > 0])>
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
        </svg>
        Filtros @if($count) ({{ $count }}) @endif
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end sm:items-center justify-center" role="dialog" aria-modal="true" aria-label="Filtros">
            <div x-show="open" x-transition.opacity x-on:click="close()" class="absolute inset-0 bg-black/40"></div>

            <div x-show="open"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="translate-y-full sm:translate-y-0 sm:opacity-0"
                 x-transition:enter-end="translate-y-0 sm:opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="translate-y-0 sm:opacity-100"
                 x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0"
                 class="relative w-full sm:max-w-lg max-h-[85vh] flex flex-col rounded-t-2xl sm:rounded-2xl bg-white dark:bg-gray-800 shadow-xl">
                <div class="flex items-center justify-between px-5 pt-4 pb-2">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">Filtros</h2>
                    <button type="button" x-on:click="close()" class="p-1 -m-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="overflow-y-auto px-5 pb-4 space-y-4">
                    {{ $slot }}
                </div>

                <div class="border-t border-gray-200 dark:border-gray-700 px-5 py-3">
                    <button type="button" x-on:click="close()" class="w-full rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                        Ver {{ $results }} {{ $results === 1 ? 'resultado' : 'resultados' }}
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
