importScripts('/firebase-config.js');
importScripts('https://www.gstatic.com/firebasejs/10.7.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.7.0/firebase-messaging-compat.js');

const cfg = self.firebaseConfig || {};

if (cfg.projectId && cfg.apiKey && cfg.messagingSenderId && cfg.appId) {
    firebase.initializeApp({
        apiKey: cfg.apiKey,
        authDomain: cfg.authDomain || '',
        projectId: cfg.projectId,
        storageBucket: cfg.storageBucket || '',
        messagingSenderId: cfg.messagingSenderId,
        appId: cfg.appId,
        measurementId: cfg.measurementId || '',
    });

    const messaging = firebase.messaging();

    // Handler pesan data-only saat browser ditutup / layar HP terkunci
    messaging.onBackgroundMessage((payload) => {
        const notification = payload.notification || {};
        const data = payload.data || {};
        const title = notification.title || data.title || 'SIGAP';

        const options = {
            body: notification.body || data.body || 'Notifikasi baru dari SIGAP',
            icon: '/sigap.ico',
            badge: '/sigap.ico',
            tag: data.tag || 'sigap-notification',
            renotify: true,
            requireInteraction: true,
            data: {
                clickAction: data.click_action || '/',
                url: data.url || data.click_action || '/',
                title,
            },
        };

        if (notification.image) {
            options.image = notification.image;
        }

        return self.registration.showNotification(title, options);
    });
}

// Handler saat notifikasi diklik (termasuk saat aplikasi browser ditutup)
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const fcmLink = event.notification.data?.FCM_MSG?.fcmOptions?.link
        || event.notification.data?.FCM_MSG?.notification?.click_action;
    const url = event.notification.data?.url
        || event.notification.data?.clickAction
        || fcmLink
        || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if (client.url.includes(self.location.origin) && 'focus' in client) {
                    return client.focus().then(() => {
                        if ('navigate' in client) {
                            return client.navigate(url);
                        }
                    });
                }
            }

            if (clients.openWindow) {
                return clients.openWindow(url);
            }
        })
    );
});
