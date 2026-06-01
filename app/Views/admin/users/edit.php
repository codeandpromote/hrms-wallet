<?php
$title = 'Edit user';
$active = 'users';
/** @var array $user */
$content = function () use ($user) { ?>
    <a href="<?= url('admin/users/' . $user['id']) ?>" class="text-sm mb-4 inline-block" style="color: var(--c-text-soft)">← Back</a>

    <div class="card p-6 max-w-2xl">
        <h2 class="text-lg font-semibold mb-5">Edit <?= e($user['name']) ?></h2>
        <form method="post" action="<?= url('admin/users/' . $user['id']) ?>" class="space-y-4">
            <?= csrf_field() ?>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Full name</label>
                    <input class="input" name="name" value="<?= old('name', $user['name']) ?>">
                    <?php if ($e = field_error('name')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                </div>
                <div>
                    <label class="label">Role</label>
                    <select class="select" name="role">
                        <option value="user"<?= old('role', $user['role']) === 'user' ? ' selected' : '' ?>>User</option>
                        <option value="admin"<?= old('role', $user['role']) === 'admin' ? ' selected' : '' ?>>Admin</option>
                    </select>
                    <?php if ($e = field_error('role')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                </div>
            </div>
            <div>
                <label class="label">Status</label>
                <select class="select" name="status">
                    <option value="active"<?= old('status', $user['status']) === 'active' ? ' selected' : '' ?>>Active</option>
                    <option value="disabled"<?= old('status', $user['status']) === 'disabled' ? ' selected' : '' ?>>Disabled (cannot log in)</option>
                </select>
            </div>
            <div>
                <label class="label">Phone</label>
                <input class="input" name="phone" value="<?= old('phone', $user['phone'] ?? '') ?>">
            </div>
            <div>
                <label class="label">Address</label>
                <textarea class="textarea" name="address" rows="2"><?= old('address', $user['address'] ?? '') ?></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <a href="<?= url('admin/users/' . $user['id']) ?>" class="btn btn-secondary">Cancel</a>
                <button class="btn btn-primary">Save changes</button>
            </div>
        </form>
        <p class="text-xs mt-4" style="color: var(--c-text-dim)">Email can only be changed by the user themselves (with re-verification).</p>
    </div>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
