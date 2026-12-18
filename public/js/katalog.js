(function ($) {
    'use strict';

    $(function () {
        // Tutup alert secara manual.
        $(document).on('click', '[data-dismiss-alert]', function () {
            $(this).closest('.alert').fadeOut(120, function () {
                $(this).remove();
            });
        });

        // Alert sukses/info hilang sendiri setelah beberapa detik.
        window.setTimeout(function () {
            $('.alert[data-autohide]').fadeOut(200, function () {
                $(this).remove();
            });
        }, 6000);

        // Satu dialog konfirmasi dipakai ulang oleh semua tombol hapus.
        $('#confirmDialog').on('show.bs.modal', function (event) {
            var $trigger = $(event.relatedTarget);
            var $dialog = $(this);

            $dialog.find('[data-confirm-label]').text($trigger.attr('data-confirm-label') || 'Data ini');
            $dialog.find('[data-confirm-text]').text($trigger.attr('data-confirm-text') || 'akan dihapus.');
            $dialog.data('confirm-url', $trigger.attr('data-confirm-url'));
            $dialog.data('confirm-method', $trigger.attr('data-confirm-method') || 'DELETE');
            $dialog.data('confirm-redirect', $trigger.attr('data-confirm-redirect'));
        });

        $('#confirmDialog').on('click', '[data-confirm-ok]', function () {
            var $dialog = $('#confirmDialog');
            var url = $dialog.data('confirm-url');

            if (!url || !window.KatalogApi) {
                return;
            }

            var $button = $(this).prop('disabled', true);

            window.KatalogApi.apiFetch(url, { method: $dialog.data('confirm-method') || 'DELETE' })
                .then(function () {
                    window.KatalogApi.flash('Data berhasil dihapus.');
                    var redirect = $dialog.data('confirm-redirect');
                    if (redirect) {
                        window.location.replace(redirect);
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function (error) {
                    $button.prop('disabled', false);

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

        $('#confirmDialog').on('hidden.bs.modal', function () {
            $(this).removeData('confirm-url').removeData('confirm-method').removeData('confirm-redirect');
        });
    });
})(jQuery);
