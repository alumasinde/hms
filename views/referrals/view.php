<!-- views/referrals/view.php -->
<?php
$statusBadge = ['issued' => 'badge-warning', 'accepted' => 'badge-info', 'completed' => 'badge-success', 'cancelled' => 'badge-danger'];
$levelLabels = [
    'community' => 'Community unit', 'dispensary' => 'Dispensary', 'health-centre' => 'Health centre',
    'sub-county' => 'Sub-county hospital', 'county' => 'County hospital', 'national' => 'National hospital', 'private' => 'Private facility'
];
?>
<div class="ref-view-container">
    <div class="page-header">
        <div>
            <h1>Referral <?php echo htmlspecialchars($referral->referral_no); ?></h1>
            <p class="subtitle">
                <span class="badge <?php echo $referral->direction === 'in' ? 'badge-info' : 'badge-primary'; ?>">
                    <?php echo $referral->direction === 'in' ? 'Inbound' : 'Outbound'; ?>
                </span>
                <span class="badge <?php echo $statusBadge[$referral->status]; ?>"><?php echo ucfirst($referral->status); ?></span> ·
                <?php echo date('d M Y', strtotime($referral->referral_date)); ?>
            </p>
        </div>
        <a href="<?php echo BASE_URL; ?>referral/list" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <div class="detail-grid">
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-exchange-alt"></i> Details</h3></div>
            <div class="card-body">
                <div class="detail-row"><span>Patient</span>
                    <a href="<?php echo BASE_URL; ?>patient/views/<?php echo $referral->patient_id; ?>">
                        <strong><?php echo htmlspecialchars($referral->patient_name); ?></strong>
                    </a>
                </div>
                <div class="detail-row"><span>From</span><strong><?php echo htmlspecialchars($referral->from_facility); ?><?php echo $referral->from_level ? ' (' . $levelLabels[$referral->from_level] . ')' : ''; ?></strong></div>
                <div class="detail-row"><span>To</span><strong><?php echo htmlspecialchars($referral->to_facility); ?><?php echo $referral->to_level ? ' (' . $levelLabels[$referral->to_level] . ')' : ''; ?></strong></div>
                <div class="detail-row"><span>Referring officer</span><strong><?php echo htmlspecialchars($referral->referring_officer ?? '-'); ?></strong></div>
                <div class="detail-row"><span>Recorded by</span><strong><?php echo htmlspecialchars($referral->created_by_name ?? '-'); ?></strong></div>
                <?php if ($referral->accepted_by_name): ?>
                    <div class="detail-row"><span>Accepted by</span><strong><?php echo htmlspecialchars($referral->accepted_by_name); ?> on <?php echo date('d M Y', strtotime($referral->accepted_at)); ?></strong></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3><i class="fas fa-clipboard"></i> Clinical</h3></div>
            <div class="card-body">
                <p><strong>Reason:</strong><br><?php echo nl2br(htmlspecialchars($referral->reason)); ?></p>
                <?php if ($referral->clinical_summary): ?>
                    <p><strong>Summary:</strong><br><?php echo nl2br(htmlspecialchars($referral->clinical_summary)); ?></p>
                <?php endif; ?>
                <?php if ($referral->visit_diagnosis || $referral->visit_complaint): ?>
                    <p class="visit-box">
                        <strong>Linked visit:</strong>
                        <?php echo htmlspecialchars($referral->visit_complaint ?? ''); ?>
                        <?php echo $referral->visit_diagnosis ? ' — ' . htmlspecialchars($referral->visit_diagnosis) : ''; ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (in_array($referral->status, ['issued', 'accepted']) && Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
        <div class="card">
            <div class="card-body actions-bar">
                <?php if ($referral->status === 'issued'): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>referral/updateStatus/<?php echo $referral->id; ?>" style="display:inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="status" value="accepted">
                        <button type="submit" class="btn-action accept"><i class="fas fa-check"></i> Mark accepted</button>
                    </form>
                <?php endif; ?>
                <?php if (in_array($referral->status, ['issued', 'accepted'])): ?>
                    <form method="POST" action="<?php echo BASE_URL; ?>referral/updateStatus/<?php echo $referral->id; ?>" style="display:inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="status" value="completed">
                        <button type="submit" class="btn-action complete"><i class="fas fa-check-double"></i> Mark completed</button>
                    </form>
                    <form method="POST" action="<?php echo BASE_URL; ?>referral/updateStatus/<?php echo $referral->id; ?>" style="display:inline" onsubmit="return confirm('Cancel this referral?')">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="btn-action cancel"><i class="fas fa-ban"></i> Cancel</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.ref-view-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 24px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
.detail-row { display: flex; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid #f1f3f5; font-size: 14px; }
.detail-row span { color: #6c757d; }
.visit-box { background: #f8f9fa; border-radius: 8px; padding: 10px; font-size: 13px; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.actions-bar { display: flex; gap: 10px; }
.btn-action { padding: 10px 18px; border: none; border-radius: 8px; cursor: pointer; color: #fff; font-size: 14px; }
.btn-action.accept { background: #17a2b8; }
.btn-action.complete { background: #28a745; }
.btn-action.cancel { background: #dc3545; }
</style>
