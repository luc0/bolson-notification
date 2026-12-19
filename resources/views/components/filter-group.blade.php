{{-- A titled group of chips inside the filter sheet. --}}
@props(['title'])

<fieldset>
    <legend class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $title }}</legend>
    <div class="flex flex-wrap gap-1.5">{{ $slot }}</div>
</fieldset>
