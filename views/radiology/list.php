<!-- views/radiology/list.php -->
<?php
$statusBadge = [
    'requested' => 'badge-warning', 'scheduled' => 'badge-info', 'scanning' => 'badge-primary',
    'reported' => 'badge-info', 'verified' => 'badge-success', 'cancelled' => 'badge-danger'
];
$priorityBadge = ['stat' => 'badge-danger', 'urgent' => 'badge-warning', 'routine' => 'badge-info'];
$statuses = ['requested', 'scheduled', 'scanning', 'reported', 'verified', 'cancelled'];
?>
<div class="lab-container">
    <div class="page-header">
        <div>
            <h1>Radiology worklist</h1>
            <p class="subtitle">Imaging orders, scans and reports</p>
        </div>
        <a href="<?php echo BASE_URL; ?>radiology/create" class="btn-new"><i class="fas fa-plus"></i> New order</a>
    </div>

    <div class="filter-tabs">
        <a href="<?php echo BASE_URL; ?>radiology/list" class="filter-btn <?php echo !$status ? 'active' : ''; ?>">All</a>
        <?php foreach ($statuses as $s): ?>
            <a href="<?php echo BASE_URL; ?>radiology/list?status=<?php echo $s; ?>"
               class="filter-btn <?php echo $status === $s ? 'active' : ''; ?>"><?php echo ucfirst($s); ?></a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Order no.</th><th>Patient</th><th>Modality</th><th>Body part</th><th>Priority</th><th>Status</th><th>Ordered</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="8" class="empty-cell">No imaging orders</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($o->order_no); ?></strong></td>
                                <td><?php echo htmlspecialchars($o->patient_name); ?><br>
                                    <small class="muted"><?php echo htmlspecialchars($o->patient_no ?? ''); ?></small></td>
                                <td><?php echo strtoupper($o->modality); ?></td>
                                <td><?php echo htmlspecialchars($o->body_part); ?></td>
                                <td><span class="badge <?php echo $priorityBadge[$o->priority]; ?>"><?php echo strtoupper($o->priority); ?></span></td>
                                <td><span class="badge <?php echo $statusBadge[$o->status]; ?>"><?php echo ucfirst($o->status); ?></span></td>
                                <td><?php echo date('d M H:i', strtotime($o->created_at)); ?></td>
                                <td><a href="<?php echo BASE_URL; ?>radiology/views/<?php echo $o->id; ?>" class="btn-sm btn-primary">Open</a></td>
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
.lab-container { max-width: 1150px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-new { padding: 10px 18px; background: #0066cc; color: #fff; border-radius: 8px; text-decoration: none; }
.filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
.filter-btn { padding: 7px 14px; border-radius: 20px; background: #e9ecef; color: #495057; text-decoration: none; font-size: 13px; }
.filter-btn.active { background: #0066cc; color: #fff; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.badge-success { background: #d4edda; color: #155724; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
.btn-sm { text-decoration: none; }
</style>
