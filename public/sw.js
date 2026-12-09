/* Service worker: shows study reminders sent by Web Push.
   Pushes carry no payload; we fetch the reminder text from the server using this
   device's secret subscription endpoint (works even if the login session expired). */
'use strict';

self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });

self.addEventListener('push', function (event) {
  event.waitUntil(
    self.registration.pushManager.getSubscription()
      .then(function (sub) {
        if (!sub) return [];
        return fetch('/push/pending', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({ endpoint: sub.endpoint })
        }).then(function (r) { return r.json(); }).then(function (d) { return (d && d.notifications) || []; });
      })
      .catch(function () { return []; })
      .then(function (list) {
        if (!list.length) {
          // Browsers require a visible notification for every push.
          list = [{ title: 'Time to study', body: 'Open your learning path to see today\'s tasks.', url: '/dashboard' }];
        }
        return Promise.all(list.map(function (n) {
          return self.registration.showNotification(n.title, {
            body: n.body,
            icon: '/assets/img/icon-192.png',
            badge: '/assets/img/badge-72.png',
            tag: 'reminder',
            renotify: true,
            data: { url: n.url || '/dashboard' }
          });
        }));
      })
  );
});

self.addEventListener('notificationclick', function (event) {
  event.notification.close();
  var url = (event.notification.data && event.notification.data.url) || '/dashboard';
  if (url.charAt(0) !== '/') url = '/dashboard';
  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (wins) {
      for (var i = 0; i < wins.length; i++) {
        if (new URL(wins[i].url).origin === self.location.origin && 'focus' in wins[i]) {
          return wins[i].navigate(url).then(function (w) { return w && w.focus(); });
        }
      }
      return self.clients.openWindow(url);
    })
  );
});
