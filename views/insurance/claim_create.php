<!-- views/insurance/claim_create.php -->
<div class="claim-form-container">
    <div class="page-header">
        <div>
            <h1>New claim</h1>
            <p class="subtitle">Submit an invoice to an insurer</p>
        </div>
        <a href="<?php echo BASE_URL; ?>insurance/claims" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <?php if (!$invoice): ?>
        <div class="card"><div class="card-body">
            <p>Go to an invoice billed to an insurer and use the <em>Create claim</em> button.</p>
            <a href="<?php echo BASE_URL; ?>billing/list" class="btn-submit">Open billing</a>
        </div></div>
    <?php elseif (empty($patientInsurance)): ?>
        <div class="card"><div class="card-body">
            <p>This patient has no active insurance coverage on file.</p>
            <a href="<?php echo BASE_URL; ?>insurance/assign?patient_id=<?php echo $invoice->patient_id; ?>" class="btn-submit">Assign scheme</a>
        </div></div>
    <?php else: ?>
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-file-invoice"></i> Claim details</h3></div>
            <div class="card-body">
                <div class="inv-summary">
                    Invoice <strong><?php echo htmlspecialchars($invoice->invoice_no); ?></strong> ·
                    <?php echo htmlspecialchars($invoice->patient_name); ?> ·
                    Total <strong>KES <?php echo number_format($invoice->total, 2); ?></strong>
                </div>

                <form method="POST" action="<?php echo BASE_URL; ?>insurance/storeClaim">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="invoice_id" value="<?php echo $invoice->id; ?>">

                    <div class="form-row">
                        <div class="form-group">
                            <label>Coverage <span class="req">*</span></label>
                            <select name="patient_insurance_id" required>
                                <?php foreach ($patientInsurance as $pi): ?>
                                    <option value="<?php echo $pi->id; ?>">
                                        <?php echo htmlspecialchars($pi->insurer_name); ?> · <?php echo htmlspecialchars($pi->member_no); ?>
                                        <?php echo $pi->benefit_limit ? ' (limit ' . number_format($pi->benefit_limit, 0) . ')' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Amount claimed (KES) <span class="req">*</span></label>
                            <input type="number" step="0.01" min="0.01" max="<?php echo $invoice->total; ?>"
                                   name="amount_claimed" value="<?php echo number_format($invoice->balance, 2, '.', ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Pre-authorization code</label>
                        <input type="text" name="preauth_code" maxlength="60" placeholder="If the insurer issued a preauth code">
                    </div>

                    <div class="form-actions">
                        <a href="<?php echo BASE_URL; ?>billing/views/<?php echo $invoice->id; ?>" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Create claim</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.claim-form-container { max-width: 700px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.inv-summary { background: #e7f3ff; border: 1px solid #b8daff; border-radius: 8px; padding: 12px 16px; margin-bottom: 18px; font-size: 14px; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #495057; font-size: 14px; }
.form-group input, .form-group select { width: 100%; padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.req { color: #dc3545; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; }
.btn-cancel { padding: 10px 20px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.btn-submit { padding: 10px 20px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
</style>
