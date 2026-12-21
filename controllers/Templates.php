<?php

namespace Quendistudio\DynamicPDF\Controllers;

use Backend\Behaviors\FormController;
use Backend\Behaviors\ListController;
use Backend\Classes\Controller;
use Backend\Facades\Backend;
use Backend\Facades\BackendAuth;
use Illuminate\Http\RedirectResponse;
use October\Rain\Exception\ApplicationException;
use October\Rain\Support\Facades\Flash;
use Quendistudio\DynamicPDF\Models\Layout;
use Quendistudio\DynamicPDF\Models\Template;
use Quendistudio\DynamicPDF\Traits\ManagesViewRecords;

class Templates extends Controller
{
    use ManagesViewRecords;

    protected const LIST_MODELS = ['templates' => Template::class, 'layouts' => Layout::class];

    /** @var array<int, string> */
    public $requiredPermissions = ['quendistudio.dynamicpdf.manage_templates'];

    /** @var array<int, class-string> */
    public $implement = [
        ListController::class,
        FormController::class,
    ];

    /** @var array<string, string> */
    public $listConfig = [
        'templates' => 'config_templates_list.yaml',
        'layouts' => 'config_layouts_list.yaml',
    ];

    /** @var string */
    public $formConfig = 'config_form.yaml';

    public function __construct()
    {
        /** Dropped before parent::__construct() so ListController never builds the layouts list. */
        if (! self::canManageLayouts()) {
            unset($this->listConfig['layouts']);
        }

        parent::__construct();

        $this->setSettingsContext();
        $this->addJs('/plugins/quendistudio/dynamicpdf/assets/js/preview.js?v=3');
        $this->addJs('/plugins/quendistudio/dynamicpdf/assets/js/variables.js?v=9');
        $this->addCss('/plugins/quendistudio/dynamicpdf/assets/css/revisions.css?v=5');
        $this->addCss('/plugins/quendistudio/dynamicpdf/assets/css/editor.css?v=4');
    }

    protected static function canManageLayouts(): bool
    {
        return (bool) BackendAuth::getUser()?->hasAccess(self::permission('layouts'));
    }

    protected static function permission(string $definition): string
    {
        return "quendistudio.dynamicpdf.manage_{$definition}";
    }

    protected static function definitionOf(Template|Layout $record): string
    {
        return $record instanceof Layout ? 'layouts' : 'templates';
    }

    public function index(?string $tab = null): void
    {
        $this->asExtension('ListController')->index();

        $tab = strtolower((string) $tab);

        $this->bodyClass = 'compact-container';
        $this->vars['canManageLayouts'] = self::canManageLayouts();
        $this->vars['activeTab'] = array_key_exists($tab, $this->listConfig) ? $tab : 'templates';
    }

    public function index_onDuplicateRecord(): RedirectResponse
    {
        $definition = $this->listDefinition();
        $this->checkListPermission($definition, 'create');
        $copy = $this->findListRecord($definition)->duplicate();

        Flash::success(trans('quendistudio.dynamicpdf::lang.templates.duplicate_success'));

        return Backend::redirect("quendistudio/dynamicpdf/{$definition}/update/{$copy->id}");
    }

    /**
     * @return array<string, string>
     */
    public function index_onResetRecord(): array
    {
        $definition = $this->listDefinition();
        $this->checkListPermission($definition, 'update');
        $this->resetToView($this->findListRecord($definition));

        Flash::success(e(trans('quendistudio.dynamicpdf::lang.templates.reset_success')));

        return $this->listRefresh($definition);
    }

    /**
     * @return array<string, string>
     */
    public function index_onDeleteRecord(): array
    {
        $definition = $this->listDefinition();
        $this->checkListPermission($definition, 'delete');
        $model = $this->findListRecord($definition);

        if ($model->hasView()) {
            throw new ApplicationException(trans('quendistudio.dynamicpdf::lang.templates.delete_view_refused'));
        }

        $model->delete();

        Flash::success(e(trans('quendistudio.dynamicpdf::lang.templates.delete_success')));

        return $this->listRefresh($definition);
    }

    /**
     * @param  Template|Layout  $record
     * @param  string|null  $definition
     * @return string|array<string, bool>|null
     */
    public function listOverrideRecordUrl($record, $definition = null): string|array|null
    {
        $permission = self::permission((string) $definition);

        if (BackendAuth::getUser()?->hasAccess("{$permission}.update")) {
            return null;
        }

        if (BackendAuth::getUser()?->hasAccess("{$permission}.preview")) {
            return "quendistudio/dynamicpdf/{$definition}/preview/{$record->id}";
        }

        return ['clickable' => false];
    }

    protected function listDefinition(): string
    {
        $definition = post('definition');

        return is_string($definition) && isset(self::LIST_MODELS[$definition]) ? $definition : 'templates';
    }

    protected function checkListPermission(string $definition, string $action): void
    {
        if (! BackendAuth::getUser()?->hasAccess(self::permission($definition) . ".{$action}")) {
            throw new ApplicationException(trans('backend::lang.page.access_denied.label'));
        }
    }

    protected function findListRecord(string $definition): Template|Layout
    {
        if ($definition === 'layouts' && ! self::canManageLayouts()) {
            throw new ApplicationException(trans('backend::lang.page.access_denied.label'));
        }

        $id = (int) post('id');
        $class = self::LIST_MODELS[$definition];
        $model = $class::find($id);

        if (! $model) {
            throw new ApplicationException(trans('backend::lang.model.not_found', ['class' => $class, 'id' => $id]));
        }

        return $model;
    }
}
