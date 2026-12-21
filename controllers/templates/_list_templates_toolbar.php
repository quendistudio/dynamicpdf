<div data-control="toolbar">
    <?php if (BackendAuth::getUser()?->hasAccess('quendistudio.dynamicpdf.manage_templates.create')): ?>
        <a href="<?= Backend::url('quendistudio/dynamicpdf/templates/create') ?>"
           class="btn btn-primary oc-icon-plus">
            <?= e(trans('quendistudio.dynamicpdf::lang.templates.new_template')) ?>
        </a>
    <?php endif ?>
</div>