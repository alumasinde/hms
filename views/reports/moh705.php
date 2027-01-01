<!-- views/reports/moh705.php -->
<div class="fin-container">
    <div class="page-header">
        <div>
            <h1>MOH 705 - Outpatient morbidity</h1>
            <p class="subtitle"><?php echo e($from); ?> to <?php echo e($to); ?> · <?php echo $total['new']; ?> new, <?php echo $total['revisit']; ?> re-attendances</p>
        </div>
        <form method="get" class="range-tabs">
            <input type="date" name="from" value="<?php echo e($from); ?>">
            <input type="date" name="to" value="<?php echo e($to); ?>">
            <button class="btn primary">Apply</button>
            <a class="btn-alt" href="?from=<?php echo e($from); ?>&to=<?php echo e($to); ?>&export=csv"><i class="fas fa-file-csv"></i> CSV</a>
        </form>
    </div>

    <?php foreach (['new' => 'New cases', 'revisit' => 'Re-attendances'] as $att => $title): ?>
        <div class="card"><div class="card-body">
            <h3><?php echo $title; ?></h3>
            <div style="overflow-x:auto">
            <table class="table">
                <thead><tr>
                    <th>Condition</th>
                    <?php foreach ($bands as $b): ?>
                        <th><?php echo $b; ?> M</th><th><?php echo $b; ?> F</th>
                    <?php endforeach; ?>
                    <th>Total</th>
                </tr></thead>
                <tbody>
                    <?php foreach ($rows as $label => $d): if (array_sum(array_map('array_sum', $d[$att])) === 0) continue; ?>
                        <?php $rowTotal = array_sum(array_map('array_sum', $d[$att])); ?>
                        <tr>
                            <td><?php echo e($label); ?></td>
                            <?php foreach ($bands as $b): ?>
                                <td><?php echo $d[$att][$b]['M'] ?: '-'; ?></td>
                                <td><?php echo $d[$att][$b]['F'] ?: '-'; ?></td>
                            <?php endforeach; ?>
                            <td><strong><?php echo $rowTotal; ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div></div>
    <?php endforeach; ?>
</div>
