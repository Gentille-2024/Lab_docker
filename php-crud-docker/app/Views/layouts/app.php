<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a href="/" class="brand">
            <span class="brand-mark">SM</span>
            <span><strong><?= e(__('app.brand_1')) ?></strong><br><small><?= e(__('app.brand_2')) ?></small></span>
        </a>
        <nav class="nav">
            <span class="nav-label"><?= e(__('nav.menu')) ?></span>
            <a href="/" class="<?= is_active('/') ?>">
                <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                <?= e(__('nav.dashboard')) ?>
            </a>
            <a href="/students" class="<?= is_active('/students') ?>">
                <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 3-1.34 3-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5C15 14.17 10.33 13 8 13zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                <?= e(__('nav.students')) ?>
            </a>
            <a href="/courses" class="<?= is_active('/courses') ?>">
                <svg viewBox="0 0 24 24"><path d="M18 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zM6 4h5v8l-2.5-1.5L6 12V4z"/></svg>
                <?= e(__('nav.courses')) ?>
            </a>
            <a href="/marks" class="<?= is_active('/marks') ?>">
                <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/></svg>
                <?= e(__('nav.report')) ?>
            </a>
            <a href="/departments" class="<?= is_active('/departments') ?>">
                <svg viewBox="0 0 24 24"><path d="M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z"/></svg>
                <?= e(__('nav.departments')) ?>
            </a>
            <a href="/system" class="<?= is_active('/system') ?>">
                <svg viewBox="0 0 24 24"><path d="M4 4h16v6H4V4zm0 10h16v6H4v-6zm3-8v2h2V6H7zm0 10v2h2v-2H7z"/></svg>
                <?= e(__('nav.system')) ?>
            </a>
            <span class="nav-label"><?= e(__('nav.quick')) ?></span>
            <a href="/students/create">
                <svg viewBox="0 0 24 24"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                <?= e(__('students.register')) ?>
            </a>
            <a href="/students/export">
                <svg viewBox="0 0 24 24"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
                <?= e(__('students.export')) ?>
            </a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn menu-toggle" data-toggle="sidebar" aria-label="Menu">☰</button>
            <h1 class="page-title"><?= e($title ?? '') ?></h1>
            <?php require __DIR__ . '/partials/prefs.php'; ?>
            <div class="user">
                <span class="avatar"><?= e(initials(auth()['name'] ?? 'A')) ?></span>
                <div class="user-meta">
                    <strong><?= e(auth()['name'] ?? '') ?></strong>
                    <small>@<?= e(auth()['username'] ?? '') ?></small>
                </div>
                <form method="post" action="/logout">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm"><?= e(__('auth.sign_out')) ?></button>
                </form>
            </div>
        </header>

        <main class="content">
            <?php foreach (flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="alert">
                    <span><?= e($f['message']) ?></span>
                    <button class="alert-close" aria-label="Close">&times;</button>
                </div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>

        <footer class="footer">
            &copy; <?= date('Y') ?> <?= e(__('app.name')) ?>. All rights reserved.
        </footer>
    </div>
</div>

<!-- Confirmation dialog used by delete buttons -->
<div class="modal" id="confirm-modal" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true">
        <div class="modal-icon">!</div>
        <h3><?= e(__('ui.are_you_sure')) ?></h3>
        <p id="confirm-text"><?= e(__('ui.cannot_undo')) ?></p>
        <div class="modal-actions">
            <button class="btn btn-light" data-modal-cancel><?= e(__('ui.cancel')) ?></button>
            <button class="btn btn-danger" data-modal-ok><?= e(__('ui.yes_delete')) ?></button>
        </div>
    </div>
</div>

<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
