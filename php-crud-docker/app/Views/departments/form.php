<?php
$editing = $department !== null;
$val = fn(string $k) => old($k, $department[$k] ?? '');
$cls = fn(string $k) => error($k) ? ' has-error' : '';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><a href="/departments" class="link"><?= e(__('nav.departments')) ?></a> / <?= e($editing ? __('ui.edit') : __('ui.new')) ?></p>
        <h2><?= $editing ? e(__('departments.edit_named', ['name' => $department['name']])) : e(__('departments.add')) ?></h2>
    </div>
</div>

<form method="post" action="<?= $editing ? '/departments/' . (int)$department['id'] . '/update' : '/departments' ?>" class="card form form-narrow" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
        <label class="field<?= $cls('code') ?>">
            <span><?= e(__('field.code')) ?> <em>*</em></span>
            <input type="text" name="code" value="<?= e($val('code')) ?>" maxlength="10" placeholder="CSE" required style="text-transform:uppercase">
            <?= field_error('code') ?>
        </label>
        <label class="field<?= $cls('name') ?>">
            <span><?= e(__('field.name')) ?> <em>*</em></span>
            <input type="text" name="name" value="<?= e($val('name')) ?>" maxlength="100" required>
            <?= field_error('name') ?>
        </label>
    </div>
    <label class="field<?= $cls('description') ?>">
        <span><?= e(__('field.description')) ?></span>
        <textarea name="description" rows="3" maxlength="255"><?= e($val('description')) ?></textarea>
        <?= field_error('description') ?>
    </label>
    <div class="form-actions">
        <a href="/departments" class="btn btn-light"><?= e(__('ui.cancel')) ?></a>
        <button class="btn btn-primary"><?= e($editing ? __('ui.save_changes') : __('departments.create')) ?></button>
    </div>
</form>
