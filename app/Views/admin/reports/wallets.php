<?php
$title = 'Wallet balances';
$active = 'reports';
/** @var string $search */
/** @var array $summary */
/** @var array $rows */
/** @var int $page */
/** @var int $lastPage */

$content = function () use ($search, $summary, $rows, $page, $lastPage) {
    $action = url('admin/reports/wallets');
    $textFilter = ['label' => 'Search', 'name' => 'q', 'value' => $search, 'placeholder' => 'Name, email, wallet number, label'];
    $showDate = false;
    $range = null;
    ?>

    <a href="<?= url('admin/reports') ?>" class="text-sm mb-3 inline-block" style="color: var(--c-text-soft)">← All reports</a>

    <?php partial('partials.report-filter', compact('action', 'range', 'showDate', 'textFilter')); ?>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-5">
        <div class="card kpi"><div class="label">Wallets</div><div class="value"><?= number_format((int) $summary['total_wallets']) ?></div></div>
        <div class="card kpi"><div class="label">Holders</div><div class="value"><?= number_format((int) $summary['users_with_wallets']) ?></div></div>
        <div class="card kpi"><div class="label">Total balance</div><div class="value"><?= money($summary['total_balance']) ?></div></div>
        <div class="card kpi"><div class="label">Highest</div><div class="value"><?= money($summary['max_balance']) ?></div></div>
        <div class="card kpi"><div class="label">Average</div><div class="value"><?= money($summary['avg_balance']) ?></div></div>
    </div>

    <div class="card overflow-hidden">
        <table class="data">
            <thead><tr><th>Wallet</th><th>Label</th><th>User</th><th>Status</th><th>Created</th><th class="text-right">Balance</th><th></th></tr></thead>
            <tbody>
                <?php if (!$rows): ?><tr><td colspan="7" class="text-center py-10" style="color: var(--c-text-dim)">No wallets match.</td></tr><?php endif; ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="font-mono text-xs"><?= e(format_wallet_number($r['wallet_number'])) ?></td>
                    <td><?= e($r['label'] ?? '—') ?></td>
                    <td>
                        <a href="<?= url('admin/users/' . $r['user_id']) ?>" style="color: var(--c-text)">
                            <div class="font-medium"><?= e($r['user_name']) ?></div>
                            <div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['user_email']) ?></div>
                        </a>
                    </td>
                    <td><span class="badge badge-<?= $r['status'] === 'active' ? 'active' : 'disabled' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['created_at']) ?></td>
                    <td class="text-right font-semibold"><?= money($r['balance']) ?></td>
                    <td class="text-right"><a href="<?= url('admin/wallets/' . $r['id']) ?>" class="btn btn-secondary">Open</a></td>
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
