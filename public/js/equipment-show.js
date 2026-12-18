(function () {
    'use strict';

    var root = document.querySelector('[data-equipment-show]');
    if (!root) {
        return;
    }

    var api = window.KatalogApi;
    var id = root.getAttribute('data-equipment-id');
    var loading = root.querySelector('[data-state-loading]');
    var errorState = root.querySelector('[data-state-error]');
    var content = root.querySelector('[data-state-content]');
    var errorMessage = root.querySelector('[data-error-message]');
    var retry = root.querySelector('[data-retry]');
    var name = document.querySelector('[data-equipment-name]');
    var editLink = document.querySelector('[data-edit-link]');
    var deleteButton = document.querySelector('[data-delete]');

    function set(selector, value) {
        var element = document.querySelector(selector);
        if (element) {
            element.textContent = value;
        }
    }

    function load() {
        loading.hidden = false;
        errorState.hidden = true;
        content.hidden = true;

        api.requireUser().then(function () {
            return api.apiFetch('/api/equipments/' + encodeURIComponent(id));
        }).then(function (payload) {
            var item = payload.data;

            if (api.isAdmin()) {
                if (editLink) {
                    editLink.href = '/equipments/' + encodeURIComponent(id) + '/edit';
                    editLink.hidden = false;
                }

                if (deleteButton) {
                    deleteButton.hidden = false;
                    deleteButton.setAttribute('data-confirm-url', '/api/equipments/' + encodeURIComponent(id));
                    deleteButton.setAttribute('data-confirm-label', 'Peralatan "' + (item.name || '') + '"');
                    deleteButton.setAttribute('data-confirm-text', 'akan dihapus dari katalog.');
                    deleteButton.setAttribute('data-confirm-redirect', '/equipments');
                }
            }

            if (name) {
                name.textContent = item.name;
            }

            set('[data-equipment-code]', item.code || '-');
            set('[data-equipment-category]', item.category ? item.category.name : '-');
            set('[data-equipment-created]', api.formatDate(item.created_at));
            set('[data-equipment-updated]', api.formatDate(item.updated_at));

            var status = document.querySelector('[data-equipment-status]');
            if (status) {
                var isActive = item.status === 'aktif';
                status.className = 'status ' + (isActive ? 'status-on' : 'status-off');
                status.textContent = isActive ? 'Aktif' : 'Nonaktif';
            }

            loading.hidden = true;
            content.hidden = false;
        }).catch(function (error) {
            if (error.status === 401) {
                return;
            }

            loading.hidden = true;
            errorState.hidden = false;
            errorMessage.textContent = error.status === 404
                ? 'Peralatan tidak ditemukan.'
                : error.message;
        });
    }

    if (retry) {
        retry.addEventListener('click', load);
    }

    load();
})();
