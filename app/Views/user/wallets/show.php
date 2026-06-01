<?php
$title = 'Wallet · ' . format_wallet_number($wallet['wallet_number']);
$active = 'wallets';
/** @var array $wallet */
/** @var array $tx */
$content = function () use ($wallet, $tx) { ?>
    <a href="<?= url('app/wallets') ?>" class="text-sm mb-4 inline-block" style="color: var(--c-text-soft)">← Back to wallets</a>

    <div class="wallet-card mb-5">
        <div class="flex justify-between items-start mb-6">
            <div>
                <div class="text-xs uppercase tracking-wider" style="color: var(--c-text-dim)">INR Wallet</div>
                <div class="text-sm mt-1"><?= e($wallet['label'] ?: 'Unlabeled') ?></div>
            </div>
            <span class="badge badge-<?= $wallet['status'] === 'active' ? 'active' : 'disabled' ?>"><?= e(ucfirst($wallet['status'])) ?></span>
        </div>
        <div class="num mb-5"><?= e(format_wallet_number($wallet['wallet_number'])) ?></div>
        <div class="flex justify-between items-end">
            <div>
                <div class="text-xs" style="color: var(--c-text-dim)">Balance</div>
                <div class="balance"><?= money($wallet['balance']) ?></div>
            </div>
            <div class="text-right text-xs" style="color: var(--c-text-dim)">
                <div>Created</div>
                <div class="text-sm" style="color: var(--c-text)"><?= e($wallet['created_at']) ?></div>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b text-sm font-semibold" style="border-color: var(--c-border)">Transaction history</div>
        <?php if (!$tx['rows']): ?>
            <div class="px-5 py-10 text-center text-sm" style="color: var(--c-text-dim)">No transactions on this wallet yet. An admin will credit it when ready.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Note</th><th class="text-right">Amount</th><th class="text-right">Balance after</th></tr></thead>
            <tbody>
            <?php foreach ($tx['rows'] as $r): ?>
                <tr>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['created_at']) ?></td>
                    <td><span class="badge badge-<?= e($r['type']) ?>"><?= e(ucfirst($r['type'])) ?></span></td>
                    <td class="font-mono text-xs"><?= e($r['reference'] ?: '—') ?></td>
                    <td><?= e($r['note'] ?: '—') ?></td>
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

    <?php if ($tx['lastPage'] > 1): ?>
    <div class="flex justify-between items-center mt-4 text-sm" style="color: var(--c-text-soft)">
        <div>Page <?= $tx['page'] ?> of <?= $tx['lastPage'] ?> · <?= number_format($tx['total']) ?> total</div>
        <div class="flex gap-2">
            <?php if ($tx['page'] > 1): ?>
                <a class="btn btn-secondary" href="?page=<?= $tx['page'] - 1 ?>">← Prev</a>
            <?php endif; ?>
            <?php if ($tx['page'] < $tx['lastPage']): ?>
                <a class="btn btn-secondary" href="?page=<?= $tx['page'] + 1 ?>">Next →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
