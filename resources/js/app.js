import { Passkeys } from '@laravel/passkeys';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

Passkeys.configure({
    fetch: {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
    },
});

function statusFor(button) {
    return button.parentElement?.querySelector('[data-passkey-status]');
}

function setStatus(button, message, isError = false) {
    const status = statusFor(button);

    if (status) {
        status.textContent = message;
        status.style.color = isError ? 'var(--color-error)' : 'var(--color-text-muted)';
    }
}

function routesFor(button) {
    return {
        options: button.dataset.optionsUrl,
        submit: button.dataset.submitUrl,
    };
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-passkey-register], [data-passkey-verify]').forEach((button) => {
        if (!Passkeys.isSupported()) {
            button.hidden = true;
        }
    });
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-passkey-register], [data-passkey-verify], [data-passkey-delete]');

    if (!(button instanceof HTMLButtonElement)) {
        return;
    }

    button.disabled = true;

    try {
        if (button.hasAttribute('data-passkey-register')) {
            setStatus(button, 'Biometrische Bestätigung wird geöffnet ...');
            await Passkeys.register({
                name: button.dataset.passkeyName ?? 'Dieses Gerät',
                routes: routesFor(button),
            });
            setStatus(button, 'Passkey wurde hinzugefügt.');
            window.setTimeout(() => window.location.reload(), 600);
            return;
        }

        if (button.hasAttribute('data-passkey-verify')) {
            setStatus(button, 'Biometrische Bestätigung wird geöffnet ...');
            const response = await Passkeys.verify({routes: routesFor(button)});

            if (response.redirect) {
                window.location.assign(response.redirect);
            }

            return;
        }

        const response = await fetch(button.dataset.deleteUrl, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        if (!response.ok) {
            throw new Error('Der Passkey konnte nicht entfernt werden.');
        }

        button.closest('div[style*="justify-content"]')?.remove();
    } catch (error) {
        if (!button.hasAttribute('data-passkey-delete')) {
            setStatus(button, error.message ?? 'Die biometrische Bestätigung ist fehlgeschlagen.', true);
        }
    } finally {
        button.disabled = false;
    }
});
