{{-- Passkeys (huella) of the member: add one on this device, list and delete them (laravel/passkeys routes). --}}
<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Entrar con huella</h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Entrás con la huella, la cara o el PIN del celu, sin escribir nada. Agregala en cada dispositivo que uses.
        </p>
    </header>

    @if ($passkeys->isNotEmpty())
        <ul class="mt-4 divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($passkeys as $passkey)
                <li class="py-3 flex items-center justify-between gap-4">
                    <div class="text-sm">
                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $passkey->authenticator ?? $passkey->name }}</p>
                        <p class="text-gray-600 dark:text-gray-400">
                            {{ $passkey->name }} · agregada el {{ $passkey->created_at->format('d/m/Y') }}
                            @if ($passkey->last_used_at)
                                · usada el {{ $passkey->last_used_at->format('d/m/Y') }}
                            @endif
                        </p>
                    </div>

                    @if ($canDeletePasskeys)
                        <form method="post" action="{{ route('passkey.destroy', $passkey) }}"
                              onsubmit="return confirm('¿Borrar esta huella? No vas a poder entrar con ella.')">
                            @csrf
                            @method('delete')
                            <button type="submit" class="text-sm text-red-600 dark:text-red-400 hover:underline">Borrar</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @unless ($canDeletePasskeys)
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
            Es tu única forma de entrar: para borrarla, agregá antes otra huella o un celular y clave.
        </p>
    @endunless

    <x-input-error class="mt-2" :messages="$errors->get('passkey')" />

    @if (session('status') === 'passkey-registered')
        <p class="mt-2 text-sm text-green-600 dark:text-green-400">Huella agregada.</p>
    @endif

    <div x-data="passkeyAdd" class="mt-4">
        <div x-show="supported">
            <x-secondary-button type="button" x-on:click="run()" x-bind:disabled="loading">
                <span x-show="!loading">Agregar huella en este dispositivo</span>
                <span x-show="loading">Esperando la huella…</span>
            </x-secondary-button>
            <p x-show="error" x-text="error" class="mt-2 text-sm text-red-600 dark:text-red-400"></p>
        </div>
        <p x-show="!supported" class="text-sm text-gray-600 dark:text-gray-400">Este navegador no permite entrar con huella.</p>
    </div>
</section>
