<?php
$editing = $student !== null;
$val = fn(string $k, $d = '') => old($k, $student[$k] ?? $d);
$action = $editing ? "/students/{$student['id']}/update" : '/students';
$cls = fn(string $name) => error($name) ? ' has-error' : '';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><a href="/students" class="link"><?= e(__('nav.students')) ?></a> / <?= e($editing ? __('ui.edit') : __('ui.new')) ?></p>
        <h2><?= $editing ? e(__('students.edit_named', ['name' => $student['first_name'] . ' ' . $student['last_name']])) : e(__('students.register_new')) ?></h2>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card form" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>

    <fieldset>
        <legend><?= e(__('field.photo')) ?></legend>
        <div class="photo-field<?= $cls('photo') ?>">
            <div class="photo-preview" id="photo-preview">
                <?= avatar($student ?? ['first_name' => old('first_name', '?'), 'last_name' => old('last_name')], 'xl') ?>
            </div>
            <div class="photo-controls">
                <label class="btn btn-light">
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input hidden>
                    <?= e($editing && !empty($student['photo']) ? __('photo.change') : __('photo.upload')) ?>
                </label>
                <?php if ($editing && !empty($student['photo'])): ?>
                    <label class="check">
                        <input type="checkbox" name="remove_photo" value="1"> <?= e(__('photo.remove')) ?>
                    </label>
                <?php endif; ?>
                <small class="muted" data-photo-name><?= e(__('photo.help')) ?></small>
                <?= field_error('photo') ?>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend><?= e(__('students.personal')) ?></legend>
        <div class="form-grid">
            <label class="field<?= $cls('first_name') ?>">
                <span><?= e(__('field.first_name')) ?> <em>*</em></span>
                <input type="text" name="first_name" value="<?= e($val('first_name')) ?>" maxlength="50" required>
                <?= field_error('first_name') ?>
            </label>
            <label class="field<?= $cls('last_name') ?>">
                <span><?= e(__('field.last_name')) ?> <em>*</em></span>
                <input type="text" name="last_name" value="<?= e($val('last_name')) ?>" maxlength="50" required>
                <?= field_error('last_name') ?>
            </label>
            <label class="field<?= $cls('gender') ?>">
                <span><?= e(__('field.gender')) ?> <em>*</em></span>
                <select name="gender" required>
                    <option value=""><?= e(__('ui.select')) ?></option>
                    <?php foreach (App\Models\Student::GENDERS as $g): ?>
                        <option value="<?= $g ?>" <?= $val('gender') === $g ? 'selected' : '' ?>><?= e(__('gender.' . $g)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('gender') ?>
            </label>
            <label class="field<?= $cls('date_of_birth') ?>">
                <span><?= e(__('field.date_of_birth')) ?></span>
                <input type="date" name="date_of_birth" value="<?= e($val('date_of_birth')) ?>" max="<?= date('Y-m-d') ?>">
                <?= field_error('date_of_birth') ?>
            </label>
        </div>
    </fieldset>

    <fieldset>
        <legend><?= e(__('students.contact')) ?></legend>
        <div class="form-grid">
            <label class="field<?= $cls('email') ?>">
                <span><?= e(__('field.email')) ?> <em>*</em></span>
                <input type="email" name="email" value="<?= e($val('email')) ?>" maxlength="100" required>
                <?= field_error('email') ?>
            </label>
            <label class="field<?= $cls('phone') ?>">
                <span><?= e(__('field.phone')) ?></span>
                <input type="tel" name="phone" value="<?= e($val('phone')) ?>" placeholder="07XXXXXXXX">
                <?= field_error('phone') ?>
            </label>
        </div>
    </fieldset>

    <fieldset>
        <legend><?= e(__('students.academic')) ?></legend>
        <div class="form-grid">
            <label class="field<?= $cls('reg_number') ?>">
                <span><?= e(__('field.reg_number')) ?> <em>*</em></span>
                <input type="text" name="reg_number" value="<?= e($val('reg_number')) ?>" inputmode="numeric" maxlength="20" required>
                <?= field_error('reg_number') ?>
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
            <label class="field<?= $cls('year_of_study') ?>">
                <span><?= e(__('field.year_of_study')) ?> <em>*</em></span>
                <select name="year_of_study" required>
                    <?php for ($y = 1; $y <= 5; $y++): ?>
                        <option value="<?= $y ?>" <?= (string)$val('year_of_study', '1') === (string)$y ? 'selected' : '' ?>><?= e(__('ui.year_n', ['n' => $y])) ?></option>
                    <?php endfor; ?>
                </select>
                <?= field_error('year_of_study') ?>
            </label>
            <label class="field<?= $cls('status') ?>">
                <span><?= e(__('field.status')) ?> <em>*</em></span>
                <select name="status" required>
                    <?php foreach (App\Models\Student::STATUSES as $s): ?>
                        <option value="<?= $s ?>" <?= $val('status', 'Active') === $s ? 'selected' : '' ?>><?= e(__('status.' . $s)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('status') ?>
            </label>
        </div>
    </fieldset>

    <div class="form-actions">
        <a href="<?= $editing ? '/students/' . (int)$student['id'] : '/students' ?>" class="btn btn-light"><?= e(__('ui.cancel')) ?></a>
        <button class="btn btn-primary"><?= e($editing ? __('ui.save_changes') : __('students.register')) ?></button>
    </div>
</form>
