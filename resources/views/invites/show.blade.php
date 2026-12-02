{{-- Sign up from an invite (members:invite): opening it creates nothing, the member picks how to sign in. --}}
<x-guest-layout>
    @if (! $invite)
        <h1 class="text-lg font-medium text-gray-900 dark:text-gray-100">Esta invitación ya no sirve</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Ya se usó o se venció. Pedile otra a quien te la mandó.</p>
        <p class="mt-4 text-sm">
            <a class="underline text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100" href="{{ route('login') }}">¿Ya tenés cuenta? Entrá</a>
        </p>
    @else
        <h1 class="text-lg font-medium text-gray-900 dark:text-gray-100">Te invitaron a Alquileres Comarca</h1>
        <p class="mt-2 mb-6 text-sm text-gray-600 dark:text-gray-400">
            Tu cuenta va a ser <span class="font-medium text-gray-900 dark:text-gray-100">{{ $invite->alias }}</span>: un nombre al azar, sin datos tuyos.
        </p>

        <div x-data="passkeySignUp(@js(route('invites.passkey.options', $token)), @js(route('invites.passkey', $token)))">
            <x-passkey-button
                hint="Usás el mismo desbloqueo del celu (huella, cara o PIN) y no tenés que recordar ninguna clave."
                note="El celu te va a preguntar si querés crear una llave de acceso: tocá Continuar.">
                Crear cuenta con un toque
            </x-passkey-button>

            <div x-show="supported" class="my-6 flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
                <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
                o con usuario y clave
                <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
            </div>
        </div>

        <form method="POST" action="{{ route('invites.store', $token) }}">
            @csrf

            <x-input-error :messages="$errors->get('invite')" class="mb-4" />

            {{-- Read-only, with autocomplete="username" so the browser saves it with the password. --}}
            <div>
                <x-input-label for="username" value="Usuario" />
                <x-text-input id="username" class="block mt-1 w-full bg-gray-100 dark:bg-gray-800" type="text" name="username" :value="$invite->alias" readonly autocomplete="username" />
            </div>

            <div class="mt-4">
                <x-input-label for="password" :value="__('Contraseña')" />
                <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="mt-4">
                <x-input-label for="password_confirmation" :value="__('Confirmar contraseña')" />
                <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end mt-4">
                <x-primary-button>Crear cuenta</x-primary-button>
            </div>
        </form>
    @endif
</x-guest-layout>
