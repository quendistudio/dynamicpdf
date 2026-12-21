<?php

use Quendistudio\DynamicPDF\Classes\SyncTemplates;

describe('Translated template form', function () {
    beforeEach(function () {
        if (! class_exists('Winter\Translate\Classes\Translator')) {
            $this->markTestSkipped('Winter.Translate is not installed');
        }
    });

    it('keeps a view-driven template following its view when a translation is saved', function () {
        $this->enableTranslation('de');
        $directory = $this->registerViewTemplates('acme', ['invoice' => "title = \"Invoice\"\n==\n<p>English invoice</p>"]);

        (new SyncTemplates)->handle();

        $template = $this->findTemplate('acme::pdf.invoice');
        $default = $template->getTranslatableDefault();

        actingAsPdfManager();

        $this->saveTemplateForm($template->id, [
            'title' => 'Invoice',
            'code' => 'acme::pdf.invoice',
            'content_html' => '<p>English invoice</p>',
            'description' => '',
            'layout' => '',
            'size' => '',
            'orientation' => '',
        ], [
            'RLTranslate' => [
                $default => [
                    'title' => 'Invoice',
                    'content_html' => '<p>English invoice</p>',
                ],
                'de' => [
                    'title' => 'Rechnung',
                    'content_html' => '<p>Deutsche Rechnung</p>',
                ],
            ],
        ])->assertOk();

        $stored = $this->findTemplate('acme::pdf.invoice');

        expect($stored->is_custom)->toBeFalse()
            ->and($this->translatedAttribute($stored, 'content_html', 'de'))->toBe('<p>Deutsche Rechnung</p>')
            ->and($this->translatedAttribute($stored, 'title', 'de'))->toBe('Rechnung');

        File::deleteDirectory($directory);
    });

    it('keeps a change to a shared field saved with a translation', function () {
        $this->enableTranslation('de');
        $directory = $this->registerViewTemplates('acme', ['invoice' => "title = \"Invoice\"\n==\n<p>English invoice</p>"]);

        (new SyncTemplates)->handle();

        $template = $this->findTemplate('acme::pdf.invoice');
        $default = $template->getTranslatableDefault();

        actingAsPdfManager();

        $this->saveTemplateForm($template->id, [
            'title' => 'Invoice',
            'code' => 'acme::pdf.invoice',
            'content_html' => '<p>English invoice</p>',
            'size' => 'a5',
            'orientation' => 'landscape',
        ], [
            'RLTranslate' => [
                $default => [
                    'title' => 'Invoice',
                    'content_html' => '<p>English invoice</p>',
                ],
                'de' => [
                    'title' => 'Rechnung',
                    'content_html' => '<p>Deutsche Rechnung</p>',
                ],
            ],
        ])->assertOk();

        (new SyncTemplates)->handle();

        $stored = $this->findTemplate('acme::pdf.invoice');

        expect($stored->is_custom)->toBeTrue()
            ->and($stored->size)->toBe('a5')
            ->and($stored->orientation)->toBe('landscape')
            ->and($stored->title)->toBe('Invoice')
            ->and($this->translatedAttribute($stored, 'title', 'de'))->toBe('Rechnung');

        File::deleteDirectory($directory);
    });
});
