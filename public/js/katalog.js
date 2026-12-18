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

            $dialog.find('[data-confirm-form]').attr('action', $trigger.data('action'));
            $dialog.find('[data-confirm-label]').text($trigger.data('label') || 'Data ini');
            $dialog.find('[data-confirm-text]').text($trigger.data('text') || 'akan dihapus.');
        });

        $('#confirmDialog').on('hidden.bs.modal', function () {
            $(this).find('[data-confirm-form]').attr('action', '');
        });
    });
})(jQuery);
