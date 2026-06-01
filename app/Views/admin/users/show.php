<?php
$title = 'User · ' . $user['name'];
$active = 'users';
/** @var array $user */
/** @var array $wallets */
$content = function () use ($user, $wallets) { ?>
    <a href="<?= url('admin/users') ?>" class="text-sm mb-4 inline-block" style="color: var(--c-text-soft)">← Back to users</a>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card p-5 lg:col-span-1">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 rounded-full flex items-center justify-center text-lg font-semibold" style="background: var(--c-surface-2)"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
                <div class="min-w-0">
                    <div class="text-base font-semibold truncate"><?= e($user['name']) ?></div>
                    <div class="text-xs truncate" style="color: var(--c-text-dim)"><?= e($user['email']) ?></div>
                </div>
            </div>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt style="color: var(--c-text-dim)">Role</dt><dd><span class="badge badge-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span></dd></div>
                <div class="flex justify-between"><dt style="color: var(--c-text-dim)">Status</dt><dd><span class="badge badge-<?= e($user['status']) ?>"><?= e(ucfirst($user['status'])) ?></span></dd></div>
                <div class="flex justify-between"><dt style="color: var(--c-text-dim)">Phone</dt><dd><?= e($user['phone'] ?: '—') ?></dd></div>
                <div class="flex justify-between"><dt style="color: var(--c-text-dim)">Joined</dt><dd class="text-xs"><?= e($user['created_at']) ?></dd></div>
            </dl>

            <div class="mt-5 flex gap-2">
                <a href="<?= url('admin/users/' . $user['id'] . '/edit') ?>" class="btn btn-secondary flex-1 justify-center">Edit</a>
                <form method="post" action="<?= url('admin/users/' . $user['id'] . '/delete') ?>"
                      onsubmit="return confirm('Delete this user and ALL their wallets?')">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger">Delete</button>
                </form>
            </div>

            <form method="post" action="<?= url('admin/users/' . $user['id'] . '/password') ?>" class="mt-6 pt-5 border-t" style="border-color: var(--c-border)">
                <?= csrf_field() ?>
                <label class="label">Reset password</label>
                <div class="flex gap-2">
                    <input class="input" name="password" type="text" placeholder="New password (min 8)">
                    <button class="btn btn-secondary">Apply</button>
                </div>
                <?php if ($e = field_error('password')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-5">
            <div class="card p-5">
                <div class="text-sm font-semibold mb-1">Address</div>
                <div class="text-sm" style="color: var(--c-text-soft)"><?= nl2br(e($user['address'] ?: '—')) ?></div>
            </div>

            <div class="card overflow-hidden" x-data="{ openCreate: false }">
                <div class="px-5 py-4 flex justify-between items-center border-b" style="border-color: var(--c-border)">
                    <div>
                        <div class="text-sm font-semibold">Wallets</div>
                        <div class="text-xs" style="color: var(--c-text-dim)">Click a wallet to view its transactions or add money.</div>
                    </div>
                    <button @click="openCreate = true" class="btn btn-primary">+ Create wallet</button>
                </div>

                <template x-teleport="body">
                    <div x-show="openCreate" x-cloak class="modal-backdrop" @click.self="openCreate = false">
                        <div class="modal p-6">
                            <h3 class="text-lg font-semibold mb-1">Create wallet for <?= e($user['name']) ?></h3>
                            <p class="text-xs mb-4" style="color: var(--c-text-dim)">A 16-digit number will be assigned automatically.</p>
                            <form method="post" action="<?= url('admin/users/' . $user['id'] . '/wallets') ?>" class="space-y-3">
                                <?= csrf_field() ?>
                                <div>
                                    <label class="label">Label (optional)</label>
                                    <input class="input" name="label" maxlength="50" placeholder="e.g. Savings, Trading" autofocus>
                                    <?php if ($e = field_error('label')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="openCreate = false" class="btn btn-secondary">Cancel</button>
                                    <button class="btn btn-primary">Create wallet</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </template>
                <?php if (!$wallets): ?>
                    <div class="px-5 py-10 text-center text-sm" style="color: var(--c-text-dim)">This user has no wallets yet.</div>
                <?php else: ?>
                <table class="data">
                    <thead><tr><th>Number</th><th>Label</th><th class="text-right">Balance</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($wallets as $w): ?>
                        <tr>
                            <td class="font-mono"><?= e(format_wallet_number($w['wallet_number'])) ?></td>
                            <td><?= e($w['label'] ?: '—') ?></td>
                            <td class="text-right font-semibold"><?= money($w['balance']) ?></td>
                            <td class="text-right">
                                <a href="<?= url('admin/wallets/' . $w['id']) ?>" class="btn btn-secondary">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
