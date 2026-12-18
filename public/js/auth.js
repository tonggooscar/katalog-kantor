(function () {
    'use strict';

    var api = window.KatalogApi;
    if (!api) {
        return;
    }

    var loginForm = document.querySelector('[data-login-form]');

    if (loginForm) {
        api.redirectIfAuth();

        loginForm.addEventListener('submit', function (event) {
            event.preventDefault();

            var errorBox = document.querySelector('[data-login-error]');
            var submit = loginForm.querySelector('button[type="submit"]');

            if (errorBox) {
                errorBox.hidden = true;
            }
            if (submit) {
                submit.disabled = true;
            }

            api.apiFetch('/api/login', {
                method: 'POST',
                body: JSON.stringify({
                    email: loginForm.elements.email.value,
                    password: loginForm.elements.password.value
                })
            }).then(function (payload) {
                api.setToken(payload.access_token);
                return api.loadCurrentUser();
            }).then(function () {
                window.location.replace('/equipments');
            }).catch(function (error) {
                if (errorBox) {
                    errorBox.textContent = error.message;
                    errorBox.hidden = false;
                }
            }).finally(function () {
                if (submit) {
                    submit.disabled = false;
                }
            });
        });
    }

    var logoutButton = document.querySelector('[data-logout]');

    if (logoutButton) {
        logoutButton.addEventListener('click', function () {
            api.apiFetch('/api/logout', { method: 'POST' })
                .catch(function () {})
                .finally(function () {
                    api.clearToken();
                    window.location.replace('/login');
                });
        });
    }

    if (document.body.hasAttribute('data-protected')) {
        if (api.getToken()) {
            api.loadCurrentUser().catch(function () {});
        } else if (!document.querySelector('[data-public-error]')) {
            api.requireAuth();
        }
    }

    var flash = api.consumeFlash();

    if (flash) {
        var box = document.querySelector('[data-flash]');
        if (box) {
            box.className = 'alert alert-' + (flash.type === 'error' ? 'danger' : flash.type);
            box.textContent = flash.message;
            box.hidden = false;
        }
    }
})();
