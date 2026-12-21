<?php

use Backend\Classes\FormField;
use Quendistudio\DynamicPDF\Classes\PDFManager;
use Quendistudio\DynamicPDF\Controllers\Layouts;
use Quendistudio\DynamicPDF\Controllers\Templates;
use Quendistudio\DynamicPDF\Models\Layout;
use Quendistudio\DynamicPDF\Models\Template;

describe('View status notice', function () {
    beforeEach(function () {
        actingAsPdfManager();
        PDFManager::instance()->registerTemplates(['quendistudio.dynamicpdf::pdf.invoice']);
        PDFManager::instance()->registerLayouts(['quendistudio.dynamicpdf::pdf.layouts.default']);
    });

    it('informs while a record follows its view and warns once it is customised', function (string $definition, string $view) {
        $model = $definition === 'templates'
            ? $this->createTemplate(['code' => $view, 'is_custom' => false])
            : $this->createLayout(['code' => $view, 'is_custom' => false]);

        expect(viewStatusField($model))
            ->hidden->toBeFalse()
            ->mode->toBe('info')
            ->getConfig('text')->toContain("plugin's default");

        $model->is_custom = true;
        $model->save();

        expect(viewStatusField($model))
            ->hidden->toBeFalse()
            ->mode->toBe('warning');
    })->with([
        'template' => ['templates', 'quendistudio.dynamicpdf::pdf.invoice'],
        'layout' => ['layouts', 'quendistudio.dynamicpdf::pdf.layouts.default'],
    ]);

    it('does not warn a translator that translated fields detach the record', function () {
        $this->enableTranslation('de');
        $template = $this->createTemplate(['code' => 'quendistudio.dynamicpdf::pdf.invoice', 'is_custom' => false]);
        $layout = $this->createLayout(['code' => 'quendistudio.dynamicpdf::pdf.layouts.default', 'is_custom' => false]);

        $render = fn (Templates|Layouts $controller, int $id): string => $this->withTranslateLocale('de', fn () => $controller->run('update', [$id])->getContent());

        expect($render(new Templates, $template->id))
            ->toContain('Stored translations hold the title and content')
            ->not->toContain('title, description, content')
            ->and($render(new Layouts, $layout->id))
            ->toContain('Stored translations hold the HTML, CSS and page number text')
            ->not->toContain('name, HTML, CSS');
    })->skip(fn () => ! class_exists('Winter\Translate\Classes\Translator'), 'Winter.Translate is not installed');

    it('shows no notice on a record created in the backend', function () {
        expect(viewStatusField($this->createTemplate()))->hidden->toBeTrue();
    });
});

function viewStatusField(Template|Layout $record): FormField
{
    $controller = $record instanceof Template ? new Templates : new Layouts;
    $controller->run('update', [$record->id]);

    return $controller->formGetWidget()->getField('_view_status');
}
