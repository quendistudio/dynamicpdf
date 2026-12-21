<?php

namespace Quendistudio\DynamicPDF;

use ArrayObject;
use Backend\Facades\Backend;
use Barryvdh\DomPDF\ServiceProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use Quendistudio\DynamicPDF\Classes\Codes;
use Quendistudio\DynamicPDF\Classes\PDFAsset;
use Quendistudio\DynamicPDF\Classes\PDFWrapper;
use Quendistudio\DynamicPDF\Console\Check;
use Quendistudio\DynamicPDF\Console\Demo;
use Quendistudio\DynamicPDF\Console\Export;
use Quendistudio\DynamicPDF\Console\Import;
use Quendistudio\DynamicPDF\Console\Render;
use Quendistudio\DynamicPDF\Console\Sync;
use Quendistudio\DynamicPDF\Listeners\ImportTranslateMessages;
use Quendistudio\DynamicPDF\Models\Template;
use System\Classes\PluginBase;
use System\Classes\PluginManager;
use System\Models\Parameter;

class Plugin extends PluginBase
{
    public const DEMO_PARAMETER = 'quendistudio::dynamicpdf.demo';

    public const DEMO_TEMPLATES = ['quendistudio.dynamicpdf::pdf.invoice', 'quendistudio.dynamicpdf::pdf.header_and_footer'];

    public const DEMO_LAYOUTS = ['quendistudio.dynamicpdf::pdf.layouts.default', 'quendistudio.dynamicpdf::pdf.layouts.header_and_footer'];

    /**
     * @return array<string, string>
     */
    public function pluginDetails(): array
    {
        return [
            'name' => 'quendistudio.dynamicpdf::lang.plugin.name',
            'description' => 'quendistudio.dynamicpdf::lang.plugin.description',
            'author' => 'Quendistudio',
            'icon' => 'octo-icon-file-pdf-o',
            'homepage' => 'https://github.com/quendistudio/dynamicpdf',
            'replaces' => ['Renatio.DynamicPDF' => '<= 9.0.1'],
        ];
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/config.php', 'quendistudio.dynamicpdf');

        $this->app->register(ServiceProvider::class);

        $this->app->bind('dynamicpdf', fn (Application $app): PDFWrapper => new PDFWrapper(
            $app->make('dompdf'),
            $app->make('config'),
            $app->make('files'),
            $app->make('view'),
        ));

        $this->app->scoped(Template::LAYOUT_CACHE, fn (): ArrayObject => new ArrayObject);

        $this->registerConsoleCommand('dynamicpdf:demo', Demo::class);
        $this->registerConsoleCommand('dynamicpdf:sync', Sync::class);
        $this->registerConsoleCommand('dynamicpdf:check', Check::class);
        $this->registerConsoleCommand('dynamicpdf:export', Export::class);
        $this->registerConsoleCommand('dynamicpdf:import', Import::class);
        $this->registerConsoleCommand('dynamicpdf:render', Render::class);
    }

    public function boot(): void
    {
        if (config('dompdf.public_path') === null) {
            config(['dompdf.public_path' => public_path()]);
        }

        Event::listen('rainlab.translate.themeScanner.afterScan', ImportTranslateMessages::class);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function registerPermissions(): array
    {
        $tab = 'quendistudio.dynamicpdf::lang.permissions.tab';

        return [
            'quendistudio.dynamicpdf.manage_templates' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.manage_templates',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_templates.create' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.create_templates',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_templates.update' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.update_templates',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_templates.delete' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.delete_templates',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_templates.preview' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.preview_templates',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_layouts' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.manage_layouts',
                'comment' => 'quendistudio.dynamicpdf::lang.permissions.manage_layouts_comment',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_layouts.create' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.create_layouts',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_layouts.update' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.update_layouts',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_layouts.delete' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.delete_layouts',
                'tab' => $tab,
            ],
            'quendistudio.dynamicpdf.manage_layouts.preview' => [
                'label' => 'quendistudio.dynamicpdf::lang.permissions.preview_layouts',
                'tab' => $tab,
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function registerMarkupTags(): array
    {
        $filters = ['pdfasset' => [new PDFAsset, '__invoke']];
        $plugins = PluginManager::instance();

        if (! $plugins->exists('RainLab.Translate') && ! $plugins->exists('Winter.Translate')) {
            $filters['_'] = [Lang::class, 'get'];
            $filters['__'] = [Lang::class, 'choice'];
        }

        $codes = new Codes;

        return [
            'filters' => $filters,
            'functions' => [
                'pdf_qr' => [$codes, 'qr'],
                'pdf_barcode' => [$codes, 'barcode'],
                'pdf_qr_available' => [$codes, 'qrAvailable'],
                'pdf_barcode_available' => [$codes, 'barcodeAvailable'],
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function registerSettings(): array
    {
        return [
            'templates' => [
                'label' => 'quendistudio.dynamicpdf::lang.menu.label',
                'category' => 'quendistudio.dynamicpdf::lang.menu.category',
                'icon' => 'octo-icon-file-pdf-o',
                'url' => Backend::url('quendistudio/dynamicpdf/templates'),
                'description' => 'quendistudio.dynamicpdf::lang.menu.description',
                'permissions' => ['quendistudio.dynamicpdf.manage_templates'],
            ],
        ];
    }

    /**
     * @return array<string>
     */
    public function registerPDFTemplates(): array
    {
        return Parameter::get(self::DEMO_PARAMETER) ? self::DEMO_TEMPLATES : [];
    }

    /**
     * @return array<string>
     */
    public function registerPDFLayouts(): array
    {
        return Parameter::get(self::DEMO_PARAMETER) ? self::DEMO_LAYOUTS : [];
    }
}
