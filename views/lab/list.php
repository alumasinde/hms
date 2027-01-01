<!-- views/lab/list.php -->
<?php
$statusBadge = [
    'requested' => 'badge-warning', 'collected' => 'badge-info', 'in-progress' => 'badge-primary',
    'completed' => 'badge-success', 'verified' => 'badge-success', 'cancelled' => 'badge-danger'
];
$priorityBadge = ['stat' => 'badge-danger', 'urgent' => 'badge-warning', 'routine' => 'badge-info'];
$statuses = ['requested', 'collected', 'in-progress', 'completed', 'verified', 'cancelled'];
?>
<div class="lab-container">
    <div class="page-header">
        <div>
            <h1>Laboratory worklist</h1>
            <p class="subtitle">Lab requests, specimen collection and results</p>
        </div>
        <?php if (Auth::can('manage_lab')): ?>
            <a href="<?php echo BASE_URL; ?>lab/create" class="btn-new"><i class="fas fa-plus"></i> New request</a>
        <?php endif; ?>
    </div>

    <div class="filter-tabs">
        <a href="<?php echo BASE_URL; ?>lab/list" class="filter-btn <?php echo !$status ? 'active' : ''; ?>">All</a>
        <?php foreach ($statuses as $s): ?>
            <a href="<?php echo BASE_URL; ?>lab/list?status=<?php echo $s; ?>"
               class="filter-btn <?php echo $status === $s ? 'active' : ''; ?>"><?php echo ucfirst($s); ?></a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Request no.</th>
                        <th>Patient</th>
                        <th>Ordered by</th>
                        <th>Tests</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Requested</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="8" class="empty-cell">No lab requests</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($r->request_no); ?></strong></td>
                                <td><?php echo htmlspecialchars($r->patient_name); ?><br>
                                    <small class="muted"><?php echo htmlspecialchars($r->patient_no ?? ''); ?></small></td>
                                <td><?php echo htmlspecialchars($r->doctor_name); ?></td>
                                <td><?php echo $r->verified_count; ?>/<?php echo $r->item_count; ?> verified</td>
                                <td><span class="badge <?php echo $priorityBadge[$r->priority]; ?>"><?php echo strtoupper($r->priority); ?></span></td>
                                <td><span class="badge <?php echo $statusBadge[$r->status]; ?>"><?php echo ucfirst($r->status); ?></span></td>
                                <td><?php echo date('d M H:i', strtotime($r->created_at)); ?></td>
                                <td><a href="<?php echo BASE_URL; ?>lab/views/<?php echo $r->id; ?>" class="btn-sm btn-primary">Open</a></td>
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
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
.btn-sm { text-decoration: none; }
</style>
