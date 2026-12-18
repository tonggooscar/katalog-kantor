(function () {
    'use strict';

    var form = document.querySelector('[data-equipment-form]');
    if (!form) {
        return;
    }

    var api = window.KatalogApi;
    var mode = form.getAttribute('data-mode') || 'create';
    var equipmentId = form.getAttribute('data-equipment-id') || '';
    var categorySelect = form.querySelector('[data-field="category_id"]');
    var formError = document.querySelector('[data-form-error]');
    var loading = document.querySelector('[data-form-loading]');
    var submit = form.querySelector('button[type="submit"]');

    function setBusy(busy) {
        if (submit) {
            submit.disabled = busy;
        }

        form.setAttribute('aria-busy', busy ? 'true' : 'false');

        if (loading) {
            loading.hidden = !busy;
        }
    }

    function field(name) {
        return form.querySelector('[data-field="' + name + '"]');
    }

    function loadCategories() {
        return api.apiFetch('/api/categories').then(function (payload) {
            (payload.data || []).forEach(function (category) {
                var option = document.createElement('option');
                option.value = String(category.id);
                option.textContent = category.name;
                categorySelect.appendChild(option);
            });
        });
    }

    function loadEquipment() {
        return api.apiFetch('/api/equipments/' + encodeURIComponent(equipmentId)).then(function (payload) {
            var item = payload.data;

            field('code').value = item.code || '';
            field('name').value = item.name || '';
            field('status').value = item.status || 'aktif';
            categorySelect.value = String(item.category_id || '');
        });
    }

    function showForbidden() {
        setBusy(false);
        if (submit) {
            submit.disabled = true;
        }

        if (formError) {
            formError.textContent = 'Akses ditolak. Hanya admin yang dapat menambah atau mengubah peralatan.';
            formError.hidden = false;
        }
    }

    function clearErrors() {
        form.querySelectorAll('[data-error-for]').forEach(function (element) {
            element.hidden = true;
            element.textContent = '';
        });

        form.querySelectorAll('[data-field]').forEach(function (element) {
            element.classList.remove('is-invalid');
        });

        if (formError) {
            formError.hidden = true;
            formError.textContent = '';
        }
    }

    function showError(error) {
        if (!error || error.status === 401) {
            return;
        }

        if (error.status === 404) {
            if (submit) {
                submit.disabled = true;
            }

            if (formError) {
                formError.textContent = 'Peralatan tidak ditemukan.';
                formError.hidden = false;
            }
            return;
        }

        if (error.status === 422 && error.errors) {
            Object.keys(error.errors).forEach(function (key) {
                var message = error.errors[key][0];
                var target = document.querySelector('[data-error-for="' + key + '"]');

                if (target) {
                    target.textContent = message;
                    target.hidden = false;
                }

                var input = field(key);
                if (input) {
                    input.classList.add('is-invalid');
                }
            });

            return;
        }

        if (formError) {
            formError.textContent = error.message;
            formError.hidden = false;
        }
    }

    setBusy(true);

    api.requireUser().then(function (user) {
        if (user.role !== 'admin') {
            showForbidden();
            return;
        }

        return loadCategories().then(function () {
            if (mode === 'edit') {
                return loadEquipment();
            }
        }).then(function () {
            setBusy(false);
        });
    }).catch(function (error) {
        setBusy(false);
        showError(error);
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearErrors();

        if (submit) {
            submit.disabled = true;
        }

        var payload = {
            code: field('code').value.trim(),
            name: field('name').value.trim(),
            category_id: categorySelect.value,
            status: field('status').value
        };

        var path = mode === 'edit'
            ? '/api/equipments/' + encodeURIComponent(equipmentId)
            : '/api/equipments';
        var method = mode === 'edit' ? 'PUT' : 'POST';

        api.apiFetch(path, {
            method: method,
            body: JSON.stringify(payload)
        }).then(function (response) {
            api.flash(mode === 'edit' ? 'Peralatan berhasil diperbarui.' : 'Peralatan berhasil ditambahkan.');
            window.location.replace('/equipments/' + response.data.id);
        }).catch(showError).finally(function () {
            if (submit) {
                submit.disabled = false;
            }
        });
    });
})();
