<?php
$s = $student;
$name = $s['first_name'] . ' ' . $s['last_name'];
$ay = current_academic_year();
?>
<div class="id-wrap">
    <article class="id-card" aria-label="<?= e(__('card.title')) ?>">
        <header class="id-head">
            <span class="brand-mark id-mark">SM</span>
            <span class="id-org">
                <strong><?= e(config('institution')) ?></strong>
                <small><?= e(__('card.title')) ?></small>
            </span>
        </header>

        <div class="id-body">
            <div class="id-photo"><?= avatar($s, 'id') ?></div>
            <dl class="id-info">
                <dt class="sr-only"><?= e(__('field.name')) ?></dt>
                <dd class="id-name"><?= e($name) ?></dd>
                <dt><?= e(__('field.reg_short')) ?></dt><dd class="id-reg"><?= e($s['reg_number']) ?></dd>
                <dt><?= e(__('field.department')) ?></dt><dd class="id-dept"><?= e($s['department_name']) ?></dd>
                <dt><?= e(__('field.year')) ?></dt><dd><?= e(__('ui.year_n', ['n' => $s['year_of_study']])) ?></dd>
            </dl>
            <div class="id-qr">
                <div class="qr" data-qr="<?= e(verify_url($s)) ?>" data-size="84"></div>
            </div>
        </div>

        <footer class="id-foot">
            <span><?= e(__('card.valid', ['ay' => $ay])) ?></span>
            <span class="id-status id-status-<?= strtolower(e($s['status'])) ?>"><?= e(__('status.' . $s['status'])) ?></span>
        </footer>
    </article>

    <p class="id-note no-print"><?= e(__('card.note')) ?></p>
    <p class="id-url no-print"><a href="<?= e(verify_url($s)) ?>" target="_blank" rel="noopener"><?= e(verify_url($s)) ?></a></p>
</div>
