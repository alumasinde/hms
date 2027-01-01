<!-- views/radiology/create.php -->
<div class="form-container">
    <div class="page-header">
        <div>
            <h1>New imaging order</h1>
            <p class="subtitle">Request an X-ray, ultrasound, CT, MRI or other study</p>
        </div>
        <a href="<?php echo BASE_URL; ?>radiology/list" class="btn-back"><i class="fas fa-arrow-left"></i> Worklist</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>radiology/store">
                <?php echo csrf_field(); ?>
                <?php if ($visitId): ?><input type="hidden" name="visit_id" value="<?php echo (int)$visitId; ?>"><?php endif; ?>

                <label>Patient</label>
                <?php if ($patient): ?>
                    <input type="hidden" name="patient_id" value="<?php echo $patient->id; ?>">
                    <p class="prefill"><?php echo htmlspecialchars($patient->name); ?> (<?php echo htmlspecialchars($patient->patient_no ?? ''); ?>)</p>
                <?php else: ?>
                    <select name="patient_id" required>
                        <option value="">Select patient...</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?php echo $p->id; ?>"><?php echo htmlspecialchars($p->name); ?> (<?php echo htmlspecialchars($p->patient_no ?? $p->id); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <label>Modality</label>
                <select name="modality">
                    <option value="xray">X-ray</option>
                    <option value="ultrasound">Ultrasound</option>
                    <option value="ct">CT</option>
                    <option value="mri">MRI</option>
                    <option value="mammogram">Mammogram</option>
                    <option value="other">Other</option>
                </select>

                <label>Body part / region</label>
                <input type="text" name="body_part" required maxlength="120" placeholder="e.g. Chest PA, abdomen, left wrist">

                <label>Clinical question</label>
                <textarea name="clinical_question" maxlength="500" placeholder="What should the study answer?"></textarea>

                <label>Priority</label>
                <select name="priority">
                    <option value="routine">Routine</option>
                    <option value="urgent">Urgent</option>
                    <option value="stat">STAT</option>
                </select>

                <button type="submit" class="btn-primary">Create order</button>
            </form>
        </div>
    </div>
</div>

<style>
.form-container { max-width: 640px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
label { display: block; font-weight: 600; margin: 14px 0 5px; }
input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 8px; box-sizing: border-box; font-size: 14px; }
textarea { min-height: 70px; }
.btn-primary { margin-top: 18px; background: #0066cc; color: #fff; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; }
.prefill { background: #eef5ff; padding: 10px; border-radius: 8px; }
</style>
