(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        // Tutup alert secara manual.
        document.addEventListener('click', function (event) {
            var dismiss = event.target.closest('[data-dismiss-alert]');
            if (!dismiss) {
                return;
            }

            var box = dismiss.closest('.alert');
            if (box) {
                box.remove();
            }
        });

        // Alert sukses/info hilang sendiri setelah beberapa detik.
        window.setTimeout(function () {
            document.querySelectorAll('.alert[data-autohide]').forEach(function (box) {
                box.remove();
            });
        }, 6000);

        var dialog = document.getElementById('confirmDialog');
        if (!dialog) {
            return;
        }

        // Satu dialog konfirmasi dipakai ulang oleh semua tombol hapus.
        dialog.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) {
                return;
            }

            dialog.querySelector('[data-confirm-label]').textContent =
                trigger.getAttribute('data-confirm-label') || 'Data ini';
            dialog.querySelector('[data-confirm-text]').textContent =
                trigger.getAttribute('data-confirm-text') || 'akan dihapus.';
            dialog.dataset.confirmUrl = trigger.getAttribute('data-confirm-url') || '';
            dialog.dataset.confirmMethod = trigger.getAttribute('data-confirm-method') || 'DELETE';
            dialog.dataset.confirmRedirect = trigger.getAttribute('data-confirm-redirect') || '';
        });

        dialog.addEventListener('click', function (event) {
            var button = event.target.closest('[data-confirm-ok]');
            if (!button) {
                return;
            }

            var url = dialog.dataset.confirmUrl;
            if (!url || !window.KatalogApi) {
                return;
            }

            button.disabled = true;

            window.KatalogApi.apiFetch(url, { method: dialog.dataset.confirmMethod || 'DELETE' })
                .then(function () {
                    window.KatalogApi.flash('Data berhasil dihapus.');
                    if (dialog.dataset.confirmRedirect) {
                        window.location.replace(dialog.dataset.confirmRedirect);
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function (error) {
                    button.disabled = false;

                    // Tutup modal agar pesan error di halaman tidak tertutup overlay.
                    if (window.bootstrap && window.bootstrap.Modal) {
                        var modal = window.bootstrap.Modal.getInstance(dialog);
                        if (modal) {
                            modal.hide();
                        }
                    }

                    var box = document.querySelector('[data-flash]');
                    if (box) {
                        box.className = 'alert alert-danger mt-3 mb-0';
                        box.textContent = error.message;
                        box.hidden = false;
                        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else {
                        window.alert(error.message);
                    }
                });
        });

        dialog.addEventListener('hidden.bs.modal', function () {
            delete dialog.dataset.confirmUrl;
            delete dialog.dataset.confirmMethod;
            delete dialog.dataset.confirmRedirect;
        });
    });
})();
