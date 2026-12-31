<!-- views/lab/create.php -->
<div class="lab-form-container">
    <div class="page-header">
        <div>
            <h1>New lab request</h1>
            <p class="subtitle">Order laboratory tests for a patient</p>
        </div>
        <a href="<?php echo BASE_URL; ?>lab/list" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <div class="card">
        <div class="card-header"><h3><i class="fas fa-flask"></i> Request details</h3></div>
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>lab/store">
                <?php echo csrf_field(); ?>
                <?php if ($visitId): ?><input type="hidden" name="visit_id" value="<?php echo (int)$visitId; ?>"><?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Patient <span class="req">*</span></label>
                        <?php if ($patient): ?>
                            <input type="hidden" name="patient_id" value="<?php echo $patient->id; ?>">
                            <div class="static-field">
                                <?php echo htmlspecialchars(($patient->patient_no ? $patient->patient_no . ' - ' : '') . $patient->name); ?>
                            </div>
                        <?php else: ?>
                            <select name="patient_id" required>
                                <option value="">Select patient</option>
                                <?php foreach ($patients as $p): ?>
                                    <option value="<?php echo $p->id; ?>">
                                        <?php echo htmlspecialchars(($p->patient_no ? $p->patient_no . ' - ' : '') . $p->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-bolt"></i> Priority</label>
                        <select name="priority">
                            <option value="routine">Routine</option>
                            <option value="urgent">Urgent</option>
                            <option value="stat">STAT</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-vials"></i> Tests <span class="req">*</span></label>
                    <div class="tests-grid">
                        <?php foreach ($tests as $t): ?>
                            <label class="test-item">
                                <input type="checkbox" name="test_ids[]" value="<?php echo $t->id; ?>">
                                <span class="test-name"><?php echo htmlspecialchars($t->name); ?></span>
                                <span class="test-meta">
                                    <?php echo htmlspecialchars($t->code); ?>
                                    <?php if ($t->specimen_type): ?> · <?php echo htmlspecialchars($t->specimen_type); ?><?php endif; ?>
                                    · KES <?php echo number_format($t->price, 0); ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-notes-medical"></i> Clinical notes for the lab</label>
                    <textarea name="clinical_notes" rows="2" placeholder="Relevant history, suspected diagnosis"></textarea>
                </div>

                <div class="form-actions">
                    <a href="<?php echo BASE_URL; ?>lab/list" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Send request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.lab-form-container { max-width: 800px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #495057; font-size: 14px; }
.form-group select, .form-group textarea { width: 100%; padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
.form-row { display: grid; grid-template-columns: 2fr 1fr; gap: 14px; }
.req { color: #dc3545; }
.static-field { padding: 9px 12px; background: #e9ecef; border-radius: 8px; font-weight: 600; }
.tests-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 8px; max-height: 320px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 8px; padding: 10px; }
.test-item { display: flex; flex-direction: column; padding: 8px 10px; border: 1px solid #e9ecef; border-radius: 8px; cursor: pointer; }
.test-item:hover { background: #f1f7fd; }
.test-item input { margin-bottom: 4px; }
.test-name { font-weight: 600; font-size: 13px; }
.test-meta { font-size: 12px; color: #6c757d; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; }
.btn-cancel { padding: 10px 20px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.btn-submit { padding: 10px 20px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
</style>
