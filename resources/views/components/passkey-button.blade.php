{{-- Big "con un toque" (passkey) button. Needs an Alpine passkey component (resources/js/passkeys.js) in x-data.
     note: what the system prompt will say, so the unknown "llave de acceso" doesn't scare. --}}
@props(['hint' => null, 'note' => null])

<div x-show="supported" {{ $attributes }}>
    <button type="button"
            x-on:click="run()"
            x-bind:disabled="loading"
            class="w-full inline-flex justify-center items-center gap-2 px-4 py-3 bg-indigo-600 border border-transparent rounded-md font-semibold text-base text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:opacity-60 transition ease-in-out duration-150">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" x-show="!loading" class="w-6 h-6" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.864 4.243A7.5 7.5 0 0 1 19.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 0 0 4.5 10.5a7.464 7.464 0 0 1-1.15 3.993m1.989 3.559A11.209 11.209 0 0 0 8.25 10.5a3.75 3.75 0 1 1 7.5 0c0 .527-.021 1.049-.064 1.565M12 10.5a14.94 14.94 0 0 1-3.6 9.75m6.633-4.596a18.666 18.666 0 0 1-2.485 5.33" />
        </svg>
        <x-spinner x-show="loading" x-cloak class="w-6 h-6" />
        <span x-show="!loading">{{ $slot }}</span>
        <span x-show="loading" x-cloak x-text="leaving ? 'Entrando…' : 'Confirmá en el celu…'"></span>
    </button>

    @if ($hint)
        <p class="mt-2 text-sm text-center text-gray-600 dark:text-gray-400">{{ $hint }}</p>
    @endif

    @if ($note)
        <p class="mt-1 text-xs text-center text-gray-500 dark:text-gray-500">{{ $note }}</p>
    @endif

    <p x-show="error" x-text="error" class="mt-2 text-sm text-center text-red-600 dark:text-red-400"></p>
</div>
