<?php
$title = 'Sign in';
$content = function () { ?>
    <h2 class="text-xl font-semibold mb-1">Sign in</h2>
    <p class="text-sm mb-6" style="color: var(--c-text-soft)">Welcome back. Enter your credentials to continue.</p>

    <form method="post" action="<?= url('login') ?>" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="label">Email</label>
            <input class="input" type="email" name="email" value="<?= old('email') ?>" autofocus>
            <?php if ($e = field_error('email')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
        </div>
        <div>
            <label class="label">Password</label>
            <input class="input" type="password" name="password">
            <?php if ($e = field_error('password')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary w-full justify-center">Sign in</button>
    </form>
<?php };
require APP_PATH . '/Views/layouts/auth.php';
