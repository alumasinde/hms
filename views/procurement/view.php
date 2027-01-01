<!-- views/procurement/view.php -->
<?php
$statusBadge = [
    'draft' => 'badge-info', 'submitted' => 'badge-warning',
    'partially-received' => 'badge-primary', 'received' => 'badge-success', 'cancelled' => 'badge-danger'
];
?>
<div class="order-container">
    <div class="page-header">
        <div>
            <h1><?php echo htmlspecialchars($po->po_no); ?></h1>
            <p class="subtitle"><span class="badge <?php echo $statusBadge[$po->status]; ?>"><?php echo ucfirst($po->status); ?></span>
                <?php if ($po->notes): ?> · <?php echo htmlspecialchars($po->notes); ?><?php endif; ?></p>
        </div>
        <a href="<?php echo BASE_URL; ?>procurement/orders" class="btn-back"><i class="fas fa-arrow-left"></i> Orders</a>
    </div>

    <div class="card" style="margin-bottom:16px;">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead><tr><th>Item</th><th>Medicine</th><th>Ordered</th><th>Received</th><th>Unit cost</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($it->description); ?></td>
                            <td><?php echo htmlspecialchars($it->medicine_name ?? '-'); ?></td>
                            <td><?php echo $it->quantity; ?></td>
                            <td><?php echo $it->received_quantity; ?></td>
                            <td><?php echo $it->unit_cost !== null ? number_format($it->unit_cost, 2) : '-'; ?></td>
                            <td>
                                <?php if (in_array($po->status, ['submitted', 'partially-received'], true)
                                          && $it->received_quantity < $it->quantity): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>procurement/receiveItem/<?php echo $it->id; ?>" class="receive-form">
                                        <?php echo csrf_field(); ?>
                                        <input type="number" name="qty" min="1" max="<?php echo $it->quantity - $it->received_quantity; ?>" value="<?php echo $it->quantity - $it->received_quantity; ?>">
                                        <?php if ($it->medicine_id): ?>
                                            <input type="date" name="expiry_date" title="Batch expiry">
                                        <?php endif; ?>
                                        <button type="submit" class="btn-sm btn-primary">Receive</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if ($po->status === 'draft'): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>procurement/submit/<?php echo $po->id; ?>" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-primary">Submit order</button>
                </form>
            <?php endif; ?>
            <?php if (in_array($po->status, ['draft', 'submitted'], true)): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>procurement/cancel/<?php echo $po->id; ?>" class="inline-form"
                      onsubmit="return confirm('Cancel this order?')">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-danger">Cancel</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.order-container { max-width: 900px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.table { width: 100%; border-collapse: collapse; font-size: 14px; }
.table th, .table td { text-align: left; padding: 10px 14px; border-bottom: 1px solid #eef1f4; }
.receive-form { display: flex; gap: 6px; align-items: center; }
.receive-form input { width: 76px; padding: 6px; border: 1px solid #ced4da; border-radius: 6px; }
.receive-form input[type="date"] { width: 140px; }
.btn-sm { border: none; cursor: pointer; padding: 6px 12px; border-radius: 6px; font-size: 12px; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; }
.btn-danger { background: #dc3545; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; }
.inline-form { display: inline-flex; margin-right: 10px; }
.badge-info { background: #17a2b8; color: #fff; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-warning { background: #fff3cd; color: #856404; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-primary { background: #0066cc; color: #fff; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-success { background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-danger { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
</style>
