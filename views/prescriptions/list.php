<div class="page-header">
    <h1>Prescriptions</h1>
    <?php if (Auth::has_role(ROLE_DOCTOR)): ?>
        <a href="<?php echo BASE_URL; ?>prescription/create" class="btn btn-primary">
            <i class="fas fa-plus"></i> Create prescription
        </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Creation date</th>
                    <th>Medicine count</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prescriptions as $index => $p): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($p->patient_name); ?></td>
                        <td><?php echo htmlspecialchars($p->doctor_name); ?></td>
                        <td><?php echo date('Y-m-d H:i', strtotime($p->created_at)); ?></td>
                        <td><?php echo $p->items_count; ?></td>
                        <td>
                            <?php if ($p->status == STATUS_PENDING): ?>
                                <span class="badge badge-warning">Pending</span>
                            <?php elseif ($p->status == STATUS_DISPENSED): ?>
                                <span class="badge badge-success">Dispensed</span>
                            <?php elseif ($p->status == STATUS_CANCELLED): ?>
                                <span class="badge badge-danger">Cancelled</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo BASE_URL; ?>prescription/views/<?php echo $p->id; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <?php if ($p->status == STATUS_PENDING && Auth::has_role(ROLE_PHARMACIST)): ?>
                                <button onclick="dispensePrescription(<?php echo $p->id; ?>)" class="btn btn-sm btn-success">
                                    <i class="fas fa-check"></i> Dispense
                                </button>
                            <?php endif; ?>
                            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR])): ?>
                                <a href="<?php echo BASE_URL; ?>prescription/print/<?php echo $p->id; ?>" class="btn btn-sm btn-secondary" target="_blank">
                                    <i class="fas fa-print"></i> Print
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function dispensePrescription(id) {
        if (!confirm('Are you sure you want to dispense this prescription?')) {
            return;
        }

        fetch('<?php echo BASE_URL; ?>pharmacy/dispense/' + id, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '<?php echo csrf_token() ?>'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                    showNotification('Prescription dispensed successfully');
                } else {
                    showNotification('Error: ' + data.error, 'error');
                }
            });
    }
</script>