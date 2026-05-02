self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
    const data = event.data ? event.data.json() : {title: 'ATU Connect', body: 'Yeni bildiris var.'};
    event.waitUntil(self.registration.showNotification(data.title || 'ATU Connect', {
        body: data.body || 'Yeni bildiris var.',
        icon: 'assets/icon.png',
        badge: 'assets/icon.png'
    }));
});
