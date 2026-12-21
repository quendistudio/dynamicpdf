<?php

use Endroid\QrCode\QrCode;
use Quendistudio\DynamicPDF\Classes\PDF;
use Quendistudio\DynamicPDF\Classes\PDFManager;
use Quendistudio\DynamicPDF\Models\Template;

describe('Demo templates', function () {
    beforeEach(function () {
        PDFManager::instance()->registerTemplates(['quendistudio.dynamicpdf::pdf.invoice', 'quendistudio.dynamicpdf::pdf.header_and_footer']);
        PDFManager::instance()->registerLayouts(['quendistudio.dynamicpdf::pdf.layouts.default', 'quendistudio.dynamicpdf::pdf.layouts.header_and_footer']);
        $GLOBALS['_dompdf_warnings'] = [];
    });

    it('renders the header and footer demo on the two pages its single page break asks for', function () {
        $pdf = PDF::loadTemplate('quendistudio.dynamicpdf::pdf.header_and_footer');
        $pdf->render();

        expect($pdf->getDomPDF()->getCanvas()->get_page_count())->toBe(2);
    });

    it('shows a QR code on the invoice only when its package is installed, still on one page', function () {
        $html = PDF::parseTemplate(Template::byCode('quendistudio.dynamicpdf::pdf.invoice'));

        $pdf = PDF::loadTemplate('quendistudio.dynamicpdf::pdf.invoice');
        $pdf->render();

        expect(str_contains($html, 'src="data:image/'))->toBe(class_exists(QrCode::class))
            ->and($pdf->getDomPDF()->getCanvas()->get_page_count())->toBe(1);
    });

    it('renders the demo without CSS or asset warnings with remote assets disabled', function (string $code) {
        $pdf = PDF::loadTemplate($code);

        expect($pdf->getDomPDF()->getOptions()->getIsRemoteEnabled())->toBeFalse();

        $pdf->render();

        $dompdfWarnings = preg_grep('/CSS|Error loading|Permission denied|remote file/', $GLOBALS['_dompdf_warnings']);

        expect($dompdfWarnings)->toBeEmpty();
    })->with([['quendistudio.dynamicpdf::pdf.invoice'], ['quendistudio.dynamicpdf::pdf.header_and_footer']]);
});
