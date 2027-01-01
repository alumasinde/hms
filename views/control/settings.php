<!-- views/control/settings.php -->
<div class="staff-container">
    <div class="page-header">
        <div>
            <h1>Facility settings</h1>
            <p class="subtitle">Per-installation configuration for this hospital</p>
        </div>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/storeSetting">
                <?php echo csrf_field(); ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Facility name</label>
                        <input type="text" name="facility_name" value="<?php echo htmlspecialchars($settings['facility_name'] ?? ''); ?>" maxlength="255">
                    </div>
                    <div class="form-group">
                        <label>Facility phone</label>
                        <input type="text" name="facility_phone" value="<?php echo htmlspecialchars($settings['facility_phone'] ?? ''); ?>" maxlength="30">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Facility email</label>
                        <input type="email" name="facility_email" value="<?php echo htmlspecialchars($settings['facility_email'] ?? ''); ?>" maxlength="150">
                    </div>
                    <div class="form-group">
                        <label>Facility address</label>
                        <input type="text" name="facility_address" value="<?php echo htmlspecialchars($settings['facility_address'] ?? ''); ?>" maxlength="255">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Default consultation fee (KES)</label>
                        <input type="number" step="0.01" min="0" name="default_consultation_fee" value="<?php echo htmlspecialchars($settings['default_consultation_fee'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Appointment reminder lead time (hours)</label>
                        <input type="number" min="1" max="72" name="appointment_reminder_hours" value="<?php echo htmlspecialchars($settings['appointment_reminder_hours'] ?? '24'); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="role-check">
                        <input type="checkbox" name="low_stock_digest" value="1" <?php echo !empty($settings['low_stock_digest']) ? 'checked' : ''; ?>>
                        Send a daily low-stock digest notification to inventory managers
                    </label>
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save settings</button>
            </form>
        </div>
    </div>
</div>

<style>
.staff-container { max-width: 760px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; }
.form-group input[type=text], .form-group input[type=email], .form-group input[type=number] {
    width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 8px; box-sizing: border-box;
}
.role-check { font-weight: 500; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; }
</style>
