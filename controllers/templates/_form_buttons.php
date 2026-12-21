<div class="form-buttons pt-4">
    <div class="loading-indicator-container">
        <?php if (! $formModel->exists): ?>
            <button type="submit"
                    data-request="onSave"
                    data-request-before-update="$el.trigger('unchange.oc.changeMonitor')"
                    data-hotkey="ctrl+s, cmd+s"
                    data-load-indicator="<?= e(trans('backend::lang.form.creating')) ?>"
                    class="btn btn-primary">
                <?= e(trans('backend::lang.form.create')) ?>
            </button>

            <button type="button"
                    data-request="onSave"
                    data-request-data="close:1"
                    data-request-before-update="$el.trigger('unchange.oc.changeMonitor')"
                    data-hotkey="ctrl+enter, cmd+enter"
                    data-load-indicator="<?= e(trans('backend::lang.form.creating')) ?>"
                    class="btn btn-default">
                <?= e(trans('backend::lang.form.create_and_close')) ?>
            </button>
        <?php else: ?>
            <button type="submit"
                    data-request="onSave"
                    data-request-data="redirect:0"
                    data-request-before-update="$el.trigger('unchange.oc.changeMonitor')"
                    data-hotkey="ctrl+s, cmd+s"
                    data-load-indicator="<?= e(trans('backend::lang.form.saving')) ?>"
                    class="btn btn-primary">
                <?= e(trans('backend::lang.form.save')) ?>
            </button>

            <button type="button"
                    data-request="onSave"
                    data-request-data="close:1"
                    data-request-before-update="$el.trigger('unchange.oc.changeMonitor')"
                    data-hotkey="ctrl+enter, cmd+enter"
                    data-load-indicator="<?= e(trans('backend::lang.form.saving')) ?>"
                    class="btn btn-default">
                <?= e(trans('backend::lang.form.save_and_close')) ?>
            </button>
        <?php endif ?>

        <?php if ($this->formCheckPermission('modelPreview')): ?>
            <button type="button"
                    class="btn btn-info"
                    data-control="popup"
                    data-handler="onPreviewUnsaved"
                    data-request-data="mode: 'html'"
                    data-size="giant">
                <?= e(trans('quendistudio.dynamicpdf::lang.templates.preview_html')) ?>
            </button>

            <button type="button"
                    class="btn btn-info"
                    data-control="popup"
                    data-handler="onPreviewUnsaved"
                    data-request-data="mode: 'pdf'"
                    data-size="giant">
                <?= e(trans('quendistudio.dynamicpdf::lang.templates.preview_pdf')) ?>
            </button>
        <?php endif ?>

        <?php if ($formModel->exists): ?>
            <?php $name = ['name' => $formModel->{$formModel->labelAttribute()}] ?>
            <?php if ($this->formCheckPermission('modelCreate')): ?>
                <button type="button"
                        class="btn btn-default pull-right"
                        data-request="onDuplicate"
                        data-request-confirm="<?= e(trans('quendistudio.dynamicpdf::lang.templates.duplicate_confirm', $name)) ?>"
                        data-confirm-unsaved="<?= e(trans('quendistudio.dynamicpdf::lang.templates.duplicate_unsaved')) ?>"
                        onclick="$(this).data('request-confirm', this.form.classList.contains('oc-data-changed') ? this.dataset.confirmUnsaved : this.dataset.requestConfirm)"
                        data-request-before-update="$el.trigger('unchange.oc.changeMonitor')"
                        data-load-indicator="<?= e(trans('quendistudio.dynamicpdf::lang.templates.duplicating')) ?>">
                    <?= e(trans('quendistudio.dynamicpdf::lang.templates.duplicate')) ?>
                </button>
            <?php endif ?>

            <?php $usedBy = $formModel instanceof Quendistudio\DynamicPDF\Models\Layout && ! $formModel->hasView() ? $formModel->usedByCount() : 0 ?>
            <?php if ($usedBy > 0 && $this->formCheckPermission('modelDelete')): ?>
                <?php $usedByText = trans('quendistudio.dynamicpdf::lang.layout.delete_used_by', ['count' => $usedBy]) ?>
                <button type="button"
                        class="btn btn-default pull-right"
                        disabled
                        title="<?= e($usedByText) ?>">
                    <?= e(trans('backend::lang.form.delete')) ?>
                </button>
            <?php elseif (! $formModel->hasView() && $this->formCheckPermission('modelDelete')): ?>
                <button type="button"
                        class="oc-icon-trash-o btn-icon danger pull-right"
                        data-request="onDelete"
                        data-load-indicator="<?= e(trans('backend::lang.form.deleting')) ?>"
                        data-request-before-update="$el.trigger('unchange.oc.changeMonitor')"
                        data-request-confirm="<?= e(trans('quendistudio.dynamicpdf::lang.templates.delete_confirm', $name)) ?>">
                </button>
            <?php endif ?>
        <?php endif ?>

        <span class="btn-text">
            <?= e(trans('backend::lang.form.or')) ?>
            <a href="<?= e($this->listUrl()) ?>">
                <?= e(trans('backend::lang.form.cancel')) ?>
            </a>
        </span>
    </div>
</div>
