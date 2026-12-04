// Passkeys (huella) with @laravel/passkeys: sign in, sign up without phone, add one from the profile,
// and confirm with the passkey before deleting an account that has no password.
// The UI says "con un toque" for the action and "llave de acceso" for the passkey, the name iOS and Android
// use in Spanish (so it matches the system prompt). Never "huella": it sounds like we take it, and it never leaves the phone.
import {
    NotSupportedError,
    Passkeys,
    PasskeyExistsError,
    ServerError,
    UnexpectedResponseError,
    UserCancelledError,
} from '@laravel/passkeys';

// Name of the passkey in the profile list, so the member can tell their devices apart.
function deviceName() {
    const userAgent = navigator.userAgent;
    const devices = [
        [/iPhone/i, 'iPhone'],
        [/iPad/i, 'iPad'],
        [/Android/i, 'Android'],
        [/Macintosh/i, 'Mac'],
        [/Windows/i, 'Windows'],
        [/Linux/i, 'Linux'],
    ];
    const device = devices.find(([pattern]) => pattern.test(userAgent));

    return device ? device[1] : 'Este dispositivo';
}

function errorMessage(error) {
    if (error instanceof UserCancelledError) {
        return 'Se canceló o se venció el tiempo. Probá de nuevo.';
    }
    if (error instanceof NotSupportedError) {
        return 'Este navegador no permite entrar con un toque: usá la opción con clave.';
    }
    if (error instanceof PasskeyExistsError) {
        return 'Este dispositivo ya está activado para esta cuenta.';
    }
    if (error instanceof ServerError && error.status === 419) {
        return 'La página se venció. Recargala y probá de nuevo.';
    }
    // Validation errors from the server (passkey not recognized, session expired), translated in lang/es.json.
    if (error instanceof ServerError && error.status === 422) {
        return error.message;
    }
    if (error instanceof ServerError && error.status === 429) {
        return 'Demasiados intentos. Esperá un minuto y probá de nuevo.';
    }
    if (error?.cause instanceof TypeError) {
        return 'No hay conexión. Revisá internet y probá de nuevo.';
    }

    return 'No se pudo confirmar en el celu. Probá de nuevo.';
}

// Shared state of every passkey button: support, loading and the error to show.
// leaving: the passkey was confirmed and the next page is loading, so the button keeps its spinner.
function passkeyAction(run) {
    return {
        supported: Passkeys.isSupported(),
        loading: false,
        leaving: false,
        error: null,
        init() {
            // Back to this page from memory (bfcache): the button shouldn't stay loading.
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    this.loading = false;
                    this.leaving = false;
                }
            });
        },
        go(url) {
            this.leaving = true;
            window.location.href = url;
        },
        async run() {
            this.loading = true;
            this.error = null;
            try {
                await run.call(this);
            } catch (error) {
                // Already signed in (e.g. from another tab): guest routes redirect, follow them.
                if (error instanceof UnexpectedResponseError && error.redirected) {
                    this.go(error.url);
                    return;
                }
                this.error = errorMessage(error);
            } finally {
                if (!this.leaving) this.loading = false;
            }
        },
    };
}

export function registerPasskeyComponents(Alpine) {
    Alpine.data('passkeyLogin', () => passkeyAction(async function () {
        const response = await Passkeys.verify({ remember: true });
        this.go(response.redirect ?? '/');
    }));

    Alpine.data('passkeySignUp', (optionsUrl, submitUrl) => passkeyAction(async function () {
        const response = await Passkeys.register({
            name: deviceName(),
            routes: { options: optionsUrl, submit: submitUrl },
        });
        this.go(response.redirect ?? '/');
    }));

    Alpine.data('passkeyAdd', () => passkeyAction(async function () {
        await Passkeys.register({ name: deviceName() });
        this.go(window.location.href);
    }));

    // Confirms with the passkey (marks the session as confirmed) and then submits the enclosing form.
    Alpine.data('passkeyConfirm', (optionsUrl, submitUrl) => passkeyAction(async function () {
        await Passkeys.verify({ routes: { options: optionsUrl, submit: submitUrl } });
        this.leaving = true;
        this.$el.closest('form').submit();
    }));
}
