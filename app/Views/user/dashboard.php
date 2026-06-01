<?php
$title = 'Dashboard';
$active = 'dashboard';
/** @var array $wallets */
/** @var array $recent */
/** @var string $total */
$content = function () use ($wallets, $recent, $total) { ?>
    <div class="grid lg:grid-cols-3 gap-5 mb-5">
        <div class="card kpi lg:col-span-1">
            <div class="label">Total balance</div>
            <div class="value"><?= money($total) ?></div>
            <div class="text-xs" style="color: var(--c-text-dim)">across <?= count($wallets) ?> wallet<?= count($wallets) === 1 ? '' : 's' ?></div>
        </div>
        <div class="card p-5 lg:col-span-2 flex items-center justify-between">
            <div>
                <div class="text-sm font-semibold">Manage your wallets</div>
                <div class="text-xs mt-1" style="color: var(--c-text-soft)">Create additional wallets to organize your funds.</div>
            </div>
            <a href="<?= url('app/wallets') ?>" class="btn btn-primary">Go to wallets →</a>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-5">
        <div class="card p-5">
            <div class="flex justify-between items-center mb-4">
                <div class="text-sm font-semibold">Your wallets</div>
                <a href="<?= url('app/wallets') ?>" class="text-xs" style="color: var(--c-primary)">Manage →</a>
            </div>
            <?php if (!$wallets): ?>
                <div class="py-10 text-center text-sm" style="color: var(--c-text-dim)">
                    No wallets yet. <a href="<?= url('app/wallets') ?>" style="color: var(--c-primary)">Create your first one</a>.
                </div>
            <?php else: ?>
                <div class="space-y-3">
                <?php foreach (array_slice($wallets, 0, 4) as $w): ?>
                    <a href="<?= url('app/wallets/' . $w['id']) ?>" class="block p-3 rounded-lg" style="background: var(--c-bg-soft); border: 1px solid var(--c-border)">
                        <div class="flex justify-between items-center">
                            <div>
                                <div class="font-mono text-sm"><?= e(format_wallet_number($w['wallet_number'])) ?></div>
                                <div class="text-xs mt-0.5" style="color: var(--c-text-dim)"><?= e($w['label'] ?: 'Unlabeled') ?></div>
                            </div>
                            <div class="text-right">
                                <div class="text-base font-semibold"><?= money($w['balance']) ?></div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card p-5">
            <div class="flex justify-between items-center mb-4">
                <div class="text-sm font-semibold">Recent transactions</div>
            </div>
            <?php if (!$recent): ?>
                <div class="py-10 text-center text-sm" style="color: var(--c-text-dim)">No transactions yet.</div>
            <?php else: ?>
                <ul class="space-y-3">
                <?php foreach ($recent as $r): ?>
                    <?php $isCredit = $r['type'] === 'credit'; ?>
                    <li class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center"
                             style="background: <?= $isCredit ? 'rgba(25,195,125,0.15)' : 'rgba(242,85,85,0.15)' ?>;
                                    color: <?= $isCredit ? 'var(--c-success)' : 'var(--c-danger)' ?>">
                            <?= $isCredit ? '+' : '−' ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold" style="color: <?= $isCredit ? 'var(--c-success)' : 'var(--c-danger)' ?>">
                                <?= $isCredit ? '+' : '−' ?><?= money($r['amount']) ?>
                                <span style="color: var(--c-text)"><?= $isCredit ? 'credited' : 'debited' ?></span>
                            </div>
                            <div class="text-xs truncate" style="color: var(--c-text-dim)">
                                <?= $isCredit ? 'to' : 'from' ?> <?= e(format_wallet_number($r['wallet_number'])) ?>
                                <?= $r['note'] ? ' · ' . e($r['note']) : '' ?>
                            </div>
                        </div>
                        <div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['created_at']) ?></div>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
