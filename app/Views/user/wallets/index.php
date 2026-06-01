<?php
$title = 'Wallets';
$active = 'wallets';
/** @var array $wallets */
$content = function () use ($wallets) { ?>
    <div class="flex justify-between items-center mb-5">
        <div>
            <h2 class="text-base font-semibold">Your wallets</h2>
            <p class="text-xs" style="color: var(--c-text-soft)">Each wallet has a unique 16-digit number. You can create as many as you need.</p>
        </div>

        <div x-data="{ open: false }">
            <button @click="open = true" class="btn btn-primary">+ New wallet</button>
            <template x-teleport="body">
                <div x-show="open" x-cloak class="modal-backdrop" @click.self="open = false">
                    <div class="modal p-6">
                        <h3 class="text-lg font-semibold mb-1">Create new wallet</h3>
                        <p class="text-xs mb-4" style="color: var(--c-text-dim)">A 16-digit number will be assigned automatically.</p>
                        <form method="post" action="<?= url('app/wallets') ?>" class="space-y-3">
                            <?= csrf_field() ?>
                            <div>
                                <label class="label">Label (optional)</label>
                                <input class="input" name="label" maxlength="50" placeholder="e.g. Savings, Trading">
                                <?php if ($e = field_error('label')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="open = false" class="btn btn-secondary">Cancel</button>
                                <button class="btn btn-primary">Create wallet</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <?php if (!$wallets): ?>
        <div class="card p-10 text-center">
            <div class="text-base mb-1">You don't have any wallets yet.</div>
            <div class="text-sm" style="color: var(--c-text-dim)">Click "New wallet" above to create one.</div>
        </div>
    <?php else: ?>
        <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
        <?php foreach ($wallets as $w): ?>
            <div class="wallet-card" x-data="{ editing: false, confirmDel: false }">
                <div class="flex justify-between items-start mb-6">
                    <div class="min-w-0">
                        <div class="text-xs uppercase tracking-wider" style="color: var(--c-text-dim)">INR Wallet</div>
                        <div x-show="!editing" class="text-sm mt-1 truncate"><?= e($w['label'] ?: 'Unlabeled') ?>
                            <button @click="editing = true" class="ml-1 text-xs" style="color: var(--c-text-dim)">edit</button>
                        </div>
                        <form x-show="editing" x-cloak method="post" action="<?= url('app/wallets/' . $w['id'] . '/label') ?>" class="mt-1 flex gap-1">
                            <?= csrf_field() ?>
                            <input class="input py-1 text-xs" name="label" value="<?= e($w['label'] ?? '') ?>" maxlength="50">
                            <button class="btn btn-secondary py-1 px-2 text-xs">Save</button>
                        </form>
                    </div>
                    <a href="<?= url('app/wallets/' . $w['id']) ?>" class="text-xs" style="color: var(--c-primary)">Open →</a>
                </div>
                <div class="num mb-5"><?= e(format_wallet_number($w['wallet_number'])) ?></div>
                <div class="flex justify-between items-end">
                    <div>
                        <div class="text-xs" style="color: var(--c-text-dim)">Balance</div>
                        <div class="balance"><?= money($w['balance']) ?></div>
                    </div>
                    <?php if (bccomp((string) $w['balance'], '0', 4) === 0): ?>
                        <div>
                            <button @click="confirmDel = true" class="btn-ghost text-xs">Delete</button>
                            <template x-teleport="body">
                                <div x-show="confirmDel" x-cloak class="modal-backdrop" @click.self="confirmDel = false">
                                    <div class="modal p-6">
                                        <h3 class="text-base font-semibold mb-2">Delete wallet?</h3>
                                        <p class="text-sm mb-4" style="color: var(--c-text-soft)">
                                            <?= e(format_wallet_number($w['wallet_number'])) ?><br>
                                            This wallet has a zero balance and can be safely deleted. This cannot be undone.
                                        </p>
                                        <form method="post" action="<?= url('app/wallets/' . $w['id'] . '/delete') ?>" class="flex justify-end gap-2">
                                            <?= csrf_field() ?>
                                            <button type="button" @click="confirmDel = false" class="btn btn-secondary">Cancel</button>
                                            <button class="btn btn-danger">Delete wallet</button>
                                        </form>
                                    </div>
                                </div>
                            </template>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
