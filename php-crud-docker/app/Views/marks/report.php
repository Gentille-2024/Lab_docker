<?php
use App\Models\Mark;

$pct = fn($v) => $v === null ? '—' : fmt_mark($v) . '%';
$cls = fn($v) => $v === null ? 'pct-none' : 'pct-' . strtolower(Mark::grade((float)$v)[0]);
$graded = array_filter($students, fn($s) => $s['overall'] !== null);
$classAvg = $graded ? round(array_sum(array_column($graded, 'overall')) / count($graded), 1) : null;
$passed = count(array_filter($graded, fn($s) => $s['overall'] >= 50));
$recorded = array_sum(array_map(fn($s) => count(array_filter((array)$s['marks'], fn($m) => $m !== null)), $students));
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(__('report.eyebrow')) ?></p>
        <h2><?= e(__('report.title')) ?></h2>
        <p class="muted subline">
            <?= e($department['name'] ?? __('filter.all_departments')) ?> ·
            <?= e($filters['year'] ? __('ui.year_n', ['n' => $filters['year']]) : __('filter.all_years')) ?> ·
            <?= e($filters['ay']) ?>
        </p>
    </div>
    <div class="actions">
        <a href="<?= e(url('marks/export', $filters)) ?>" class="btn btn-light"><?= e(__('report.export')) ?></a>
        <button type="button" class="btn btn-light" onclick="window.print()"><?= e(__('report.print')) ?></button>
    </div>
</div>

