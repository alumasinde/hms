<!-- views/appointments/list.php -->
<?php
$statusBadge = [
    'scheduled' => 'badge-info', 'confirmed' => 'badge-primary', 'checked-in' => 'badge-warning',
    'completed' => 'badge-success', 'cancelled' => 'badge-danger', 'no-show' => 'badge-danger'
];
$statuses = ['scheduled', 'confirmed', 'checked-in', 'completed', 'cancelled', 'no-show'];
?>
<div class="appt-container">
    <div class="page-header">
        <div>
            <h1>Appointments</h1>
            <p class="subtitle">Book and manage patient appointments</p>
        </div>
        <div class="header-actions">
            <a href="<?php echo BASE_URL; ?>appointment/create" class="btn-new">
                <i class="fas fa-plus"></i> New appointment
            </a>
        </div>
    </div>

    <div class="filters-bar">
        <form method="GET" action="" class="date-filter">
            <input type="hidden" name="url" value="appointment/list">
            <input type="date" name="date" value="<?php echo $date === 'all' ? '' : htmlspecialchars($date); ?>">
            <?php if ($status): ?><input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>"><?php endif; ?>
            <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button>
            <a href="<?php echo BASE_URL; ?>appointment/list?date=all" class="btn-filter alt">All dates</a>
        </form>
        <div class="filter-tabs">
            <?php foreach ($statuses as $s): ?>
                <a href="<?php echo BASE_URL; ?>appointment/list?date=<?php echo urlencode($date); ?>&status=<?php echo $s; ?>"
                   class="filter-btn <?php echo $status === $s ? 'active' : ''; ?>"><?php echo ucfirst($s); ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Time</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Department</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appointments)): ?>
                        <tr><td colspan="8" class="empty-cell">No appointments found</td></tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $a): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($a->appointment_no); ?></td>
                                <td>
                                    <?php echo date('H:i', strtotime($a->scheduled_at)); ?><br>
                                    <small class="muted"><?php echo date('d M Y', strtotime($a->scheduled_at)); ?></small>
                                </td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>patient/views/<?php echo $a->patient_id; ?>">
                                        <?php echo htmlspecialchars($a->patient_name); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($a->doctor_name ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($a->department_name ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars(mb_strimwidth($a->reason ?? '', 0, 40, '...')); ?></td>
                                <td><span class="badge <?php echo $statusBadge[$a->status] ?? 'badge-info'; ?>"><?php echo ucfirst($a->status); ?></span></td>
                                <td class="actions-cell">
                                    <?php if (in_array($a->status, ['scheduled', 'confirmed'])): ?>
                                        <form method="POST" action="<?php echo BASE_URL; ?>appointment/checkin/<?php echo $a->id; ?>" style="display:inline">
                                            <?php echo csrf_field(); ?>
                                            <button type="submit" class="btn-sm btn-success"><i class="fas fa-sign-in-alt"></i> Check in</button>
                                        </form>
                                        <?php if ($a->status === 'scheduled'): ?>
                                            <form method="POST" action="<?php echo BASE_URL; ?>appointment/updateStatus/<?php echo $a->id; ?>" style="display:inline">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="btn-sm btn-primary"><i class="fas fa-check"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="<?php echo BASE_URL; ?>appointment/updateStatus/<?php echo $a->id; ?>" style="display:inline" onsubmit="return confirm('Cancel this appointment?')">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="btn-sm btn-danger"><i class="fas fa-times"></i></button>
                                        </form>
                                        <form method="POST" action="<?php echo BASE_URL; ?>appointment/updateStatus/<?php echo $a->id; ?>" style="display:inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="status" value="no-show">
                                            <button type="submit" class="btn-sm btn-warning" title="No show"><i class="fas fa-user-slash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.appt-container { max-width: 1200px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-new { padding: 10px 18px; background: #0066cc; color: #fff; border-radius: 8px; text-decoration: none; font-size: 14px; }
.filters-bar { margin-bottom: 18px; }
.date-filter { display: flex; gap: 8px; margin-bottom: 12px; }
.date-filter input { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 8px; }
.btn-filter { padding: 8px 16px; border: none; border-radius: 8px; background: #0066cc; color: #fff; cursor: pointer; font-size: 13px; text-decoration: none; }
.btn-filter.alt { background: #6c757d; }
.filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; }
.filter-btn { padding: 6px 13px; border-radius: 20px; background: #e9ecef; color: #495057; text-decoration: none; font-size: 13px; }
.filter-btn.active { background: #0066cc; color: #fff; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.badge-warning { background: #ffc107; color: #212529; }
.actions-cell { white-space: nowrap; }
.actions-cell .btn-sm { border: none; cursor: pointer; margin-right: 3px; }
.btn-warning { background: #ffc107; color: #212529; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
</style>
