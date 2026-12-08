<?php
$from = $total ? ($page - 1) * $perPage + 1 : 0;
$to   = min($page * $perPage, $total);
$hasFilters = $filters['q'] !== '' || $filters['department'] !== '' || $filters['year'] !== '' || $filters['status'] !== '';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(__('students.records')) ?></p>
        <h2><?= e(__('students.all')) ?> <span class="count"><?= $total ?></span></h2>
    </div>
    <div class="actions">
        <a href="<?= e(url('students/export', $filters)) ?>" class="btn btn-light"><?= e(__('students.export')) ?></a>
        <a href="/students/create" class="btn btn-primary">+ <?= e(__('students.register')) ?></a>
    </div>
</div>

<form method="get" action="/students" class="filters card">
    <div class="search">
        <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(__('students.search_ph')) ?>">
    </div>
    <select name="department" data-autosubmit>
        <option value=""><?= e(__('filter.all_departments')) ?></option>
        <?php foreach ($departments as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $filters['department'] == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="year" data-autosubmit>
        <option value=""><?= e(__('filter.all_years')) ?></option>
        <?php for ($y = 1; $y <= 5; $y++): ?>
            <option value="<?= $y ?>" <?= $filters['year'] == $y ? 'selected' : '' ?>><?= e(__('ui.year_n', ['n' => $y])) ?></option>
        <?php endfor; ?>
    </select>
    <select name="status" data-autosubmit>
        <option value=""><?= e(__('filter.all_statuses')) ?></option>
        <?php foreach (App\Models\Student::STATUSES as $s): ?>
            <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e(__('status.' . $s)) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
    <input type="hidden" name="dir" value="<?= e($filters['dir']) ?>">
    <button class="btn btn-primary"><?= e(__('ui.filter')) ?></button>
    <?php if ($hasFilters): ?><a href="/students" class="btn btn-ghost"><?= e(__('ui.clear')) ?></a><?php endif; ?>
</form>

<div class="card card-flush">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th><?= sort_link('name', __('field.student'), $filters) ?></th>
                <th><?= sort_link('reg_number', __('field.reg_short'), $filters) ?></th>
                <th><?= sort_link('department', __('field.department'), $filters) ?></th>
                <th><?= sort_link('year', __('field.year'), $filters) ?></th>
                <th><?= sort_link('status', __('field.status'), $filters) ?></th>
                <th class="right"><?= e(__('ui.actions')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $s): ?>
                <tr>
                    <td>
                        <a href="/students/<?= (int)$s['id'] ?>" class="person">
                            <?= avatar($s) ?>
                            <span>
                                <strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong>
                                <small><?= e($s['email']) ?></small>
                            </span>
                        </a>
                    </td>
                    <td class="mono"><?= e($s['reg_number']) ?></td>
                    <td><span class="chip" title="<?= e($s['department_name']) ?>"><?= e($s['department_code']) ?></span></td>
                    <td class="nowrap"><?= e(__('ui.year_n', ['n' => (int)$s['year_of_study']])) ?></td>
                    <td><?= status_badge($s['status']) ?></td>
                    <td class="right">
                        <div class="row-actions">
                            <a href="/students/<?= (int)$s['id'] ?>" class="btn btn-ghost btn-sm"><?= e(__('ui.view')) ?></a>
                            <a href="/students/<?= (int)$s['id'] ?>/edit" class="btn btn-light btn-sm"><?= e(__('ui.edit')) ?></a>
                            <form method="post" action="/students/<?= (int)$s['id'] ?>/delete"
                                  data-confirm="<?= e(__('students.confirm_delete', ['name' => $s['first_name'] . ' ' . $s['last_name']])) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger-soft btn-sm"><?= e(__('ui.delete')) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$students): ?>
                <tr><td colspan="6" class="empty">
                    <strong><?= e(__('students.none_found')) ?></strong><br>
                    <?= e($hasFilters ? __('students.try_filters') : __('students.register_first')) ?>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total > 0): ?>
    <div class="pager">
        <span class="muted"><?= e(__('ui.showing', ['from' => $from, 'to' => $to, 'total' => $total])) ?></span>
        <nav class="pages">
            <?php $q = fn($p) => e(url('students', array_merge($filters, ['page' => $p]))); ?>
            <a class="page <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= $q(max(1, $page - 1)) ?>">‹ <?= e(__('ui.prev')) ?></a>
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <?php if ($p === 1 || $p === $pages || abs($p - $page) <= 1): ?>
                    <a class="page <?= $p === $page ? 'current' : '' ?>" href="<?= $q($p) ?>"><?= $p ?></a>
                <?php elseif (abs($p - $page) === 2): ?>
                    <span class="page dots">…</span>
                <?php endif; ?>
            <?php endfor; ?>
            <a class="page <?= $page >= $pages ? 'disabled' : '' ?>" href="<?= $q(min($pages, $page + 1)) ?>"><?= e(__('ui.next')) ?> ›</a>
        </nav>
    </div>
    <?php endif; ?>
</div>
