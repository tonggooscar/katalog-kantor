(function () {
    'use strict';

    var form = document.querySelector('[data-category-form]');
    if (!form) {
        return;
    }

    var api = window.KatalogApi;
    var mode = form.getAttribute('data-mode') || 'create';
    var categoryId = form.getAttribute('data-category-id') || '';
    var nameInput = form.querySelector('[data-field="name"]');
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

    function showForbidden() {
        setBusy(false);
        if (submit) {
            submit.disabled = true;
        }

        if (formError) {
            formError.textContent = 'Akses ditolak. Hanya admin yang dapat menambah atau mengubah kategori.';
            formError.hidden = false;
        }
    }

    function clearErrors() {
        form.querySelectorAll('[data-error-for]').forEach(function (element) {
            element.hidden = true;
            element.textContent = '';
        });

        nameInput.classList.remove('is-invalid');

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
                formError.textContent = error.message || 'Kategori tidak ditemukan.';
                formError.hidden = false;
            }
            return;
        }

        if (error.status === 422 && error.errors) {
            Object.keys(error.errors).forEach(function (key) {
                var target = document.querySelector('[data-error-for="' + key + '"]');
                if (target) {
                    target.textContent = error.errors[key][0];
                    target.hidden = false;
                }

                var input = form.querySelector('[data-field="' + key + '"]');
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

    function loadCategory() {
        // Belum ada endpoint show kategori, jadi data dicari dari index.
        return api.apiFetch('/api/categories').then(function (payload) {
            var category = (payload.data || []).filter(function (item) {
                return String(item.id) === String(categoryId);
            })[0];

            if (!category) {
                var notFound = new Error('Kategori tidak ditemukan.');
                notFound.status = 404;
                throw notFound;
            }

            nameInput.value = category.name || '';
        });
    }

    setBusy(true);

    api.requireUser().then(function (user) {
        if (user.role !== 'admin') {
            showForbidden();
            return;
        }

        if (mode === 'edit') {
            return loadCategory();
        }
    }).then(function () {
        if (submit && !submit.disabled) {
            setBusy(false);
        }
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

        var path = mode === 'edit'
            ? '/api/categories/' + encodeURIComponent(categoryId)
            : '/api/categories';
        var method = mode === 'edit' ? 'PUT' : 'POST';

        api.apiFetch(path, {
            method: method,
            body: JSON.stringify({ name: nameInput.value.trim() })
        }).then(function () {
            api.flash(mode === 'edit' ? 'Kategori berhasil diperbarui.' : 'Kategori berhasil ditambahkan.');
            window.location.replace('/categories');
        }).catch(showError).finally(function () {
            if (submit) {
                submit.disabled = false;
            }
        });
    });
})();
