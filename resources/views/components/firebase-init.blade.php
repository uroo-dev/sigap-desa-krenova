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

            const cfg = window.firebaseConfig || {};
            const isSecure = location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
            const hasSupport = 'serviceWorker' in navigator && 'Notification' in window && 'PushManager' in window;

            let swRegCache = null;
            let onMessageBound = false;

            const registerTokenToServer = async (token) => {
                const res = await fetch('{{ route('fcm-token.store') }}', {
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
                });
                const json = await res.json().catch(() => ({}));
                return Boolean(res.ok && json.success);
            };

            const syncToken = async (interactive = false) => {
                if (!isSecure) {
                    return { ok: false, message: 'Web Push wajib dibuka lewat HTTPS atau localhost.' };
                }
                if (!hasSupport) {
                    return { ok: false, message: 'Browser ini belum mendukung Web Push (di iPhone/iPad harus Add to Home Screen terlebih dahulu).' };
                }
                if (!cfg.projectId || !cfg.apiKey || !cfg.messagingSenderId || !cfg.appId || !cfg.vapidKey) {
                    return { ok: false, message: 'Konfigurasi Firebase client di server belum lengkap.' };
                }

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

                    if (!swRegCache) {
                        swRegCache = await navigator.serviceWorker.register('/firebase-messaging-sw.js', { scope: '/' });
                        if (swRegCache.installing || swRegCache.waiting) {
                            await new Promise((resolve) => {
                                const worker = swRegCache.installing || swRegCache.waiting;
                                if (!worker || worker.state === 'activated') return resolve();
                                worker.addEventListener('statechange', () => {
                                    if (worker.state === 'activated') resolve();
                                });
                                setTimeout(resolve, 2500);
                            });
                        }
                        await navigator.serviceWorker.ready;
                    }

                    let permission = Notification.permission;
                    if (permission === 'default' || interactive) {
                        permission = await Notification.requestPermission();
                    }

                    if (permission !== 'granted') {
                        return { ok: false, message: 'Izin notifikasi browser ditolak atau belum diberikan.' };
                    }

                    const messaging = firebase.messaging();
                    let token = null;

                    try {
                        token = await messaging.getToken({
                            vapidKey: cfg.vapidKey,
                            serviceWorkerRegistration: swRegCache,
                        });
                    } catch (firstErr) {
                        // Reset subscription lama bila ada konflik VAPID key lalu coba ulang 1 kali
                        const existingSub = await swRegCache.pushManager.getSubscription().catch(() => null);
                        if (existingSub) {
                            await existingSub.unsubscribe().catch(() => {});
                            token = await messaging.getToken({
                                vapidKey: cfg.vapidKey,
                                serviceWorkerRegistration: swRegCache,
                            });
                        } else {
                            throw firstErr;
                        }
                    }

                    if (!token) {
                        return { ok: false, message: 'Token push perangkat gagal diperoleh dari Firebase.' };
                    }

                    const saved = await registerTokenToServer(token);
                    if (!saved) {
                        return { ok: false, message: 'Gagal menyimpan token perangkat ke server.' };
                    }

                    if (!onMessageBound) {
                        onMessageBound = true;
                        messaging.onMessage((payload) => {
                            const notification = payload.notification || {};
                            const data = payload.data || {};

                            if (Notification.permission === 'granted' && swRegCache && typeof swRegCache.showNotification === 'function') {
                                swRegCache.showNotification(notification.title || data.title || 'SIGAP', {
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
                    }

                    return { ok: true, token };
                } catch (err) {
                    console.warn('[FCM] Gagal inisialisasi Web Push:', err);
                    const rawMsg = String(err?.message || '');

                    if (rawMsg.toLowerCase().includes('push service error')) {
                        const isBrave = Boolean(navigator.brave && await navigator.brave.isBrave().catch(() => false));
                        if (isBrave) {
                            return {
                                ok: false,
                                message: 'Brave memblokir layanan push secara default. Aktifkan "Use Google services for push messaging" di Pengaturan Privasi Brave, atau gunakan Chrome/Edge biasa.'
                            };
                        }

                        return {
                            ok: false,
                            message: 'Layanan push browser gagal terhubung ke FCM Google (push service error). Pastikan tidak memakai mode Incognito/Tamu, gunakan Chrome/Edge/Firefox biasa, dan jaringan tidak memblokir Google/FCM.'
                        };
                    }

                    return { ok: false, message: rawMsg || 'Gagal menginisialisasi Web Push.' };
                }
            };

            window.SigapFCM = {
                syncToken,
                getSupportStatus() {
                    if (!isSecure) return 'insecure';
                    if (!hasSupport) return 'unsupported';
                    return Notification.permission;
                },
            };

            if (!window.__sigapFcmInitialized) {
                window.__sigapFcmInitialized = true;
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', () => syncToken(false), { once: true });
                } else {
                    syncToken(false);
                }
            }
        })();
    </script>
@endif
