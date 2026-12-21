<?php

namespace Quendistudio\DynamicPDF\Controllers;

use Backend\Behaviors\FormController;
use Backend\Classes\Controller;
use Backend\Facades\Backend;
use Illuminate\Http\RedirectResponse;
use Quendistudio\DynamicPDF\Traits\ManagesViewRecords;

class Layouts extends Controller
{
    use ManagesViewRecords;

    /** @var array<int, string> */
    public $requiredPermissions = ['quendistudio.dynamicpdf.manage_layouts'];

    /** @var array<int, class-string> */
    public $implement = [
        FormController::class,
    ];

    /** @var string */
    public $formConfig = 'config_form.yaml';

    public function __construct()
    {
        parent::__construct();

        $this->addViewPath($this->guessViewPathFrom(Templates::class), true);

        $this->setSettingsContext();
        $this->addJs('/plugins/quendistudio/dynamicpdf/assets/js/preview.js?v=3');
        $this->addJs('/plugins/quendistudio/dynamicpdf/assets/js/variables.js?v=9');
        $this->addCss('/plugins/quendistudio/dynamicpdf/assets/css/revisions.css?v=5');
        $this->addCss('/plugins/quendistudio/dynamicpdf/assets/css/editor.css?v=4');
    }

    public function index(): RedirectResponse
    {
        return Backend::redirect('quendistudio/dynamicpdf/templates/index/layouts');
    }
}
