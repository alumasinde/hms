<!-- views/insurance/claim.php -->
<?php
$statusBadge = [
    'draft' => 'badge-info', 'preauthorized' => 'badge-primary', 'submitted' => 'badge-warning',
    'approved' => 'badge-success', 'partially-paid' => 'badge-primary', 'paid' => 'badge-success',
    'rejected' => 'badge-danger', 'resubmitted' => 'badge-warning'
];
?>
<div class="claim-container">
    <div class="page-header">
        <div>
            <h1>Claim <?php echo htmlspecialchars($claim->claim_no); ?></h1>
            <p class="subtitle">
                <span class="badge <?php echo $statusBadge[$claim->status]; ?>"><?php echo ucfirst($claim->status); ?></span> ·
                created <?php echo date('d M Y', strtotime($claim->created_at)); ?>
                <?php echo $claim->created_by_name ? ' by ' . htmlspecialchars($claim->created_by_name) : ''; ?>
            </p>
        </div>
        <a href="<?php echo BASE_URL; ?>insurance/claims" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <div class="detail-grid">
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-info-circle"></i> Details</h3></div>
            <div class="card-body">
                <div class="detail-row"><span>Patient</span><strong><?php echo htmlspecialchars($claim->patient_name); ?> (<?php echo htmlspecialchars($claim->patient_no ?? ''); ?>)</strong></div>
                <div class="detail-row"><span>Insurer</span><strong><?php echo htmlspecialchars($claim->insurer_name); ?></strong></div>
                <div class="detail-row"><span>Member no.</span><strong><?php echo htmlspecialchars($claim->member_no); ?></strong></div>
                <div class="detail-row"><span>Policy</span><strong><?php echo htmlspecialchars($claim->policy_name ?? '-'); ?></strong></div>
                <div class="detail-row"><span>Invoice</span>
                    <a href="<?php echo BASE_URL; ?>billing/views/<?php echo $claim->invoice_id; ?>">
                        <?php echo htmlspecialchars($claim->invoice_no); ?>
                    </a> (KES <?php echo number_format($claim->invoice_total, 2); ?>)
                </div>
                <div class="detail-row"><span>Amount claimed</span><strong>KES <?php echo number_format($claim->amount_claimed, 2); ?></strong></div>
                <div class="detail-row"><span>Amount approved</span><strong><?php echo $claim->amount_approved !== null ? 'KES ' . number_format($claim->amount_approved, 2) : '-'; ?></strong></div>
                <div class="detail-row"><span>Preauth code</span><strong><?php echo htmlspecialchars($claim->preauth_code ?? '-'); ?></strong></div>
                <div class="detail-row"><span>Submitted</span><strong><?php echo $claim->submitted_at ? date('d M Y H:i', strtotime($claim->submitted_at)) : '-'; ?></strong></div>
                <?php if ($claim->response_notes): ?>
                    <div class="detail-row"><span>Payer notes</span><strong><?php echo nl2br(htmlspecialchars($claim->response_notes)); ?></strong></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3><i class="fas fa-tasks"></i> Actions</h3></div>
            <div class="card-body">
                <?php
                $actions = [];
                switch ($claim->status) {
                    case 'draft':
                    case 'resubmitted':
                        $actions[] = ['action' => 'submit', 'label' => 'Submit to insurer', 'cls' => 'btn-primary'];
                        $actions[] = ['action' => 'preauthorize', 'label' => 'Record preauth', 'cls' => 'btn-alt', 'field' => 'preauth_code', 'placeholder' => 'Preauth code'];
                        break;
                    case 'submitted':
                    case 'preauthorized':
                        if (Auth::can('approve_claim')) {
                            $actions[] = ['action' => 'approve', 'label' => 'Mark approved', 'cls' => 'btn-success', 'field' => 'amount_approved', 'placeholder' => 'Approved amount', 'value' => $claim->amount_claimed];
                            $actions[] = ['action' => 'reject', 'label' => 'Mark rejected', 'cls' => 'btn-danger', 'field' => 'response_notes', 'placeholder' => 'Reason'];
                        }
                        break;
                    case 'approved':
                    case 'partially-paid':
                        if (Auth::can('approve_claim')) {
                            $actions[] = ['action' => 'pay', 'label' => 'Mark paid', 'cls' => 'btn-success', 'field' => 'amount_approved', 'placeholder' => 'Amount paid', 'value' => $claim->amount_approved ?? $claim->amount_claimed];
                        }
                        break;
                    case 'rejected':
                        $actions[] = ['action' => 'resubmit', 'label' => 'Resubmit', 'cls' => 'btn-primary'];
                        break;
                }
                ?>

                <?php if (empty($actions)): ?>
                    <p class="muted">No further actions for this claim.</p>
                <?php endif; ?>

                <?php foreach ($actions as $a): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>insurance/updateClaimStatus/<?php echo $claim->id; ?>" class="action-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="<?php echo $a['action']; ?>">
                        <?php if (isset($a['field'])): ?>
                            <?php if ($a['field'] === 'response_notes'): ?>
                                <input type="text" name="response_notes" placeholder="<?php echo $a['placeholder']; ?>">
                            <?php else: ?>
                                <input type="text" name="<?php echo $a['field']; ?>" placeholder="<?php echo $a['placeholder']; ?>"
                                       value="<?php echo $a['value'] ?? ''; ?>">
                            <?php endif; ?>
                        <?php endif; ?>
                        <button type="submit" class="<?php echo $a['cls']; ?>"><?php echo $a['label']; ?></button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<style>
.claim-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 24px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.detail-grid { display: grid; grid-template-columns: 3fr 2fr; gap: 18px; }
.detail-row { display: flex; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid #f1f3f5; font-size: 14px; }
.detail-row span { color: #6c757d; }
.action-form { display: flex; gap: 8px; margin-bottom: 10px; }
.action-form input { flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 8px; }
.action-form button { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; color: #fff; font-size: 13px; white-space: nowrap; }
.btn-primary { background: #0066cc; }
.btn-success { background: #28a745; }
.btn-danger { background: #dc3545; }
.btn-alt { background: #6c757d; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.muted { color: #6c757d; }
</style>
