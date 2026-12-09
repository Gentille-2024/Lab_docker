<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(__('courses.eyebrow')) ?></p>
        <h2><?= e(__('nav.courses')) ?> <span class="count"><?= count($courses) ?></span></h2>
    </div>
    <a href="/courses/create" class="btn btn-primary">+ <?= e(__('courses.add')) ?></a>
</div>

<form method="get" action="/courses" class="filters card">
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
    <?php if ($filters['department'] !== '' || $filters['year'] !== ''): ?>
        <a href="/courses" class="btn btn-ghost"><?= e(__('ui.clear')) ?></a>
    <?php endif; ?>
</form>

<div class="card card-flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr>
                <th><?= e(__('field.course')) ?></th>
                <th><?= e(__('field.department')) ?></th>
                <th><?= e(__('field.year')) ?></th>
                <th><?= e(__('field.semester')) ?></th>
                <th><?= e(__('field.credits')) ?></th>
                <th><?= e(__('courses.class_average')) ?></th>
                <th class="right"><?= e(__('ui.actions')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($courses as $c): ?>
                <tr>
                    <td>
                        <a href="/courses/<?= (int)$c['id'] ?>" class="course-name">
                            <span class="chip"><?= e($c['code']) ?></span>
                            <strong><?= e($c['name']) ?></strong>
                        </a>
                    </td>
                    <td><span class="chip" title="<?= e($c['department_name']) ?>"><?= e($c['department_code']) ?></span></td>
                    <td class="nowrap"><?= e(__('ui.year_n', ['n' => $c['year_of_study']])) ?></td>
                    <td><?= (int)$c['semester'] ?></td>
                    <td><?= (int)$c['credits'] ?></td>
                    <td class="nowrap">
                        <?php if ($c['marks_count'] > 0): ?>
                            <?= fmt_mark(round((float)$c['average'], 1)) ?>% <?= grade_badge((float)$c['average']) ?>
                            <small class="muted">(<?= (int)$c['marks_count'] ?>)</small>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="right">
                        <div class="row-actions">
                            <a href="/courses/<?= (int)$c['id'] ?>" class="btn btn-primary-soft btn-sm"><?= e(__('courses.enter_marks')) ?></a>
                            <a href="/courses/<?= (int)$c['id'] ?>/edit" class="btn btn-light btn-sm"><?= e(__('ui.edit')) ?></a>
                            <form method="post" action="/courses/<?= (int)$c['id'] ?>/delete"
                                  data-confirm="<?= e($c['marks_count'] > 0
                                      ? __('courses.confirm_delete_marks', ['name' => $c['name'], 'n' => $c['marks_count']])
                                      : __('courses.confirm_delete', ['name' => $c['name']])) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger-soft btn-sm"><?= e(__('ui.delete')) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$courses): ?>
                <tr><td colspan="7" class="empty"><?= e(__('courses.none')) ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
