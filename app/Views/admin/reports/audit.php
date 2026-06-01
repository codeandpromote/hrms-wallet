<?php
$title = 'Audit log';
$active = 'reports';
/** @var array $range */
/** @var string $action */
/** @var array $summary */
/** @var array $actions */
/** @var array $rows */
/** @var int $page */
/** @var int $lastPage */

$content = function () use ($range, $action, $summary, $actions, $rows, $page, $lastPage) {
    $actionUrl = url('admin/reports/audit');
    $textFilter = ['label' => 'Action prefix', 'name' => 'action', 'value' => $action, 'placeholder' => 'e.g. wallet. or withdrawal.'];
    ?>

    <a href="<?= url('admin/reports') ?>" class="text-sm mb-3 inline-block" style="color: var(--c-text-soft)">← All reports</a>

    <?php $action = $actionUrl; partial('partials.report-filter', compact('action', 'range', 'textFilter')); ?>

    <div class="grid grid-cols-2 gap-4 mb-5">
        <div class="card kpi"><div class="label">Events</div><div class="value"><?= number_format((int) $summary['total_count']) ?></div></div>
        <div class="card kpi"><div class="label">Unique actors</div><div class="value"><?= number_format((int) $summary['unique_actors']) ?></div></div>
    </div>

    <?php if ($actions): ?>
    <div class="card p-5 mb-5">
        <div class="text-sm font-semibold mb-3">Top actions</div>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($actions as $a): ?>
                <span class="badge" style="padding: 0.4rem 0.7rem">
                    <span class="font-mono"><?= e($a['action']) ?></span>
                    <span class="ml-2" style="color: var(--c-text-dim)">· <?= number_format((int) $a['c']) ?></span>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <table class="data">
            <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th><th>IP</th><th>Payload</th></tr></thead>
            <tbody>
                <?php if (!$rows): ?><tr><td colspan="6" class="text-center py-10" style="color: var(--c-text-dim)">No audit events in this range.</td></tr><?php endif; ?>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($r['created_at']) ?></td>
                    <td><div><?= e($r['actor_name'] ?? '—') ?></div><div class="text-xs" style="color: var(--c-text-dim)"><?= e($r['actor_email'] ?? '') ?></div></td>
                    <td class="font-mono text-xs"><?= e($r['action']) ?></td>
                    <td class="text-xs"><?= e(($r['target_type'] ?? '') ?: '—') ?><?= $r['target_id'] ? ' #' . (int) $r['target_id'] : '' ?></td>
                    <td class="text-xs font-mono" style="color: var(--c-text-dim)"><?= e($r['ip'] ?? '') ?></td>
                    <td class="text-xs font-mono" style="color: var(--c-text-soft); max-width: 360px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap"><?= e($r['payload_json'] ?? '') ?></td>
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
