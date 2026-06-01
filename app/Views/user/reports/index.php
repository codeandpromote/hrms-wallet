<?php
$title  = 'Reports';
$active = 'reports';

$reports = [
    [
        'href'  => 'app/reports/transactions',
        'title' => 'My transactions',
        'desc'  => 'Credits and debits across all your wallets, filterable by date / type / wallet. Export to CSV.',
    ],
    [
        'href'  => 'app/reports/withdrawals',
        'title' => 'My withdrawals',
        'desc'  => 'Withdrawal request history, by date and status. Export to CSV.',
    ],
];

$content = function () use ($reports) { ?>
    <p class="text-sm mb-6" style="color: var(--c-text-soft)">Look up your history, filter by date, and download CSV for your records.</p>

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
