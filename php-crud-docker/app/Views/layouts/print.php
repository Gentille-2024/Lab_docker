<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="print-body">
    <nav class="print-bar no-print">
        <a href="<?= e($_SERVER['HTTP_REFERER'] ?? '/students') ?>" class="btn btn-light">&larr; <?= e(__('ui.back')) ?></a>
        <span class="print-bar-title"><?= e($title ?? '') ?></span>
        <button type="button" class="btn btn-primary" onclick="window.print()"><?= e(__('report.print')) ?></button>
    </nav>
    <main class="print-page">
        <?= $content ?>
    </main>
    <script src="<?= asset('assets/js/qrcode.js') ?>"></script>
    <script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
