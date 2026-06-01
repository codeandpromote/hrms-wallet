<?php
/**
 * Reusable filter strip for reports. Renders the form, plus an "Export CSV" link
 * that preserves the current filters and adds export=csv.
 *
 * Caller may pass:
 *   $action     string  form action URL
 *   $range      array|null  output of parse_date_range()
 *   $showDate   bool   whether to render from/to inputs
 *   $extra      array<int,array{label:string,name:string,value:string,options:array<string,string>}>  select filters
 *   $textFilter array{label:string,name:string,value:string,placeholder:string}|null  optional text filter
 *   $exportable bool   whether to render the Export CSV button
 */
$action     = $action     ?? '';
$range      = $range      ?? null;
$showDate   = $showDate   ?? true;
$extra      = $extra      ?? [];
$textFilter = $textFilter ?? null;
$exportable = $exportable ?? true;

$qsCurrent = $_GET ?? [];
unset($qsCurrent['page']);
$qsExport = array_merge($qsCurrent, ['export' => 'csv']);
?>
<form method="get" action="<?= e($action) ?>" class="card p-4 mb-5">
    <div class="flex flex-wrap items-end gap-3">
        <?php if ($showDate && $range !== null): ?>
            <div>
                <label class="label">From</label>
                <input class="input" type="date" name="from" value="<?= e($range['from']) ?>">
            </div>
            <div>
                <label class="label">To</label>
                <input class="input" type="date" name="to" value="<?= e($range['to']) ?>">
            </div>
        <?php endif; ?>

        <?php foreach ($extra as $f): ?>
            <div>
                <label class="label"><?= e($f['label']) ?></label>
                <select class="select" name="<?= e($f['name']) ?>">
                    <?php foreach ($f['options'] as $val => $label): ?>
                        <option value="<?= e((string) $val) ?>"<?= (string) $f['value'] === (string) $val ? ' selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endforeach; ?>

        <?php if ($textFilter): ?>
            <div class="flex-1 min-w-[200px]">
                <label class="label"><?= e($textFilter['label']) ?></label>
                <input class="input" type="text" name="<?= e($textFilter['name']) ?>" value="<?= e($textFilter['value']) ?>" placeholder="<?= e($textFilter['placeholder']) ?>">
            </div>
        <?php endif; ?>

        <div class="flex gap-2 ml-auto">
            <button class="btn btn-primary">Apply</button>
            <?php if ($exportable): ?>
                <a class="btn btn-secondary" href="?<?= http_build_query($qsExport) ?>">Export CSV</a>
            <?php endif; ?>
        </div>
    </div>
</form>
