@php
    $firebaseConfig = [
        'apiKey' => config('services.firebase.api_key'),
        'authDomain' => config('services.firebase.auth_domain'),
        'projectId' => config('services.firebase.project_id'),
        'storageBucket' => config('services.firebase.storage_bucket'),
        'messagingSenderId' => config('services.firebase.messaging_sender_id'),
        'appId' => config('services.firebase.app_id'),
        'measurementId' => config('services.firebase.measurement_id'),
        'vapidKey' => config('services.firebase.vapid_key'),
    ];
    $firebaseEnabled = (bool) config('services.firebase.enabled', false);
@endphp

@if ($firebaseEnabled && auth()->check())
    <script src="https://www.gstatic.com/firebasejs/10.7.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/10.7.0/firebase-messaging-compat.js"></script>
    <script>
        window.firebaseConfig = @json($firebaseConfig);

        (function () {
            'use strict';

            if (window.__sigapFcmInitialized) return;
            window.__sigapFcmInitialized = true;

            const cfg = window.firebaseConfig || {};
            const isSecure = location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
            const hasSupport = 'serviceWorker' in navigator && 'Notification' in window && 'PushManager' in window;

            if (!cfg.projectId || !cfg.apiKey || !cfg.messagingSenderId || !cfg.appId || !cfg.vapidKey || !isSecure || !hasSupport) {
                return;
            }

            const registerTokenToServer = (token) => {
                fetch('{{ route('fcm-token.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        token,
                        platform: /Android/i.test(navigator.userAgent)
                            ? 'android'
                            : (/iPhone|iPad|iPod/i.test(navigator.userAgent) ? 'ios' : 'web'),
                        device_name: (navigator.userAgent || '').slice(0, 250),
                    }),
                }).catch(() => {});
            };

            const setupMessaging = async () => {
                try {
                    if (!firebase.apps.length) {
                        firebase.initializeApp({
                            apiKey: cfg.apiKey,
                            authDomain: cfg.authDomain || '',
                            projectId: cfg.projectId,
                            storageBucket: cfg.storageBucket || '',
                            messagingSenderId: cfg.messagingSenderId,
                            appId: cfg.appId,
                            measurementId: cfg.measurementId || '',
                        });
                    }

                    const swReg = await navigator.serviceWorker.register('/firebase-messaging-sw.js', { scope: '/' });
                    await navigator.serviceWorker.ready;

                    const permission = Notification.permission === 'granted'
                        ? 'granted'
                        : await Notification.requestPermission();

                    if (permission !== 'granted') return;

                    const messaging = firebase.messaging();
                    const token = await messaging.getToken({
                        vapidKey: cfg.vapidKey,
                        serviceWorkerRegistration: swReg,
                    });

                    if (token) {
                        registerTokenToServer(token);
                    }

                    // Foreground notification: gunakan swReg.showNotification agar kompatibel di Android Chrome & Desktop
                    messaging.onMessage((payload) => {
                        const notification = payload.notification || {};
                        const data = payload.data || {};

                        if (Notification.permission === 'granted' && swReg && typeof swReg.showNotification === 'function') {
                            swReg.showNotification(notification.title || data.title || 'SIGAP', {
                                body: notification.body || data.body || '',
                                icon: notification.image || '/sigap.ico',
                                badge: '/sigap.ico',
                                tag: data.tag || 'sigap-notification',
                                renotify: true,
                                data: {
                                    clickAction: data.click_action || '/',
                                    url: data.url || data.click_action || '/',
                                },
                            });
                        }
                    });
                } catch (err) {
                    console.warn('[FCM] Gagal inisialisasi Web Push:', err);
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', setupMessaging, { once: true });
            } else {
                setupMessaging();
            }
        })();
    </script>
@endif
