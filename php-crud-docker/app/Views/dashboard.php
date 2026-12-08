<?php
$t = $stats['totals'];
$maxDept = max(1, ...array_map(fn($d) => (int)$d['total'], $stats['byDepartment'] ?: [['total' => 1]]));
$maxYear = max(1, ...array_values($stats['byYear'] ?: [1]));
$pct = fn($n) => $t['total'] ? round($n / $t['total'] * 100) : 0;
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(today_label()) ?></p>
        <h2><?= e(__('dash.overview')) ?></h2>
    </div>
    <div class="actions">
        <a href="/marks" class="btn btn-light"><?= e(__('nav.report')) ?></a>
        <a href="/courses" class="btn btn-light"><?= e(__('courses.enter_marks')) ?></a>
        <a href="/students/create" class="btn btn-primary">+ <?= e(__('students.register')) ?></a>
    </div>
</div>

<section class="stats">
    <a class="stat" href="/students">
        <span class="stat-label"><?= e(__('dash.total')) ?></span>
        <span class="stat-value"><?= $t['total'] ?></span>
        <span class="stat-note"><?= e(__('dash.gender_split', ['f' => $t['female'], 'm' => $t['male']])) ?></span>
    </a>
    <a class="stat stat-success" href="/students?status=Active">
        <span class="stat-label"><?= e(__('status.Active')) ?></span>
        <span class="stat-value"><?= $t['active'] ?></span>
        <span class="stat-note"><?= e(__('dash.pct', ['p' => $pct($t['active'])])) ?></span>
    </a>
    <a class="stat stat-danger" href="/students?status=Suspended">
        <span class="stat-label"><?= e(__('status.Suspended')) ?></span>
        <span class="stat-value"><?= $t['suspended'] ?></span>
        <span class="stat-note"><?= e(__('dash.pct', ['p' => $pct($t['suspended'])])) ?></span>
    </a>
    <a class="stat stat-violet" href="/courses">
        <span class="stat-label"><?= e(__('nav.courses')) ?></span>
        <span class="stat-value"><?= (int)$courses ?></span>
        <span class="stat-note"><?= e(__('dash.graduated', ['n' => $t['graduated']])) ?></span>
    </a>
</section>

<section class="grid-2">
    <div class="card">
        <div class="card-head">
            <h3><?= e(__('dash.by_department')) ?></h3>
            <a href="/departments" class="link"><?= e(__('ui.manage')) ?></a>
        </div>
        <div class="bars">
            <?php foreach ($stats['byDepartment'] as $d): ?>
                <a class="bar-row" href="/students?department=<?= (int)$d['id'] ?>" title="<?= e($d['name']) ?>">
                    <span class="bar-label"><?= e($d['code']) ?></span>
                    <span class="bar-track"><span class="bar-fill" style="width: <?= round($d['total'] / $maxDept * 100) ?>%"></span></span>
                    <span class="bar-value"><?= (int)$d['total'] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3><?= e(__('dash.by_year')) ?></h3></div>
        <div class="columns">
            <?php for ($y = 1; $y <= 5; $y++): $n = (int)($stats['byYear'][$y] ?? 0); ?>
                <a class="col" href="/students?year=<?= $y ?>">
                    <span class="col-value"><?= $n ?></span>
                    <span class="col-track"><span class="col-fill" style="height: <?= round($n / $maxYear * 100) ?>%"></span></span>
                    <span class="col-label"><?= e(__('ui.year_n', ['n' => $y])) ?></span>
                </a>
            <?php endfor; ?>
        </div>
    </div>
</section>

<section class="grid-wide">
    <div class="card">
        <div class="card-head">
            <h3><?= e(__('dash.recent')) ?></h3>
            <a href="/students" class="link"><?= e(__('ui.view_all')) ?></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr>
                    <th><?= e(__('field.student')) ?></th><th><?= e(__('field.status')) ?></th><th><?= e(__('dash.registered')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($stats['recent'] as $s): ?>
                    <tr>
                        <td>
                            <a href="/students/<?= (int)$s['id'] ?>" class="person">
                                <?= avatar($s) ?>
                                <span>
                                    <strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong>
                                    <small><span class="mono"><?= e($s['reg_number']) ?></span> · <?= e($s['department_code']) ?></small>
                                </span>
                            </a>
                        </td>
                        <td><?= status_badge($s['status']) ?></td>
                        <td class="muted nowrap"><?= e(fmt_date($s['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$stats['recent']): ?>
                    <tr><td colspan="3" class="empty"><?= e(__('students.none_yet')) ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h3><?= e(__('dash.top')) ?></h3>
            <span class="muted small"><?= e(__('marks.average')) ?></span>
        </div>
        <ol class="leaders">
            <?php foreach ($top as $i => $s): $avg = (float)$s['average']; ?>
                <li>
                    <span class="rank rank-<?= $i + 1 ?>"><?= $i + 1 ?></span>
                    <a href="/students/<?= (int)$s['id'] ?>" class="person">
                        <?= avatar($s) ?>
                        <span>
                            <strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong>
                            <small><?= e($s['department_code']) ?> · <?= e(__('ui.year_n', ['n' => $s['year_of_study']])) ?></small>
                        </span>
                    </a>
                    <span class="score"><?= fmt_mark(round($avg, 1)) ?>% <?= grade_badge($avg) ?></span>
                </li>
            <?php endforeach; ?>
            <?php if (!$top): ?>
                <li class="empty"><?= e(__('marks.none_yet')) ?></li>
            <?php endif; ?>
        </ol>
    </div>
</section>
