if (typeof PushClient === 'undefined') {
    window.PushClient = class PushClient {
        constructor(config) {
            this.publicKey = config.publicKey;
            this.subscriptionUrl = config.subscriptionUrl;
            this.serviceWorkerUrl = config.serviceWorkerUrl || '/sw.js';
            this.init();
        }

        async init() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                console.warn('Push messaging is not supported');
                return;
            }

            try {
                const registration = await navigator.serviceWorker.register(this.serviceWorkerUrl);
                console.log('Service Worker Registered');

                // Convert VAPID key
                const applicationServerKey = this.urlBase64ToUint8Array(this.publicKey);

                // Check existing subscription
                let subscription = await registration.pushManager.getSubscription();

                if (!subscription) {
                    // Subscribe user if not subscribed
                    // Usually we ask for permission on a button click, not auto-on-load to avoid bad UX
                    // But for this extension logic we expose a method to trigger it.
                } else {
                    // Already subscribed, send to server to ensure it's synced
                    this.sendSubscriptionToServer(subscription);
                }

            } catch (error) {
                console.error('Service Worker Error', error);
            }
        }

        async subscribe() {
            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: this.urlBase64ToUint8Array(this.publicKey)
            });

            return this.sendSubscriptionToServer(subscription);
        }

        async sendSubscriptionToServer(subscription) {
            const rawKey = subscription.getKey ? subscription.getKey('p256dh') : '';
            const rawAuth = subscription.getKey ? subscription.getKey('auth') : '';

            const key = rawKey ? btoa(String.fromCharCode.apply(null, new Uint8Array(rawKey))) : '';
            const auth = rawAuth ? btoa(String.fromCharCode.apply(null, new Uint8Array(rawAuth))) : '';

            const data = {
                endpoint: subscription.endpoint,
                keys: {
                    p256dh: key,
                    auth: auth
                }
            };

            // CSRF handled by Yii2 automatically if jquery or meta tags present
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const csrfParam = document.querySelector('meta[name="csrf-param"]')?.content;

            let body = JSON.stringify(data);
            let headers = {
                'Content-Type': 'application/json'
            };

            if (csrfParam && csrfToken) {
                headers['X-CSRF-Token'] = csrfToken;
            }

            try {
                const response = await fetch(this.subscriptionUrl, {
                    method: 'POST',
                    headers: headers,
                    body: body
                });

                if (!response.ok) {
                    const errorText = await response.text();
                    console.error('[Push] Server error:', response.status, errorText);
                    throw new Error(`Server returned ${response.status}: ${errorText}`);
                }

                const result = await response.json();

                if (result.status === 'error') {
                    console.error('[Push] Subscription failed on server:', result);
                    throw new Error('Server error: ' + JSON.stringify(result.errors || result.message));
                }

                console.log('[Push] ✅ Subscription saved successfully:', result);
                return result;
            } catch (error) {
                console.error('[Push] ❌ Failed to send subscription to server:', error);
                throw error;
            }
        }

        urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding)
                .replace(/\-/g, '+')
                .replace(/_/g, '/');

            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);

            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }
    };
}
