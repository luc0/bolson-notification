{{-- "Ordenar: Más nuevos ▾": one line instead of a row of chips. options: label, url, active (sortOptions()). --}}
@props(['options'])

@php($current = collect($options)->firstWhere('active', true) ?? $options[0])

<x-dropdown align="right" width="w-44">
    <x-slot name="trigger">
        <button type="button" class="inline-flex items-center gap-1 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100">
            <span class="text-gray-400 dark:text-gray-500">Ordenar:</span> {{ $current['label'] }}
            <span class="text-xs" aria-hidden="true">▾</span>
        </button>
    </x-slot>
    <x-slot name="content">
        @foreach($options as $option)
            <x-dropdown-link :href="$option['url']" :class="$option['active'] ? 'font-semibold text-blue-600 dark:text-blue-400' : ''" :aria-current="$option['active'] ? 'true' : null">{{ $option['label'] }}</x-dropdown-link>
        @endforeach
    </x-slot>
</x-dropdown>
