<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#111827">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="apple-touch-icon" href="{{ asset('icon.svg') }}">
<style>
    .connection-status{position:fixed;z-index:9999;right:max(1rem,env(safe-area-inset-right));bottom:max(1rem,env(safe-area-inset-bottom));max-width:calc(100vw - max(2rem,calc(env(safe-area-inset-left) + env(safe-area-inset-right) + 2rem)));padding:.75rem 1rem;border-radius:.5rem;background:#92400e;color:#fff;font:500 .875rem/1.4 Inter,system-ui,sans-serif;box-shadow:0 8px 24px rgb(0 0 0 / 20%)}
    .connection-status[hidden]{display:none}
</style>
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('service-worker.js') }}').then(registration => registration.update()));
    }

    async function enablePushNotifications() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;

        const permission = await Notification.requestPermission();
        if (permission !== 'granted') return;

        const registration = await navigator.serviceWorker.ready;
        const {publicKey} = await fetch('{{ route('push.public-key') }}', {credentials: 'same-origin'}).then(response => response.json());
        const applicationServerKey = Uint8Array.from(atob(publicKey.replace(/-/g, '+').replace(/_/g, '/')), character => character.charCodeAt(0));
        const subscription = await registration.pushManager.subscribe({userVisibleOnly: true, applicationServerKey});

        await fetch('{{ route('push.subscriptions.store') }}', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            },
            body: JSON.stringify(subscription),
        });

        document.querySelectorAll('[data-enable-push]').forEach(button => button.remove());
    }

    function updateConnectionStatus() {
        const status = document.getElementById('connection-status');
        if (status) status.hidden = navigator.onLine;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const status = document.createElement('div');
        status.id = 'connection-status';
        status.className = 'connection-status';
        status.hidden = true;
        status.setAttribute('role', 'status');
        status.textContent = 'Keine Internetverbindung. Ihre Änderungen können erst online gespeichert werden.';
        document.body.append(status);
        updateConnectionStatus();
    });
    window.addEventListener('online', updateConnectionStatus);
    window.addEventListener('offline', updateConnectionStatus);

    async function queueOfflineForm(form) {
        const registration = await navigator.serviceWorker.ready;
        const data = new FormData(form);
        const request = {
            id: crypto.randomUUID(),
            url: form.action,
            // HTML forms use POST plus Laravel's _method field, including multipart updates.
            // Keeping POST ensures PHP also parses queued file uploads correctly.
            method: (form.method || 'POST').toUpperCase(),
            fields: Array.from(data.entries()),
        };

        if (form.action.endsWith('/zeiterfassung') || form.matches('[data-offline-queue]')) data.set('offline_sync_id', request.id);
        request.fields = Array.from(data.entries());

        if (!registration.active) throw new Error('Service worker is not active.');
        window.offlineQueuedForms ??= new Map();
        window.offlineQueuedForms.set(request.id, form);
        registration.active.postMessage({type: 'QUEUE_OFFLINE_REQUEST', request});
    }

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || navigator.onLine || !isQueueableOfflineForm(form)) return;
        if (!form.reportValidity()) return;

        event.preventDefault();
        queueOfflineForm(form).catch(() => window.alert('Die Erfassung konnte nicht lokal gespeichert werden.'));
    });

    function isQueueableOfflineForm(form) {
        if (!form.getAttribute('action')) return false;

        const data = new FormData(form);
        const method = (data.get('_method') || form.method || 'GET').toUpperCase();
        if (!['POST', 'PUT', 'PATCH'].includes(method)) return false;

        const url = new URL(form.action, window.location.origin);
        if (url.origin !== window.location.origin) return false;

        const path = url.pathname.toLowerCase();
        const blockedPaths = [
            /^\/(?:admin|login|logout|register|password|two-factor|payment|locale|notifications|webhooks)(?:\/|$)/,
            /^\/customer\/(?:login|register|invite)(?:\/|$)/,
            /^\/(?:email-settings|email-client-settings)(?:\/|$)/,
            /\/(?:oauth|checkout|disconnect|sync|import|export|backup|cron|send|email|mahnung|accept|decline|revoke|confirm|cancel|retry|register|create-plan|prepare|select-|check-status|reset-draft|erstelle-jetzt)(?:\/|$)/,
        ];

        return !blockedPaths.some(pattern => pattern.test(path));
    }

    window.addEventListener('online', () => navigator.serviceWorker.ready.then(registration => {
        registration.active?.postMessage({type: 'SYNC_OFFLINE_REQUESTS'});
    }));

    navigator.serviceWorker?.addEventListener('message', event => {
        if (event.data?.type === 'OFFLINE_REQUEST_QUEUED') {
            window.offlineQueuedForms?.get(event.data.id)?.reset();
            window.offlineQueuedForms?.delete(event.data.id);
            window.alert('Offline gespeichert. Die Erfassung wird automatisch synchronisiert, sobald wieder eine Verbindung besteht.');
        }

        if (event.data?.type === 'OFFLINE_SYNC_ERROR') {
            window.alert('Eine offline gespeicherte Erfassung benötigt vor der Synchronisation eine Prüfung.');
        }
    });
</script>
