<!-- views/appointments/create.php -->
<div class="appt-form-container">
    <div class="page-header">
        <div>
            <h1>New appointment</h1>
            <p class="subtitle">Book a patient appointment</p>
        </div>
        <a href="<?php echo BASE_URL; ?>appointment/list" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <div class="card">
        <div class="card-header"><h3><i class="fas fa-calendar-plus"></i> Appointment details</h3></div>
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>appointment/store">
                <?php echo csrf_field(); ?>

                <div class="form-group">
                    <label><i class="fas fa-user"></i> Patient <span class="req">*</span></label>
                    <select name="patient_id" required>
                        <option value="">Select patient</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?php echo $p->id; ?>" <?php echo (string)$patientId === (string)$p->id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(($p->patient_no ? $p->patient_no . ' - ' : '') . $p->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user-md"></i> Doctor</label>
                        <select name="doctor_id">
                            <option value="">Any doctor</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?php echo $d->id; ?>"><?php echo htmlspecialchars($d->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-hospital"></i> Department</label>
                        <select name="department_id">
                            <option value="">Select department</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d->id; ?>"><?php echo htmlspecialchars($d->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Date &amp; time <span class="req">*</span></label>
                    <input type="datetime-local" name="scheduled_at" required
                           value="<?php echo date('Y-m-d\TH:i', strtotime('+1 hour')); ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-comment-medical"></i> Reason for visit</label>
                    <input type="text" name="reason" maxlength="500" placeholder="e.g. Review, antenatal clinic, dressing change">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-sticky-note"></i> Notes</label>
                    <textarea name="notes" rows="2" placeholder="Internal notes"></textarea>
                </div>

                <div class="form-actions">
                    <a href="<?php echo BASE_URL; ?>appointment/list" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Book appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.appt-form-container { max-width: 700px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; font-size: 14px; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #495057; font-size: 14px; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.req { color: #dc3545; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; }
.btn-cancel { padding: 10px 20px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.btn-submit { padding: 10px 20px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
</style>
