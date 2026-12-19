{{-- "Instalar app" next to the logo. Shown only when the browser can install the PWA (Android/desktop: native prompt)
     or on iPhone Safari (instructions, since iOS can't open the prompt from code). Hidden once installed. --}}
<div class="flex items-center">
    <button id="installBtn" type="button" hidden class="rounded-md bg-green-600 px-2.5 py-1 text-sm font-medium text-white hover:bg-green-700">Instalar app</button>
    <button id="iosHelpBtn" type="button" hidden class="rounded-md bg-green-600 px-2.5 py-1 text-sm font-medium text-white hover:bg-green-700">Instalar app</button>
</div>

<div id="iosModal" hidden class="fixed inset-0 z-50">
    <div data-close class="absolute inset-0 bg-black/40"></div>
    <div class="absolute inset-x-4 top-20 mx-auto max-w-md rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 p-6 shadow-lg">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Instalar en iPhone</h3>
            <button type="button" data-close class="p-1 -m-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <ol class="space-y-2 text-gray-800 dark:text-gray-200">
            <li class="flex items-start">
                <span class="bg-blue-100 text-blue-800 text-sm font-medium px-2 py-1 rounded-full mr-3 mt-0.5">1</span>
                <span>Tocá <strong class="text-gray-900 dark:text-gray-100">Compartir</strong> (cuadrado con flecha).</span>
            </li>
            <li class="flex items-start">
                <span class="bg-blue-100 text-blue-800 text-sm font-medium px-2 py-1 rounded-full mr-3 mt-0.5">2</span>
                <span>Elegí <strong class="text-gray-900 dark:text-gray-100">Añadir a pantalla de inicio</strong>.</span>
            </li>
            <li class="flex items-start">
                <span class="bg-blue-100 text-blue-800 text-sm font-medium px-2 py-1 rounded-full mr-3 mt-0.5">3</span>
                <span>Confirmá con <strong class="text-gray-900 dark:text-gray-100">Añadir</strong>.</span>
            </li>
        </ol>
    </div>
</div>

@once
    <script>
        (() => {
            let deferredPrompt = null;
            const installBtn = document.getElementById('installBtn');
            const iosHelpBtn = document.getElementById('iosHelpBtn');
            const iosModal = document.getElementById('iosModal');

            const isStandalone =
                window.matchMedia('(display-mode: standalone)').matches ||
                window.navigator.standalone === true;

            const isIosSafari =
                /iphone|ipad|ipod/i.test(navigator.userAgent) &&
                /safari/i.test(navigator.userAgent) &&
                !/crios|fxios|edgios/i.test(navigator.userAgent);

            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault(); // our own button instead of the browser banner
                deferredPrompt = event;
                if (!isStandalone && !isIosSafari) {
                    installBtn.hidden = false;
                }
            });

            installBtn.addEventListener('click', async () => {
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                await deferredPrompt.userChoice;
                deferredPrompt = null;
                installBtn.hidden = true;
            });

            // iOS can't open the prompt from code: show the steps.
            if (!isStandalone && isIosSafari) {
                iosHelpBtn.hidden = false;
                iosHelpBtn.addEventListener('click', () => { iosModal.hidden = false; });
                iosModal.querySelectorAll('[data-close]').forEach((element) => {
                    element.addEventListener('click', () => { iosModal.hidden = true; });
                });
            }

            window.addEventListener('appinstalled', () => {
                installBtn.hidden = true;
            });
        })();
    </script>
@endonce
