<!-- views/lab/view.php -->
<?php
$statusBadge = [
    'pending' => 'badge-warning', 'collected' => 'badge-info', 'resulted' => 'badge-primary',
    'verified' => 'badge-success', 'rejected' => 'badge-danger'
];
$flagBadge = [
    'normal' => 'badge-success', 'abnormal' => 'badge-warning', 'critical' => 'badge-danger',
    'positive' => 'badge-danger', 'negative' => 'badge-success', 'indeterminate' => 'badge-info'
];
$isLabStaff = Auth::can('manage_lab');
?>
<div class="lab-view-container">
    <div class="page-header">
        <div>
            <h1><?php echo htmlspecialchars($request->request_no); ?></h1>
            <p class="subtitle">
                <?php echo htmlspecialchars($request->patient_name); ?> ·
                ordered by <?php echo htmlspecialchars($request->doctor_name); ?> ·
                <?php echo strtoupper($request->priority); ?> ·
                <?php echo date('d M Y H:i', strtotime($request->created_at)); ?>
            </p>
        </div>
        <a href="<?php echo BASE_URL; ?>lab/list" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <?php if ($request->clinical_notes): ?>
        <div class="notes-card">
            <strong><i class="fas fa-notes-medical"></i> Clinical notes:</strong>
            <?php echo nl2br(htmlspecialchars($request->clinical_notes)); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><h3><i class="fas fa-vials"></i> Tests</h3></div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Test</th>
                        <th>Specimen</th>
                        <th>Ref. range</th>
                        <th>Result</th>
                        <th>Flag</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item->test_name); ?></strong><br>
                                <small class="muted"><?php echo htmlspecialchars($item->code); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($item->specimen_type ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars(($item->reference_range ?? '-') . ($item->unit ? ' ' . $item->unit : '')); ?></td>
                            <td>
                                <?php if ($item->result_value !== null): ?>
                                    <strong><?php echo htmlspecialchars($item->result_value); ?></strong>
                                    <?php echo $item->unit ? ' ' . htmlspecialchars($item->unit) : ''; ?>
                                    <?php if ($item->remarks): ?><br><small class="muted"><?php echo htmlspecialchars($item->remarks); ?></small><?php endif; ?>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td>
                                <?php if ($item->result_flag): ?>
                                    <span class="badge <?php echo $flagBadge[$item->result_flag]; ?>"><?php echo ucfirst($item->result_flag); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?php echo $statusBadge[$item->status]; ?>"><?php echo ucfirst($item->status); ?></span></td>
                            <td class="actions-cell">
                                <?php if ($isLabStaff && $item->status === 'pending'): ?>
                                    <a href="<?php echo BASE_URL; ?>lab/collect/<?php echo $item->id; ?>" class="btn-sm btn-primary">
                                        <i class="fas fa-vial"></i> Collect
                                    </a>
                                <?php endif; ?>

                                <?php if ($isLabStaff && in_array($item->status, ['collected', 'resulted'])): ?>
                                    <button type="button" class="btn-sm btn-success" onclick="toggleResult(<?php echo $item->id; ?>)">
                                        <i class="fas fa-edit"></i> Result
                                    </button>
                                <?php endif; ?>

                                <?php if ($isLabStaff && $item->status === 'resulted' && Auth::can('verify_lab_results')): ?>
                                    <a href="<?php echo BASE_URL; ?>lab/verify/<?php echo $item->id; ?>" class="btn-sm btn-verify"
                                       onclick="return confirm('Verify this result?')">
                                        <i class="fas fa-check-double"></i> Verify
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ($isLabStaff && in_array($item->status, ['collected', 'resulted'])): ?>
                            <tr class="result-row" id="result-row-<?php echo $item->id; ?>" style="display:none;">
                                <td colspan="7">
                                    <form method="POST" action="<?php echo BASE_URL; ?>lab/saveResult/<?php echo $item->id; ?>" class="result-form">
                                        <?php echo csrf_field(); ?>
                                        <input type="text" name="result_value" required placeholder="Result value <?php echo $item->unit ? '(' . htmlspecialchars($item->unit) . ')' : ''; ?>"
                                               value="<?php echo htmlspecialchars($item->result_value ?? ''); ?>">
                                        <select name="result_flag">
                                            <option value="">Flag</option>
                                            <option value="normal" <?php echo $item->result_flag === 'normal' ? 'selected' : ''; ?>>Normal</option>
                                            <option value="abnormal" <?php echo $item->result_flag === 'abnormal' ? 'selected' : ''; ?>>Abnormal</option>
                                            <option value="critical" <?php echo $item->result_flag === 'critical' ? 'selected' : ''; ?>>Critical</option>
                                            <option value="positive" <?php echo $item->result_flag === 'positive' ? 'selected' : ''; ?>>Positive</option>
                                            <option value="negative" <?php echo $item->result_flag === 'negative' ? 'selected' : ''; ?>>Negative</option>
                                            <option value="indeterminate" <?php echo $item->result_flag === 'indeterminate' ? 'selected' : ''; ?>>Indeterminate</option>
                                        </select>
                                        <input type="text" name="remarks" placeholder="Remarks" value="<?php echo htmlspecialchars($item->remarks ?? ''); ?>">
                                        <button type="submit" class="btn-sm btn-success"><i class="fas fa-save"></i> Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="meta-card">
        <small class="muted">
            Request status: <strong><?php echo ucfirst($request->status); ?></strong>
            <?php if ($request->visit_id): ?> · <a href="<?php echo BASE_URL; ?>visit/views/<?php echo $request->visit_id; ?>">View visit</a><?php endif; ?>
        </small>
    </div>
</div>

<script>
function toggleResult(id) {
    var row = document.getElementById('result-row-' + id);
    row.style.display = row.style.display === 'none' ? '' : 'none';
}
</script>

<style>
.lab-view-container { max-width: 1150px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 24px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.notes-card { background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; padding: 12px 16px; margin-bottom: 18px; font-size: 14px; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.actions-cell { white-space: nowrap; }
.btn-sm { text-decoration: none; border: none; cursor: pointer; margin-right: 3px; }
.btn-verify { background: #6f42c1; color: #fff; }
.result-form { display: flex; gap: 8px; align-items: center; padding: 8px; }
.result-form input[type=text] { padding: 7px 10px; border: 1px solid #ced4da; border-radius: 6px; }
.result-form input[name=result_value] { width: 160px; }
.result-form input[name=remarks] { flex: 1; }
.result-form select { padding: 7px 10px; border: 1px solid #ced4da; border-radius: 6px; }
.meta-card { margin-top: 15px; }
.muted { color: #6c757d; }
</style>
