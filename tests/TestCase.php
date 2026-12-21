<?php

namespace Quendistudio\DynamicPDF\Tests;

use Backend\Facades\Backend;
use Closure;
use Cms\Classes\Theme;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use LogicException;
use Monolog\Handler\NullHandler;
use Winter\Storm\Exception\ValidationException;
use Winter\Storm\Foundation\Application;
use Quendistudio\DynamicPDF\Classes\PDFManager;
use Quendistudio\DynamicPDF\Models\Layout;
use Quendistudio\DynamicPDF\Models\Template;
use Illuminate\Support\Facades\Schema;
use Winter\Translate\Classes\Translator;
use Winter\Translate\Models\Locale;

abstract class TestCase extends WinterPestTestCase
{
    protected static ?string $fontDirectory = null;

    /** @var array<int, string> */
    protected array $temporaryDirectories = [];

    public function setUpPlugin(): void
    {
        config([
            'logging.channels.dynamicpdf-tests' => ['driver' => 'monolog', 'handler' => NullHandler::class],
            'logging.default' => 'dynamicpdf-tests',
            'app.debug' => false,
            'cms.activeTheme' => '',
            'cms.twigNoCache' => true,
            'cms.storage.uploads.disk' => 'uploads',
            'cms.storage.uploads.folder' => '',
            'filesystems.disks.uploads' => ['driver' => 'local', 'root' => $this->temporaryDirectory('uploads')],
            'dompdf.options.enable_remote' => false,
            'dompdf.options.font_dir' => self::fontDirectory(),
            'dompdf.options.font_cache' => self::fontDirectory(),
        ]);

        parent::setUpPlugin();

        if (class_exists(Locale::class)) {
            Locale::clearCache();
        }
    }

    public function tearDownPlugin(): void
    {
        try {
            parent::tearDownPlugin();
        } finally {
            foreach ($this->temporaryDirectories as $directory) {
                File::deleteDirectory($directory);
            }

            $this->temporaryDirectories = [];
        }
    }

    public function temporaryDirectory(string $prefix): string
    {
        $directory = sys_get_temp_dir() . "/dynamicpdf-{$prefix}-" . Str::uuid();
        File::ensureDirectoryExists($directory);

        return $this->temporaryDirectories[] = $directory;
    }

