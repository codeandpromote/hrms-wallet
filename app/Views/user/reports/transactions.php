<?php
$title = 'My transactions';
$active = 'reports';
/** @var array $range */
/** @var string $type */
/** @var int $walletId */
/** @var array $summary */
/** @var array $rows */
/** @var int $page */
/** @var int $lastPage */
/** @var array $wallets */

$content = function () use ($range, $type, $walletId, $summary, $rows, $page, $lastPage, $wallets) {
    $action = url('app/reports/transactions');
    $walletOpts = ['0' => 'All wallets'];
    foreach ($wallets as $w) $walletOpts[(string) $w['id']] = format_wallet_number($w['wallet_number']) . ($w['label'] ? ' · ' . $w['label'] : '');
    $extra = [
        ['label' => 'Type',   'name' => 'type',      'value' => $type,                'options' => ['' => 'All types', 'credit' => 'Credits', 'debit' => 'Debits']],
        ['label' => 'Wallet', 'name' => 'wallet_id', 'value' => (string) $walletId,   'options' => $walletOpts],
    ];
    ?>

    <a href="<?= url('app/reports') ?>" class="text-sm mb-3 inline-block" style="color: var(--c-text-soft)">← All reports</a>

    <?php partial('partials.report-filter', compact('action', 'range', 'extra')); ?>

    <div class="grid grid-cols-3 gap-4 mb-5">
        <div class="card kpi"><div class="label">Transactions</div><div class="value"><?= number_format((int) $summary['total_count']) ?></div></div>
        <div class="card kpi"><div class="label">Credited</div><div class="value" style="color: var(--c-success)">+<?= money($summary['total_credits']) ?></div></div>
        <div class="card kpi"><div class="label">Debited</div><div class="value" style="color: var(--c-danger)">−<?= money($summary['total_debits']) ?></div></div>
    </div>

    <div class="card overflow-hidden">
        <table class="data">
            <thead><tr><th>Date</th><th>Wallet</th><th>Type</th><th>Reference</th><th>Note</th><th class="text-right">Amount</th><th class="text-right">Balance after</th></tr></thead>
            <tbody>
                <?php if (!$rows): ?><tr><td colspan="7" class="text-center py-10" style="color: var(--c-text-dim)">No transactions in this range.</td></tr><?php endif; ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['created_at']) ?></td>
                    <td><div class="font-mono text-xs"><?= e(format_wallet_number($r['wallet_number'])) ?></div><div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['wallet_label'] ?? '—') ?></div></td>
                    <td><span class="badge badge-<?= e($r['type']) ?>"><?= e(ucfirst($r['type'])) ?></span></td>
                    <td class="font-mono text-xs"><?= e($r['reference'] ?? '—') ?></td>
                    <td class="text-xs"><?= e($r['note'] ?? '—') ?></td>
                    <td class="text-right font-semibold" style="color: <?= $r['type'] === 'credit' ? 'var(--c-success)' : 'var(--c-danger)' ?>">
                        <?= $r['type'] === 'credit' ? '+' : '−' ?><?= money($r['amount']) ?>
                    </td>
                    <td class="text-right"><?= money($r['balance_after']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($lastPage > 1): $qsBase = $_GET; unset($qsBase['page']); $qs = http_build_query($qsBase); ?>
    <div class="flex justify-between items-center mt-4 text-sm" style="color: var(--c-text-soft)">
        <div>Page <?= $page ?> of <?= $lastPage ?></div>
        <div class="flex gap-2">
            <?php if ($page > 1):        ?><a class="btn btn-secondary" href="?<?= $qs ?>&page=<?= $page - 1 ?>">← Prev</a><?php endif; ?>
            <?php if ($page < $lastPage):?><a class="btn btn-secondary" href="?<?= $qs ?>&page=<?= $page + 1 ?>">Next →</a><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
