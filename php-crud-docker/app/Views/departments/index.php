<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(__('departments.eyebrow')) ?></p>
        <h2><?= e(__('nav.departments')) ?> <span class="count"><?= count($departments) ?></span></h2>
    </div>
    <a href="/departments/create" class="btn btn-primary">+ <?= e(__('departments.add')) ?></a>
</div>

<div class="dept-grid">
    <?php foreach ($departments as $d): ?>
        <article class="card dept">
            <div class="dept-top">
                <span class="dept-code"><?= e($d['code']) ?></span>
                <a href="/students?department=<?= (int)$d['id'] ?>" class="dept-count">
                    <?= __('departments.students_n', ['n' => '<strong>' . (int)$d['students_count'] . '</strong>']) ?>
                </a>
            </div>
            <h3><?= e($d['name']) ?></h3>
            <p class="muted"><?= e($d['description'] ?: __('departments.no_description')) ?></p>
            <div class="dept-actions">
                <a href="/courses?department=<?= (int)$d['id'] ?>" class="btn btn-ghost btn-sm"><?= e(__('nav.courses')) ?></a>
                <a href="/departments/<?= (int)$d['id'] ?>/edit" class="btn btn-light btn-sm"><?= e(__('ui.edit')) ?></a>
                <form method="post" action="/departments/<?= (int)$d['id'] ?>/delete"
                      data-confirm="<?= e(($d['students_count'] > 0 || $d['courses_count'] > 0)
                          ? __('departments.confirm_delete_all', ['name' => $d['name'], 'students' => $d['students_count'], 'courses' => $d['courses_count']])
                          : __('departments.confirm_delete', ['name' => $d['name']])) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger-soft btn-sm"><?= e(__('ui.delete')) ?></button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$departments): ?>
        <div class="card empty"><?= e(__('departments.none')) ?></div>
    <?php endif; ?>
</div>
