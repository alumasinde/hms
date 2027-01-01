<!-- views/reports/moh718.php -->
<div class="fin-container">
    <div class="page-header">
        <div>
            <h1>MOH 718 - Lab workload</h1>
            <p class="subtitle"><?php echo e($from); ?> to <?php echo e($to); ?> · <?php echo array_sum(array_column($byTest, 'done')); ?> tests ordered</p>
        </div>
        <form method="get" class="range-tabs">
            <input type="date" name="from" value="<?php echo e($from); ?>">
            <input type="date" name="to" value="<?php echo e($to); ?>">
            <button class="btn primary">Apply</button>
            <a class="btn-alt" href="?from=<?php echo e($from); ?>&to=<?php echo e($to); ?>&export=csv"><i class="fas fa-file-csv"></i> CSV</a>
        </form>
    </div>

    <div class="fin-grid">
        <div class="card" style="grid-column:1/-1"><div class="card-body">
            <h3>Tests performed</h3>
            <table class="table">
                <thead><tr><th>Code</th><th>Test</th><th>Ordered</th><th>Resulted</th><th>Normal</th><th>Abnormal</th><th>Critical</th></tr></thead>
                <tbody>
                    <?php foreach ($byTest as $t): ?>
                        <tr><td><?php echo e($t->code); ?></td><td><?php echo e($t->name); ?></td>
                            <td><?php echo $t->done; ?></td><td><?php echo $t->resulted; ?></td>
                            <td><?php echo $t->normal; ?></td><td><?php echo $t->abnormal; ?></td>
                            <td><?php echo $t->critical; ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($byTest)): ?><tr><td colspan="7" class="empty">No lab tests in range</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>

        <div class="card"><div class="card-body">
            <h3>Daily volume</h3>
            <table class="table">
                <thead><tr><th>Date</th><th>Tests</th></tr></thead>
                <tbody>
                    <?php foreach ($byDay as $d): ?>
                        <tr><td><?php echo e($d->day); ?></td><td><?php echo $d->tests; ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($byDay)): ?><tr><td colspan="2" class="empty">None</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>
</div>
