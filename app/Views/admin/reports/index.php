<?php
$title  = 'Reports';
$active = 'reports';

$reports = [
    [
        'href'  => 'admin/reports/transactions',
        'title' => 'Transactions report',
        'desc'  => 'All credits and debits with date-range, type filter, daily chart, and CSV export.',
        'icon'  => 'list',
    ],
    [
        'href'  => 'admin/reports/withdrawals',
        'title' => 'Withdrawals report',
        'desc'  => 'Withdrawal request pipeline grouped by status & method. Export for accounting / payouts.',
        'icon'  => 'arrow-down',
    ],
    [
        'href'  => 'admin/reports/wallets',
        'title' => 'Wallet balances',
        'desc'  => 'Current snapshot of every wallet, sorted by balance. Useful for reconciliation.',
        'icon'  => 'wallet',
    ],
    [
        'href'  => 'admin/reports/audit',
        'title' => 'Audit log',
        'desc'  => 'Who did what, when, and from where. Filter by action prefix and date.',
        'icon'  => 'shield',
    ],
];

$content = function () use ($reports) { ?>
    <p class="text-sm mb-6" style="color: var(--c-text-soft)">Filter, drill in, and export everything to CSV. Every report opens with the last 30 days by default.</p>

    <div class="grid md:grid-cols-2 gap-5">
        <?php foreach ($reports as $r): ?>
            <a href="<?= url($r['href']) ?>" class="card p-5 block transition hover:border-blue-500" style="text-decoration: none; color: inherit">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center" style="background: rgba(25,118,255,0.15); color: var(--c-primary)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18"/><path d="M7 16l4-4 3 3 5-5"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-base font-semibold mb-1"><?= e($r['title']) ?></h3>
                        <p class="text-sm" style="color: var(--c-text-soft)"><?= e($r['desc']) ?></p>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
