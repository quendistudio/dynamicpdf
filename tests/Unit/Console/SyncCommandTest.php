<?php

use Illuminate\Support\Facades\Artisan;
use Quendistudio\DynamicPDF\Classes\PDFManager;
use Quendistudio\DynamicPDF\Models\Template;

describe('dynamicpdf:sync', function () {
    it('creates registered views and reports what it did', function () {
        PDFManager::instance()->registerLayouts(['quendistudio.dynamicpdf::pdf.layouts.default', 'quendistudio.dynamicpdf::pdf.layouts.missing']);
        PDFManager::instance()->registerTemplates(['quendistudio.dynamicpdf::pdf.invoice']);

        $exitCode = Artisan::call('dynamicpdf:sync');
        $output = Artisan::output();

        expect(Template::whereCode('quendistudio.dynamicpdf::pdf.invoice')->exists())->toBeTrue()
            ->and($output)->toContain('quendistudio.dynamicpdf::pdf.layouts.default')
            ->and($output)->toContain('quendistudio.dynamicpdf::pdf.invoice')
            ->and($output)->toContain('quendistudio.dynamicpdf::pdf.layouts.missing')
            ->and($exitCode)->toBe(1);
    });

    it('fails for a stored view-driven record whose view file went missing', function (string $kind) {
        if ($kind === 'template') {
            PDFManager::instance()->registerTemplates(['quendistudio.dynamicpdf::pdf.gone']);
            $this->createTemplate(['code' => 'quendistudio.dynamicpdf::pdf.gone', 'is_custom' => false]);
        } else {
            PDFManager::instance()->registerLayouts(['quendistudio.dynamicpdf::pdf.gone']);
            $this->createLayout(['code' => 'quendistudio.dynamicpdf::pdf.gone', 'is_custom' => false]);
        }

        $exitCode = Artisan::call('dynamicpdf:sync');

        expect($exitCode)->toBe(1)
            ->and(Artisan::output())->toContain('Failed')->toContain('quendistudio.dynamicpdf::pdf.gone');
    })->with([['template'], ['layout']]);

    it('lists orphaned templates and deletes them with --prune', function () {
        $this->createTemplate(['code' => 'gone::pdf.stale', 'is_custom' => false]);

        Artisan::call('dynamicpdf:sync');
        $listed = Artisan::output();
        $kept = Template::whereCode('gone::pdf.stale')->exists();
        Artisan::call('dynamicpdf:sync', ['--prune' => true, '--no-interaction' => true]);
        $keptWithoutConfirmation = Template::whereCode('gone::pdf.stale')->exists();
        Artisan::call('dynamicpdf:sync', ['--prune' => true, '--force' => true]);

        expect($kept)->toBeTrue()
            ->and($keptWithoutConfirmation)->toBeTrue()
            ->and($listed)->toContain('gone::pdf.stale')->toContain('--prune')
            ->and(Template::whereCode('gone::pdf.stale')->exists())->toBeFalse();
    });
});
