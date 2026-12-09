<?php
$s = $student;
$name = $s['first_name'] . ' ' . $s['last_name'];
$byYear = [];
foreach ($marks as $m) {
    $byYear[$m['academic_year']][] = $m;
}
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><a href="/students" class="link"><?= e(__('nav.students')) ?></a> / <?= e(__('students.profile')) ?></p>
        <h2><?= e(__('students.profile')) ?></h2>
    </div>
    <div class="actions">
        <a href="/students/<?= (int)$s['id'] ?>/card" class="btn btn-light"><?= e(__('card.title')) ?></a>
        <a href="/students/<?= (int)$s['id'] ?>/slip" class="btn btn-light"><?= e(__('slip.title')) ?></a>
        <a href="/students/<?= (int)$s['id'] ?>/edit" class="btn btn-light"><?= e(__('ui.edit')) ?></a>
        <form method="post" action="/students/<?= (int)$s['id'] ?>/delete"
              data-confirm="<?= e(__('students.confirm_delete', ['name' => $name])) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-danger"><?= e(__('ui.delete')) ?></button>
        </form>
    </div>
</div>

<div class="profile">
    <section class="card profile-card">
        <?= avatar($s, 'lg') ?>
        <h3><?= e($name) ?></h3>
        <p class="mono muted"><?= e($s['reg_number']) ?></p>
        <?= status_badge($s['status']) ?>

        <div class="mini-stats">
            <div><strong><?= $summary['average'] !== null ? fmt_mark($summary['average']) . '%' : '—' ?></strong><span><?= e(__('marks.average_short')) ?></span></div>
            <div><strong><?= $summary['gpa'] !== null ? number_format($summary['gpa'], 2) : '—' ?></strong><span>GPA</span></div>
            <div><strong><?= (int)$summary['earned'] ?></strong><span><?= e(__('marks.credits_earned')) ?></span></div>
        </div>

        <div class="profile-links">
            <a href="mailto:<?= e($s['email']) ?>" class="btn btn-light btn-sm btn-block"><?= e(__('students.email_student')) ?></a>
            <?php if ($s['phone']): ?>
                <a href="tel:<?= e($s['phone']) ?>" class="btn btn-ghost btn-sm btn-block"><?= e(__('students.call', ['phone' => $s['phone']])) ?></a>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <h3 class="section-title"><?= e(__('students.details')) ?></h3>
        <dl class="details">
            <div><dt><?= e(__('field.email')) ?></dt><dd><?= e($s['email']) ?></dd></div>
            <div><dt><?= e(__('field.phone')) ?></dt><dd><?= e($s['phone'] ?: '—') ?></dd></div>
            <div><dt><?= e(__('field.gender')) ?></dt><dd><?= e(__('gender.' . $s['gender'])) ?></dd></div>
            <div><dt><?= e(__('field.date_of_birth')) ?></dt><dd>
                <?php if ($s['date_of_birth']): ?>
                    <?= e(fmt_date($s['date_of_birth'])) ?>
                    <span class="muted">(<?= e(__('students.age', ['n' => (new DateTime($s['date_of_birth']))->diff(new DateTime())->y])) ?>)</span>
                <?php else: ?>—<?php endif; ?>
            </dd></div>
            <div><dt><?= e(__('field.department')) ?></dt><dd><span class="chip"><?= e($s['department_code']) ?></span> <?= e($s['department_name']) ?></dd></div>
            <div><dt><?= e(__('field.year_of_study')) ?></dt><dd><?= e(__('ui.year_n', ['n' => (int)$s['year_of_study']])) ?></dd></div>
            <div><dt><?= e(__('students.registered_on')) ?></dt><dd><?= e(fmt_date($s['created_at'], true)) ?></dd></div>
            <div><dt><?= e(__('students.last_updated')) ?></dt><dd><?= e(fmt_date($s['updated_at'], true)) ?></dd></div>
        </dl>
    </section>
</div>

<!-- ============ Courses & marks ============ -->
<section class="card" id="marks">
    <div class="card-head">
        <h3><?= e(__('marks.title')) ?></h3>
        <span class="muted small"><?= e(__('marks.scale')) ?></span>
    </div>

    <form method="post" action="/students/<?= (int)$s['id'] ?>/marks" class="mark-form" novalidate>
        <?= csrf_field() ?>
        <label class="field<?= error('course_id') ? ' has-error' : '' ?>">
            <span><?= e(__('field.course')) ?></span>
            <select name="course_id" required>
                <option value=""><?= e(__('ui.select')) ?></option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (string)old('course_id') === (string)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['code'] . ' · ' . $c['name']) ?> (<?= e(__('ui.year_n', ['n' => $c['year_of_study']])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error('course_id') ?>
        </label>
        <label class="field<?= error('academic_year') ? ' has-error' : '' ?>">
            <span><?= e(__('field.academic_year')) ?></span>
            <select name="academic_year">
                <?php foreach (academic_years() as $ay): ?>
                    <option <?= old('academic_year', current_academic_year()) === $ay ? 'selected' : '' ?>><?= $ay ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field field-mark<?= error('mark') ? ' has-error' : '' ?>">
            <span><?= e(__('field.mark_pct')) ?></span>
            <input type="number" name="mark" min="0" max="100" step="0.5" value="<?= e(old('mark')) ?>" required>
            <?= field_error('mark') ?>
        </label>
        <button class="btn btn-primary"><?= e(__('marks.save')) ?></button>
    </form>
    <?php if (!$courses): ?>
        <p class="muted small"><?= e(__('marks.no_courses')) ?> <a href="/courses/create" class="link"><?= e(__('courses.add')) ?></a></p>
    <?php endif; ?>

    <?php foreach ($byYear as $ay => $rows): $sum = App\Models\Mark::summary($rows); ?>
        <div class="year-block">
            <div class="year-head">
                <strong><?= e($ay) ?></strong>
                <span class="muted small">
                    <?= e(__('marks.year_summary', ['avg' => fmt_mark($sum['average']), 'gpa' => number_format((float)$sum['gpa'], 2), 'cr' => $sum['credits']])) ?>
                </span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr>
                        <th><?= e(__('field.course')) ?></th><th><?= e(__('field.credits')) ?></th>
                        <th><?= e(__('field.mark_pct')) ?></th><th><?= e(__('marks.grade')) ?></th><th class="right"></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($rows as $m): ?>
                        <tr>
                            <td><a href="/courses/<?= (int)$m['course_id'] ?>?ay=<?= e($ay) ?>" class="course-link"><span class="chip"><?= e($m['code']) ?></span> <?= e($m['name']) ?></a></td>
                            <td><?= (int)$m['credits'] ?></td>
                            <td>
                                <div class="mark-cell">
                                    <span class="mark-bar"><span style="width: <?= (float)$m['mark'] ?>%"></span></span>
                                    <strong><?= fmt_mark($m['mark']) ?>%</strong>
                                </div>
                            </td>
                            <td><?= grade_badge((float)$m['mark']) ?></td>
                            <td class="right">
                                <form method="post" action="/students/<?= (int)$s['id'] ?>/marks/<?= (int)$m['id'] ?>/delete"
                                      data-confirm="<?= e(__('marks.confirm_delete', ['course' => $m['code']])) ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-ghost btn-sm"><?= e(__('ui.remove')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$marks): ?>
        <p class="empty"><?= e(__('marks.none_student')) ?></p>
    <?php endif; ?>
</section>
