<!-- views/reports/moh718.php -->
<?php
$ordered = array_sum(array_column($byTest, 'done'));
$resulted = array_sum(array_column($byTest, 'resulted'));
$abnormal = array_sum(array_column($byTest, 'abnormal'));
$critical = array_sum(array_column($byTest, 'critical'));
$resultRate = $ordered > 0 ? round($resulted / $ordered * 100) : 0;
?>
<div class="fin-container">
    <div class="page-header">
        <div>
            <h1>MOH 718 - Lab workload</h1>
            <p class="subtitle">
                <?php echo date('d M Y', strtotime($from)); ?> to <?php echo date('d M Y', strtotime($to)); ?>
                · <?php echo number_format($ordered); ?> tests ordered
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
        <div class="report-stat"><div class="v"><?php echo number_format($ordered); ?></div><div class="l">Tests ordered</div></div>
        <div class="report-stat green"><div class="v"><?php echo number_format($resulted); ?></div><div class="l">Resulted (<?php echo $resultRate; ?>%)</div></div>
        <div class="report-stat amber"><div class="v"><?php echo number_format($abnormal); ?></div><div class="l">Abnormal</div></div>
        <div class="report-stat red"><div class="v"><?php echo number_format($critical); ?></div><div class="l">Critical</div></div>
    </div>

    <div class="card"><div class="card-body">
        <h3><i class="fas fa-flask" style="color:#0066cc"></i> Tests performed</h3>
        <div style="overflow-x:auto">
        <table class="table">
            <thead><tr>
                <th>Code</th><th>Test</th>
                <th class="num">Ordered</th><th class="num">Resulted</th><th class="num">Rate</th>
                <th class="num">Normal</th><th class="num">Abnormal</th><th class="num">Critical</th>
            </tr></thead>
            <tbody>
                <?php foreach ($byTest as $t): ?>
                    <?php $rate = $t->done > 0 ? round($t->resulted / $t->done * 100) : 0; ?>
                    <tr>
                        <td><?php echo e($t->code); ?></td>
                        <td><?php echo e($t->name); ?></td>
                        <td class="num"><?php echo $t->done; ?></td>
                        <td class="num"><?php echo $t->resulted; ?></td>
                        <td class="num"><?php echo $rate; ?>%</td>
                        <td class="num"><?php echo $t->normal ?: '<span class="dim">-</span>'; ?></td>
                        <td class="num"><?php echo $t->abnormal ? "<span class=\"flag-abn\">{$t->abnormal}</span>" : '<span class="dim">-</span>'; ?></td>
                        <td class="num"><?php echo $t->critical ? "<span class=\"flag-crit\">{$t->critical}</span>" : '<span class="dim">-</span>'; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($byTest)): ?>
                    <tr><td colspan="8" class="empty"><i class="fas fa-inbox"></i> No lab tests in this period</td></tr>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($byTest)): ?>
                <tfoot><tr>
                    <td colspan="2">Total</td>
                    <td class="num"><?php echo $ordered; ?></td>
                    <td class="num"><?php echo $resulted; ?></td>
                    <td class="num"><?php echo $resultRate; ?>%</td>
                    <td class="num"><?php echo $ordered - $abnormal - $critical > 0 ? array_sum(array_column($byTest, 'normal')) : 0; ?></td>
                    <td class="num"><?php echo $abnormal; ?></td>
                    <td class="num"><?php echo $critical; ?></td>
                </tr></tfoot>
            <?php endif; ?>
        </table>
        </div>
    </div></div>

    <div class="card"><div class="card-body">
        <h3><i class="fas fa-chart-bar" style="color:#0066cc"></i> Daily volume</h3>
        <div style="overflow-x:auto">
        <table class="table">
            <thead><tr><th>Date</th><th class="num">Tests</th></tr></thead>
            <tbody>
                <?php foreach ($byDay as $d): ?>
                    <tr><td><?php echo date('D d M Y', strtotime($d->day)); ?></td><td class="num"><?php echo $d->tests; ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($byDay)): ?>
                    <tr><td colspan="2" class="empty"><i class="fas fa-inbox"></i> No activity in this period</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div></div>
</div>
