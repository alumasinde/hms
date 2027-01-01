<!-- views/procurement/orders.php -->
<?php
$statusBadge = [
    'draft' => 'badge-info', 'submitted' => 'badge-warning',
    'partially-received' => 'badge-primary', 'received' => 'badge-success', 'cancelled' => 'badge-danger'
];
?>
<div class="lab-container">
    <div class="page-header">
        <div>
            <h1>Purchase orders</h1>
            <p class="subtitle">Ordering and receiving stock</p>
        </div>
        <div style="display:flex;gap:10px">
            <a href="<?php echo BASE_URL; ?>procurement/suppliers" class="btn-back">Suppliers</a>
            <a href="<?php echo BASE_URL; ?>procurement/create" class="btn-new"><i class="fas fa-plus"></i> New order</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead><tr><th>PO no.</th><th>Supplier</th><th>Items</th><th>Status</th><th>Created</th><th></th></tr></thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="6" class="empty-cell">No purchase orders</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($o->po_no); ?></strong></td>
                                <td><?php echo htmlspecialchars($o->supplier_name ?? '-'); ?></td>
                                <td><?php echo $o->item_count; ?></td>
                                <td><span class="badge <?php echo $statusBadge[$o->status]; ?>"><?php echo ucfirst($o->status); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($o->created_at)); ?></td>
                                <td><a href="<?php echo BASE_URL; ?>procurement/views/<?php echo $o->id; ?>" class="btn-sm btn-primary">Open</a></td>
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
.lab-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-new { padding: 10px 18px; background: #0066cc; color: #fff; border-radius: 8px; text-decoration: none; }
.btn-back { padding: 10px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.table { width: 100%; border-collapse: collapse; }
.table th, .table td { text-align: left; padding: 10px 14px; border-bottom: 1px solid #eef1f4; }
.badge-info { background: #17a2b8; color: #fff; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-warning { background: #fff3cd; color: #856404; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-primary { background: #0066cc; color: #fff; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-success { background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-danger { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.btn-sm { text-decoration: none; }
</style>
