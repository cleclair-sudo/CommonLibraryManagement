'use strict';

self.addEventListener('install', function (event) {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', function (event) {
    var data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (error) {
        console.error('CLM: invalid push notification data.', error);
    }
    if (!data || typeof data !== 'object') {
        data = {};
    }
    var scope = new URL(self.registration.scope);
    var target = new URL(data.url || scope.href, scope.href);
    if (target.origin !== scope.origin || target.pathname !== scope.pathname) {
        target = scope;
    }
    event.waitUntil(self.registration.showNotification('CommonLibrary: Web', {
        body: data.body || 'Open the staff app for an update.',
        data: { url: target.href }
    }));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    event.waitUntil(self.clients.openWindow(event.notification.data.url));
});

self.addEventListener('fetch', function (event) {
    var url = new URL(event.request.url);
    var scope = new URL(self.registration.scope);
    if (event.request.method !== 'GET' || event.request.mode !== 'navigate' ||
        url.origin !== scope.origin || url.pathname !== scope.pathname) {
        return;
    }
    event.respondWith(fetch(event.request).catch(function () {
        return new Response(
            '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>CLM offline</title><body><main><h1>CLM is offline</h1><p>Connect to the internet and reload to view calendars or make bookings.</p></main></body></html>',
            { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' } }
        );
    }));
});
