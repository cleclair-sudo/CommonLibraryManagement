(function () {
    'use strict';
    document.addEventListener('gesturestart', function (event) {
        event.preventDefault();
    }, { passive: false });
    document.addEventListener('gesturechange', function (event) {
        event.preventDefault();
    }, { passive: false });
    document.addEventListener('touchmove', function (event) {
        if (event.touches.length > 1) {
            event.preventDefault();
        }
    }, { passive: false });

    var worker = document.querySelector('meta[name="calsys-app-worker"]');
    var scope = document.querySelector('meta[name="calsys-app-scope"]');
    var status = document.querySelector('[data-calsys-app-status]');
    function showStatus(message) {
        if (status) {
            status.textContent = message;
            status.hidden = false;
        }
    }
    if (worker && scope && !window.isSecureContext) {
        showStatus(status.dataset.insecure);
    } else if (worker && scope && 'serviceWorker' in navigator) {
        window.calsysAppWorker = navigator.serviceWorker.register(worker.content, { scope: scope.content });
        window.calsysAppWorker.catch(function (error) {
            console.error('CommonCalendar: unable to register the app service worker.', error);
            showStatus(status.dataset.failed);
        });
    }
}());
