<div class="auth">
    <section class="auth-hero">
        <div class="brand brand-light">
            <span class="brand-mark">SM</span>
            <span><strong><?= e(__('app.brand_1')) ?></strong><br><small><?= e(__('app.brand_2')) ?></small></span>
        </div>
        <div>
            <h2><?= e(__('auth.hero_title')) ?></h2>
            <p><?= e(__('auth.hero_text')) ?></p>
        </div>
        <ul class="hero-stack">
            <li>PHP 8.2</li><li>Apache</li><li>MySQL 8</li><li>Docker</li>
        </ul>
    </section>

    <section class="auth-panel">
        <form method="post" action="/login" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <h1><?= e(__('auth.sign_in')) ?></h1>
            <p class="muted"><?= e(__('auth.subtitle')) ?></p>

            <label class="field">
                <span><?= e(__('auth.username')) ?></span>
                <input type="text" name="username" value="<?= e(old('username')) ?>" autocomplete="username" required autofocus>
            </label>
            <label class="field">
                <span><?= e(__('auth.password')) ?></span>
                <div class="input-group">
                    <input type="password" name="password" id="password" autocomplete="current-password" required>
                    <button type="button" class="input-addon" data-toggle-password="password"
                            data-show="<?= e(__('auth.show')) ?>" data-hide="<?= e(__('auth.hide')) ?>"><?= e(__('auth.show')) ?></button>
                </div>
            </label>

            <button class="btn btn-primary btn-block"><?= e(__('auth.sign_in')) ?></button>
            <p class="hint"><?= __('auth.hint') ?></p>
        </form>
    </section>
</div>
