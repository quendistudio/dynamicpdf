+function ($) {
    'use strict';

    function mountPdfPreview(root) {
        $(root).find('[data-dynamicpdf-pdf-preview]').each(function () {
            var iframe = this;
            if (iframe.dataset.mounted === '1' || !iframe.dataset.pdf) {
                return;
            }

            iframe.dataset.mounted = '1';
            fetch('data:application/pdf;base64,' + iframe.dataset.pdf)
                .then(function (response) { return response.blob(); })
                .then(function (blob) {
                    iframe.src = URL.createObjectURL(blob);
                });
        });
    }

    $(document).on('ajaxAlways shown.bs.modal', function () {
        mountPdfPreview(document);
    });

    $(document).on('click', '[data-dynamicpdf-close-tab]', function (event) {
        if (!window.opener) {
            return;
        }

        event.preventDefault();
        window.close();
        var href = this.href;
        setTimeout(function () {
            if (!window.closed && href) {
                window.location.href = href;
            }
        }, 200);
    });
}(window.jQuery);
