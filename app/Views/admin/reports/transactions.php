<?php
$title = 'Transactions report';
$active = 'reports';
/** @var array $range */
/** @var string $type */
/** @var array $summary */
/** @var array $series */
/** @var array $rows */
/** @var int $page */
/** @var int $lastPage */

$chartLabels = array_map(fn($r) => date('M d', strtotime($r['d'])), $series);
$chartCredits = array_map(fn($r) => (float) $r['credits'], $series);
$chartDebits  = array_map(fn($r) => (float) $r['debits'],  $series);

$content = function () use ($range, $type, $summary, $chartLabels, $chartCredits, $chartDebits, $rows, $page, $lastPage) {
    $action = url('admin/reports/transactions');
    $extra = [[
        'label' => 'Type',
        'name'  => 'type',
        'value' => $type,
        'options' => ['' => 'All types', 'credit' => 'Credits only', 'debit' => 'Debits only'],
    ]];
    ?>

    <a href="<?= url('admin/reports') ?>" class="text-sm mb-3 inline-block" style="color: var(--c-text-soft)">← All reports</a>

    <?php partial('partials.report-filter', compact('action', 'range', 'extra')); ?>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <div class="card kpi"><div class="label">Transactions</div><div class="value"><?= number_format((int) $summary['total_count']) ?></div></div>
        <div class="card kpi"><div class="label">Credits in</div><div class="value" style="color: var(--c-success)"><?= money($summary['total_credits']) ?></div><div class="text-xs" style="color: var(--c-text-dim)"><?= number_format((int) $summary['credit_count']) ?> tx</div></div>
        <div class="card kpi"><div class="label">Debits out</div><div class="value" style="color: var(--c-danger)"><?= money($summary['total_debits']) ?></div><div class="text-xs" style="color: var(--c-text-dim)"><?= number_format((int) $summary['debit_count']) ?> tx</div></div>
        <div class="card kpi"><div class="label">Net</div><div class="value"><?= money(bcsub((string) $summary['total_credits'], (string) $summary['total_debits'], 4)) ?></div></div>
    </div>

    <div class="card p-5 mb-5">
        <div class="text-sm font-semibold mb-3">Daily movement</div>
        <div id="chart-tx"></div>
    </div>

    <div class="card overflow-hidden">
        <table class="data">
            <thead>
                <tr>
                    <th>Date</th><th>User</th><th>Wallet</th><th>Type</th><th>Reference</th><th>Note</th><th>By admin</th><th class="text-right">Amount</th><th class="text-right">Balance after</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="9" class="text-center py-10" style="color: var(--c-text-dim)">No transactions in this range.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['created_at']) ?></td>
                    <td><div><?= e($r['user_name']) ?></div><div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['user_email']) ?></div></td>
                    <td><div class="font-mono text-xs"><?= e(format_wallet_number($r['wallet_number'])) ?></div><div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['wallet_label'] ?? '—') ?></div></td>
                    <td><span class="badge badge-<?= e($r['type']) ?>"><?= e(ucfirst($r['type'])) ?></span></td>
                    <td class="font-mono text-xs"><?= e($r['reference'] ?? '—') ?></td>
                    <td class="text-xs"><?= e($r['note'] ?? '—') ?></td>
                    <td class="text-xs"><?= e($r['admin_name'] ?? '—') ?></td>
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

    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
    new ApexCharts(document.querySelector('#chart-tx'), {
        chart: { type: 'bar', height: 280, toolbar: { show: false }, background: 'transparent', stacked: false },
        theme: { mode: 'dark' },
        series: [
            { name: 'Credits', data: <?= json_encode($chartCredits) ?> },
            { name: 'Debits',  data: <?= json_encode($chartDebits) ?> },
        ],
        xaxis: { categories: <?= json_encode($chartLabels) ?>, labels: { style: { colors: '#9AA8BD' } }, axisBorder: { show: false }, axisTicks: { show: false } },
        yaxis: { labels: { style: { colors: '#9AA8BD' }, formatter: (v) => '₹' + Number(v).toLocaleString('en-IN') } },
        plotOptions: { bar: { columnWidth: '55%', borderRadius: 3 } },
        colors: ['#19C37D', '#F25555'],
        dataLabels: { enabled: false },
        grid: { borderColor: 'rgba(255,255,255,0.05)' },
        legend: { labels: { colors: '#9AA8BD' } },
        tooltip: { theme: 'dark', y: { formatter: (v) => '₹' + Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) } },
    }).render();
    </script>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
