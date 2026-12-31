<!-- views/referrals/create.php -->
<?php
$levelLabels = [
    'community' => 'Community unit', 'dispensary' => 'Dispensary', 'health-centre' => 'Health centre',
    'sub-county' => 'Sub-county hospital', 'county' => 'County hospital', 'national' => 'National hospital', 'private' => 'Private facility'
];
?>
<div class="ref-form-container">
    <div class="page-header">
        <div>
            <h1>New referral</h1>
            <p class="subtitle">Refer a patient to or from another facility</p>
        </div>
        <a href="<?php echo BASE_URL; ?>referral/list" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <div class="card">
        <div class="card-header"><h3><i class="fas fa-exchange-alt"></i> Referral details</h3></div>
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>referral/store">
                <?php echo csrf_field(); ?>
                <?php if ($visitId): ?><input type="hidden" name="visit_id" value="<?php echo (int)$visitId; ?>"><?php endif; ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Direction <span class="req">*</span></label>
                        <select name="direction" id="direction" onchange="flipDefaults()">
                            <option value="out">Outbound: we refer out</option>
                            <option value="in">Inbound: referred to us</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Referral date <span class="req">*</span></label>
                        <input type="date" name="referral_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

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

                <div class="form-row">
                    <div class="form-group">
                        <label>From facility <span class="req">*</span></label>
                        <input type="text" name="from_facility" id="fromFacility" required value="<?php echo APP_NAME; ?>">
                    </div>
                    <div class="form-group">
                        <label>From level</label>
                        <select name="from_level" id="fromLevel">
                            <option value="">Select</option>
                            <?php foreach ($levelLabels as $k => $v): ?>
                                <option value="<?php echo $k; ?>" <?php echo $k === 'county' ? 'selected' : ''; ?>><?php echo $v; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>To facility <span class="req">*</span></label>
                        <input type="text" name="to_facility" id="toFacility" required placeholder="e.g. Kenyatta National Hospital">
                    </div>
                    <div class="form-group">
                        <label>To level</label>
                        <select name="to_level">
                            <option value="">Select</option>
                            <?php foreach ($levelLabels as $k => $v): ?>
                                <option value="<?php echo $k; ?>"><?php echo $v; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Referring officer</label>
                    <input type="text" name="referring_officer" value="<?php echo htmlspecialchars(Auth::name() ?? ''); ?>" maxlength="255">
                </div>

                <div class="form-group">
                    <label>Reason for referral <span class="req">*</span></label>
                    <textarea name="reason" rows="2" required placeholder="e.g. Specialist review, higher level of care"></textarea>
                </div>

                <div class="form-group">
                    <label>Clinical summary</label>
                    <textarea name="clinical_summary" rows="4" placeholder="History, findings, treatment given, current status"></textarea>
                </div>

                <div class="form-actions">
                    <a href="<?php echo BASE_URL; ?>referral/list" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Issue referral</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var facilityName = <?php echo json_encode(APP_NAME); ?>;
function flipDefaults() {
    var dir = document.getElementById('direction').value;
    var from = document.getElementById('fromFacility');
    var to = document.getElementById('toFacility');
    if (dir === 'out') {
        from.value = facilityName;
        to.value = '';
        to.placeholder = 'e.g. Kenyatta National Hospital';
    } else {
        from.value = '';
        from.placeholder = 'e.g. Kilimani Health Centre';
        to.value = facilityName;
    }
}
</script>

<style>
.ref-form-container { max-width: 800px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #495057; font-size: 14px; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.req { color: #dc3545; }
.static-field { padding: 9px 12px; background: #e9ecef; border-radius: 8px; font-weight: 600; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; }
.btn-cancel { padding: 10px 20px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.btn-submit { padding: 10px 20px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
</style>
