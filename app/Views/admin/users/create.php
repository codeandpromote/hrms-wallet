<?php
$title = 'New user';
$active = 'users';
$content = function () { ?>
    <a href="<?= url('admin/users') ?>" class="text-sm mb-4 inline-block" style="color: var(--c-text-soft)">← Back to users</a>
    <div class="card p-6 max-w-2xl">
        <h2 class="text-lg font-semibold mb-1">Create a new user or admin</h2>
        <p class="text-sm mb-5" style="color: var(--c-text-soft)">They'll be able to sign in immediately with the credentials below.</p>

        <form method="post" action="<?= url('admin/users') ?>" class="space-y-4">
            <?= csrf_field() ?>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Full name</label>
                    <input class="input" type="text" name="name" value="<?= old('name') ?>">
                    <?php if ($e = field_error('name')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                </div>
                <div>
                    <label class="label">Role</label>
                    <select class="select" name="role">
                        <option value="user"<?= old('role', 'user') === 'user' ? ' selected' : '' ?>>User</option>
                        <option value="admin"<?= old('role') === 'admin' ? ' selected' : '' ?>>Admin</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label">Email</label>
                <input class="input" type="email" name="email" value="<?= old('email') ?>">
                <?php if ($e = field_error('email')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
            </div>
            <div>
                <label class="label">Initial password</label>
                <input class="input" type="text" name="password" placeholder="At least 8 characters">
                <?php if ($e = field_error('password')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
            </div>
            <div>
                <label class="label">Phone (optional)</label>
                <input class="input" type="text" name="phone" value="<?= old('phone') ?>">
            </div>
            <div>
                <label class="label">Address (optional)</label>
                <textarea class="textarea" name="address" rows="2"><?= old('address') ?></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <a href="<?= url('admin/users') ?>" class="btn btn-secondary">Cancel</a>
                <button class="btn btn-primary">Create user</button>
            </div>
        </form>
    </div>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
