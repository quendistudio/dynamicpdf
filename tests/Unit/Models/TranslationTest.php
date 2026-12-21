<?php

use Quendistudio\DynamicPDF\Classes\PDFManager;
use Quendistudio\DynamicPDF\Classes\SyncTemplates;
use Quendistudio\DynamicPDF\Models\Layout;
use Quendistudio\DynamicPDF\Models\Template;

describe('Native model translation', function () {
    beforeEach(function () {
        if (! class_exists('Winter\Translate\Classes\Translator')) {
            $this->markTestSkipped('Winter.Translate is not installed');
        }
    });

    describe('view-driven template with a translation', function () {
        beforeEach(function () {
            $this->enableTranslation('de');
            $this->directory = $this->registerViewTemplates('acme', ['invoice' => "title = \"Invoice\"\n==\n<p>English invoice</p>"]);

            (new SyncTemplates)->handle();

            $template = $this->findTemplate('acme::pdf.invoice');
            $this->setTranslatedAttribute($template, 'content_html', 'de', '<p>Deutsche Rechnung</p>');
        });

        it('keeps the translation when the view refills the template on fetch', function () {
            $fetched = $this->withTranslateLocale('de', fn (): Template => $this->findTemplate('acme::pdf.invoice'));

            expect($fetched->content_html)->toBe('<p>Deutsche Rechnung</p>')
                ->and($this->translatedAttribute($fetched, 'content_html', 'en'))->toBe('<p>English invoice</p>');
        });

        it('rewrites only the base value when the view file changes under the sync', function () {
            File::put("{$this->directory}/pdf/invoice.htm", "title = \"Invoice\"\n==\n<p>Revised invoice</p>");

            $this->withTranslateLocale('de', fn () => (new SyncTemplates)->handle());

            $stored = Db::table('quendistudio_dynamicpdf_pdf_templates')->where('code', 'acme::pdf.invoice')->first();

            expect($stored->content_html)->toBe('<p>Revised invoice</p>')
                ->and($this->translatedAttribute($this->findTemplate('acme::pdf.invoice'), 'content_html', 'de'))
                ->toBe('<p>Deutsche Rechnung</p>');
        });

        it('does not rewrite a template whose view is unchanged but whose translation differs', function () {
            $sync = new SyncTemplates;
            $this->withTranslateLocale('de', fn () => $sync->handle());

            expect($sync->report()['updated'])->toBe([]);
        });
    });

    it('rewrites only the base value of a locked layout when its view file changes under the sync', function () {
        $this->enableTranslation('de');
        $directory = $this->registerViewLayouts('acme', ['layouts/base' => "name = \"Base\"\n==\n<p>English layout</p>"]);

        (new SyncTemplates)->handle();

        $layout = $this->findLayout('acme::pdf.layouts.base');
        $this->setTranslatedAttribute($layout, 'content_html', 'de', '<p>Deutsches Layout</p>');

        File::put("{$directory}/pdf/layouts/base.htm", "name = \"Base\"\n==\n<p>Revised layout</p>");

        $this->withTranslateLocale('de', fn () => (new SyncTemplates)->handle());

        $fetched = $this->withTranslateLocale('de', fn (): Layout => $this->findLayout('acme::pdf.layouts.base'));

        expect(Db::table('quendistudio_dynamicpdf_pdf_layouts')->where('code', 'acme::pdf.layouts.base')->value('content_html'))->toBe('<p>Revised layout</p>')
            ->and($fetched->content_html)->toBe('<p>Deutsches Layout</p>')
            ->and($fetched->is_custom)->toBeFalse();
    });

    it('renders the template and its layout in the requested locale', function () {
        $this->enableTranslation('de');

        $layout = $this->createLayout(['code' => 'acme::pdf.layouts.base', 'content_html' => '<html><body>EN-LAYOUT {{ content_html }}</body></html>']);
        $this->setTranslatedAttribute($layout, 'content_html', 'de', '<html><body>DE-LAYOUT {{ content_html }}</body></html>');

        $template = $this->createTemplate(['code' => 'acme::pdf.invoice', 'content_html' => 'EN-BODY', 'layout_id' => $layout->id]);
        $this->setTranslatedAttribute($template, 'content_html', 'de', 'DE-BODY');

        $html = app('dynamicpdf')->loadTemplate('acme::pdf.invoice', locale: 'de')->getDomPDF()->outputHtml();

        expect($html)->toContain('DE-LAYOUT')->toContain('DE-BODY');
    });

    it('ignores stored translations when translation is not active', function () {
        $template = $this->createTemplate(['code' => 'acme::pdf.invoice', 'content_html' => 'EN-BODY']);
        $this->setTranslatedAttribute($template, 'content_html', 'de', 'DE-BODY');

        $html = app('dynamicpdf')->loadTemplate('acme::pdf.invoice', locale: 'de')->getDomPDF()->outputHtml();
        $stored = $this->findTemplate('acme::pdf.invoice')->content_html;

        expect($html)->toContain('EN-BODY')
            ->and($stored)->toBe('EN-BODY');
    });

    it('copies the translations of a duplicated template and layout', function () {
        $this->enableTranslation('de');

        $template = $this->createTemplate(['code' => 'acme::pdf.invoice', 'content_html' => 'EN-BODY']);
        $this->setTranslatedAttribute($template, 'content_html', 'de', 'DE-BODY');

        $layout = $this->createLayout(['code' => 'acme::pdf.layouts.base']);
        $this->setTranslatedAttribute($layout, 'content_html', 'de', 'DE-LAYOUT');

        $templateCopy = $this->findTemplate('acme::pdf.invoice')->duplicate();
        $layoutCopy = $this->findLayout('acme::pdf.layouts.base')->duplicate();

        expect($this->translatedAttribute($this->findTemplate($templateCopy->code), 'content_html', 'de'))->toBe('DE-BODY')
            ->and($this->translatedAttribute($this->findLayout($layoutCopy->code), 'content_html', 'de'))->toBe('DE-LAYOUT');
    });

    it('removes the translations of a template the sync prunes', function () {
        $this->enableTranslation('de');
        PDFManager::instance()->registerTemplates(['quendistudio.dynamicpdf::pdf.invoice']);
        $template = $this->createTemplate(['code' => 'gone::pdf.stale', 'is_custom' => false]);
        $this->setTranslatedAttribute($template, 'content_html', 'de', 'DE-BODY');

        (new SyncTemplates)->handle(prune: true);

        expect(Template::whereCode('gone::pdf.stale')->exists())->toBeFalse()
            ->and(Db::table('winter_translate_attributes')->where('model_type', Template::class)->where('model_id', $template->id)->exists())->toBeFalse();
    });

    it('removes the translations of the demo templates when the demo is disabled', function () {
        $this->enableTranslation('de');
        Artisan::call('dynamicpdf:demo');
        $template = $this->findTemplate('quendistudio.dynamicpdf::pdf.invoice');
        $this->setTranslatedAttribute($template, 'content_html', 'de', 'DE-BODY');

        Artisan::call('dynamicpdf:demo', ['--disable' => true]);

        expect(Db::table('winter_translate_attributes')->where('model_type', Template::class)->where('model_id', $template->id)->exists())->toBeFalse();
    });

    it('restores the model locale when the default-locale callback throws', function () {
        $this->enableTranslation('de');
        $template = $this->createTemplate();
        $template->translateContext('de');

        expect(fn () => $template->inDefaultLocale(fn () => throw new RuntimeException))->toThrow(RuntimeException::class)
            ->and($template->translateContext())->toBe('de');
    });
});