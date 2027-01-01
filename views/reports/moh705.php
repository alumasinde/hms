<!-- views/reports/moh705.php -->
<?php
$grandTotal = $total['new'] + $total['revisit'];
$topCondition = '-';
$topCount = 0;
foreach ($rows as $label => $d) {
    $c = array_sum(array_map('array_sum', $d['new'])) + array_sum(array_map('array_sum', $d['revisit']));
    if ($c > $topCount) { $topCount = $c; $topCondition = $label; }
}
$colspan = count($bands) * 2 + 1;
?>
<div class="fin-container">
    <div class="page-header">
        <div>
            <h1>MOH 705 - Outpatient morbidity</h1>
            <p class="subtitle">
                <?php echo date('d M Y', strtotime($from)); ?> to <?php echo date('d M Y', strtotime($to)); ?>
                · <?php echo number_format($grandTotal); ?> attendances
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
        <div class="report-stat"><div class="v"><?php echo number_format($grandTotal); ?></div><div class="l">Total attendances</div></div>
        <div class="report-stat green"><div class="v"><?php echo number_format($total['new']); ?></div><div class="l">New cases</div></div>
        <div class="report-stat amber"><div class="v"><?php echo number_format($total['revisit']); ?></div><div class="l">Re-attendances</div></div>
        <div class="report-stat"><div class="v" style="font-size:16px;padding-top:4px"><?php echo e($topCondition); ?></div><div class="l">Top condition (<?php echo number_format($topCount); ?>)</div></div>
    </div>

    <?php foreach (['new' => 'New cases', 'revisit' => 'Re-attendances'] as $att => $title): ?>
        <?php $tableTotal = 0; $bandTotals = []; foreach ($bands as $b) { $bandTotals[$b] = 0; } ?>
        <div class="card"><div class="card-body">
            <h3><i class="fas fa-<?php echo $att === 'new' ? 'user-plus' : 'redo'; ?>" style="color:#0066cc"></i> <?php echo $title; ?></h3>
            <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th rowspan="2">Condition</th>
                        <?php foreach ($bands as $b): ?>
                            <th colspan="2" class="num" style="text-align:center"><?php echo $b; ?> yrs</th>
                        <?php endforeach; ?>
                        <th rowspan="2" class="num">Total</th>
                    </tr>
                    <tr>
                        <?php foreach ($bands as $b): ?>
                            <th class="num">M</th><th class="num">F</th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $anyRow = false; ?>
                    <?php foreach ($rows as $label => $d): ?>
                        <?php
                            $rowTotal = array_sum(array_map('array_sum', $d[$att]));
                            if ($rowTotal === 0) continue;
                            $anyRow = true;
                            $tableTotal += $rowTotal;
                            foreach ($bands as $b) { $bandTotals[$b] += $d[$att][$b]['M'] + $d[$att][$b]['F']; }
                        ?>
                        <tr>
                            <td><?php echo e($label); ?></td>
                            <?php foreach ($bands as $b): ?>
                                <td class="num"><?php echo $d[$att][$b]['M'] ?: '<span class="dim">-</span>'; ?></td>
                                <td class="num"><?php echo $d[$att][$b]['F'] ?: '<span class="dim">-</span>'; ?></td>
                            <?php endforeach; ?>
                            <td class="num"><strong><?php echo $rowTotal; ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$anyRow): ?>
                        <tr><td colspan="<?php echo $colspan + 1; ?>" class="empty">
                            <i class="fas fa-inbox"></i> No <?php echo strtolower($title); ?> recorded in this period
                        </td></tr>
                    <?php endif; ?>
                </tbody>
                <?php if ($anyRow): ?>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <?php foreach ($bands as $b): ?>
                                <td class="num" colspan="2"><?php echo $bandTotals[$b]; ?></td>
                            <?php endforeach; ?>
                            <td class="num"><?php echo $tableTotal; ?></td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
            </div>
        </div></div>
    <?php endforeach; ?>
</div>
