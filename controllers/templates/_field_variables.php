<?php
    $templateVariables = new Quendistudio\DynamicPDF\Classes\TemplateVariables;
    $isLayout = $formModel instanceof Quendistudio\DynamicPDF\Models\Layout;
?>
<div data-control="dynamicpdf-variables"
     data-source-field="<?= $isLayout ? '' : 'sample_data' ?>"
     data-target-field="content_html"
     data-variables="<?= e(json_encode($isLayout ? $templateVariables->forLayout($formModel) : $templateVariables->forTemplate($formModel))) ?>"
     data-kinds="<?= e(json_encode(trans('quendistudio.dynamicpdf::lang.variables.kinds'))) ?>">
    <p class="form-text mb-0"><?= e(trans('quendistudio.dynamicpdf::lang.variables.comment')) ?></p>
</div>
