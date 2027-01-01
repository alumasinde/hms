<!-- views/reports/moh706.php -->
<?php
$totalCounted = 0;
$mapped = 0;
foreach ($sections as $lines) {
    foreach ($lines as $l) { $totalCounted += $l->count ?? 0; if ($l->count !== null) $mapped++; }
}
?>
<div class="fin-container">
    <div class="page-header">
        <div>
            <h1>MOH 706 - Laboratory services</h1>
            <p class="subtitle">
                <?php echo date('d M Y', strtotime($from)); ?> to <?php echo date('d M Y', strtotime($to)); ?>
                · form version <?php echo e($version); ?> · verified results only
            </p>
        </div>
        <form method="get" class="report-filters no-print">
            <input type="date" name="from" value="<?php echo e($from); ?>" aria-label="From date">
            <input type="date" name="to" value="<?php echo e($to); ?>" aria-label="To date">
            <button type="submit" class="btn-apply">Apply</button>
            <a class="btn-icon" href="?from=<?php echo e($from); ?>&to=<?php echo e($to); ?>&export=csv" title="Download CSV">
                <i class="fas fa-file-csv"></i> CSV
            </a>
            <button type="button" class="btn-icon" onclick="window.print()" title="Print report">
                <i class="fas fa-print"></i> Print
            </button>
        </form>
    </div>

    <div class="report-stats">
        <div class="report-stat"><div class="v"><?php echo number_format($totalCounted); ?></div><div class="l">Counted results</div></div>
        <div class="report-stat green"><div class="v"><?php echo $mapped; ?></div><div class="l">Indicators with data</div></div>
        <div class="report-stat"><div class="v"><?php echo count($sections); ?></div><div class="l">Sections</div></div>
    </div>

    <?php foreach ($sections as $section => $lines): ?>
        <div class="card"><div class="card-body">
            <h3><i class="fas fa-vial" style="color:#0066cc"></i> <?php echo e($section); ?></h3>
            <div style="overflow-x:auto">
            <table class="table">
                <thead><tr><th style="width:110px">Code</th><th>Indicator</th><th class="num" style="width:120px">Count</th></tr></thead>
                <tbody>
                    <?php foreach ($lines as $l): ?>
                        <tr>
                            <td><?php echo e($l->code); ?></td>
                            <td><?php echo e($l->name); ?></td>
                            <td class="num">
                                <?php echo $l->count === null ? '<span class="dim" title="No lab test mapped to this line">-</span>' : number_format($l->count); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div></div>
    <?php endforeach; ?>

    <p class="subtitle" style="margin-top:8px">
        <i class="fas fa-info-circle"></i>
        Counts cover results <strong>verified</strong> within the period. Lines with no mapped
        lab test are blank rather than zero, matching KHIS submission practice.
    </p>
</div>
