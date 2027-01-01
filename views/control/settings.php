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

                <h3 class="section-title">SMS gateway</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Gateway</label>
                        <input type="text" name="sms_gateway" placeholder="africastalking or twilio"
                               value="<?php echo htmlspecialchars($settings['sms_gateway'] ?? ''); ?>" maxlength="40">
                    </div>
                    <div class="form-group">
                        <label>Sender ID / From number</label>
                        <input type="text" name="sms_sender_id" placeholder="e.g. HOSPITAL"
                               value="<?php echo htmlspecialchars($settings['sms_sender_id'] ?? ''); ?>" maxlength="30">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>API key</label>
                        <input type="password" name="sms_api_key" placeholder="<?php echo !empty($settings['sms_api_key']) ? 'Saved (enter to replace)' : 'AT api key or Twilio SID:token'; ?>"
                               value="" maxlength="120" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>Username (Africa's Talking)</label>
                        <input type="text" name="sms_username" value="<?php echo htmlspecialchars($settings['sms_username'] ?? ''); ?>" maxlength="80">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="role-check"><input type="checkbox" name="sms_receipts" value="1" <?php echo !empty($settings['sms_receipts']) ? 'checked' : ''; ?>> SMS on payment receipt</label></div>
                    <div class="form-group"><label class="role-check"><input type="checkbox" name="sms_lab_results" value="1" <?php echo !empty($settings['sms_lab_results']) ? 'checked' : ''; ?>> SMS when lab results are verified</label></div>
                    <div class="form-group"><label class="role-check"><input type="checkbox" name="sms_reminders" value="1" <?php echo !empty($settings['sms_reminders']) ? 'checked' : ''; ?>> SMS appointment reminders (cron)</label></div>
                </div>

                <h3 class="section-title">M-Pesa Daraja (Safaricom)</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Environment</label>
                        <input type="text" name="mpesa_env" placeholder="sandbox or live"
                               value="<?php echo htmlspecialchars($settings['mpesa_env'] ?? 'sandbox'); ?>" maxlength="10">
                    </div>
                    <div class="form-group">
                        <label>Shortcode (Till/Paybill)</label>
                        <input type="text" name="mpesa_shortcode" value="<?php echo htmlspecialchars($settings['mpesa_shortcode'] ?? ''); ?>" maxlength="20">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Consumer key</label>
                        <input type="password" name="mpesa_consumer_key" placeholder="<?php echo !empty($settings['mpesa_consumer_key']) ? 'Saved (enter to replace)' : 'Daraja consumer key'; ?>"
                               value="" maxlength="120" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>Consumer secret</label>
                        <input type="password" name="mpesa_consumer_secret" placeholder="<?php echo !empty($settings['mpesa_consumer_secret']) ? 'Saved (enter to replace)' : 'Daraja consumer secret'; ?>"
                               value="" maxlength="120" autocomplete="new-password">
                    </div>
                </div>
                <div class="form-group" style="max-width:50%">
                    <label>Passkey (LNM)</label>
                    <input type="password" name="mpesa_passkey" placeholder="<?php echo !empty($settings['mpesa_passkey']) ? 'Saved (enter to replace)' : 'Lipa Na M-Pesa passkey'; ?>"
                           value="" maxlength="120" autocomplete="new-password">
                </div>
                <p class="hint">Callback URL to register in Daraja: <code><?php echo BASE_URL; ?>api/v1/mpesa/callback</code></p>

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
.section-title { margin: 24px 0 12px; font-size: 15px; color: #0066cc; border-bottom: 1px solid #e9ecef; padding-bottom: 6px; }
.hint { color: #6c757d; font-size: 13px; margin: 8px 0 16px; }
.hint code { background: #f1f3f5; padding: 2px 6px; border-radius: 4px; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; }
</style>
