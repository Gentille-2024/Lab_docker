<?php
$bytes = function (float $b): string {
    $u = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; }
    return round($b, $i ? 1 : 0) . ' ' . $u[$i];
};
$ago = function (int $seconds): string {
    if ($seconds < 60) return __('system.just_now');
    if ($seconds < 3600) return __('system.min_ago', ['n' => intdiv($seconds, 60)]);
    if ($seconds < 86400) return __('system.h_ago', ['n' => intdiv($seconds, 3600)]);
    return __('system.d_ago', ['n' => intdiv($seconds, 86400)]);
};
$uptime = function (int $s): string {
    $d = intdiv($s, 86400); $h = intdiv($s % 86400, 3600); $m = intdiv($s % 3600, 60);
    return ($d ? "{$d}d " : '') . ($h ? "{$h}h " : '') . "{$m}m";
};
$latest = $backups[0] ?? null;
?>
<div class="page-head">
    <div>
        <h2><?= e(__('system.title')) ?></h2>
        <p class="muted subline"><?= e(__('system.subtitle')) ?></p>
    </div>
    <a href="/system" class="btn btn-light"><?= e(__('system.refresh')) ?></a>
</div>

<section class="sys-hero card">
    <div>
        <p class="sys-label"><?= e(__('system.served_by')) ?></p>
        <p class="sys-container"><?= e($request['container']) ?></p>
        <p class="muted small">
            <?php if ($request['ip']): ?><?= e(__('system.container_ip', ['ip' => $request['ip']])) ?><?php endif; ?>
            <?php if ($request['ip'] && $request['via_proxy']): ?> · <?php endif; ?>
            <?php if ($request['via_proxy']): ?><?= e(__('system.via_nginx')) ?><?php endif; ?>
        </p>
    </div>
    <p class="sys-hint"><?= e(__('system.hint')) ?></p>
</section>

<section class="sys-grid">
    <article class="card sys-card">
        <header><span class="sys-dot ok"></span><h3>MySQL</h3></header>
        <dl>
            <div><dt><?= e(__('system.version')) ?></dt><dd><?= e($database['version']) ?></dd></div>
            <div><dt><?= e(__('system.size')) ?></dt><dd><?= e($bytes($database['size'])) ?></dd></div>
            <?php foreach ($database['counts'] as $table => $n): ?>
                <div><dt><?= e(__('system.table_' . $table)) ?></dt><dd><?= number_format($n) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </article>

    <article class="card sys-card">
        <header>
            <span class="sys-dot <?= $redis['status'] === 'ok' ? 'ok' : ($redis['status'] === 'off' ? 'off' : 'bad') ?>"></span>
            <h3>Redis</h3>
        </header>
        <?php if ($redis['status'] === 'ok'): ?>
            <dl>
                <div><dt><?= e(__('system.version')) ?></dt><dd><?= e($redis['version']) ?></dd></div>
                <div><dt><?= e(__('system.uptime')) ?></dt><dd><?= e($uptime($redis['uptime'])) ?></dd></div>
                <div><dt><?= e(__('system.memory')) ?></dt><dd><?= e($redis['memory']) ?></dd></div>
                <div><dt><?= e(__('system.clients')) ?></dt><dd><?= (int)$redis['clients'] ?></dd></div>
                <div><dt><?= e(__('system.active_sessions')) ?></dt><dd><?= (int)$redis['sessions'] ?></dd></div>
            </dl>
        <?php elseif ($redis['status'] === 'off'): ?>
            <p class="muted small"><?= e(__('system.redis_off')) ?></p>
        <?php else: ?>
            <p class="sys-error"><?= e($redis['error']) ?></p>
        <?php endif; ?>
        <p class="muted small sys-foot"><?= e(__('system.sessions_in', ['where' => $sessions === 'redis' ? 'Redis' : __('system.container_files')])) ?></p>
    </article>

    <article class="card sys-card">
        <header><span class="sys-dot <?= $latest ? 'ok' : 'off' ?>"></span><h3><?= e(__('system.backups')) ?></h3></header>
        <?php if ($latest): ?>
            <p class="sys-big"><?= e($ago(time() - $latest['time'])) ?></p>
            <p class="muted small"><?= e(__('system.last_backup')) ?></p>
            <ul class="sys-files">
                <?php foreach (array_slice($backups, 0, 5) as $b): ?>
                    <li><span><?= e($b['name']) ?></span><span class="muted"><?= e($bytes($b['size'])) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small"><?= e(__('system.no_backups')) ?></p>
        <?php endif; ?>
        <p class="muted small sys-foot"><?= e(__('system.backups_where')) ?></p>
    </article>
</section>

<section class="card card-flush">
    <div class="card-head sys-services-head"><h3><?= e(__('system.services')) ?></h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th><?= e(__('system.service')) ?></th><th><?= e(__('system.image')) ?></th><th><?= e(__('system.role')) ?></th><th><?= e(__('system.port')) ?></th></tr></thead>
            <tbody>
                <tr><td><strong>nginx</strong></td><td class="mono">nginx:1.27-alpine</td><td><?= e(__('system.role_nginx')) ?></td><td>8080</td></tr>
                <tr><td><strong>web</strong> ×2</td><td class="mono">php-crud-docker-web</td><td><?= e(__('system.role_web')) ?></td><td class="muted"><?= e(__('system.internal')) ?></td></tr>
                <tr><td><strong>db</strong></td><td class="mono">mysql:8.0</td><td><?= e(__('system.role_db')) ?></td><td class="muted"><?= e(__('system.internal')) ?></td></tr>
                <tr><td><strong>redis</strong></td><td class="mono">redis:7-alpine</td><td><?= e(__('system.role_redis')) ?></td><td class="muted"><?= e(__('system.internal')) ?></td></tr>
                <tr><td><strong>backup</strong></td><td class="mono">mysql:8.0</td><td><?= e(__('system.role_backup')) ?></td><td class="muted">—</td></tr>
                <tr><td><strong>phpmyadmin</strong></td><td class="mono">phpmyadmin</td><td><?= e(__('system.role_pma')) ?></td><td>8081</td></tr>
            </tbody>
        </table>
    </div>
</section>
