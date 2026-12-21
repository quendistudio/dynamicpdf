<?php

namespace Quendistudio\DynamicPDF\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use LogicException;
use Mail;
use Mockery;
use Winter\Storm\Database\Model;
use Winter\Storm\Database\Pivot;
use Winter\Storm\Exception\AjaxException;
use Winter\Storm\Exception\ErrorHandler;
use PDO;
use ReflectionClass;
use ReflectionProperty;
use Quendistudio\DynamicPDF\Classes\FailureLog;
use Quendistudio\DynamicPDF\Classes\PDFManager;
use Quendistudio\DynamicPDF\Classes\SandboxWarnings;
use Quendistudio\DynamicPDF\Models\Template;
use Backend\Classes\WidgetManager;
use Backend\Classes\BackendController;
use Backend\ServiceProvider as BackendServiceProvider;
use System\Classes\MarkupManager;
use System\Classes\PluginManager;
use System\Classes\UpdateManager;
use System\Classes\VersionManager;
use System\Models\Parameter;
use System\Tests\Bootstrap\TestCase;
use Throwable;

abstract class WinterPestTestCase extends TestCase
{
    /** @var array<class-string>|null */
    protected static ?array $cachedModelClasses = null;

    protected static bool $databaseMigrated = false;

    protected static ?PDO $inMemoryConnection = null;

    public function createApplication()
    {
        $app = parent::createApplication();
        $plugins = base_path('plugins');
        $themes = __DIR__ . '/themes';

        $app->setPluginsPath($plugins);
        $app->setThemesPath($themes);
        $app['config']->set('cms.pluginsPathLocal', $plugins);
        $app['config']->set('cms.themesPathLocal', $themes);
        $app['config']->set('cms.disablePlugins', $this->unrelatedPlugins($plugins));

        PluginManager::forgetInstance();
        UpdateManager::forgetInstance();
        VersionManager::forgetInstance();

        return $app;
    }

