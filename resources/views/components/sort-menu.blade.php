{{-- Sort icon next to the first section title; tapping it lists the sorts. options: label, url, active (sortOptions()).
     The first option is the default: any other one tints the icon so a changed order doesn't go unnoticed. --}}
@props(['options'])

@php
    $current = collect($options)->firstWhere('active', true) ?? $options[0];
    $isCustomSort = $current['url'] !== $options[0]['url'];
@endphp

<x-dropdown align="right" width="w-44">
    <x-slot name="trigger">
        <button type="button" title="Ordenar: {{ $current['label'] }}" aria-label="Ordenar: {{ $current['label'] }}"
                @class([
                    'p-1.5 -m-1.5 rounded-md hover:bg-gray-100 dark:hover:bg-gray-800',
                    'text-blue-600 dark:text-blue-400' => $isCustomSort,
                    'text-gray-500 dark:text-gray-400' => ! $isCustomSort,
                ])>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5 7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
            </svg>
        </button>
    </x-slot>
    <x-slot name="content">
        @foreach($options as $option)
            <x-dropdown-link :href="$option['url']" :class="$option['active'] ? 'flex justify-between font-semibold' : ''" :aria-current="$option['active'] ? 'true' : null">
                {{ $option['label'] }}
                @if($option['active']) <span class="text-blue-600 dark:text-blue-400" aria-hidden="true">✓</span> @endif
            </x-dropdown-link>
        @endforeach
    </x-slot>
</x-dropdown>
