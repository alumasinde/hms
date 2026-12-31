<!-- views/visit/triage.php -->
<div class="triage-container">
    <div class="page-header">
        <div>
            <h1>Triage &amp; Vitals</h1>
            <p class="subtitle">Record vital signs for <?php echo htmlspecialchars($visit->patient_name); ?></p>
        </div>
        <a href="<?php echo BASE_URL; ?>queue/board" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to queue
        </a>
    </div>

    <div class="patient-info-card">
        <div class="patient-avatar"><i class="fas fa-user-circle fa-3x"></i></div>
        <div class="patient-details">
            <h3><?php echo htmlspecialchars($visit->patient_name); ?></h3>
            <p>
                <i class="fas fa-id-card"></i> <?php echo htmlspecialchars($visit->patient_no ?? ''); ?> |
                <i class="fas fa-tag"></i> <?php echo strtoupper($visit->visit_type ?? 'opd'); ?>
            </p>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3><i class="fas fa-heartbeat"></i> Vital signs</h3></div>
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>visit/storeTriage/<?php echo $visit->id; ?>">
                <?php echo csrf_field(); ?>

                <div class="form-group">
                    <label><i class="fas fa-exclamation-circle"></i> Triage category</label>
                    <div class="triage-options">
                        <label class="triage-opt emergency">
                            <input type="radio" name="triage_category" value="emergency" <?php echo $visit->triage_category === 'emergency' ? 'checked' : ''; ?>>
                            <span>Emergency</span>
                        </label>
                        <label class="triage-opt urgent">
                            <input type="radio" name="triage_category" value="urgent" <?php echo $visit->triage_category === 'urgent' ? 'checked' : ''; ?>>
                            <span>Urgent</span>
                        </label>
                        <label class="triage-opt normal">
                            <input type="radio" name="triage_category" value="normal" <?php echo !$visit->triage_category || $visit->triage_category === 'normal' ? 'checked' : ''; ?>>
                            <span>Normal</span>
                        </label>
                    </div>
                </div>

                <div class="vitals-grid">
                    <div class="form-group">
                        <label>Temperature (°C)</label>
                        <input type="number" step="0.1" min="25" max="45" name="temperature_c" value="<?php echo $visit->temperature_c ?? ''; ?>" placeholder="36.5">
                    </div>
                    <div class="form-group">
                        <label>BP systolic (mmHg)</label>
                        <input type="number" min="40" max="300" name="bp_systolic" value="<?php echo $visit->bp_systolic ?? ''; ?>" placeholder="120">
                    </div>
                    <div class="form-group">
                        <label>BP diastolic (mmHg)</label>
                        <input type="number" min="20" max="200" name="bp_diastolic" value="<?php echo $visit->bp_diastolic ?? ''; ?>" placeholder="80">
                    </div>
                    <div class="form-group">
                        <label>Pulse (bpm)</label>
                        <input type="number" min="20" max="250" name="pulse_bpm" value="<?php echo $visit->pulse_bpm ?? ''; ?>" placeholder="72">
                    </div>
                    <div class="form-group">
                        <label>Resp. rate (/min)</label>
                        <input type="number" min="5" max="80" name="resp_rate" value="<?php echo $visit->resp_rate ?? ''; ?>" placeholder="16">
                    </div>
                    <div class="form-group">
                        <label>SpO2 (%)</label>
                        <input type="number" min="50" max="100" name="spo2" value="<?php echo $visit->spo2 ?? ''; ?>" placeholder="98">
                    </div>
                    <div class="form-group">
                        <label>Weight (kg)</label>
                        <input type="number" step="0.1" min="0.5" max="400" name="weight_kg" value="<?php echo $visit->weight_kg ?? ''; ?>" placeholder="70">
                    </div>
                    <div class="form-group">
                        <label>Height (cm)</label>
                        <input type="number" step="0.1" min="30" max="250" name="height_cm" value="<?php echo $visit->height_cm ?? ''; ?>" placeholder="170">
                    </div>
                </div>

                <div class="form-actions">
                    <a href="<?php echo BASE_URL; ?>queue/board" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Save vitals &amp; send to doctor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.triage-container { max-width: 800px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; font-size: 14px; }
.patient-info-card { display: flex; align-items: center; gap: 15px; background: #fff; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.patient-avatar { color: #0066cc; }
.patient-details h3 { margin: 0 0 4px; color: #1e2b37; }
.patient-details p { margin: 0; color: #6c757d; font-size: 13px; }
.form-group { margin-bottom: 18px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #495057; font-size: 14px; }
.form-group input { width: 100%; padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
.vitals-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; }
.triage-options { display: flex; gap: 12px; }
.triage-opt { flex: 1; }
.triage-opt input { display: none; }
.triage-opt span { display: block; text-align: center; padding: 12px; border: 2px solid #dee2e6; border-radius: 10px; cursor: pointer; font-weight: 600; }
.triage-opt.emergency input:checked + span { border-color: #dc3545; background: #f8d7da; color: #721c24; }
.triage-opt.urgent input:checked + span { border-color: #ffc107; background: #fff3cd; color: #856404; }
.triage-opt.normal input:checked + span { border-color: #28a745; background: #d4edda; color: #155724; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px; }
.btn-cancel { padding: 10px 20px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.btn-submit { padding: 10px 20px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
</style>
