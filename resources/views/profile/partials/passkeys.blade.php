{{-- Passkeys of the member ("con un toque" / "llave de acceso" in the UI): activate this device, list and remove them (laravel/passkeys routes). --}}
<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Entrar con un toque</h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Entrás con el mismo desbloqueo del celu (huella, cara o PIN), sin escribir nada. Tu huella no sale del celu. Activalo en cada dispositivo que uses.
        </p>
    </header>

    @if ($passkeys->isNotEmpty())
        <h3 class="mt-4 text-sm font-medium text-gray-900 dark:text-gray-100">Dispositivos</h3>
        <ul class="mt-1 divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($passkeys as $passkey)
                <li class="py-3 flex items-center justify-between gap-4">
                    <div class="text-sm">
                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $passkey->authenticator ?? $passkey->name }}</p>
                        <p class="text-gray-600 dark:text-gray-400">
                            {{ $passkey->name }} · activado el {{ $passkey->created_at->format('d/m/Y') }}
                            @if ($passkey->last_used_at)
                                · usado el {{ $passkey->last_used_at->format('d/m/Y') }}
                            @endif
                        </p>
                    </div>

                    @if ($canDeletePasskeys)
                        <form method="post" action="{{ route('passkey.destroy', $passkey) }}"
                              onsubmit="return confirm('¿Quitar este dispositivo? No vas a poder entrar con un toque desde ahí.')">
                            @csrf
                            @method('delete')
                            <button type="submit" class="text-sm text-red-600 dark:text-red-400 hover:underline">Quitar</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @unless ($canDeletePasskeys)
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
            Es tu única forma de entrar: para quitarlo, activá antes otro dispositivo o creá una clave.
        </p>
    @endunless

    <x-input-error class="mt-2" :messages="$errors->get('passkey')" />

    @if (session('status') === 'passkey-registered')
        <p class="mt-2 text-sm text-green-600 dark:text-green-400">Dispositivo activado.</p>
    @endif

    <div x-data="passkeyAdd" class="mt-4">
        <div x-show="supported">
            <x-secondary-button type="button" x-on:click="run()" x-bind:disabled="loading">
                <x-spinner x-show="loading" x-cloak class="w-4 h-4 me-2" />
                <span x-show="!loading">Activar en este dispositivo</span>
                <span x-show="loading" x-cloak x-text="leaving ? 'Guardando…' : 'Confirmá en el celu…'"></span>
            </x-secondary-button>
            <p x-show="error" x-text="error" class="mt-2 text-sm text-red-600 dark:text-red-400"></p>
        </div>
        <p x-show="!supported" class="text-sm text-gray-600 dark:text-gray-400">Este navegador no permite entrar con un toque.</p>
    </div>
</section>
