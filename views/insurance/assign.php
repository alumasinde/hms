<!-- views/insurance/assign.php -->
<div class="assign-container">
    <div class="page-header">
        <div>
            <h1>Assign insurance</h1>
            <p class="subtitle">Link a patient to an insurance scheme</p>
        </div>
        <a href="<?php echo BASE_URL; ?>insurance/insurers" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <div class="card">
        <div class="card-header"><h3><i class="fas fa-id-card"></i> Coverage details</h3></div>
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>insurance/storeAssignment">
                <?php echo csrf_field(); ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Patient <span class="req">*</span></label>
                        <?php if ($patient): ?>
                            <input type="hidden" name="patient_id" value="<?php echo $patient->id; ?>">
                            <div class="static-field"><?php echo htmlspecialchars(($patient->patient_no ? $patient->patient_no . ' - ' : '') . $patient->name); ?></div>
                        <?php else: ?>
                            <select name="patient_id" required>
                                <option value="">Select patient</option>
                                <?php foreach ($patients as $p): ?>
                                    <option value="<?php echo $p->id; ?>"><?php echo htmlspecialchars(($p->patient_no ? $p->patient_no . ' - ' : '') . $p->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Insurer <span class="req">*</span></label>
                        <select name="insurer_id" required>
                            <option value="">Select insurer</option>
                            <?php foreach ($insurers as $ins): ?>
                                <option value="<?php echo $ins->id; ?>">
                                    <?php echo htmlspecialchars($ins->name); ?> (<?php echo strtoupper($ins->payer_type); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Member number <span class="req">*</span></label>
                        <input type="text" name="member_no" required maxlength="60" placeholder="e.g. SHA member no.">
                    </div>
                    <div class="form-group">
                        <label>Policy / scheme name</label>
                        <input type="text" name="policy_name" maxlength="150" placeholder="e.g. SHIF, Jubilee J-Care">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Relationship to principal</label>
                        <select name="relationship">
                            <option value="self">Self</option>
                            <option value="spouse">Spouse</option>
                            <option value="child">Child</option>
                            <option value="parent">Parent</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Principal member</label>
                        <input type="text" name="principal_member" maxlength="255" placeholder="If dependant">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Benefit limit (KES)</label>
                        <input type="number" step="0.01" min="0" name="benefit_limit" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label>Valid from</label>
                        <input type="date" name="valid_from">
                    </div>
                    <div class="form-group">
                        <label>Valid to</label>
                        <input type="date" name="valid_to">
                    </div>
                </div>

                <div class="form-actions">
                    <a href="<?php echo BASE_URL; ?>insurance/insurers" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.assign-container { max-width: 750px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #495057; font-size: 14px; }
.form-group input, .form-group select { width: 100%; padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-row:has(.form-group:nth-child(3)) { grid-template-columns: 1fr 1fr 1fr; }
.req { color: #dc3545; }
.static-field { padding: 9px 12px; background: #e9ecef; border-radius: 8px; font-weight: 600; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; }
.btn-cancel { padding: 10px 20px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.btn-submit { padding: 10px 20px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
</style>
