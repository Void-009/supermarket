/**
 * Bridge between the Laravel site and the Capacitor native shell.
 *
 * In a normal browser this file is a no-op. Inside the Android/iOS app,
 * Capacitor injects window.Capacitor and native plugins, which this module
 * uses for the hardware back button, splash screen, camera permission, and
 * device push notifications.
 */
(function () {
    var TOKEN_KEY = 'mdelight-native-push-token';
    var CHANNEL_ID = 'mdelight_orders';
    var pushListenersReady = false;

    function capacitor() {
        return window.Capacitor || null;
    }

    function isNative() {
        var cap = capacitor();
        return !!(cap && typeof cap.isNativePlatform === 'function' && cap.isNativePlatform());
    }

    function plugin(name) {
        var cap = capacitor();
        return cap && cap.Plugins ? cap.Plugins[name] : null;
    }

    function platform() {
        var cap = capacitor();
        if (cap && typeof cap.getPlatform === 'function') {
            return cap.getPlatform();
        }
        return 'web';
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function appUrl(path) {
        var base = window.__APP_URL || '';
        return base.replace(/\/$/, '') + path;
    }

    function storedToken() {
        try {
            return localStorage.getItem(TOKEN_KEY) || '';
        } catch (e) {
            return '';
        }
    }

    function storeToken(token) {
        try {
            if (token) localStorage.setItem(TOKEN_KEY, token);
            else localStorage.removeItem(TOKEN_KEY);
        } catch (e) {}
    }

    function postJson(path, body) {
        return fetch(appUrl(path), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify(body),
        }).then(function (response) {
            if (!response.ok) {
                return response.text().then(function (text) {
                    throw new Error('The server rejected the device token (HTTP ' + response.status + '). ' + text.slice(0, 200));
                });
            }
            return response;
        });
    }

    function hideSplash() {
        var splash = plugin('SplashScreen');
        if (splash && typeof splash.hide === 'function') {
            splash.hide().catch(function () {});
        }
    }

    function setupStatusBar() {
        var statusBar = plugin('StatusBar');
        if (!statusBar) return;
        if (typeof statusBar.setBackgroundColor === 'function') {
            statusBar.setBackgroundColor({ color: '#0f172a' }).catch(function () {});
        }
        if (typeof statusBar.setStyle === 'function') {
            statusBar.setStyle({ style: 'DARK' }).catch(function () {});
        }
    }

    function setupBackButton() {
        var app = plugin('App');
        if (!app || typeof app.addListener !== 'function') return;

        app.addListener('backButton', function (event) {
            if (event && event.canGoBack) {
                window.history.back();
                return;
            }
            if (typeof app.exitApp === 'function') {
                app.exitApp();
            }
        });
    }

    function openNotificationUrl(notification) {
        var data = (notification && (notification.data || (notification.notification && notification.notification.data))) || {};
        var url = data.url || '/';
        if (!url) return;
        if (url.indexOf('http') === 0) {
            window.location.href = url;
            return;
        }
        window.location.href = appUrl(url.charAt(0) === '/' ? url : '/' + url);
    }

    function ensurePushChannel() {
        var push = plugin('PushNotifications');
        if (!push || platform() !== 'android' || typeof push.createChannel !== 'function') {
            return Promise.resolve();
        }
        return push.createChannel({
            id: CHANNEL_ID,
            name: 'Orders and alerts',
            description: 'Order updates, discounts, and store alerts',
            importance: 5,
            visibility: 1,
            vibration: true,
        }).catch(function () {});
    }

    function listenForPush() {
        var push = plugin('PushNotifications');
        if (!push || typeof push.addListener !== 'function') {
            return Promise.resolve();
        }
        if (pushListenersReady) {
            return Promise.resolve();
        }
        pushListenersReady = true;

        return Promise.all([
            push.addListener('registration', function (token) {
                var value = token && token.value ? token.value : '';
                if (!value) return;
                storeToken(value);
                if (window.__isLoggedIn) {
                    postJson('/push/device', { token: value, platform: platform() === 'ios' ? 'ios' : 'android' }).catch(function () {});
                }
                window.dispatchEvent(new CustomEvent('push-subscription-changed', { detail: { subscribed: true } }));
            }),
            push.addListener('registrationError', function () {
                window.dispatchEvent(new CustomEvent('push-subscription-changed', { detail: { subscribed: false } }));
            }),
            push.addListener('pushNotificationActionPerformed', function (event) {
                openNotificationUrl(event && event.notification ? event.notification : event);
            }),
        ]);
    }

    window.NativeApp = {
        isNative: isNative,
        platform: platform,

        scanNativeBarcode: function () {
            if (!isNative()) {
                return Promise.reject(new Error('Native barcode scanning is only available in the M-DELIGHT app.'));
            }
            var scanner = plugin('BarcodeScanner');
            if (!scanner || typeof scanner.scan !== 'function') {
                return Promise.reject(new Error('This app build does not include the native barcode scanner yet.'));
            }

            var formats = ['EAN_13', 'EAN_8', 'UPC_A', 'UPC_E', 'CODE_128', 'CODE_39', 'CODE_93', 'ITF', 'CODABAR', 'QR_CODE', 'DATA_MATRIX'];

            var ensureModule = Promise.resolve();
            if (platform() === 'android' && typeof scanner.isGoogleBarcodeScannerModuleAvailable === 'function') {
                ensureModule = scanner.isGoogleBarcodeScannerModuleAvailable().then(function (result) {
                    if (result && result.available) return;
                    if (typeof scanner.installGoogleBarcodeScannerModule === 'function') {
                        return scanner.installGoogleBarcodeScannerModule();
                    }
                });
            }

            return ensureModule.then(function () {
                return scanner.scan({ formats: formats, autoZoom: true });
            }).then(function (result) {
                var list = result && result.barcodes ? result.barcodes : [];
                var first = list[0] || {};
                var value = String(first.rawValue || first.displayValue || '').trim();
                if (!value) return Promise.reject('Cancelled');
                return value;
            }).catch(function (err) {
                var msg = String((err && (err.message || err)) || '');
                if (msg.toLowerCase().indexOf('cancel') !== -1) return Promise.reject('Cancelled');
                return Promise.reject(err);
            });
        },

        ensureCamera: function () {
            if (!isNative()) return Promise.resolve(true);
            var camera = plugin('Camera');
            if (!camera || typeof camera.requestPermissions !== 'function') {
                return Promise.resolve(true);
            }
            return camera.requestPermissions({ permissions: ['camera'] }).then(function (status) {
                return !status || status.camera === 'granted' || status.camera === 'limited';
            }).catch(function () {
                return true;
            });
        },

        getPushStatus: function () {
            if (!isNative()) return Promise.resolve(false);
            var push = plugin('PushNotifications');
            if (!push) return Promise.resolve(false);
            return push.checkPermissions().then(function (status) {
                return status && status.receive === 'granted' && !!storedToken();
            }).catch(function () {
                return !!storedToken();
            });
        },

        subscribePush: function () {
            if (!isNative()) {
                return Promise.reject(new Error('Native notifications are only available in the M-DELIGHT app.'));
            }
            if (!window.__isLoggedIn) {
                return Promise.reject(new Error('Sign in first, then enable notifications.'));
            }

            var push = plugin('PushNotifications');
            if (!push) {
                return Promise.reject(new Error('This app build cannot register for notifications yet.'));
            }

            return push.checkPermissions().then(function (status) {
                if (status && status.receive === 'prompt') {
                    return push.requestPermissions();
                }
                return status;
            }).then(function (status) {
                if (!status || status.receive !== 'granted') {
                    throw new Error('Notification permission was declined, so notifications stay off.');
                }
                return ensurePushChannel().then(function () {
                    return listenForPush();
                }).then(function () {
                    return new Promise(function (resolve, reject) {
                        var settled = false;
                        var timeout = setTimeout(function () {
                            if (settled) return;
                            settled = true;
                            var existing = storedToken();
                            if (existing) {
                                resolve(existing);
                                return;
                            }
                            reject(new Error('The phone did not return a notification token. Add the Firebase google-services.json file and rebuild the app.'));
                        }, 12000);

                        push.addListener('registration', function (token) {
                            if (settled) return;
                            settled = true;
                            clearTimeout(timeout);
                            resolve(token && token.value ? token.value : storedToken());
                        });
                        push.addListener('registrationError', function (err) {
                            if (settled) return;
                            settled = true;
                            clearTimeout(timeout);
                            reject(new Error((err && err.error) || 'Could not register this phone for notifications.'));
                        });

                        push.register().catch(function (err) {
                            if (settled) return;
                            settled = true;
                            clearTimeout(timeout);
                            reject(err);
                        });
                    });
                });
            }).then(function (token) {
                if (!token) {
                    throw new Error('Could not register this phone for notifications.');
                }
                storeToken(token);
                return postJson('/push/device', {
                    token: token,
                    platform: platform() === 'ios' ? 'ios' : 'android',
                });
            }).then(function () {
                window.dispatchEvent(new CustomEvent('push-subscription-changed', { detail: { subscribed: true } }));
                return { success: true };
            });
        },

        unsubscribePush: function () {
            if (!isNative()) {
                return Promise.reject(new Error('Native notifications are only available in the M-DELIGHT app.'));
            }
            var token = storedToken();
            var push = plugin('PushNotifications');
            var unregister = push && typeof push.unregister === 'function'
                ? push.unregister().catch(function () {})
                : Promise.resolve();

            return unregister.then(function () {
                if (!token) return null;
                return postJson('/push/device/unsubscribe', { token: token }).catch(function () {});
            }).then(function () {
                storeToken('');
                window.dispatchEvent(new CustomEvent('push-subscription-changed', { detail: { subscribed: false } }));
                return { success: true };
            });
        },
    };

    function boot() {
        if (!isNative()) return;

        document.documentElement.classList.add('native-app');
        if (document.body) document.body.classList.add('native-app');

        setupStatusBar();
        setupBackButton();
        listenForPush();
        hideSplash();

        if (window.__isLoggedIn) {
            window.NativeApp.getPushStatus().then(function (subscribed) {
                if (subscribed && storedToken()) {
                    postJson('/push/device', {
                        token: storedToken(),
                        platform: platform() === 'ios' ? 'ios' : 'android',
                    }).catch(function () {});
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
