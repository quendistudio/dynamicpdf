<?php Block::put('breadcrumb') ?>
    <ul>
        <li>
            <a href="<?= e($this->listUrl()) ?>">
                <?= e($this->listLabel('label')) ?>
            </a>
        </li>
        <li><?= e($this->pageTitle) ?></li>
    </ul>
<?php Block::endPut() ?>

<?php if (! $this->fatalError) : ?>
    <?= Form::open(['class' => 'layout', 'data-change-monitor' => 'true', 'data-window-close-confirm' => 'true']) ?>

    <div class="layout-row">
        <?= $this->formRender() ?>
    </div>

    <?= $this->makePartial('form_buttons') ?>

    <?= Form::close() ?>
<?php else: ?>
    <p class="flash-message static error"><?= e($this->fatalError) ?></p>
    <p>
        <a href="<?= e($this->listUrl()) ?>"
           class="btn btn-default">
            <?= e($this->listLabel('return')) ?>
        </a>
    </p>
<?php endif ?>
