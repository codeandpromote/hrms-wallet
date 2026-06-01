<?php
$title = 'Withdrawals';
$active = 'withdrawals';
/** @var array $list */
/** @var string $status */
$content = function () use ($list, $status) { ?>
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-5">
        <div class="flex gap-2 flex-wrap">
            <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'declined' => 'Declined', 'all' => 'All'] as $key => $label): ?>
                <a href="<?= url('admin/withdrawals?status=' . $key) ?>"
                   class="btn <?= $status === $key ? 'btn-primary' : 'btn-secondary' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="text-sm" style="color: var(--c-text-soft)">
            <?= number_format($list['total']) ?> request<?= $list['total'] === 1 ? '' : 's' ?>
        </div>
    </div>

    <div class="card overflow-hidden">
        <table class="data">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>User</th>
                    <th>Wallet</th>
                    <th>Method</th>
                    <th>Payee</th>
                    <th class="text-right">Amount</th>
                    <th>Status</th>
                    <th>Requested</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="9" class="text-center py-10" style="color: var(--c-text-dim)">No withdrawal requests in this view.</td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $r): ?>
                <tr x-data="{ approve: false, decline: false }">
                    <td class="font-mono text-xs"><?= e($r['reference']) ?></td>
                    <td>
                        <div class="font-medium"><?= e($r['user_name']) ?></div>
                        <div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['user_email']) ?></div>
                    </td>
                    <td>
                        <div class="font-mono text-xs"><?= e(format_wallet_number($r['wallet_number'])) ?></div>
                        <div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['wallet_label'] ?: '—') ?></div>
                    </td>
                    <td><span class="badge badge-<?= e($r['method']) ?>"><?= e(strtoupper($r['method'])) ?></span></td>
                    <td>
                        <div><?= e($r['account_holder']) ?></div>
                        <div class="text-xs font-mono" style="color: var(--c-text-dim)"><?= e($r['account_info']) ?></div>
                        <?php if (!empty($r['user_note'])): ?>
                            <div class="text-xs mt-1" style="color: var(--c-text-soft)">Note: <?= e($r['user_note']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-right font-semibold"><?= money($r['amount']) ?></td>
                    <td>
                        <span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
                        <?php if ($r['status'] !== 'pending'): ?>
                            <div class="text-xs mt-1" style="color: var(--c-text-dim)">
                                by <?= e($r['admin_name'] ?: '—') ?>
                            </div>
                            <?php if (!empty($r['admin_note'])): ?>
                                <div class="text-xs mt-0.5" style="color: var(--c-text-soft)"><?= e($r['admin_note']) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['requested_at']) ?></td>
                    <td class="text-right">
                        <?php if ($r['status'] === 'pending'): ?>
                            <div class="flex gap-2 justify-end">
                                <button @click="approve = true" class="btn btn-success">Approve</button>
                                <button @click="decline = true" class="btn btn-danger">Decline</button>
                            </div>

                            <template x-teleport="body">
                                <div x-show="approve" x-cloak class="modal-backdrop" @click.self="approve = false">
                                    <div class="modal p-6">
                                        <h3 class="text-lg font-semibold mb-1">Approve withdrawal</h3>
                                        <p class="text-sm mb-1" style="color: var(--c-text-soft)"><?= e($r['reference']) ?> · <?= money($r['amount']) ?> · <?= e($r['user_name']) ?></p>
                                        <p class="text-xs mb-4" style="color: var(--c-text-dim)">Funds were already deducted when the user submitted. Approval just marks the request as paid out — make sure you've actually sent the money via UPI / bank transfer.</p>
                                        <form method="post" action="<?= url('admin/withdrawals/' . $r['id'] . '/approve') ?>" class="space-y-3">
                                            <?= csrf_field() ?>
                                            <div>
                                                <label class="label">Note (optional)</label>
                                                <input class="input" type="text" name="admin_note" maxlength="500" placeholder="e.g. Paid via UPI ref XYZ123">
                                            </div>
                                            <div class="flex justify-end gap-2 pt-2">
                                                <button type="button" @click="approve = false" class="btn btn-secondary">Cancel</button>
                                                <button class="btn btn-success">Approve withdrawal</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </template>

                            <template x-teleport="body">
                                <div x-show="decline" x-cloak class="modal-backdrop" @click.self="decline = false">
                                    <div class="modal p-6">
                                        <h3 class="text-lg font-semibold mb-1">Decline withdrawal</h3>
                                        <p class="text-sm mb-1" style="color: var(--c-text-soft)"><?= e($r['reference']) ?> · <?= money($r['amount']) ?> · <?= e($r['user_name']) ?></p>
                                        <p class="text-xs mb-4" style="color: var(--c-text-dim)"><?= money($r['amount']) ?> will be returned to the user's wallet as a credit.</p>
                                        <form method="post" action="<?= url('admin/withdrawals/' . $r['id'] . '/decline') ?>" class="space-y-3">
                                            <?= csrf_field() ?>
                                            <div>
                                                <label class="label">Reason (shown to user)</label>
                                                <input class="input" type="text" name="admin_note" maxlength="500" placeholder="e.g. Account details look invalid" required>
                                            </div>
                                            <div class="flex justify-end gap-2 pt-2">
                                                <button type="button" @click="decline = false" class="btn btn-secondary">Cancel</button>
                                                <button class="btn btn-danger">Decline & refund</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </template>
                        <?php else: ?>
                            <span class="text-xs" style="color: var(--c-text-dim)">No actions</span>
                        <?php endif; ?>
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
            <?php $qs = 'status=' . urlencode($status); ?>
            <?php if ($list['page'] > 1): ?>
                <a class="btn btn-secondary" href="?<?= $qs ?>&page=<?= $list['page'] - 1 ?>">← Prev</a>
            <?php endif; ?>
            <?php if ($list['page'] < $list['lastPage']): ?>
                <a class="btn btn-secondary" href="?<?= $qs ?>&page=<?= $list['page'] + 1 ?>">Next →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
