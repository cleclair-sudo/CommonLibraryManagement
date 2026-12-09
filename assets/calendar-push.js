(function () {
    'use strict';

    var panel = document.getElementById('calsys-settings-staff-notifications');
    if (!panel || typeof calsysPush === 'undefined') {
        return;
    }
    var status = panel.querySelector('[data-calsys-push-status]');
    var form = panel.querySelector('[data-calsys-push-preferences]');

    function show(message) {
        status.textContent = message;
        status.setAttribute('role', 'status');
        status.hidden = false;
    }

    function request(data) {
        data.append('action', 'calsys_push');
        data.append('nonce', calsysPush.nonce);
        return fetch(calsysPush.url, {
            method: 'POST',
            credentials: 'same-origin',
            body: data
        }).then(function (response) {
            return response.json().then(function (result) {
                if (!response.ok || !result.success) {
                    throw new Error(result.data && result.data.message ? result.data.message : calsysPush.failed);
                }
                return result.data;
            });
        });
    }

    function dataFor(operation) {
        var data = new FormData();
        data.append('operation', operation);
        return data;
    }

    function keyBytes(key) {
        var padded = key.replace(/-/g, '+').replace(/_/g, '/');
        padded += '='.repeat((4 - padded.length % 4) % 4);
        var decoded = window.atob(padded);
        return Uint8Array.from(decoded, function (char) { return char.charCodeAt(0); });
    }

    function supported() {
        return calsysPush.available && window.isSecureContext && 'serviceWorker' in navigator &&
            'PushManager' in window && 'Notification' in window;
    }

    var enable = panel.querySelector('[data-calsys-push-enable]');
    var disable = panel.querySelector('[data-calsys-push-disable]');
    if (!enable || !disable) {
        return;
    }

    var registration;
    var appKey;
    var existingSubscription;
    var registered = false;

    function setPreferencesEnabled(enabled) {
        form.querySelectorAll('input, button').forEach(function (control) {
            control.disabled = !enabled;
        });
    }

    function loadPreferences(subscription) {
        registered = false;
        setPreferencesEnabled(false);
        if (!subscription) {
            return Promise.resolve(false);
        }
        var data = dataFor('get_preferences');
        data.append('endpoint', subscription.endpoint);
        return request(data).then(function (result) {
            if (!result.registered) {
                return false;
            }
            var prefs = result.preferences;
            form.querySelectorAll('input[name="tasks[]"]').forEach(function (input) {
                input.checked = prefs.tasks.map(String).indexOf(input.value) !== -1;
            });
            form.querySelectorAll('input[name="events[]"]').forEach(function (input) {
                input.checked = prefs.events.map(String).indexOf(input.value) !== -1;
            });
            form.elements.communication.checked = !!prefs.communication;
            form.elements.initials.value = prefs.initials;
            registered = true;
            setPreferencesEnabled(true);
            return true;
        });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!registered || !existingSubscription) {
            show(calsysPush.enableFirst);
            return;
        }
        var data = new FormData(form);
        data.append('operation', 'preferences');
        data.append('endpoint', existingSubscription.endpoint);
        setPreferencesEnabled(false);
        request(data).then(function () {
            show(calsysPush.saved);
        }).catch(function (error) {
            show(error.message || calsysPush.failed);
        }).then(function () {
            setPreferencesEnabled(registered);
        });
    });

    setPreferencesEnabled(false);
    enable.disabled = true;
    disable.disabled = true;
    if (supported() && window.calsysAppWorker) {
        show(calsysPush.preparing);
        Promise.all([window.calsysAppWorker, request(dataFor('key'))]).then(function (values) {
            registration = values[0];
            appKey = keyBytes(values[1].publicKey);
            if (registration.active) {
                return registration.pushManager.getSubscription();
            }
            return new Promise(function (resolve, reject) {
                var worker = registration.installing || registration.waiting;
                if (!worker) {
                    reject(new Error(calsysPush.failed));
                    return;
                }
                function changed() {
                    if (worker.state === 'activated') {
                        worker.removeEventListener('statechange', changed);
                        resolve(registration.pushManager.getSubscription());
                    } else if (worker.state === 'redundant') {
                        worker.removeEventListener('statechange', changed);
                        reject(new Error(calsysPush.failed));
                    }
                }
                worker.addEventListener('statechange', changed);
                changed();
            });
        }).then(function (subscription) {
            existingSubscription = subscription;
            return loadPreferences(subscription);
        }).then(function (isRegistered) {
            enable.disabled = false;
            show(isRegistered ? calsysPush.enabled : calsysPush.ready);
        }).catch(function (error) {
            show(error.message || calsysPush.failed);
        }).then(function () {
            disable.disabled = false;
        });
    } else {
        show(calsysPush.unsupported);
        disable.disabled = false;
    }

    enable.addEventListener('click', function () {
        if (existingSubscription) {
            var current = new Uint8Array(existingSubscription.options.applicationServerKey);
            if (current.length !== appKey.length || current.some(function (byte, index) { return byte !== appKey[index]; })) {
                show(calsysPush.keyChanged);
                return;
            }
            if (Notification.permission !== 'granted') {
                show(calsysPush.failed);
                return;
            }
        }
        enable.disabled = true;
        var subscriptionPromise = existingSubscription ? Promise.resolve(existingSubscription) :
            registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: appKey });
        subscriptionPromise.then(function (subscription) {
            existingSubscription = subscription;
            var json = subscription.toJSON();
            var data = dataFor('subscribe');
            data.append('endpoint', json.endpoint);
            data.append('p256dh', json.keys.p256dh);
            data.append('auth', json.keys.auth);
            data.append('page_id', calsysPush.pageId);
            return request(data);
        }).then(function () {
            return loadPreferences(existingSubscription);
        }).then(function (isRegistered) {
            show(isRegistered ? calsysPush.enabled : calsysPush.failed);
        }).catch(function (error) {
            show(error.message || calsysPush.failed);
        }).then(function () {
            enable.disabled = false;
        });
    });

    disable.addEventListener('click', function () {
        if (!window.isSecureContext || !('serviceWorker' in navigator) || !('PushManager' in window) || !window.calsysAppWorker) {
            show(calsysPush.unsupported);
            return;
        }
        disable.disabled = true;
        window.calsysAppWorker.then(function (registration) {
            return registration.pushManager.getSubscription();
        }).then(function (subscription) {
            if (!subscription) {
                existingSubscription = null;
                registered = false;
                setPreferencesEnabled(false);
                show(calsysPush.disabled);
                return;
            }
            var data = dataFor('unsubscribe');
            data.append('endpoint', subscription.endpoint);
            return request(data).then(function () {
                return subscription.unsubscribe();
            }).then(function (removed) {
                if (!removed) {
                    throw new Error(calsysPush.failed);
                }
                existingSubscription = null;
                registered = false;
                setPreferencesEnabled(false);
                show(calsysPush.disabled);
            });
        }).catch(function (error) {
            show(error.message || calsysPush.failed);
        }).then(function () {
            disable.disabled = false;
        });
    });
}());
