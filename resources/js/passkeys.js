import { Passkeys, PasskeyExistsError, UserCancelledError } from '@laravel/passkeys';

function errorMessage(error, registering) {
    if (error instanceof UserCancelledError) return 'Opération annulée ou délai dépassé. Vous pouvez réessayer.';
    if (error instanceof PasskeyExistsError) return 'Cette clé est déjà enregistrée.';
    if ([401, 419, 423].includes(error.status)) return 'La session a expiré. Rechargez la page pour continuer.';
    if (error.status === 429) return 'Trop de tentatives. Réessayez dans une minute.';
    return registering
        ? 'Enregistrement impossible. Vérifiez le nom et les réglages de votre appareil.'
        : 'Connexion par clé impossible. Réessayez ou demandez un lien par courriel.';
}

function initPasskeys(root) {
    const { origin, options, submit, action } = root.dataset;
    const registering = action === 'register';
    const control = root.querySelector(registering ? 'fieldset' : '[data-passkey-verify]');
    if (!control) return;

    const status = root.querySelector('[data-passkey-status]');
    const errorBox = root.querySelector('[data-passkey-error]');
    if (status) status.textContent = '';
    if (location.origin !== new URL(origin).origin) return;
    if (!window.isSecureContext || !Passkeys.isSupported()) {
        if (status) status.textContent = window.isSecureContext
            ? 'Ce navigateur ne permet pas d’utiliser les clés d’accès. Vérifiez que WebAuthn est activé ou essayez un autre navigateur.'
            : 'Les clés d’accès nécessitent une connexion HTTPS ou localhost.';
        return;
    }

    async function run(event) {
        event.preventDefault();
        if (control.disabled) return;
        control.disabled = true;
        errorBox.textContent = '';
        const routes = { options, submit };
        try {
            if (registering) {
                await Passkeys.register({ routes, name: root.querySelector('#key-name').value.trim() });
                window.location.reload();
            } else {
                const remember = root.querySelector('#remember_me')?.checked ?? false;
                const result = await Passkeys.verify({ routes, remember });
                const target = new URL(result.redirect, location.href);
                if (target.origin !== location.origin) throw new Error();
                window.location.assign(target.href);
            }
        } catch (error) {
            errorBox.textContent = errorMessage(error, registering);
        } finally {
            control.disabled = false;
        }
    }

    if (registering) control.form.addEventListener('submit', run);
    else control.addEventListener('click', run);
    const controls = root.querySelector('[data-passkey-controls]');
    if (controls) controls.hidden = false;
    control.hidden = false;
    control.disabled = false;
}

document.querySelectorAll('[data-passkey]').forEach(initPasskeys);