    public function validationErrors(Closure $callback): MessageBag
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return $e->getErrors();
        }

        $this->fail('No validation error was thrown.');
    }

    public function useThemesPath(string $path): void
    {
        $app = app();

        if (! $app instanceof Application) {
            throw new LogicException('Switching the themes path needs the Winter application.');
        }

        $app->setThemesPath($path);
    }

    /**
     * One per process: dompdf fills it with font metrics that are slow to rebuild for every test.
     */
    protected static function fontDirectory(): string
    {
        if (self::$fontDirectory === null) {
            $directory = sys_get_temp_dir() . '/dynamicpdf-fonts-' . Str::uuid();
            File::ensureDirectoryExists($directory);
            register_shutdown_function(fn () => (new Filesystem)->deleteDirectory($directory));

            self::$fontDirectory = $directory;
        }

        return self::$fontDirectory;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return TestResponse<\Illuminate\Http\Response>
     */
    public function saveTemplateForm(?int $id, array $fields, array $extra = []): TestResponse
    {
        $path = $id === null ? 'quendistudio/dynamicpdf/templates/create' : 'quendistudio/dynamicpdf/templates/update/' . $id;

        return $this->post(Backend::url($path), array_merge(['Template' => $fields], $extra), [
            'X-WINTER-REQUEST-HANDLER' => 'onSave',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return TestResponse<\Illuminate\Http\Response>
     */
    public function saveLayoutForm(int $id, array $fields, array $extra = []): TestResponse
    {
        return $this->post(Backend::url('quendistudio/dynamicpdf/layouts/update/' . $id), array_merge(['Layout' => $fields], $extra), [
            'X-WINTER-REQUEST-HANDLER' => 'onSave',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    }

    public function activateTheme(?string $theme): void
    {
        if ($theme === null) {
            config(['cms.activeTheme' => '']);
        } else {
            Event::listen('cms.theme.getActiveTheme', fn (): string => $theme);
        }

        Theme::resetCache();
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return TestResponse<\Illuminate\Http\Response>
     */
    public function previewUnsaved(string $definition, int $id, array $fields, string $mode = 'html'): TestResponse
    {
        $model = $definition === 'templates' ? 'Template' : 'Layout';

        return $this->post(Backend::url("quendistudio/dynamicpdf/{$definition}/update/{$id}"), [$model => $fields, 'mode' => $mode], [
            'X-WINTER-REQUEST-HANDLER' => 'onPreviewUnsaved',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return TestResponse<\Illuminate\Http\Response>
     */
    public function listAction(string $handler, array $data): TestResponse
    {
        return $this->post(Backend::url('quendistudio/dynamicpdf/templates'), $data, [
            'X-WINTER-REQUEST-HANDLER' => $handler,
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    }

    public function enableTranslation(string $locale = 'de'): void
    {
        if (! class_exists(Translator::class) || ! Schema::hasTable('winter_translate_locales')) {
            $this->markTestSkipped('Winter.Translate is not installed or migrated');
        }

        Locale::clearCache();

        $default = (string) config('app.locale', 'en');
        $this->ensureTranslateLocale($default, 'Default', true);
        $this->ensureTranslateLocale($locale, strtoupper($locale), false);
    }

    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function withTranslateLocale(string $locale, Closure $callback): mixed
    {
        $translator = Translator::instance();
        $previous = $translator->getLocale();
        $translator->setLocale($locale);

        try {
            return $callback();
        } finally {
            $translator->setLocale($previous);
        }
    }

    /**
     * Read a translated attribute without falling back to the default locale value.
     */
    public function translatedAttribute(Layout|Template $model, string $key, string $locale): mixed
    {
        if (! $model->methodExists('getAttributeTranslated')) {
            return $model->getAttribute($key);
        }

        if ($model->methodExists('setTranslatableUseFallback')) {
            $model->setTranslatableUseFallback(false);
        }

        try {
            return $model->getAttributeTranslated($key, $locale);
        } finally {
            if ($model->methodExists('setTranslatableUseFallback')) {
                $model->setTranslatableUseFallback(true);
            }
        }
    }

    public function setTranslatedAttribute(Layout|Template $model, string $key, string $locale, mixed $value): void
    {
        if ($model->methodExists('setAttributeTranslated')) {
            $model->setAttributeTranslated($key, $value, $locale);
        }

        $model->save();
    }

    protected function ensureTranslateLocale(string $code, string $name, bool $default): void
    {
        /** @var Locale|null $row */
        $row = Locale::query()->where('code', $code)->first();

        if ($row === null) {
            $row = Locale::create([
                'code' => $code,
                'name' => $name,
                'is_enabled' => true,
                'is_default' => $default,
            ]);
        } elseif (! $row->is_enabled) {
            $row->is_enabled = true;
            $row->save();
        }

        if ($default) {
            $row->makeDefault();
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createLayout(array $attributes = []): Layout
    {
        return Layout::create(array_merge([
            'name' => 'Test Layout',
            'code' => 'test.layout.' . uniqid(),
            'content_html' => '<html><body>{{ content_html }}</body></html>',
            'content_css' => '',
            'is_custom' => true,
        ], $attributes));
    }

    /**
     * @param  array<string, string>  $files  view name without extension => file content
     */
    public function registerViewTemplates(string $namespace, array $files, ?string $directory = null): string
    {
        $directory = $this->writeViewFiles($namespace, $files, $directory);

        PDFManager::instance()->registerTemplates($this->viewNames($namespace, $files));

        return $directory;
    }

    /**
     * @param  array<string, string>  $files  view name without extension => file content
     */
    public function registerViewLayouts(string $namespace, array $files, ?string $directory = null): string
    {
        $directory = $this->writeViewFiles($namespace, $files, $directory);

        PDFManager::instance()->registerLayouts($this->viewNames($namespace, $files));

        return $directory;
    }

    /**
     * @param  array<string, string>  $files  view name without extension => file content
     */
    public function writeViewFiles(string $namespace, array $files, ?string $directory = null): string
    {
        if ($directory === null) {
            $directory = $this->temporaryDirectory('views');
            View::addNamespace($namespace, $directory);
        }

        foreach ($files as $name => $content) {
            $path = "{$directory}/pdf/{$name}.htm";
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $content);
        }

        return $directory;
    }

    /**
     * @param  array<string, string>  $files
     * @return array<int, string>
     */
    protected function viewNames(string $namespace, array $files): array
    {
        return array_map(fn (string $name): string => "{$namespace}::pdf." . str_replace('/', '.', $name), array_keys($files));
    }

    public function findTemplate(string $code): Template
    {
        /** @var Template $template */
        $template = Template::query()->where('code', $code)->firstOrFail();

        return $template;
    }

    public function findLayout(string $code): Layout
    {
        /** @var Layout $layout */
        $layout = Layout::query()->where('code', $code)->firstOrFail();

        return $layout;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createTemplate(array $attributes = []): Template
    {
        return Template::create(array_merge([
            'title' => 'Test Template',
            'code' => 'test.template.' . uniqid(),
            'content_html' => '<p>Test content</p>',
            'is_custom' => true,
        ], $attributes));
    }
}
