<?php
$title = 'Install';
$content = function () { ?>
    <h2 class="text-xl font-semibold mb-1">Create your first admin</h2>
    <p class="text-sm mb-6" style="color: var(--c-text-soft)">This page runs only once. After you submit, it will be locked.</p>

    <form method="post" action="<?= url('install') ?>" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="label">Full name</label>
            <input class="input" type="text" name="name" value="<?= old('name') ?>" autofocus>
            <?php if ($e = field_error('name')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
        </div>
        <div>
            <label class="label">Email</label>
            <input class="input" type="email" name="email" value="<?= old('email') ?>">
            <?php if ($e = field_error('email')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
        </div>
        <div>
            <label class="label">Password</label>
            <input class="input" type="password" name="password" placeholder="At least 8 characters">
            <?php if ($e = field_error('password')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
        </div>
        <div>
            <label class="label">Confirm password</label>
            <input class="input" type="password" name="password_confirm">
            <?php if ($e = field_error('password_confirm')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary w-full justify-center">Create admin & log in</button>
    </form>
<?php };
require APP_PATH . '/Views/layouts/auth.php';
