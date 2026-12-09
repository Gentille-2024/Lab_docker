<main class="login verify">
    <div class="verify-box">
        <div class="login-brand">
            <span class="brand-mark login-mark">SM</span>
            <h1><?= e(config('institution')) ?></h1>
            <p><?= e(__('verify.title')) ?></p>
        </div>

        <?php if (!$valid): ?>
            <section class="login-card verify-card">
                <div class="verify-result verify-bad">
                    <span class="verify-icon">!</span>
                    <div>
                        <h2><?= e(__('verify.invalid')) ?></h2>
                        <p><?= e(__('verify.invalid_text')) ?></p>
                    </div>
                </div>
            </section>
        <?php else: $s = $student; $active = $s['status'] === 'Active'; ?>
            <section class="login-card verify-card">
                <div class="verify-result <?= $active ? 'verify-ok' : 'verify-warn' ?>">
                    <span class="verify-icon"><?= $active ? '✓' : '!' ?></span>
                    <div>
                        <h2><?= e(__('verify.valid')) ?></h2>
                        <p><?= e(__('verify.status_is', ['status' => __('status.' . $s['status'])])) ?></p>
                    </div>
                </div>

                <div class="verify-person">
                    <?= avatar($s, 'lg') ?>
                    <div>
                        <strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong>
                        <span><?= e($s['reg_number']) ?></span>
                    </div>
                </div>

                <dl class="verify-facts">
                    <div><dt><?= e(__('field.department')) ?></dt><dd><?= e($s['department_name']) ?></dd></div>
                    <div><dt><?= e(__('field.year_of_study')) ?></dt><dd><?= e(__('ui.year_n', ['n' => $s['year_of_study']])) ?></dd></div>
                    <?php if ($results): ?>
                        <div><dt><?= e(__('verify.results', ['ay' => $results['year']])) ?></dt>
                            <dd><?= e(__('verify.results_line', [
                                'n'   => $results['summary']['courses'],
                                'avg' => fmt_mark($results['summary']['average']),
                                'gpa' => number_format((float)$results['summary']['gpa'], 2),
                            ])) ?></dd></div>
                    <?php endif; ?>
                </dl>

                <?php if ($results): ?>
                    <table class="verify-marks">
                        <?php foreach ($results['marks'] as $m): ?>
                            <tr><td><?= e($m['code']) ?></td><td><?= e($m['name']) ?></td><td class="num"><?= fmt_mark($m['mark']) ?>%</td></tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <p class="login-foot"><?= e(__('verify.checked', ['time' => fmt_date(date('Y-m-d H:i:s'), true)])) ?></p>
    </div>
</main>
