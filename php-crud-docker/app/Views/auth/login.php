<?php $messages = flashes(); // shown inside the card ?>
<main class="login">
    <div class="login-box">
        <div class="login-brand">
            <span class="brand-mark login-mark">SM</span>
            <h1><?= e(__('app.name')) ?></h1>
            <p><?= e(__('auth.subtitle')) ?></p>
        </div>

        <form method="post" action="/login" class="login-card" novalidate data-signin>
            <?= csrf_field() ?>
            <h2><?= e(__('auth.sign_in')) ?></h2>

            <?php foreach ($messages as $f): ?>
                <div class="login-msg login-msg-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
            <?php endforeach; ?>

            <label class="field">
                <span><?= e(__('auth.username')) ?></span>
                <input type="text" name="username" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus>
            </label>

            <label class="field">
                <span><?= e(__('auth.password')) ?></span>
                <span class="input-group">
                    <input type="password" name="password" id="password" autocomplete="current-password" required>
                    <button type="button" class="input-addon" data-toggle-password="password"
                            data-show="<?= e(__('auth.show')) ?>" data-hide="<?= e(__('auth.hide')) ?>"><?= e(__('auth.show')) ?></button>
                </span>
            </label>

            <button class="btn btn-primary btn-block login-btn" data-busy="<?= e(__('auth.signing_in')) ?>"><?= e(__('auth.sign_in')) ?></button>
        </form>

        <p class="login-foot"><?= e(__('auth.note')) ?><br>&copy; <?= date('Y') ?> <?= e(__('app.name')) ?></p>
    </div>
</main>
