<x-guest-layout :tagline="false">
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div x-data="passkeyLogin">
        <x-passkey-button>Entrar con un toque</x-passkey-button>

        <div x-show="supported" class="my-6 flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
            <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
            o con usuario y clave
            <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
        </div>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Username: the alias ("Coihue 4821") or the phone (LoginRequest) -->
        <div>
            <x-input-label for="login" value="Usuario" class="sr-only" />
            <x-text-input id="login" class="block w-full" type="text" name="login" :value="old('login')" required autocomplete="username" placeholder="Usuario" />
            <x-input-error :messages="$errors->get('login')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" value="Contraseña" class="sr-only" />
            <x-text-input id="password" class="block w-full" type="password" name="password" required autocomplete="current-password" placeholder="Contraseña" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Always remembered (LoginRequest): on an installed app nobody wants to sign in again -->
        <x-primary-button class="mt-4 w-full justify-center py-3">
            Iniciar sesión
        </x-primary-button>

        <p class="mt-4 text-center text-sm text-gray-600 dark:text-gray-400">
            ¿No tenés cuenta?
            <a class="underline hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800" href="{{ route('register') }}">Creá una</a>
        </p>
    </form>
</x-guest-layout>
