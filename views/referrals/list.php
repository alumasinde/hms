<!-- views/referrals/list.php -->
<?php
$statusBadge = ['issued' => 'badge-warning', 'accepted' => 'badge-info', 'completed' => 'badge-success', 'cancelled' => 'badge-danger'];
$levelLabels = [
    'community' => 'Community unit', 'dispensary' => 'Dispensary', 'health-centre' => 'Health centre',
    'sub-county' => 'Sub-county hospital', 'county' => 'County hospital', 'national' => 'National hospital', 'private' => 'Private facility'
];
?>
<div class="ref-container">
    <div class="page-header">
        <div>
            <h1>Referrals</h1>
            <p class="subtitle">Referrals in and out along the Kenya facility chain</p>
        </div>
        <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR])): ?>
            <a href="<?php echo BASE_URL; ?>referral/create" class="btn-new"><i class="fas fa-plus"></i> New referral</a>
        <?php endif; ?>
    </div>

    <div class="filter-tabs">
        <a href="<?php echo BASE_URL; ?>referral/list" class="filter-btn <?php echo !$direction ? 'active' : ''; ?>">All</a>
        <a href="<?php echo BASE_URL; ?>referral/list?direction=in" class="filter-btn <?php echo $direction === 'in' ? 'active' : ''; ?>">
            <i class="fas fa-sign-in-alt"></i> Inbound
        </a>
        <a href="<?php echo BASE_URL; ?>referral/list?direction=out" class="filter-btn <?php echo $direction === 'out' ? 'active' : ''; ?>">
            <i class="fas fa-sign-out-alt"></i> Outbound
        </a>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Ref no.</th><th>Patient</th><th>Direction</th><th>From</th><th>To</th><th>Reason</th><th>Status</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (empty($referrals)): ?>
                        <tr><td colspan="9" class="empty-cell">No referrals found</td></tr>
                    <?php else: ?>
                        <?php foreach ($referrals as $r): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($r->referral_no); ?></strong></td>
                                <td><?php echo htmlspecialchars($r->patient_name); ?></td>
                                <td>
                                    <span class="badge <?php echo $r->direction === 'in' ? 'badge-info' : 'badge-primary'; ?>">
                                        <?php echo $r->direction === 'in' ? 'In' : 'Out'; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($r->from_facility); ?><br>
                                    <small class="muted"><?php echo $levelLabels[$r->from_level] ?? ''; ?></small></td>
                                <td><?php echo htmlspecialchars($r->to_facility); ?><br>
                                    <small class="muted"><?php echo $levelLabels[$r->to_level] ?? ''; ?></small></td>
                                <td><?php echo htmlspecialchars(mb_strimwidth($r->reason, 0, 50, '...')); ?></td>
                                <td><span class="badge <?php echo $statusBadge[$r->status]; ?>"><?php echo ucfirst($r->status); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($r->referral_date)); ?></td>
                                <td><a href="<?php echo BASE_URL; ?>referral/views/<?php echo $r->id; ?>" class="btn-sm btn-primary">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.ref-container { max-width: 1200px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-new { padding: 10px 18px; background: #0066cc; color: #fff; border-radius: 8px; text-decoration: none; }
.filter-tabs { display: flex; gap: 8px; margin-bottom: 18px; }
.filter-btn { padding: 7px 14px; border-radius: 20px; background: #e9ecef; color: #495057; text-decoration: none; font-size: 13px; }
.filter-btn.active { background: #0066cc; color: #fff; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
.btn-sm { text-decoration: none; }
</style>
