(function () {
    'use strict';

    var TOKEN_KEY = 'katalog_api_token';
    var FLASH_KEY = 'katalog_flash';
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var currentUser = null;
    var userPromise = null;

    function getToken() {
        return window.sessionStorage.getItem(TOKEN_KEY);
    }

    function setToken(token) {
        window.sessionStorage.setItem(TOKEN_KEY, token);
    }

    function clearToken() {
        window.sessionStorage.removeItem(TOKEN_KEY);
        currentUser = null;
        userPromise = null;
    }

    async function apiFetch(path, options) {
        options = options || {};

        var headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');

        if (csrfToken) {
            headers.set('X-CSRF-TOKEN', csrfToken);
        }

        if (options.body && !headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }

        var token = getToken();
        if (token) {
            headers.set('Authorization', 'Bearer ' + token);
        }

        var response;

        try {
            response = await fetch(path, {
                method: options.method || 'GET',
                headers: headers,
                body: options.body,
                credentials: 'same-origin',
                cache: 'no-store',
                signal: options.signal
            });
        } catch (networkError) {
            if (networkError.name === 'AbortError') {
                throw networkError;
            }

            var offline = new Error('Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.');
            offline.status = 0;
            throw offline;
        }

        var text = await response.text();
        var payload = null;

        if (text) {
            try {
                payload = JSON.parse(text);
            } catch (parseError) {
                payload = { message: text };
            }
        }

        if (response.status === 401 && token) {
            clearToken();

            if (window.location.pathname !== '/login') {
                window.location.replace('/login');
            }

            var unauthorized = new Error('Sesi Anda berakhir. Silakan masuk kembali.');
            unauthorized.status = 401;
            throw unauthorized;
        }

        if (!response.ok) {
            var message = (payload && payload.message) || ('Permintaan gagal (' + response.status + ').');

            if (response.status === 429) {
                message = 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.';
            }

            var error = new Error(message);
            error.status = response.status;
            error.errors = payload && payload.errors ? payload.errors : {};
            throw error;
        }

        return payload;
    }

    function requireAuth() {
        if (!getToken()) {
            window.location.replace('/login');
            return false;
        }

        return true;
    }

    function redirectIfAuth() {
        if (getToken()) {
            window.location.replace('/equipments');
            return true;
        }

        return false;
    }

    function renderUser(user) {
        document.querySelectorAll('[data-current-user]').forEach(function (element) {
            element.textContent = user.name;
        });

        document.querySelectorAll('[data-current-role]').forEach(function (element) {
            element.textContent = user.role === 'admin' ? 'Admin' : 'Viewer';
        });

        document.querySelectorAll('[data-user-block]').forEach(function (element) {
            element.hidden = false;
        });

        document.querySelectorAll('[data-admin-only]').forEach(function (element) {
            element.hidden = user.role !== 'admin';
        });
    }

    function loadCurrentUser() {
        if (currentUser) {
            return Promise.resolve(currentUser);
        }

        if (userPromise) {
            return userPromise;
        }

        userPromise = apiFetch('/api/user')
            .then(function (user) {
                currentUser = user;
                renderUser(user);
                return user;
            })
            .catch(function (error) {
                userPromise = null;
                throw error;
            });

        return userPromise;
    }

    function requireUser() {
        if (!requireAuth()) {
            return Promise.reject(new Error('unauthenticated'));
        }

        return loadCurrentUser();
    }

    function isAdmin() {
        return !!currentUser && currentUser.role === 'admin';
    }

    function flash(message, type) {
        window.sessionStorage.setItem(FLASH_KEY, JSON.stringify({
            message: message,
            type: type || 'success'
        }));
    }

    function consumeFlash() {
        var raw = window.sessionStorage.getItem(FLASH_KEY);
        if (!raw) {
            return null;
        }

        window.sessionStorage.removeItem(FLASH_KEY);

        try {
            return JSON.parse(raw);
        } catch (error) {
            return null;
        }
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        var date = new Date(value);
        if (isNaN(date.getTime())) {
            return '-';
        }

        return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short'
        }).format(date);
    }

    window.KatalogApi = {
        apiFetch: apiFetch,
        getToken: getToken,
        setToken: setToken,
        clearToken: clearToken,
        requireAuth: requireAuth,
        redirectIfAuth: redirectIfAuth,
        loadCurrentUser: loadCurrentUser,
        requireUser: requireUser,
        isAdmin: isAdmin,
        flash: flash,
        consumeFlash: consumeFlash,
        formatDate: formatDate
    };
})();
