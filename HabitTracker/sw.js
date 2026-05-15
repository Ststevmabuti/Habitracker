// HabitFlow Service Worker
const CACHE = 'habitflow-v1';

self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => self.clients.claim());

// Listen for notification trigger messages from the page
self.addEventListener('message', e => {
    if (e.data && e.data.type === 'SCHEDULE_NOTIFICATION') {
        // Nothing needed here — notifications are triggered by the page via checkAndNotify()
    }
});

// Handle notification click — open the dashboard
self.addEventListener('notificationclick', e => {
    e.notification.close();
    e.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
            for (const client of list) {
                if (client.url.includes('dashboard.php') && 'focus' in client) {
                    return client.focus();
                }
            }
            return clients.openWindow('dashboard.php');
        })
    );
});