    public function setUpPlugin(): void
    {
        if (self::$inMemoryConnection !== null) {
            DB::connection()->setPdo(self::$inMemoryConnection);
        }

        $this->loadPluginManager();

        /**
         * winter:up translates plugin names before setUp re-registers plugins. Without
         * the lang namespaces, the translator caches empty plugin groups for the request.
         */
        PluginManager::instance()->registerAll();

        if (! self::$databaseMigrated) {
            $this->migrateDatabase();

            self::$databaseMigrated = true;

            if ($this->usingInMemoryDatabase()) {
                self::$inMemoryConnection = DB::connection()->getPdo();
            }
        }

        /**
         * Console bootstrap sets noInit while the sqlite schema is still empty, which skips plugin register().
         */
        PluginManager::$noInit = false;
        $manager = PluginManager::instance();
        $manager->registerAll(true);
        $manager->bootAll(true);

        /**
         * Twig and markup tags resolve during bootstrap, before plugins boot, so rebuild them afterwards.
         */
        $markup = MarkupManager::instance();
        (new ReflectionProperty(MarkupManager::class, 'pluginManager'))->setValue($markup, $manager);
        (new ReflectionProperty(MarkupManager::class, 'items'))->setValue($markup, null);
        app()->forgetInstance('twig.environment');

        /**
         * Artisan starts before plugins register in PHPUnit, so Artisan::starting never sees plugin commands.
         */
        foreach (['demo', 'sync', 'check', 'export', 'import', 'render'] as $command) {
            Artisan::registerCommand(app('command.dynamicpdf:' . $command));
        }

        /**
         * Storm skips AJAX error conversion while runningUnitTests(), so backend AJAX errors never become responses.
         */
        Event::listen('exception.beforeRender', function ($exception, $httpCode, $request) {
            if (! $request->ajax()) {
                return;
            }

            return $exception instanceof AjaxException
                ? $exception->getContents()
                : ErrorHandler::getDetailedMessage($exception);
        }, 100);

        /**
         * Backend form widgets register only when runningInBackend(), which is false under PHPUnit.
         */
        WidgetManager::forgetInstance();
        $registerWidgets = new \ReflectionMethod(BackendServiceProvider::class, 'registerBackendWidgets');
        $registerWidgets->setAccessible(true);
        $registerWidgets->invoke(new BackendServiceProvider(app()));

        $this->resetStaticState();
        $this->beginDatabaseTransaction();

        Model::unguard();

        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

        Mail::pretend();
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        // Winter caches the requested backend controller for the lifetime of a request.
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if ($route->getActionName() === BackendController::class . '@run') {
                $route->flushController();
            }
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    public function tearDownPlugin(): void
    {
        $error = null;

        $steps = [
            function (): void {
                if (class_exists(Mockery::class)) {
                    Mockery::close();
                }
            },
            $this->rollbackDatabaseTransaction(...),
            $this->flushModelEventListeners(...),
            $this->resetStaticState(...),
        ];

        foreach ($steps as $step) {
            try {
                $step();
            } catch (Throwable $e) {
                $error ??= $e;
            }
        }

        if ($error !== null) {
            throw $error;
        }
    }

    protected function migrateDatabase(): void
    {
        if (! $this->usingInMemoryDatabase()) {
            throw new LogicException('DynamicPDF tests require an in-memory SQLite database.');
        }

        Artisan::call('winter:up');
    }

    /**
     * First-up seeds mail templates before plugin migrations. Host plugins such as
     * SmallContactForm query Translate locales at that point, so the suite keeps
     * only DynamicPDF and Translate enabled.
     *
     * @return array<int, string>
     */
    protected function unrelatedPlugins(string $pluginsPath): array
    {
        $keep = ['quendistudio.dynamicpdf', 'winter.translate'];
        $disabled = [];

        foreach (glob($pluginsPath . '/*/*/Plugin.php') ?: [] as $pluginFile) {
            $pluginDir = dirname($pluginFile);
            $code = basename(dirname($pluginDir)) . '.' . basename($pluginDir);

            if (! in_array(strtolower($code), $keep, true)) {
                $disabled[] = $code;
            }
        }

        return $disabled;
    }

    protected function loadPluginManager(): void
    {
        PluginManager::forgetInstance();
        UpdateManager::forgetInstance();
        VersionManager::forgetInstance();

        PluginManager::instance()->loadPlugins();
    }

    protected function resetStaticState(): void
    {
        Template::flushLayoutCache();
        PDFManager::forgetInstance();
        FailureLog::forgetInstance();
        SandboxWarnings::forgetInstance();

        $parameterCache = new ReflectionProperty(Parameter::class, 'cache');
        $parameterCache->setAccessible(true);
        $parameterCache->setValue(null, []);
    }

    protected function usingInMemoryDatabase(): bool
    {
        $connection = DB::connection();

        return $connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:';
    }

    protected function beginDatabaseTransaction(): void
    {
        $connection = DB::connection();

        $dispatcher = $connection->getEventDispatcher();
        $connection->unsetEventDispatcher();

        if ($connection->transactionLevel() > 0) {
            $connection->rollBack(0);
        }

        /**
         * A transaction orphaned by an earlier test's application is invisible to this
         * connection's counter, so only the shared PDO can roll it back.
         */
        if ($connection->getPdo()->inTransaction()) {
            $connection->getPdo()->rollBack();
        }

        $connection->beginTransaction();
        $connection->setEventDispatcher($dispatcher);
    }

    protected function rollbackDatabaseTransaction(): void
    {
        $connection = DB::connection();

        $dispatcher = $connection->getEventDispatcher();
        $connection->unsetEventDispatcher();

        try {
            if ($connection->getPdo()?->inTransaction()) {
                $connection->rollBack();
            }
        } catch (Throwable) {
            self::$databaseMigrated = false;
            self::$inMemoryConnection = null;
        }

        $connection->setEventDispatcher($dispatcher);
    }

    protected function flushModelEventListeners(): void
    {
        self::$cachedModelClasses ??= $this->discoverModelClasses();

        foreach (self::$cachedModelClasses as $class) {
            try {
                $class::flushEventListeners();
            } catch (Throwable) {
                continue;
            }
        }

        Model::flushEventListeners();
    }

    /**
     * @return array<class-string>
     */
    protected function discoverModelClasses(): array
    {
        $modelClasses = [];

        foreach (get_declared_classes() as $class) {
            if ($class === Pivot::class || str_starts_with($class, 'Mockery')) {
                continue;
            }

            try {
                $reflectClass = new ReflectionClass($class);

                if (
                    ! $reflectClass->isInstantiable() ||
                    ! $reflectClass->isSubclassOf(Model::class) ||
                    $reflectClass->isSubclassOf(Pivot::class)
                ) {
                    continue;
                }

                if (method_exists($class, 'flushEventListeners')) {
                    $modelClasses[] = $class;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $modelClasses;
    }
}
