<!-- views/billing/list.php -->
<?php
$statusBadge = [
    'draft' => 'badge-info', 'open' => 'badge-warning', 'partially-paid' => 'badge-primary',
    'paid' => 'badge-success', 'cancelled' => 'badge-danger', 'waived' => 'badge-info'
];
$statuses = ['open', 'partially-paid', 'paid', 'cancelled'];
?>
<div class="billing-container">
    <div class="page-header">
        <div>
            <h1>Billing</h1>
            <p class="subtitle">Invoices and payments (KES)</p>
        </div>
        <div class="header-actions">
            <a href="<?php echo BASE_URL; ?>billing/payments" class="btn-alt"><i class="fas fa-receipt"></i> Payments</a>
            <a href="<?php echo BASE_URL; ?>billing/services" class="btn-alt"><i class="fas fa-list"></i> Price list</a>
            <a href="<?php echo BASE_URL; ?>billing/create" class="btn-new"><i class="fas fa-plus"></i> New invoice</a>
        </div>
    </div>

    <div class="filters-bar">
        <form method="GET" action="" class="search-form">
            <input type="hidden" name="url" value="billing/list">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Invoice no. or patient">
            </div>
            <?php if ($status): ?><input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>"><?php endif; ?>
            <button type="submit" class="btn-filter">Search</button>
        </form>
        <div class="filter-tabs">
            <a href="<?php echo BASE_URL; ?>billing/list" class="filter-btn <?php echo !$status ? 'active' : ''; ?>">All</a>
            <?php foreach ($statuses as $s): ?>
                <a href="<?php echo BASE_URL; ?>billing/list?status=<?php echo $s; ?>"
                   class="filter-btn <?php echo $status === $s ? 'active' : ''; ?>"><?php echo ucfirst($s); ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Patient</th>
                        <th>Payer</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr><td colspan="9" class="empty-cell">No invoices found</td></tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($inv->invoice_no); ?></strong></td>
                                <td><?php echo htmlspecialchars($inv->patient_name); ?><br>
                                    <small class="muted"><?php echo htmlspecialchars($inv->patient_no ?? ''); ?></small></td>
                                <td><?php echo $inv->insurer_name ? htmlspecialchars($inv->insurer_name) : 'Cash'; ?></td>
                                <td><?php echo number_format($inv->total, 2); ?></td>
                                <td><?php echo number_format($inv->paid_amount, 2); ?></td>
                                <td><?php echo number_format($inv->balance, 2); ?></td>
                                <td><span class="badge <?php echo $statusBadge[$inv->status]; ?>"><?php echo ucfirst($inv->status); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($inv->created_at)); ?></td>
                                <td><a href="<?php echo BASE_URL; ?>billing/views/<?php echo $inv->id; ?>" class="btn-sm btn-primary">Open</a></td>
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
.billing-container { max-width: 1200px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.header-actions { display: flex; gap: 8px; }
.btn-new { padding: 10px 18px; background: #0066cc; color: #fff; border-radius: 8px; text-decoration: none; }
.btn-alt { padding: 10px 18px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.filters-bar { margin-bottom: 18px; }
.search-form { display: flex; gap: 8px; margin-bottom: 12px; }
.search-box { position: relative; }
.search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #6c757d; }
.search-box input { padding: 9px 12px 9px 36px; border: 1px solid #ced4da; border-radius: 8px; width: 280px; }
.btn-filter { padding: 9px 16px; border: none; border-radius: 8px; background: #0066cc; color: #fff; cursor: pointer; }
.filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; }
.filter-btn { padding: 6px 13px; border-radius: 20px; background: #e9ecef; color: #495057; text-decoration: none; font-size: 13px; }
.filter-btn.active { background: #0066cc; color: #fff; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
.btn-sm { text-decoration: none; }
</style>
