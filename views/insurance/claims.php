<!-- views/insurance/claims.php -->
<?php
$statusBadge = [
    'draft' => 'badge-info', 'preauthorized' => 'badge-primary', 'submitted' => 'badge-warning',
    'approved' => 'badge-success', 'partially-paid' => 'badge-primary', 'paid' => 'badge-success',
    'rejected' => 'badge-danger', 'resubmitted' => 'badge-warning'
];
$statuses = ['draft', 'preauthorized', 'submitted', 'approved', 'paid', 'rejected'];
?>
<div class="claims-container">
    <div class="page-header">
        <div>
            <h1>Insurance claims</h1>
            <p class="subtitle">SHA and private payer claims</p>
        </div>
        <a href="<?php echo BASE_URL; ?>insurance/insurers" class="btn-alt"><i class="fas fa-building"></i> Insurers</a>
    </div>

    <div class="filter-tabs">
        <a href="<?php echo BASE_URL; ?>insurance/claims" class="filter-btn <?php echo !$status ? 'active' : ''; ?>">All</a>
        <?php foreach ($statuses as $s): ?>
            <a href="<?php echo BASE_URL; ?>insurance/claims?status=<?php echo $s; ?>"
               class="filter-btn <?php echo $status === $s ? 'active' : ''; ?>"><?php echo ucfirst($s); ?></a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Claim no.</th><th>Patient</th><th>Insurer</th><th>Invoice</th><th>Claimed</th><th>Approved</th><th>Status</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (empty($claims)): ?>
                        <tr><td colspan="9" class="empty-cell">No claims found. Claims are created from invoices billed to an insurer.</td></tr>
                    <?php else: ?>
                        <?php foreach ($claims as $c): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($c->claim_no); ?></strong></td>
                                <td><?php echo htmlspecialchars($c->patient_name); ?></td>
                                <td><?php echo htmlspecialchars($c->insurer_name); ?></td>
                                <td><?php echo htmlspecialchars($c->invoice_no); ?></td>
                                <td><?php echo number_format($c->amount_claimed, 2); ?></td>
                                <td><?php echo $c->amount_approved !== null ? number_format($c->amount_approved, 2) : '-'; ?></td>
                                <td><span class="badge <?php echo $statusBadge[$c->status] ?? 'badge-info'; ?>"><?php echo ucfirst($c->status); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($c->created_at)); ?></td>
                                <td><a href="<?php echo BASE_URL; ?>insurance/claimView/<?php echo $c->id; ?>" class="btn-sm btn-primary">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php require VIEWS_PATH . 'partials' . DS . 'pagination.php'; ?>
        </div>
    </div>
</div>

<style>
.claims-container { max-width: 1150px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-alt { padding: 10px 16px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
.filter-btn { padding: 7px 14px; border-radius: 20px; background: #e9ecef; color: #495057; text-decoration: none; font-size: 13px; }
.filter-btn.active { background: #0066cc; color: #fff; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.btn-sm { text-decoration: none; }
</style>
