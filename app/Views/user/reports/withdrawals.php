<?php
$title = 'My withdrawals';
$active = 'reports';
/** @var array $range */
/** @var string $status */
/** @var array $summary */
/** @var array $rows */
/** @var int $page */
/** @var int $lastPage */

$content = function () use ($range, $status, $summary, $rows, $page, $lastPage) {
    $action = url('app/reports/withdrawals');
    $extra = [
        ['label' => 'Status', 'name' => 'status', 'value' => $status, 'options' => ['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'declined' => 'Declined']],
    ];
    ?>

    <a href="<?= url('app/reports') ?>" class="text-sm mb-3 inline-block" style="color: var(--c-text-soft)">← All reports</a>

    <?php partial('partials.report-filter', compact('action', 'range', 'extra')); ?>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <div class="card kpi"><div class="label">Requests</div><div class="value"><?= number_format((int) $summary['total_count']) ?></div><div class="text-xs" style="color: var(--c-text-dim)"><?= money($summary['total_amount']) ?> total</div></div>
        <div class="card kpi"><div class="label">Pending</div><div class="value" style="color: var(--c-warning)"><?= number_format((int) $summary['pending_count']) ?></div></div>
        <div class="card kpi"><div class="label">Approved</div><div class="value" style="color: var(--c-success)"><?= number_format((int) $summary['approved_count']) ?></div></div>
        <div class="card kpi"><div class="label">Declined</div><div class="value" style="color: var(--c-danger)"><?= number_format((int) $summary['declined_count']) ?></div></div>
    </div>

    <div class="card overflow-hidden">
        <table class="data">
            <thead><tr><th>Reference</th><th>Requested</th><th>Wallet</th><th>Method</th><th>Payee</th><th class="text-right">Amount</th><th>Status</th><th>Decided</th></tr></thead>
            <tbody>
                <?php if (!$rows): ?><tr><td colspan="8" class="text-center py-10" style="color: var(--c-text-dim)">No withdrawal requests in this range.</td></tr><?php endif; ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="font-mono text-xs"><?= e($r['reference']) ?></td>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['requested_at']) ?></td>
                    <td><div class="font-mono text-xs"><?= e(format_wallet_number($r['wallet_number'])) ?></div><div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['wallet_label'] ?? '—') ?></div></td>
                    <td><span class="badge badge-<?= e($r['method']) ?>"><?= e(strtoupper($r['method'])) ?></span></td>
                    <td><div><?= e($r['account_holder']) ?></div><div class="text-xs font-mono" style="color: var(--c-text-dim)"><?= e($r['account_info']) ?></div></td>
                    <td class="text-right font-semibold"><?= money($r['amount']) ?></td>
                    <td>
                        <span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
                        <?php if ($r['admin_note']): ?><div class="text-xs mt-1" style="color: var(--c-text-dim)"><?= e($r['admin_note']) ?></div><?php endif; ?>
                    </td>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['decided_at'] ?? '—') ?></td>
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
