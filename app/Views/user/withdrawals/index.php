<?php
$title = 'Withdrawals';
$active = 'withdrawals';
/** @var array $list */
/** @var array $wallets */
$activeWallets = array_filter($wallets, fn($w) => $w['status'] === 'active');
$content = function () use ($list, $wallets, $activeWallets) {
    $hasFormErrors = !empty($GLOBALS['__form_errors'] ?? []);
    $oldMethodRaw  = $_SESSION['_old']['method'] ?? 'upi';
    $methodSafe    = in_array($oldMethodRaw, ['upi', 'bank'], true) ? $oldMethodRaw : 'upi';
?>
    <div class="flex justify-between items-center mb-5">
        <div>
            <h2 class="text-base font-semibold">Withdrawal requests</h2>
            <p class="text-xs" style="color: var(--c-text-soft)">Funds are held the moment you submit and returned automatically if an admin declines.</p>
        </div>

        <div x-data="{ open: <?= $hasFormErrors ? 'true' : 'false' ?>, method: '<?= e($methodSafe) ?>' }">
            <button @click="open = true" class="btn btn-primary" <?= empty($activeWallets) ? 'disabled' : '' ?>>+ Request withdrawal</button>

            <template x-teleport="body">
                <div x-show="open" x-cloak class="modal-backdrop" @click.self="open = false">
                    <div class="modal p-6">
                        <h3 class="text-lg font-semibold mb-1">New withdrawal request</h3>
                        <p class="text-xs mb-4" style="color: var(--c-text-dim)">An admin will review and approve or decline this request.</p>
                        <form method="post" action="<?= url('app/withdrawals') ?>" class="space-y-3">
                            <?= csrf_field() ?>
                            <div>
                                <label class="label">From wallet</label>
                                <select class="select" name="wallet_id">
                                    <?php foreach ($activeWallets as $w): ?>
                                        <option value="<?= (int) $w['id'] ?>"<?= (string) old('wallet_id') === (string) $w['id'] ? ' selected' : '' ?>>
                                            <?= e(format_wallet_number($w['wallet_number'])) ?>
                                            <?= $w['label'] ? '· ' . e($w['label']) : '' ?>
                                            — <?= money($w['balance']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($e = field_error('wallet_id')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                            </div>
                            <div>
                                <label class="label">Amount (INR)</label>
                                <input class="input" type="text" name="amount" inputmode="decimal" placeholder="0.00" value="<?= old('amount') ?>">
                                <?php if ($e = field_error('amount')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                            </div>
                            <div>
                                <label class="label">Method</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="flex items-center gap-2 p-2 rounded cursor-pointer" style="background: var(--c-bg-soft); border: 1px solid var(--c-border)">
                                        <input type="radio" name="method" value="upi" x-model="method"> <span>UPI</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2 rounded cursor-pointer" style="background: var(--c-bg-soft); border: 1px solid var(--c-border)">
                                        <input type="radio" name="method" value="bank" x-model="method"> <span>Bank transfer</span>
                                    </label>
                                </div>
                                <?php if ($e = field_error('method')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                            </div>
                            <div>
                                <label class="label">Account holder name</label>
                                <input class="input" type="text" name="account_holder" maxlength="120" value="<?= old('account_holder') ?>">
                                <?php if ($e = field_error('account_holder')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                            </div>
                            <div>
                                <label class="label" x-text="method === 'upi' ? 'UPI ID' : 'Bank account details'">UPI ID</label>
                                <input class="input" type="text" name="account_info" maxlength="255" required
                                       value="<?= old('account_info') ?>"
                                       x-bind:placeholder="method === 'upi' ? 'name@bankhandle' : 'A/c: 1234567890 · IFSC: SBIN0001234'">
                                <?php if ($e = field_error('account_info')): ?><div class="error-text"><?= e($e) ?></div><?php endif; ?>
                            </div>
                            <div>
                                <label class="label">Note (optional)</label>
                                <input class="input" type="text" name="user_note" maxlength="500" placeholder="Anything the admin should know" value="<?= old('user_note') ?>">
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="open = false" class="btn btn-secondary">Cancel</button>
                                <button class="btn btn-primary">Submit request</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <?php if (empty($activeWallets)): ?>
        <div class="alert alert-info">You need at least one active wallet with funds before you can request a withdrawal. <a href="<?= url('app/wallets') ?>" style="color: var(--c-primary)">Go to wallets</a>.</div>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <table class="data">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Requested</th>
                    <th>From wallet</th>
                    <th>Method</th>
                    <th>Payee</th>
                    <th class="text-right">Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="7" class="text-center py-10" style="color: var(--c-text-dim)">No withdrawal requests yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $r): ?>
                <tr>
                    <td class="font-mono text-xs"><?= e($r['reference']) ?></td>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['requested_at']) ?></td>
                    <td>
                        <div class="font-mono text-xs"><?= e(format_wallet_number($r['wallet_number'])) ?></div>
                        <div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['wallet_label'] ?: '—') ?></div>
                    </td>
                    <td><span class="badge badge-<?= e($r['method']) ?>"><?= e(strtoupper($r['method'])) ?></span></td>
                    <td>
                        <div><?= e($r['account_holder']) ?></div>
                        <div class="text-xs font-mono" style="color: var(--c-text-dim)"><?= e($r['account_info']) ?></div>
                    </td>
                    <td class="text-right font-semibold"><?= money($r['amount']) ?></td>
                    <td>
                        <span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
                        <?php if ($r['status'] !== 'pending' && $r['admin_note']): ?>
                            <div class="text-xs mt-1" style="color: var(--c-text-dim)">Admin: <?= e($r['admin_note']) ?></div>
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
            <?php if ($list['page'] > 1): ?>
                <a class="btn btn-secondary" href="?page=<?= $list['page'] - 1 ?>">← Prev</a>
            <?php endif; ?>
            <?php if ($list['page'] < $list['lastPage']): ?>
                <a class="btn btn-secondary" href="?page=<?= $list['page'] + 1 ?>">Next →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
