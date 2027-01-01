<!-- views/ward/board.php -->
<?php
$bedBadge = [
    'free' => 'badge-success', 'occupied' => 'badge-primary',
    'cleaning' => 'badge-warning', 'blocked' => 'badge-danger'
];
?>
<div class="ward-container">
    <div class="page-header">
        <div>
            <h1>Wards & beds</h1>
            <p class="subtitle">Inpatient board: admissions, discharges and bed state</p>
        </div>
        <a href="<?php echo BASE_URL; ?>ward/admissions" class="btn-back">Admission history</a>
    </div>

    <?php foreach ($wards as $ward): ?>
        <div class="card" style="margin-bottom:18px;">
            <div class="card-body">
                <h2 class="ward-name"><?php echo htmlspecialchars($ward['name']); ?></h2>
                <div class="bed-grid">
                    <?php foreach ($ward['beds'] as $bed): ?>
                        <div class="bed-card bed-<?php echo $bed->status; ?>">
                            <div class="bed-head">
                                <strong><?php echo htmlspecialchars($bed->label); ?></strong>
                                <span class="badge <?php echo $bedBadge[$bed->status]; ?>"><?php echo ucfirst($bed->status); ?></span>
                            </div>
                            <?php if ($bed->admission_id): ?>
                                <p class="bed-patient"><?php echo htmlspecialchars($bed->patient_name); ?><br>
                                    <small><?php echo htmlspecialchars($bed->patient_no ?? ''); ?> · since
                                        <?php echo date('d M', strtotime($bed->admitted_at)); ?></small></p>
                                <?php if ($bed->reason): ?><small class="muted"><?php echo htmlspecialchars($bed->reason); ?></small><?php endif; ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>ward/discharge/<?php echo $bed->admission_id; ?>">
                                    <?php echo csrf_field(); ?>
                                    <textarea name="discharge_summary" placeholder="Discharge summary (required)" required></textarea>
                                    <button type="submit" class="btn-sm btn-danger">Discharge</button>
                                </form>
                            <?php elseif ($bed->status === 'free'): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>ward/admit">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="bed_id" value="<?php echo $bed->bed_id; ?>">
                                    <select name="patient_id" required>
                                        <option value="">Admit patient...</option>
                                        <?php foreach ($patients as $p): ?>
                                            <option value="<?php echo $p->id; ?>"><?php echo htmlspecialchars($p->name); ?> (<?php echo htmlspecialchars($p->patient_no ?? $p->id); ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="reason" placeholder="Reason (optional)" maxlength="500">
                                    <button type="submit" class="btn-sm btn-primary">Admit</button>
                                </form>
                                <form method="POST" action="<?php echo BASE_URL; ?>ward/setBedStatus/<?php echo $bed->bed_id; ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="status" value="blocked">
                                    <button type="submit" class="btn-sm btn-muted">Block</button>
                                </form>
                            <?php else: ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>ward/setBedStatus/<?php echo $bed->bed_id; ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="status" value="free">
                                    <button type="submit" class="btn-sm btn-success">Mark free</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<style>
.ward-container { max-width: 1150px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.ward-name { font-size: 18px; margin: 0 0 12px; }
.bed-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
.bed-card { border: 1px solid #e3e8ec; border-radius: 10px; padding: 12px; background: #fbfcfd; }
.bed-occupied { background: #eef5ff; border-color: #b7d4f5; }
.bed-cleaning { background: #fff8e6; border-color: #f0d9a8; }
.bed-blocked { background: #fdecee; border-color: #f1b7bd; }
.bed-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.bed-patient { font-size: 13px; margin: 0 0 8px; }
.bed-card select, .bed-card input[type="text"], .bed-card textarea { width: 100%; padding: 7px; margin-bottom: 6px; border: 1px solid #ced4da; border-radius: 6px; box-sizing: border-box; font-size: 13px; }
.bed-card textarea { min-height: 54px; resize: vertical; }
.btn-sm { border: none; cursor: pointer; padding: 6px 12px; border-radius: 6px; font-size: 12px; }
.btn-primary { background: #0066cc; color: #fff; }
.btn-danger { background: #dc3545; color: #fff; }
.btn-success { background: #28a745; color: #fff; }
.btn-muted { background: #adb5bd; color: #fff; }
.badge-success { background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
.badge-primary { background: #0066cc; color: #fff; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
.badge-warning { background: #fff3cd; color: #856404; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
.badge-danger { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 10px; font-size: 11px; }
.muted { color: #6c757d; }
</style>
