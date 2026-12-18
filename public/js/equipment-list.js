(function () {
    'use strict';

    var root = document.querySelector('[data-equipment-index]');
    if (!root) {
        return;
    }

    var api = window.KatalogApi;
    var apiUrl = root.getAttribute('data-api-url');
    var templates = {
        show: root.getAttribute('data-show-url-template') || '',
        edit: root.getAttribute('data-edit-url-template') || ''
    };

    var loading = root.querySelector('[data-state-loading]');
    var error = root.querySelector('[data-state-error]');
    var empty = root.querySelector('[data-state-empty]');
    var data = root.querySelector('[data-state-data]');
    var rows = root.querySelector('[data-rows]');
    var errorMessage = root.querySelector('[data-error-message]');
    var retry = root.querySelector('[data-retry]');
    var emptyTitle = root.querySelector('[data-empty-title]');
    var emptyText = root.querySelector('[data-empty-text]');
    var live = root.querySelector('[data-live-status]');
    var summary = document.querySelector('[data-summary]');
    var form = document.querySelector('[data-filter-form]');
    var reset = document.querySelector('[data-filter-reset]');
    var categoryFilter = document.querySelector('[data-category-filter]');
    var controller = null;
    var isAdmin = false;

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

    function setSummary(items) {
        if (!summary) {
            return;
        }

        var active = items.filter(function (item) {
            return item.status === 'aktif';
        }).length;

        summary.hidden = false;
        summary.querySelector('[data-summary-total]').textContent = String(items.length);
        summary.querySelector('[data-summary-active]').textContent = String(active);
        summary.querySelector('[data-summary-inactive]').textContent = String(items.length - active);

        var note = summary.querySelector('[data-summary-note]');
        if (note) {
            note.hidden = !hasFilter();
            note.textContent = hasFilter() ? 'angka mengikuti filter aktif' : '';
        }
    }

    function buildUrl() {
        var url = new URL(apiUrl, window.location.origin);

        if (form) {
            var params = new URLSearchParams(new FormData(form));
            params.forEach(function (value, key) {
                if (String(value).trim() !== '') {
                    url.searchParams.set(key, value);
                }
            });
        }

        return url.toString();
    }

    function hasFilter() {
        if (!form) {
            return false;
        }

        return Array.prototype.some.call(form.elements, function (element) {
            return element.name && String(element.value).trim() !== '';
        });
    }

    function cell(label, className) {
        var td = document.createElement('td');
        if (label) {
            td.setAttribute('data-label', label);
        }
        if (className) {
            td.className = className;
        }
        return td;
    }

    function renderRow(item) {
        var tr = document.createElement('tr');

        var code = cell('Kode');
        var codeSpan = document.createElement('span');
        codeSpan.className = 'code';
        codeSpan.textContent = item.code || '-';
        code.appendChild(codeSpan);

        var name = cell('Nama');
        var nameNode = document.createElement(templates.show ? 'a' : 'span');
        nameNode.textContent = item.name || '-';
        if (templates.show) {
            nameNode.href = templates.show.replace('__ID__', String(item.id));
        }
        name.appendChild(nameNode);

        var category = cell('Kategori', 'text-secondary');
        category.textContent = item.category && item.category.name ? item.category.name : '-';

        var status = cell('Status');
        var badge = document.createElement('span');
        var isActive = item.status === 'aktif';
        badge.className = 'status ' + (isActive ? 'status-on' : 'status-off');
        badge.textContent = isActive ? 'Aktif' : 'Nonaktif';
        status.appendChild(badge);

        var updated = cell('Diperbarui', 'text-secondary');
        updated.textContent = api.formatDate(item.updated_at);

        var actions = cell('Aksi');
        var wrap = document.createElement('div');
        wrap.className = 'row-actions';

        if (templates.show) {
            var detail = document.createElement('a');
            detail.href = templates.show.replace('__ID__', String(item.id));
            detail.className = 'link-action';
            detail.textContent = 'Detail';
            wrap.appendChild(detail);
        }

        if (isAdmin) {
            if (templates.edit) {
                var edit = document.createElement('a');
                edit.href = templates.edit.replace('__ID__', String(item.id));
                edit.className = 'link-action';
                edit.textContent = 'Edit';
                wrap.appendChild(edit);
            }

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'link-action is-danger';
            remove.setAttribute('data-bs-toggle', 'modal');
            remove.setAttribute('data-bs-target', '#confirmDialog');
            remove.setAttribute('data-confirm-url', '/api/equipments/' + encodeURIComponent(item.id));
            remove.setAttribute('data-confirm-method', 'DELETE');
            remove.setAttribute('data-confirm-label', 'Peralatan "' + (item.name || '') + '"');
            remove.setAttribute('data-confirm-text', 'akan dihapus dari katalog.');
            remove.textContent = 'Hapus';
            wrap.appendChild(remove);
        }

        actions.appendChild(wrap);

        [code, name, category, status, updated, actions].forEach(function (td) {
            tr.appendChild(td);
        });

        return tr;
    }

    function render(items) {
        rows.replaceChildren();

        items.forEach(function (item) {
            rows.appendChild(renderRow(item));
        });
    }

    function load() {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        setState('loading', 'Memuat data peralatan...');

        var requestUrl = buildUrl();
        var parsedUrl = new URL(requestUrl);
        window.history.replaceState(null, '', window.location.pathname + parsedUrl.search);

        api.apiFetch(requestUrl, { signal: controller.signal })
            .then(function (payload) {
                var items = Array.isArray(payload.data) ? payload.data : [];

                render(items);
                setSummary(items);

                if (items.length === 0) {
                    emptyTitle.textContent = hasFilter() ? 'Tidak ada data yang cocok' : 'Belum ada peralatan';
                    emptyText.textContent = hasFilter()
                        ? 'Coba ubah atau reset filter.'
                        : (isAdmin
                            ? 'Mulai dengan menambahkan peralatan pertama.'
                            : 'Data peralatan belum diisi oleh admin.');
                    setState('empty', 'Tidak ada data peralatan.');
                    return;
                }

                setState('data', items.length + ' peralatan dimuat.');
            })
            .catch(function (error) {
                if (error.name === 'AbortError' || error.status === 401) {
                    return;
                }

                if (summary) {
                    summary.hidden = true;
                }

                setState('error');
                errorMessage.textContent = error.message || 'Terjadi kesalahan saat mengambil data peralatan.';
                if (live) {
                    live.textContent = 'Gagal memuat data peralatan.';
                }
            });
    }

    function prefillFilter() {
        if (!form) {
            return;
        }

        var params = new URLSearchParams(window.location.search);
        Array.prototype.forEach.call(form.elements, function (element) {
            if (element.name && params.has(element.name)) {
                element.value = params.get(element.name);
            }
        });
    }

    function loadCategories() {
        if (!categoryFilter) {
            return Promise.resolve();
        }

        return api.apiFetch('/api/categories').then(function (payload) {
            (payload.data || []).forEach(function (category) {
                var option = document.createElement('option');
                option.value = String(category.id);
                option.textContent = category.name;
                categoryFilter.appendChild(option);
            });
        });
    }

    if (retry) {
        retry.addEventListener('click', load);
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            load();
        });
    }

    if (reset) {
        reset.addEventListener('click', function () {
            if (form) {
                form.reset();
            }
            load();
        });
    }

    api.requireUser()
        .then(function () {
            isAdmin = api.isAdmin();

            // Filter kategori bersifat opsional: jika gagal dimuat, daftar
            // peralatan tetap harus tampil.
            return loadCategories().catch(function () {});
        })
        .then(function () {
            prefillFilter();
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
                    : 'Terjadi kesalahan saat menyiapkan halaman peralatan.';
            }
            if (live) {
                live.textContent = 'Gagal memuat data peralatan.';
            }
        });
})();
