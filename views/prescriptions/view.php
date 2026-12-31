<div class="page-header">
    <h1>Prescription details</h1>
    <div>
        <a href="<?php echo BASE_URL; ?>prescription/list" class="btn btn-secondary">
            <i class="fas fa-arrow-right"></i> Back
        </a>
        <?php if ($prescription->status == STATUS_PENDING && Auth::has_role(ROLE_PHARMACIST)): ?>
            <button onclick="dispensePrescription(<?php echo $prescription->id; ?>)" class="btn btn-success">
                <i class="fas fa-check"></i> Dispense prescription
            </button>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>prescription/print/<?php echo $prescription->id; ?>" class="btn btn-secondary" target="_blank">
            <i class="fas fa-print"></i> Print
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h3>Patient information</h3>
        <table class="table details-table">
            <tr>
                <th width="200">Name</th>
                <td><?php echo htmlspecialchars($prescription->patient_name); ?></td>
            </tr>
            <tr>
                <th>ID number</th>
                <td><?php echo htmlspecialchars($prescription->patient_national_id ?? '-'); ?></td>
            </tr>
        </table>

        <h3>Prescription information</h3>
        <table class="table details-table">
            <tr>
                <th width="200">Doctor</th>
                <td><?php echo htmlspecialchars($prescription->doctor_name); ?></td>
            </tr>
            <tr>
                <th>Creation date</th>
                <td><?php echo date('Y-m-d H:i', strtotime($prescription->created_at)); ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td>
                    <?php if ($prescription->status == STATUS_PENDING): ?>
                        <span class="badge badge-warning">Pending</span>
                    <?php elseif ($prescription->status == STATUS_DISPENSED): ?>
                        <span class="badge badge-success">Dispensed</span>
                        <br>
                        <small>by: <?php echo htmlspecialchars($prescription->dispensed_by_name); ?> on <?php echo date('Y-m-d H:i', strtotime($prescription->dispensed_at)); ?></small>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <h3>Medicines</h3>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Dosage</th>
                    <th>Quantity</th>
                    <th>Instructions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prescription->items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item->medicine_name); ?></td>
                        <td><?php echo htmlspecialchars($item->dosage ?? '-'); ?></td>
                        <td><?php echo $item->quantity; ?></td>
                        <td><?php echo htmlspecialchars($item->instructions ?? '-'); ?></td>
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

        fetch('<?php echo BASE_URL; ?>pharmacy/dispense/' + id , {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN':'<?php echo csrf_token()?>'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Prescription dispensed successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            });
    }
</script>