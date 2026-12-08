<?php $c = $course; ?>
<div class="page-head">
    <div>
        <p class="eyebrow"><a href="/courses" class="link"><?= e(__('nav.courses')) ?></a> / <?= e(__('courses.mark_sheet')) ?></p>
        <h2><span class="chip chip-lg"><?= e($c['code']) ?></span> <?= e($c['name']) ?></h2>
        <p class="muted subline">
            <?= e($c['department_name']) ?> · <?= e(__('ui.year_n', ['n' => $c['year_of_study']])) ?> ·
            <?= e(__('courses.semester_n', ['n' => $c['semester']])) ?> · <?= e(__('courses.credits_n', ['n' => $c['credits']])) ?>
        </p>
    </div>
    <div class="actions">
        <form method="get" class="inline-form">
            <label class="muted small" for="ay"><?= e(__('field.academic_year')) ?></label>
            <select name="ay" id="ay" data-autosubmit>
                <?php foreach (academic_years() as $ay): ?>
                    <option <?= $ay === $academicYear ? 'selected' : '' ?>><?= $ay ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <a href="<?= e(url('marks', ['department' => $c['department_id'], 'year' => $c['year_of_study'], 'ay' => $academicYear])) ?>" class="btn btn-light"><?= e(__('nav.report')) ?></a>
        <a href="/courses/<?= (int)$c['id'] ?>/edit" class="btn btn-light"><?= e(__('ui.edit')) ?></a>
    </div>
</div>

<section class="stats stats-3">
    <div class="stat"><span class="stat-label"><?= e(__('courses.graded')) ?></span>
        <span class="stat-value"><?= $stats['graded'] ?><small>/<?= count($roster) ?></small></span></div>
    <div class="stat stat-info"><span class="stat-label"><?= e(__('courses.class_average')) ?></span>
        <span class="stat-value"><?= $stats['average'] !== null ? fmt_mark($stats['average']) . '%' : '—' ?></span></div>
    <div class="stat stat-success"><span class="stat-label"><?= e(__('courses.pass_rate')) ?></span>
        <span class="stat-value"><?= $stats['graded'] ? round($stats['passed'] / $stats['graded'] * 100) . '%' : '—' ?></span></div>
</section>

<form method="post" action="/courses/<?= (int)$c['id'] ?>/marks" class="card card-flush">
    <?= csrf_field() ?>
    <input type="hidden" name="academic_year" value="<?= e($academicYear) ?>">
    <div class="sheet-head">
        <p class="muted small"><?= e(__('courses.sheet_help')) ?></p>
        <button class="btn btn-primary"><?= e(__('courses.save_sheet')) ?></button>
    </div>
    <div class="table-wrap">
        <table class="table sheet">
            <thead><tr>
                <th>#</th><th><?= e(__('field.student')) ?></th><th><?= e(__('field.reg_short')) ?></th>
                <th><?= e(__('field.status')) ?></th><th><?= e(__('field.mark_pct')) ?></th><th><?= e(__('marks.grade')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($roster as $i => $r): ?>
                <tr>
                    <td class="muted"><?= $i + 1 ?></td>
                    <td>
                        <a href="/students/<?= (int)$r['id'] ?>" class="person">
                            <?= avatar($r) ?>
                            <span><strong><?= e($r['first_name'] . ' ' . $r['last_name']) ?></strong></span>
                        </a>
                    </td>
                    <td class="mono"><?= e($r['reg_number']) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td>
                        <span class="pct-input">
                            <input type="number" class="mark-input" name="marks[<?= (int)$r['id'] ?>]" min="0" max="100" step="0.5"
                                   value="<?= $r['mark'] !== null ? e(fmt_mark($r['mark'])) : '' ?>" data-grade-input>
                            <span>%</span>
                        </span>
                    </td>
                    <td data-grade-out><?= $r['mark'] !== null ? grade_badge((float)$r['mark']) : '<span class="muted">—</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$roster): ?>
                <tr><td colspan="6" class="empty"><?= e(__('courses.no_students')) ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($roster): ?>
        <div class="sheet-foot">
            <a href="/courses" class="btn btn-light"><?= e(__('ui.back')) ?></a>
            <button class="btn btn-primary"><?= e(__('courses.save_sheet')) ?></button>
        </div>
    <?php endif; ?>
</form>
