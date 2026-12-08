<?php
$editing = $course !== null;
$val = fn(string $k, $d = '') => old($k, $course[$k] ?? $d);
$cls = fn(string $k) => error($k) ? ' has-error' : '';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><a href="/courses" class="link"><?= e(__('nav.courses')) ?></a> / <?= e($editing ? __('ui.edit') : __('ui.new')) ?></p>
        <h2><?= $editing ? e(__('courses.edit_named', ['name' => $course['name']])) : e(__('courses.add')) ?></h2>
    </div>
</div>

<form method="post" action="<?= $editing ? '/courses/' . (int)$course['id'] . '/update' : '/courses' ?>" class="card form form-narrow" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
        <label class="field<?= $cls('code') ?>">
            <span><?= e(__('field.code')) ?> <em>*</em></span>
            <input type="text" name="code" value="<?= e($val('code')) ?>" maxlength="15" placeholder="CSE4101" required style="text-transform:uppercase">
            <?= field_error('code') ?>
        </label>
        <label class="field<?= $cls('name') ?>">
            <span><?= e(__('field.name')) ?> <em>*</em></span>
            <input type="text" name="name" value="<?= e($val('name')) ?>" maxlength="120" required>
            <?= field_error('name') ?>
        </label>
        <label class="field<?= $cls('department_id') ?>">
            <span><?= e(__('field.department')) ?> <em>*</em></span>
            <select name="department_id" required>
                <option value=""><?= e(__('ui.select')) ?></option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (string)$val('department_id') === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('department_id') ?>
        </label>
        <label class="field<?= $cls('credits') ?>">
            <span><?= e(__('field.credits')) ?> <em>*</em></span>
            <input type="number" name="credits" value="<?= e($val('credits', '15')) ?>" min="1" max="30" required>
            <?= field_error('credits') ?>
        </label>
        <label class="field<?= $cls('year_of_study') ?>">
            <span><?= e(__('field.year_of_study')) ?> <em>*</em></span>
            <select name="year_of_study">
                <?php for ($y = 1; $y <= 5; $y++): ?>
                    <option value="<?= $y ?>" <?= (string)$val('year_of_study', '1') === (string)$y ? 'selected' : '' ?>><?= e(__('ui.year_n', ['n' => $y])) ?></option>
                <?php endfor; ?>
            </select>
            <?= field_error('year_of_study') ?>
        </label>
        <label class="field<?= $cls('semester') ?>">
            <span><?= e(__('field.semester')) ?> <em>*</em></span>
            <select name="semester">
                <?php foreach ([1, 2] as $sem): ?>
                    <option value="<?= $sem ?>" <?= (string)$val('semester', '1') === (string)$sem ? 'selected' : '' ?>><?= e(__('courses.semester_n', ['n' => $sem])) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('semester') ?>
        </label>
    </div>
    <label class="field<?= $cls('description') ?>">
        <span><?= e(__('field.description')) ?></span>
        <textarea name="description" rows="3" maxlength="255"><?= e($val('description')) ?></textarea>
        <?= field_error('description') ?>
    </label>
    <div class="form-actions">
        <a href="/courses" class="btn btn-light"><?= e(__('ui.cancel')) ?></a>
        <button class="btn btn-primary"><?= e($editing ? __('ui.save_changes') : __('courses.create')) ?></button>
    </div>
</form>
