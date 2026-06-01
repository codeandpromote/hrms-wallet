<?php
$title = 'Wallet · ' . format_wallet_number($wallet['wallet_number']);
$active = 'users';
/** @var array $wallet */
/** @var ?array $owner */
/** @var array $tx */
$content = function () use ($wallet, $owner, $tx) { ?>
    <a href="<?= $owner ? url('admin/users/' . $owner['id']) : url('admin/users') ?>" class="text-sm mb-4 inline-block" style="color: var(--c-text-soft)">← Back to user</a>

    <div class="grid lg:grid-cols-3 gap-5 mb-5">
        <div class="wallet-card lg:col-span-2">
            <div class="flex justify-between items-start mb-6">
                <div>
                    <div class="text-xs uppercase tracking-wider" style="color: var(--c-text-dim)">INR Wallet</div>
                    <div class="text-sm mt-1"><?= e($wallet['label'] ?: 'Unlabeled') ?></div>
                </div>
                <span class="badge badge-<?= e($wallet['status'] === 'active' ? 'active' : 'disabled') ?>"><?= e(ucfirst($wallet['status'])) ?></span>
            </div>
            <div class="num mb-5"><?= e(format_wallet_number($wallet['wallet_number'])) ?></div>
            <div class="flex justify-between items-end">
                <div>
                    <div class="text-xs" style="color: var(--c-text-dim)">Balance</div>
                    <div class="balance"><?= money($wallet['balance']) ?></div>
                </div>
                <div class="text-right text-xs" style="color: var(--c-text-dim)">
                    <div>Owner</div>
                    <div class="text-sm" style="color: var(--c-text)"><?= e($owner['name'] ?? '—') ?></div>
                </div>
            </div>
        </div>

        <div class="card p-5" x-data="{ openCredit: false, openDebit: false }">
            <div class="text-sm font-semibold mb-1">Quick actions</div>
            <p class="text-xs mb-4" style="color: var(--c-text-dim)">Credit or debit this wallet. Every action is logged.</p>
            <div class="grid grid-cols-2 gap-2">
                <button @click="openCredit = true" class="btn btn-success justify-center">+ Add money</button>
                <button @click="openDebit = true" class="btn btn-danger justify-center">− Debit</button>
            </div>

            <template x-teleport="body">
                <div x-show="openCredit" x-cloak class="modal-backdrop" @click.self="openCredit = false">
                    <div class="modal p-6">
                        <h3 class="text-lg font-semibold mb-1">Credit wallet</h3>
                        <p class="text-xs mb-4" style="color: var(--c-text-dim)"><?= e(format_wallet_number($wallet['wallet_number'])) ?></p>
                        <form method="post" action="<?= url('admin/wallets/' . $wallet['id'] . '/credit') ?>" class="space-y-3">
                            <?= csrf_field() ?>
                            <div>
                                <label class="label">Amount (INR)</label>
                                <input class="input" type="text" name="amount" placeholder="0.00" inputmode="decimal" autofocus>
                                <?php if ($e = field_error('amount')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                            </div>
                            <div>
                                <label class="label">Note (optional)</label>
                                <input class="input" type="text" name="note" maxlength="255" placeholder="e.g. Bonus credit">
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="openCredit = false" class="btn btn-secondary">Cancel</button>
                                <button class="btn btn-success">Credit wallet</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>

            <template x-teleport="body">
                <div x-show="openDebit" x-cloak class="modal-backdrop" @click.self="openDebit = false">
                    <div class="modal p-6">
                        <h3 class="text-lg font-semibold mb-1">Debit wallet</h3>
                        <p class="text-xs mb-1" style="color: var(--c-text-dim)"><?= e(format_wallet_number($wallet['wallet_number'])) ?></p>
                        <p class="text-xs mb-4" style="color: var(--c-text-soft)">Current balance: <span class="font-semibold"><?= money($wallet['balance']) ?></span></p>
                        <form method="post" action="<?= url('admin/wallets/' . $wallet['id'] . '/debit') ?>" class="space-y-3">
                            <?= csrf_field() ?>
                            <div>
                                <label class="label">Amount to debit (INR)</label>
                                <input class="input" type="text" name="amount" placeholder="0.00" inputmode="decimal" autofocus>
                                <?php if ($e = field_error('amount')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                            </div>
                            <div>
                                <label class="label">Note (optional)</label>
                                <input class="input" type="text" name="note" maxlength="255" placeholder="e.g. Withdrawal, correction">
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="openDebit = false" class="btn btn-secondary">Cancel</button>
                                <button class="btn btn-danger">Debit wallet</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b text-sm font-semibold" style="border-color: var(--c-border)">Transactions</div>
        <?php if (!$tx['rows']): ?>
            <div class="px-5 py-10 text-center text-sm" style="color: var(--c-text-dim)">No transactions yet for this wallet.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Note</th><th>By</th><th class="text-right">Amount</th><th class="text-right">Balance after</th></tr></thead>
            <tbody>
            <?php foreach ($tx['rows'] as $r): ?>
                <tr>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['created_at']) ?></td>
                    <td><span class="badge badge-<?= e($r['type']) ?>"><?= e(ucfirst($r['type'])) ?></span></td>
                    <td class="font-mono text-xs"><?= e($r['reference'] ?: '—') ?></td>
                    <td><?= e($r['note'] ?: '—') ?></td>
                    <td><?= e($r['admin_name'] ?: '—') ?></td>
                    <td class="text-right font-semibold" style="color: <?= $r['type'] === 'credit' ? 'var(--c-success)' : 'var(--c-danger)' ?>">
                        <?= ($r['type'] === 'credit' ? '+' : '−') ?><?= money($r['amount']) ?>
                    </td>
                    <td class="text-right"><?= money($r['balance_after']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
