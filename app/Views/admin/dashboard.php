<?php
$title = 'Dashboard';
$active = 'dashboard';
/** @var array $stats */
/** @var array $recent */
/** @var array $chart */

$chartLabels = [];
$chartValues = [];
$index = [];
foreach ($chart as $row) $index[$row['d']] = $row['total'];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = date('M d', strtotime($d));
    $chartValues[] = (float) ($index[$d] ?? 0);
}

$content = function () use ($stats, $recent, $chartLabels, $chartValues) { ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card kpi">
            <div class="label">Total users</div>
            <div class="value"><?= number_format($stats['total_users']) ?></div>
        </div>
        <div class="card kpi">
            <div class="label">Admins</div>
            <div class="value"><?= number_format($stats['total_admins']) ?></div>
        </div>
        <div class="card kpi">
            <div class="label">Total wallets</div>
            <div class="value"><?= number_format($stats['total_wallets']) ?></div>
        </div>
        <div class="card kpi">
            <div class="label">Total in circulation</div>
            <div class="value"><?= money($stats['total_money']) ?></div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <div class="card p-5 lg:col-span-2">
            <div class="flex items-center justify-between mb-2">
                <div>
                    <div class="text-sm font-semibold">Credit volume</div>
                    <div class="text-xs" style="color: var(--c-text-dim)">Last 14 days</div>
                </div>
            </div>
            <div id="chart-credits"></div>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="text-sm font-semibold">Recent activity</div>
                <a href="<?= url('admin/transactions') ?>" class="text-xs" style="color: var(--c-primary)">View all →</a>
            </div>
            <?php if (!$recent): ?>
                <div class="text-sm py-6 text-center" style="color: var(--c-text-dim)">No transactions yet.</div>
            <?php else: ?>
                <ul class="space-y-3">
                    <?php foreach ($recent as $r): ?>
                    <?php $isCredit = $r['type'] === 'credit'; ?>
                    <li class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center"
                             style="background: <?= $isCredit ? 'rgba(25,195,125,0.15)' : 'rgba(242,85,85,0.15)' ?>;
                                    color: <?= $isCredit ? 'var(--c-success)' : 'var(--c-danger)' ?>">
                            <?= $isCredit ? '+' : '−' ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm">
                                <span class="font-medium" style="color: <?= $isCredit ? 'var(--c-success)' : 'var(--c-danger)' ?>">
                                    <?= $isCredit ? '+' : '−' ?><?= money($r['amount']) ?>
                                </span>
                                <?= $isCredit ? 'to' : 'from' ?> <?= e($r['user_name']) ?>
                            </div>
                            <div class="text-xs truncate" style="color: var(--c-text-dim)">
                                <?= e(format_wallet_number($r['wallet_number'])) ?> · <?= e($r['created_at']) ?>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
    new ApexCharts(document.querySelector('#chart-credits'), {
        chart: { type: 'area', height: 280, toolbar: { show: false }, background: 'transparent' },
        theme: { mode: 'dark' },
        series: [{ name: 'Credits', data: <?= json_encode($chartValues) ?> }],
        xaxis: { categories: <?= json_encode($chartLabels) ?>, labels: { style: { colors: '#9AA8BD' } }, axisBorder: { show: false }, axisTicks: { show: false } },
        yaxis: { labels: { style: { colors: '#9AA8BD' }, formatter: (v) => '₹' + Number(v).toLocaleString('en-IN') } },
        stroke: { curve: 'smooth', width: 2 },
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05, stops: [0, 100] } },
        colors: ['#1976FF'],
        grid: { borderColor: 'rgba(255,255,255,0.05)' },
        dataLabels: { enabled: false },
        tooltip: { theme: 'dark', y: { formatter: (v) => '₹' + Number(v).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) } },
    }).render();
    </script>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
