<div class="fixed bottom-4 right-4 z-50 flex max-w-sm flex-col gap-2 rounded-lg border border-gray-200 bg-white p-4 text-gray-900 shadow-lg dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
    <button
        id="enable-product-notifications"
        type="button"
        class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus:ring-offset-gray-800"
    >
        Enable product notifications
    </button>
    <p id="product-notification-status" class="text-sm text-gray-600 dark:text-gray-300" aria-live="polite"></p>
</div>

<script type="module">
    import { initializeApp } from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-app.js';
    import {
        getMessaging,
        getToken,
        isSupported,
        onMessage,
    } from 'https://www.gstatic.com/firebasejs/11.10.0/firebase-messaging.js';

    const firebaseConfig = {
        apiKey: @json(config('services.firebase.web.api_key')),
        authDomain: @json(config('services.firebase.web.auth_domain')),
        projectId: @json(config('services.firebase.web.project_id')),
        storageBucket: @json(config('services.firebase.web.storage_bucket')),
        messagingSenderId: @json(config('services.firebase.web.messaging_sender_id')),
        appId: @json(config('services.firebase.web.app_id')),
    };
    const vapidKey = @json(config('services.firebase.web.vapid_key'));
    const tokenUrl = @json(route('firebase.device-tokens.store'));
    const button = document.getElementById('enable-product-notifications');
    const status = document.getElementById('product-notification-status');
    const requiredConfig = [...Object.values(firebaseConfig), vapidKey];
    let messageListenerRegistered = false;

    if (requiredConfig.some((value) => !value)) {
        button.disabled = true;
        status.textContent = 'Firebase web settings are incomplete. Configure the FIREBASE_WEB_* values.';
    } else {
        const registerCurrentDevice = async () => {
            if (!(await isSupported())) {
                throw new Error('Firebase Messaging is not supported by this browser.');
            }

            const app = initializeApp(firebaseConfig);
            const messaging = getMessaging(app);
            const workerUrl = new URL('/firebase-messaging-sw.js', window.location.origin);
            Object.entries(firebaseConfig).forEach(([key, value]) => {
                workerUrl.searchParams.set(key, value);
            });
            const serviceWorkerRegistration = await navigator.serviceWorker.register(workerUrl.toString());
            const token = await getToken(messaging, { vapidKey, serviceWorkerRegistration });

            if (!token) {
                throw new Error('Firebase did not provide a browser token.');
            }

            const response = await fetch(tokenUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ token, device_type: 'web' }),
            });

            if (!response.ok) {
                throw new Error(`Token registration failed with status ${response.status}.`);
            }

            if (!messageListenerRegistered) {
                onMessage(messaging, ({ notification }) => {
                    if (notification && Notification.permission === 'granted') {
                        new Notification(notification.title ?? 'New product added', {
                            body: notification.body ?? '',
                        });
                    }
                });
                messageListenerRegistered = true;
            }
        };

        const showRegistrationError = (error) => {
            console.error('Unable to enable product notifications.', error);
            status.textContent = 'Could not enable notifications. Check Firebase settings and browser permissions.';
        };

        button.addEventListener('click', async () => {
            button.disabled = true;
            status.textContent = 'Requesting notification permission...';

            try {
                if (!('Notification' in window)) {
                    throw new Error('Notifications are not supported by this browser.');
                }

                if (Notification.permission !== 'granted') {
                    const permission = await Notification.requestPermission();
                    if (permission !== 'granted') {
                        status.textContent = 'Notification permission was not granted.';
                        return;
                    }
                }

                await registerCurrentDevice();
                button.textContent = 'Product notifications enabled';
                status.textContent = 'This device will receive product notifications.';
            } catch (error) {
                showRegistrationError(error);
            } finally {
                button.disabled = false;
            }
        });

        if ('Notification' in window && Notification.permission === 'granted') {
            button.disabled = true;
            status.textContent = 'Refreshing notification registration...';

            registerCurrentDevice()
                .then(() => {
                    button.textContent = 'Product notifications enabled';
                    status.textContent = 'This device will receive product notifications.';
                })
                .catch(showRegistrationError)
                .finally(() => {
                    button.disabled = false;
                });
        }
    }
</script>
