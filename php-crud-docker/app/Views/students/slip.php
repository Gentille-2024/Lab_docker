<?php
use App\Models\Mark;

$s = $student;
$failed = array_filter($marks, fn($m) => (float)$m['mark'] < 50);
$decision = !$marks ? null : ($failed ? 'refer' : 'pass');
?>
<?php if (count($years) > 1): ?>
    <form method="get" class="slip-years no-print">
        <label for="ay"><?= e(__('field.academic_year')) ?></label>
        <select name="ay" id="ay" data-autosubmit>
            <?php foreach ($years as $y): ?>
                <option <?= $y === $year ? 'selected' : '' ?>><?= e($y) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
<?php endif; ?>

<article class="doc">
    <header class="doc-head">
        <div class="doc-brand">
            <span class="brand-mark">SM</span>
            <div>
                <strong><?= e(config('institution')) ?></strong>
                <span><?= e(__('slip.title')) ?> · <?= e($year) ?></span>
            </div>
        </div>
        <div class="doc-qr">
            <div class="qr" data-qr="<?= e(verify_url($s)) ?>" data-size="92"></div>
            <small><?= e(__('slip.scan')) ?></small>
        </div>
    </header>

    <section class="doc-student">
        <?= avatar($s, 'lg') ?>
        <dl>
            <div><dt><?= e(__('field.student')) ?></dt><dd><strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong></dd></div>
            <div><dt><?= e(__('field.reg_number')) ?></dt><dd><?= e($s['reg_number']) ?></dd></div>
            <div><dt><?= e(__('field.department')) ?></dt><dd><?= e($s['department_name']) ?></dd></div>
            <div><dt><?= e(__('field.year_of_study')) ?></dt><dd><?= e(__('ui.year_n', ['n' => $s['year_of_study']])) ?></dd></div>
            <div><dt><?= e(__('field.status')) ?></dt><dd><?= e(__('status.' . $s['status'])) ?></dd></div>
            <div><dt><?= e(__('slip.issued')) ?></dt><dd><?= e(fmt_date(date('Y-m-d'))) ?></dd></div>
        </dl>
    </section>

    <table class="doc-table">
        <thead>
            <tr>
                <th><?= e(__('field.code')) ?></th>
                <th><?= e(__('field.course')) ?></th>
                <th class="num"><?= e(__('field.credits')) ?></th>
                <th class="num"><?= e(__('field.mark_pct')) ?></th>
                <th class="num"><?= e(__('marks.grade')) ?></th>
                <th class="num"><?= e(__('slip.points')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($marks as $m): [$letter, $points] = Mark::grade((float)$m['mark']); ?>
            <tr>
                <td><?= e($m['code']) ?></td>
                <td><?= e($m['name']) ?></td>
                <td class="num"><?= (int)$m['credits'] ?></td>
                <td class="num"><?= fmt_mark($m['mark']) ?>%</td>
                <td class="num"><strong class="grade grade-<?= strtolower($letter) ?>"><?= $letter ?></strong></td>
                <td class="num"><?= number_format($points, 1) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$marks): ?>
            <tr><td colspan="6" class="doc-empty"><?= e(__('marks.none_student')) ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <?php if ($marks): ?>
    <section class="doc-summary">
        <div><span><?= e(__('slip.credits_attempted')) ?></span><strong><?= (int)$summary['credits'] ?></strong></div>
        <div><span><?= e(__('marks.credits_earned')) ?></span><strong><?= (int)$summary['earned'] ?></strong></div>
        <div><span><?= e(__('marks.average')) ?></span><strong><?= fmt_mark($summary['average']) ?>%</strong></div>
        <div><span>GPA</span><strong><?= number_format((float)$summary['gpa'], 2) ?></strong></div>
        <div class="doc-decision doc-decision-<?= $decision ?>">
            <span><?= e(__('slip.decision')) ?></span>
            <strong><?= e($decision === 'pass' ? __('slip.pass') : __('slip.refer', ['n' => count($failed)])) ?></strong>
        </div>
    </section>
    <?php endif; ?>

    <footer class="doc-foot">
        <p><?= e(__('slip.scale')) ?></p>
        <p><?= e(__('slip.verify_note')) ?> <span class="doc-url"><?= e(verify_url($s)) ?></span></p>
    </footer>
</article>