<form method="get" action="/marks" class="filters card no-print">
    <select name="department" data-autosubmit>
        <option value=""><?= e(__('filter.all_departments')) ?></option>
        <?php foreach ($departments as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $filters['department'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="year" data-autosubmit>
        <option value=""><?= e(__('filter.all_years')) ?></option>
        <?php for ($y = 1; $y <= 5; $y++): ?>
            <option value="<?= $y ?>" <?= $filters['year'] === $y ? 'selected' : '' ?>><?= e(__('ui.year_n', ['n' => $y])) ?></option>
        <?php endfor; ?>
    </select>
    <select name="ay" data-autosubmit>
        <?php foreach (academic_years() as $ay): ?>
            <option <?= $filters['ay'] === $ay ? 'selected' : '' ?>><?= $ay ?></option>
        <?php endforeach; ?>
    </select>
    <span class="legend">
        <span class="pct pct-a">A ≥ 70%</span><span class="pct pct-b">B ≥ 60%</span>
        <span class="pct pct-c">C ≥ 50%</span><span class="pct pct-f">F &lt; 50%</span>
    </span>
</form>

<section class="stats">
    <div class="stat"><span class="stat-label"><?= e(__('nav.students')) ?></span><span class="stat-value"><?= count($students) ?></span></div>
    <div class="stat stat-violet"><span class="stat-label"><?= e(__('report.marks_recorded')) ?></span><span class="stat-value"><?= $recorded ?></span></div>
    <div class="stat stat-info"><span class="stat-label"><?= e(__('report.class_overall')) ?></span><span class="stat-value"><?= $pct($classAvg) ?></span></div>
    <div class="stat stat-success"><span class="stat-label"><?= e(__('courses.pass_rate')) ?></span>
        <span class="stat-value"><?= $graded ? round($passed / count($graded) * 100) . '%' : '—' ?></span></div>
</section>

<div class="card card-flush">
<?php if (!$students): ?>
    <p class="empty"><?= e(__('students.none_found')) ?></p>

<?php elseif ($mode === 'list'): ?>
    <!-- All departments and/or all years: one row per student, course marks listed in one cell -->
    <div class="table-wrap">
        <table class="table matrix">
            <thead><tr>
                <th>#</th>
                <th><?= e(__('field.student')) ?></th>
                <th><?= e(__('field.department')) ?></th>
                <th><?= e(__('field.year')) ?></th>
                <th><?= e(__('report.marks_by_course')) ?></th>
                <th class="center overall-col"><?= e(__('report.overall')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($students as $i => $s): ?>
                <tr>
                    <td class="muted"><?= $i + 1 ?></td>
                    <td>
                        <a href="/students/<?= (int)$s['id'] ?>#marks" class="person">
                            <?= avatar($s) ?>
                            <span>
                                <strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong>
                                <small class="mono"><?= e($s['reg_number']) ?><?= $s['status'] !== 'Active' ? ' · ' . e(__('status.' . $s['status'])) : '' ?></small>
                            </span>
                        </a>
                    </td>
                    <td><span class="chip" title="<?= e($s['department_name']) ?>"><?= e($s['department_code']) ?></span></td>
                    <td class="nowrap"><?= e(__('ui.year_n', ['n' => $s['year_of_study']])) ?></td>
                    <td>
                        <div class="course-marks">
                            <?php foreach ($s['marks'] as $m): ?>
                                <span class="cm <?= $cls($m['mark']) ?>" title="<?= e($m['name'] . ' · ' . __('courses.credits_n', ['n' => $m['credits']])) ?>">
                                    <span class="cm-code"><?= e($m['code']) ?></span><?= $pct($m['mark']) ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if (!$s['marks']): ?><span class="muted small"><?= e(__('report.no_marks')) ?></span><?php endif; ?>
                        </div>
                    </td>
                    <td class="center overall-col"><strong class="pct <?= $cls($s['overall']) ?>"><?= $pct($s['overall']) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr>
                <td></td><td colspan="4"><strong><?= e(__('report.class_overall')) ?></strong></td>
                <td class="center overall-col"><strong><?= $pct($classAvg) ?></strong></td>
            </tr></tfoot>
        </table>
    </div>
    <p class="muted small matrix-note"><?= e(__('report.note_list')) ?></p>

<?php elseif (!$courses): ?>
    <p class="empty"><?= e(__('report.no_courses')) ?> <a href="/courses/create" class="link"><?= e(__('courses.add')) ?></a></p>

<?php else: ?>
    <!-- One department + one year: a column per course -->
    <div class="table-wrap">
        <table class="table matrix">
            <thead>
            <tr>
                <th class="sticky">#</th>
                <th class="sticky sticky-2"><?= e(__('field.student')) ?></th>
                <?php foreach ($courses as $c): ?>
                    <th class="center" title="<?= e($c['name']) ?>">
                        <a href="/courses/<?= (int)$c['id'] ?>?ay=<?= e($filters['ay']) ?>" class="course-head">
                            <span><?= e($c['code']) ?></span>
                            <small><?= e($c['name']) ?></small>
                            <small class="muted"><?= e(__('courses.credits_n', ['n' => $c['credits']])) ?></small>
                        </a>
                    </th>
                <?php endforeach; ?>
                <th class="center overall-col"><?= e(__('report.overall')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $i => $s): ?>
                <tr>
                    <td class="muted sticky"><?= $i + 1 ?></td>
                    <td class="sticky sticky-2">
                        <a href="/students/<?= (int)$s['id'] ?>#marks" class="person">
                            <?= avatar($s) ?>
                            <span>
                                <strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong>
                                <small class="mono"><?= e($s['reg_number']) ?><?= $s['status'] !== 'Active' ? ' · ' . e(__('status.' . $s['status'])) : '' ?></small>
                            </span>
                        </a>
                    </td>
                    <?php foreach ($courses as $c): $m = $s['marks'][$c['id']] ?? null; ?>
                        <td class="center"><span class="pct <?= $cls($m) ?>"><?= $pct($m) ?></span></td>
                    <?php endforeach; ?>
                    <td class="center overall-col"><strong class="pct <?= $cls($s['overall']) ?>"><?= $pct($s['overall']) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <td class="sticky"></td>
                <td class="sticky sticky-2"><strong><?= e(__('report.course_average')) ?></strong></td>
                <?php foreach ($courses as $c): ?>
                    <td class="center">
                        <strong><?= $pct($c['average']) ?></strong>
                        <small class="muted d-block"><?= e(__('report.graded_n', ['n' => $c['graded'], 'total' => count($students)])) ?></small>
                    </td>
                <?php endforeach; ?>
                <td class="center overall-col"><strong><?= $pct($classAvg) ?></strong></td>
            </tr>
            </tfoot>
        </table>
    </div>
    <p class="muted small matrix-note"><?= e(__('report.note')) ?></p>
<?php endif; ?>
</div>
