if (typeof NotificationClient === 'undefined') {
    window.NotificationClient = class NotificationClient {
        constructor(url) {
            this.url = url;
            this.eventSource = null;
            this.isConnected = false;
            this.reconnectInterval = 3000;
            this.init();
        }

        init() {
            if (!window.EventSource) {
                console.error("This browser does not support SSE.");
                return;
            }
            this.connect();
        }

        connect() {
            if (this.isConnected) return;

            console.log("Connecting to SSE stream at " + this.url);
            this.eventSource = new EventSource(this.url);

            this.eventSource.onopen = (event) => {
                console.log("SSE Connection Open");
                this.isConnected = true;
            };

            this.eventSource.onmessage = (event) => {
                // Parse and display notification
                try {
                    const data = JSON.parse(event.data);
                    console.log('[SSE] Notification received:', data);
                    this.showToast(data);
                } catch (e) {
                    // Probably heartbeat or malformed data, ignore
                    console.log('[SSE] Heartbeat or non-JSON message');
                }
            };

            this.eventSource.onerror = (event) => {
                if (this.eventSource.readyState === EventSource.CLOSED) {
                    console.log("SSE Connection Closed.");
                } else {
                    console.log("SSE Connection Error. Reconnecting...");
                }
                this.isConnected = false;
                this.eventSource.close();

                // Reconnect logic
                setTimeout(() => {
                    this.connect();
                }, this.reconnectInterval);
            };
        }

        showToast(data) {
            // Simple Toast UI Implementation
            const container = document.getElementById('notification-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'toast show';
            toast.role = 'alert';
            toast.style.marginBottom = '10px';

            const type = data.type || 'info';
            const msg = data.message?.body || JSON.stringify(data.message);

            toast.innerHTML = `
                <div class="toast-header">
                    <strong class="me-auto text-primary">${type}</strong>
                    <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
                </div>
                <div class="toast-body">
                    ${msg}
                </div>
            `;

            container.appendChild(toast);

            // Auto remove after 5s
            setTimeout(() => {
                toast.remove();
            }, 5000);
        }
    };
}
