<?php
$title = 'Transactions';
$active = 'transactions';
/** @var array $list */
/** @var string $search */
$content = function () use ($list, $search) { ?>
    <form method="get" action="<?= url('admin/transactions') ?>" class="flex gap-2 mb-5">
        <input class="input md:w-96" type="text" name="q" value="<?= e($search) ?>" placeholder="Search by wallet number, user name or email">
        <button class="btn btn-secondary">Search</button>
    </form>

    <div class="card overflow-hidden">
        <table class="data">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>User</th>
                    <th>Wallet</th>
                    <th>Type</th>
                    <th>Reference</th>
                    <th>By admin</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="7" class="text-center py-10" style="color: var(--c-text-dim)">No transactions found.</td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $r): ?>
                <tr>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['created_at']) ?></td>
                    <td>
                        <div class="font-medium"><?= e($r['user_name']) ?></div>
                        <div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['user_email']) ?></div>
                    </td>
                    <td>
                        <div class="font-mono text-xs"><?= e(format_wallet_number($r['wallet_number'])) ?></div>
                        <div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['wallet_label'] ?: '—') ?></div>
                    </td>
                    <td><span class="badge badge-<?= e($r['type']) ?>"><?= e(ucfirst($r['type'])) ?></span></td>
                    <td class="font-mono text-xs"><?= e($r['reference'] ?: '—') ?></td>
                    <td><?= e($r['admin_name'] ?: '—') ?></td>
                    <td class="text-right font-semibold" style="color: <?= $r['type'] === 'credit' ? 'var(--c-success)' : 'var(--c-danger)' ?>">
                        <?= ($r['type'] === 'credit' ? '+' : '−') ?><?= money($r['amount']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($list['lastPage'] > 1): ?>
    <div class="flex justify-between items-center mt-4 text-sm" style="color: var(--c-text-soft)">
        <div>Page <?= $list['page'] ?> of <?= $list['lastPage'] ?> · <?= number_format($list['total']) ?> total</div>
        <div class="flex gap-2">
            <?php $qs = http_build_query(array_filter(['q' => $search])); $sep = $qs ? '&' : ''; ?>
            <?php if ($list['page'] > 1): ?>
                <a class="btn btn-secondary" href="?<?= $qs . $sep ?>page=<?= $list['page'] - 1 ?>">← Prev</a>
            <?php endif; ?>
            <?php if ($list['page'] < $list['lastPage']): ?>
                <a class="btn btn-secondary" href="?<?= $qs . $sep ?>page=<?= $list['page'] + 1 ?>">Next →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
