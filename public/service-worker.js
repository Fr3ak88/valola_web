const CACHE_NAME = 'valola-static-v4';
const OFFLINE_URL = '/offline.html';
const PRE_CACHE_URLS = [OFFLINE_URL, '/manifest.webmanifest', '/icon.svg'];
const QUEUE_DB_NAME = 'valola-offline-queue';
const QUEUE_STORE_NAME = 'requests';

function openQueue() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(QUEUE_DB_NAME, 1);
        request.onupgradeneeded = () => request.result.createObjectStore(QUEUE_STORE_NAME, {keyPath: 'id'});
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function queueRequest(request) {
    const database = await openQueue();
    await new Promise((resolve, reject) => {
        const transaction = database.transaction(QUEUE_STORE_NAME, 'readwrite');
        transaction.objectStore(QUEUE_STORE_NAME).put(request);
        transaction.oncomplete = resolve;
        transaction.onerror = () => reject(transaction.error);
    });
    database.close();
}

async function queuedRequests() {
    const database = await openQueue();
    const requests = await new Promise((resolve, reject) => {
        const request = database.transaction(QUEUE_STORE_NAME).objectStore(QUEUE_STORE_NAME).getAll();
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
    database.close();
    return requests;
}

async function removeQueuedRequest(id) {
    const database = await openQueue();
    await new Promise((resolve, reject) => {
        const transaction = database.transaction(QUEUE_STORE_NAME, 'readwrite');
        transaction.objectStore(QUEUE_STORE_NAME).delete(id);
        transaction.oncomplete = resolve;
        transaction.onerror = () => reject(transaction.error);
    });
    database.close();
}

async function notifyClients(message) {
    const clientList = await clients.matchAll({type: 'window', includeUncontrolled: true});
    clientList.forEach(client => client.postMessage(message));
}

async function syncQueuedRequests() {
    for (const request of await queuedRequests()) {
        try {
            const hasFiles = Array.isArray(request.fields);
            const body = hasFiles
                ? request.fields.reduce((formData, [name, value]) => {
                    formData.append(name, value);
                    return formData;
                }, new FormData())
                : request.body;
            const headers = {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-Offline-Sync-ID': request.id,
            };
            if (!hasFiles) headers['Content-Type'] = 'application/x-www-form-urlencoded';

            const response = await fetch(request.url, {
                method: request.method,
                credentials: 'same-origin',
                headers,
                body,
            });

            if (response.ok) {
                await removeQueuedRequest(request.id);
                await notifyClients({type: 'OFFLINE_SYNC_SUCCESS', id: request.id});
                continue;
            }

            // Validation and access errors need user action; keep data locally for a later retry.
            await notifyClients({type: 'OFFLINE_SYNC_ERROR', id: request.id, status: response.status});
            if (response.status >= 400 && response.status < 500) continue;
        } catch {
            return;
        }
    }
}

async function onlineFirst(request) {
    try {
        // A slow or failing server response is not an offline connection.
        return await fetch(request);
    } catch {
        return (await caches.match(request)) ?? (await caches.match(OFFLINE_URL));
    }
}

self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(PRE_CACHE_URLS)));
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys => Promise.all(
            keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
        ))
    );
    self.clients.claim();
});

self.addEventListener('message', event => {
    if (event.data?.type === 'QUEUE_OFFLINE_REQUEST') {
        event.waitUntil(queueRequest(event.data.request).then(async () => {
            await notifyClients({type: 'OFFLINE_REQUEST_QUEUED', id: event.data.request.id});
            if ('sync' in self.registration) await self.registration.sync.register('valola-offline-sync');
        }));
    }

    if (event.data?.type === 'SYNC_OFFLINE_REQUESTS') {
        event.waitUntil(syncQueuedRequests());
    }
});

self.addEventListener('sync', event => {
    if (event.tag === 'valola-offline-sync') event.waitUntil(syncQueuedRequests());
});

self.addEventListener('fetch', event => {
    const request = event.request;

    if (request.method !== 'GET') return;

    if (request.mode === 'navigate') {
        event.respondWith(onlineFirst(request));
        return;
    }

    const destination = request.destination;
    if (!['font', 'image', 'script', 'style'].includes(destination)) return;

    event.respondWith(
        caches.match(request).then(cached => cached || fetch(request).then(response => {
            if (response.ok && new URL(request.url).origin === self.location.origin) {
                caches.open(CACHE_NAME).then(cache => cache.put(request, response.clone()));
            }
            return response;
        }))
    );
});

self.addEventListener('push', event => {
    const data = event.data?.json() ?? {};
    const options = {
        body: data.body ?? '',
        icon: '/icon.svg',
        badge: '/icon.svg',
        data: {url: data.url ?? '/dashboard'},
    };

    event.waitUntil(self.registration.showNotification(data.title ?? 'Valola', options));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const url = new URL(event.notification.data.url, self.location.origin).href;

    event.waitUntil(clients.matchAll({type: 'window', includeUncontrolled: true}).then(clientList => {
        const client = clientList.find(item => item.url === url);
        return client ? client.focus() : clients.openWindow(url);
    }));
});
