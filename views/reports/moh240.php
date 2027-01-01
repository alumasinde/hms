<!-- views/reports/moh240.php -->
<?php
$flagBadge = [
    'normal' => 'badge-success', 'abnormal' => 'badge-warning', 'critical' => 'badge-danger',
    'positive' => 'badge-danger', 'negative' => 'badge-success', 'indeterminate' => 'badge-info'
];
?>
<div class="fin-container">
    <div class="page-header">
        <div>
            <h1>MOH 240 - Lab daily register</h1>
            <p class="subtitle">
                <?php echo date('d M Y', strtotime($from)); ?> to <?php echo date('d M Y', strtotime($to)); ?>
                · <?php echo count($entries); ?> entries<?php echo $cat ? ' · ' . e(ucfirst(strtolower($cat))) : ''; ?>
            </p>
        </div>
        <form method="get" class="report-filters no-print">
            <input type="date" name="from" value="<?php echo e($from); ?>" aria-label="From date">
            <input type="date" name="to" value="<?php echo e($to); ?>" aria-label="To date">
            <select name="cat" aria-label="Department" style="padding:7px 10px;border:1px solid #d5dde4;border-radius:7px;font-size:13px">
                <option value="">All departments</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?php echo e($c); ?>" <?php echo $cat === $c ? 'selected' : ''; ?>><?php echo e($c); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-apply">Apply</button>
            <a class="btn-icon" href="?from=<?php echo e($from); ?>&to=<?php echo e($to); ?>&cat=<?php echo e($cat); ?>&export=csv" title="Download CSV">
                <i class="fas fa-file-csv"></i> CSV
            </a>
            <button type="button" class="btn-icon" onclick="window.print()" title="Print register">
                <i class="fas fa-print"></i> Print
            </button>
        </form>
    </div>

    <div class="card"><div class="card-body">
        <div style="overflow-x:auto">
        <table class="table">
            <thead><tr>
                <th>Serial</th><th>Collected</th><th>Patient</th><th>Age/Sex</th>
                <th>Test</th><th>Specimen</th><th>Result</th><th>Flag</th><th>Status</th>
            </tr></thead>
            <tbody>
                <?php foreach ($entries as $e): ?>
                    <?php
                        $age = $e->birth_date ? (int)floor((time() - strtotime($e->birth_date)) / 31557600) : '-';
                        $sex = strtoupper(substr((string)$e->gender, 0, 1)) ?: '-';
                    ?>
                    <tr>
                        <td><?php echo e($e->daily_lab_serial ?: '-'); ?>
                            <?php if ($e->is_referred_out): ?>
                                <span class="badge badge-info" title="Referred to <?php echo e($e->referral_lab_name ?: 'external lab'); ?>">REF</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $e->collected_at ? date('d M H:i', strtotime($e->collected_at)) : '-'; ?></td>
                        <td><?php echo e($e->patient_name); ?><br><small class="dim"><?php echo e($e->patient_no); ?> · <?php echo e($e->encounter_type === 'INPATIENT' ? 'IP' : 'OP'); ?></small></td>
                        <td><?php echo $age; ?>/<?php echo $sex; ?></td>
                        <td><?php echo e($e->test_name); ?><br><small class="dim"><?php echo e($e->test_code); ?> · <?php echo e($e->request_no); ?></small></td>
                        <td><?php echo e($e->specimen_type ?: '-'); ?></td>
                        <td><?php echo e($e->result_value ?: '-'); ?></td>
                        <td><?php if ($e->result_flag): ?>
                            <span class="badge <?php echo $flagBadge[$e->result_flag] ?? 'badge-info'; ?>"><?php echo e($e->result_flag); ?></span>
                        <?php else: ?>-<?php endif; ?></td>
                        <td><?php echo e($e->status); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($entries)): ?>
                    <tr><td colspan="9" class="empty"><i class="fas fa-inbox"></i> No register entries in this period</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div></div>
</div>
