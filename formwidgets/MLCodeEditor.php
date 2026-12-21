<?php

namespace Quendistudio\DynamicPDF\FormWidgets;

use Backend\FormWidgets\CodeEditor;

/**
 * Multi-lingual code editor for translatable HTML/CSS fields.
 */
class MLCodeEditor extends CodeEditor
{
    use \Winter\Translate\Traits\MLAutoTranslate;
    use \Winter\Translate\Traits\MLControl;

    protected $defaultAlias = 'mlcodeeditor';

    public function init()
    {
        parent::init();
        $this->initLocale();
    }

    public function render()
    {
        $this->actAsParent();
        $parentContent = parent::render();
        $this->actAsParent(false);

        if (! $this->isAvailable) {
            return $parentContent;
        }

        $this->vars['codeeditor'] = $parentContent;

        return $this->makePartial('mlcodeeditor');
    }

    public function prepareVars()
    {
        parent::prepareVars();
        $this->prepareLocaleVars();
    }

    public function getSaveValue($value)
    {
        return $this->getLocaleSaveValue($value);
    }

    protected function loadAssets()
    {
        $this->actAsParent();
        parent::loadAssets();
        $this->actAsParent(false);

        if (\Winter\Translate\Models\Locale::isAvailable()) {
            $this->loadLocaleAssets();
            $this->addJs('js/mlcodeeditor.js');
        }
    }

    protected function getParentViewPath()
    {
        return base_path() . '/modules/backend/formwidgets/codeeditor/partials';
    }

    protected function getParentAssetPath()
    {
        return '/modules/backend/formwidgets/codeeditor/assets';
    }

    public function getFallbackType()
    {
        return 'codeeditor';
    }
}