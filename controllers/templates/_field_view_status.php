<?php
    $text = Markdown::parse(e($field->getConfig('text')));
    $customised = $field->getConfig('mode') === 'warning';
?>
<div class="alert <?= $customised ? 'alert-warning' : 'alert-info' ?>">
    <p><?= $text ?></p>
    <?php if ($customised && $this->formCheckPermission('modelUpdate')): ?>
        <button type="button"
                class="btn btn-sm btn-warning"
                data-request="onResetDefault"
                data-request-confirm="<?= e(trans('quendistudio.dynamicpdf::lang.templates.reset_confirm', ['name' => $formModel->{$formModel->labelAttribute()}])) ?>"
                data-load-indicator="<?= e(trans('backend::lang.form.resetting')) ?>">
            <?= e(trans('backend::lang.form.reset_default')) ?>
        </button>
    <?php endif ?>
</div>
