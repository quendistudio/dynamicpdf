<div data-control="toolbar">
    <?php if (BackendAuth::getUser()?->hasAccess('quendistudio.dynamicpdf.manage_layouts.create')): ?>
        <a href="<?= Backend::url('quendistudio/dynamicpdf/layouts/create') ?>"
           class="btn btn-primary oc-icon-plus">
            <?= e(trans('quendistudio.dynamicpdf::lang.templates.new_layout')) ?>
        </a>
    <?php endif ?>
</div>