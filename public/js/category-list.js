(function () {
    'use strict';

    var root = document.querySelector('[data-category-index]');
    if (!root) {
        return;
    }

    var api = window.KatalogApi;
    var apiUrl = root.getAttribute('data-api-url');
    var editTemplate = root.getAttribute('data-edit-url-template') || '';
    var equipmentsUrl = root.getAttribute('data-equipments-url') || '/equipments';

    var loading = root.querySelector('[data-state-loading]');
    var error = root.querySelector('[data-state-error]');
    var empty = root.querySelector('[data-state-empty]');
    var data = root.querySelector('[data-state-data]');
    var rows = root.querySelector('[data-rows]');
    var errorMessage = root.querySelector('[data-error-message]');
    var retry = root.querySelector('[data-retry]');
    var live = root.querySelector('[data-live-status]');
    var isAdmin = false;
    var controller = null;

    function setState(state, message) {
        loading.hidden = state !== 'loading';
        error.hidden = state !== 'error';
        empty.hidden = state !== 'empty';
        data.hidden = state !== 'data';
        root.setAttribute('aria-busy', state === 'loading' ? 'true' : 'false');

        if (live) {
            live.textContent = message || '';
        }
    }

    function cell(label) {
        var td = document.createElement('td');
        td.setAttribute('data-label', label);
        return td;
    }

    function renderRow(item) {
        var tr = document.createElement('tr');

        var name = cell('Nama');
        name.textContent = item.name || '-';

        var count = cell('Peralatan');
        count.className = 'text-secondary';
        count.textContent = String(item.equipments_count || 0);

        var actions = cell('Aksi');
        var wrap = document.createElement('div');
        wrap.className = 'row-actions';

        var read = document.createElement('a');
        read.href = equipmentsUrl + '?category_id=' + encodeURIComponent(item.id);
        read.className = 'link-action';
        read.textContent = 'Lihat peralatan';
        wrap.appendChild(read);

        if (isAdmin) {
            var edit = document.createElement('a');
            edit.href = editTemplate.replace('__ID__', String(item.id));
            edit.className = 'link-action';
            edit.textContent = 'Edit';
            wrap.appendChild(edit);

            // `all_equipments_count` mencakup peralatan soft-deleted, sama
            // dengan aturan hapus di backend. Fallback untuk API lama.
            var deletableCount = typeof item.all_equipments_count === 'number'
                ? item.all_equipments_count
                : item.equipments_count;

            if (!deletableCount) {
                var remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'link-action is-danger';
                remove.setAttribute('data-bs-toggle', 'modal');
                remove.setAttribute('data-bs-target', '#confirmDialog');
                remove.setAttribute('data-confirm-url', '/api/categories/' + encodeURIComponent(item.id));
                remove.setAttribute('data-confirm-method', 'DELETE');
                remove.setAttribute('data-confirm-label', 'Kategori "' + (item.name || '') + '"');
                remove.setAttribute('data-confirm-text', 'akan dihapus.');
                remove.textContent = 'Hapus';
                wrap.appendChild(remove);
            }
        }

        actions.appendChild(wrap);

        [name, count, actions].forEach(function (td) {
            tr.appendChild(td);
        });

        return tr;
    }

    function load() {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        setState('loading', 'Memuat data kategori...');

        api.apiFetch(apiUrl, { signal: controller.signal })
            .then(function (payload) {
                var items = Array.isArray(payload.data) ? payload.data : [];

                rows.replaceChildren();
                items.forEach(function (item) {
                    rows.appendChild(renderRow(item));
                });

                if (items.length === 0) {
                    setState('empty', 'Tidak ada data kategori.');
                    return;
                }

                setState('data', items.length + ' kategori dimuat.');
            })
            .catch(function (err) {
                if (err.name === 'AbortError' || err.status === 401) {
                    return;
                }

                setState('error');
                errorMessage.textContent = err.message || 'Terjadi kesalahan saat mengambil data kategori.';
                if (live) {
                    live.textContent = 'Gagal memuat data kategori.';
                }
            });
    }

    if (retry) {
        retry.addEventListener('click', load);
    }

    api.requireUser()
        .then(function () {
            isAdmin = api.isAdmin();
            load();
        })
        .catch(function (error) {
            if (error && error.status === 401) {
                return;
            }

            setState('error');
            if (errorMessage) {
                errorMessage.textContent = error && error.message
                    ? error.message
                    : 'Terjadi kesalahan saat menyiapkan halaman kategori.';
            }
            if (live) {
                live.textContent = 'Gagal memuat data kategori.';
            }
        });
})();
