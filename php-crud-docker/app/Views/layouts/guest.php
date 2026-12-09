<!DOCTYPE html>
<html lang="<?= lang() ?>">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="guest">
    <div class="guest-prefs"><?php require __DIR__ . '/partials/prefs.php'; ?></div>
    <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-float" role="alert">
            <span><?= e($f['message']) ?></span>
            <button class="alert-close" aria-label="Close">&times;</button>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
    <script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
