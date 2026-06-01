<?php
$title = 'Profile';
$active = 'profile';
/** @var array $user */
$content = function () use ($user) { ?>
    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card p-6 lg:col-span-1">
            <div class="flex flex-col items-center text-center">
                <?php if (!empty($user['avatar_path'])): ?>
                    <img src="<?= e(url($user['avatar_path'])) ?>" class="w-24 h-24 rounded-full object-cover mb-3" alt="">
                <?php else: ?>
                    <div class="w-24 h-24 rounded-full flex items-center justify-center text-3xl font-semibold mb-3" style="background: var(--c-surface-2)"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
                <?php endif; ?>
                <div class="font-semibold"><?= e($user['name']) ?></div>
                <div class="text-xs" style="color: var(--c-text-dim)"><?= e($user['email']) ?></div>
            </div>

            <form method="post" action="<?= url('app/profile/avatar') ?>" enctype="multipart/form-data" class="mt-5 pt-5 border-t" style="border-color: var(--c-border)">
                <?= csrf_field() ?>
                <label class="label">Update avatar (JPG/PNG/WEBP, max 2MB)</label>
                <input class="input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
                <button class="btn btn-secondary w-full justify-center mt-3">Upload</button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-5">
            <div class="card p-6">
                <h3 class="text-base font-semibold mb-4">Personal information</h3>
                <form method="post" action="<?= url('app/profile') ?>" class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label class="label">Full name</label>
                        <input class="input" name="name" value="<?= old('name', $user['name']) ?>">
                        <?php if ($e = field_error('name')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                    </div>
                    <div>
                        <label class="label">Phone</label>
                        <input class="input" name="phone" value="<?= old('phone', $user['phone'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="label">Address</label>
                        <textarea class="textarea" name="address" rows="2"><?= old('address', $user['address'] ?? '') ?></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>

            <div class="card p-6">
                <h3 class="text-base font-semibold mb-1">Change password</h3>
                <p class="text-xs mb-4" style="color: var(--c-text-dim)">Enter your current password and choose a new one (at least 8 characters).</p>
                <form method="post" action="<?= url('app/profile/password') ?>" class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label class="label">Current password</label>
                        <input class="input" type="password" name="current_password">
                        <?php if ($e = field_error('current_password')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                    </div>
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="label">New password</label>
                            <input class="input" type="password" name="new_password">
                            <?php if ($e = field_error('new_password')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                        </div>
                        <div>
                            <label class="label">Confirm new password</label>
                            <input class="input" type="password" name="new_password_confirm">
                            <?php if ($e = field_error('new_password_confirm')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button class="btn btn-primary">Update password</button>
                    </div>
                </form>
            </div>

            <div class="card p-6">
                <h3 class="text-base font-semibold mb-1">Change email</h3>
                <p class="text-xs mb-4" style="color: var(--c-text-dim)">We'll send a verification link to the new address. Your email won't change until you click that link.</p>
                <form method="post" action="<?= url('app/profile/email') ?>" class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label class="label">Current email</label>
                        <input class="input" type="email" value="<?= e($user['email']) ?>" disabled>
                    </div>
                    <div>
                        <label class="label">New email</label>
                        <input class="input" type="email" name="new_email" value="<?= old('new_email') ?>">
                        <?php if ($e = field_error('new_email')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                    </div>
                    <div>
                        <label class="label">Confirm with current password</label>
                        <input class="input" type="password" name="current_password">
                        <?php if ($e = field_error('current_password')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                    </div>
                    <div class="flex justify-end">
                        <button class="btn btn-primary">Send verification link</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
