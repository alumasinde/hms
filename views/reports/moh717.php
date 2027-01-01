<!-- views/reports/moh717.php -->
<?php
$routine = $grid['ROUTINE']['OUTPATIENT'] + $grid['ROUTINE']['INPATIENT'];
$special = $grid['SPECIAL']['OUTPATIENT'] + $grid['SPECIAL']['INPATIENT'];
?>
<div class="fin-container">
    <div class="page-header">
        <div>
            <h1>MOH 717 - Service workload</h1>
            <p class="subtitle">
                <?php echo date('d M Y', strtotime($from)); ?> to <?php echo date('d M Y', strtotime($to)); ?>
                · laboratory section plus headline counts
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

    <div class="card"><div class="card-body">
        <h3><i class="fas fa-flask" style="color:#0066cc"></i> C.1 Laboratory workload</h3>
        <div style="overflow-x:auto">
        <table class="table">
            <thead><tr>
                <th>Service</th><th class="num">Outpatient</th><th class="num">Inpatient</th><th class="num">Total</th>
            </tr></thead>
            <tbody>
                <tr>
                    <td>Routine tests</td>
                    <td class="num"><?php echo number_format($grid['ROUTINE']['OUTPATIENT']); ?></td>
                    <td class="num"><?php echo number_format($grid['ROUTINE']['INPATIENT']); ?></td>
                    <td class="num"><strong><?php echo number_format($routine); ?></strong></td>
                </tr>
                <tr>
                    <td>Special tests</td>
                    <td class="num"><?php echo number_format($grid['SPECIAL']['OUTPATIENT']); ?></td>
                    <td class="num"><?php echo number_format($grid['SPECIAL']['INPATIENT']); ?></td>
                    <td class="num"><strong><?php echo number_format($special); ?></strong></td>
                </tr>
            </tbody>
            <tfoot><tr>
                <td>Total lab tests</td>
                <td class="num"><?php echo number_format($grid['ROUTINE']['OUTPATIENT'] + $grid['SPECIAL']['OUTPATIENT']); ?></td>
                <td class="num"><?php echo number_format($grid['ROUTINE']['INPATIENT'] + $grid['SPECIAL']['INPATIENT']); ?></td>
                <td class="num"><?php echo number_format($routine + $special); ?></td>
            </tr></tfoot>
        </table>
        </div>
        <p class="subtitle" style="margin-top:10px">
            Verified results only; referred-out tests excluded. A test is "special" when its
            catalogue service tier is marked SPECIAL.
        </p>
    </div></div>

    <div class="card"><div class="card-body">
        <h3><i class="fas fa-chart-bar" style="color:#0066cc"></i> Other workload (for the full form)</h3>
        <div style="overflow-x:auto">
        <table class="table">
            <thead><tr><th>Service</th><th class="num" style="width:140px">Count</th></tr></thead>
            <tbody>
                <?php foreach ($workload as $label => $n): ?>
                    <tr><td><?php echo e($label); ?></td><td class="num"><?php echo number_format($n); ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div></div>
</div>
