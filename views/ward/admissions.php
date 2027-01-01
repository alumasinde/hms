<!-- views/ward/admissions.php -->
<div class="ward-container">
    <div class="page-header">
        <div>
            <h1>Admission history</h1>
            <p class="subtitle">Recent inpatient admissions and discharges</p>
        </div>
        <a href="<?php echo BASE_URL; ?>ward/board" class="btn-back"><i class="fas fa-arrow-left"></i> Ward board</a>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead><tr><th>Patient</th><th>Bed</th><th>Admitted</th><th>By</th><th>Status</th><th>Discharged</th></tr></thead>
                <tbody>
                    <?php if (empty($admissions)): ?>
                        <tr><td colspan="6" class="empty-cell">No admissions yet</td></tr>
                    <?php else: ?>
                        <?php foreach ($admissions as $a): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($a->patient_name); ?><br>
                                    <small class="muted"><?php echo htmlspecialchars($a->patient_no ?? ''); ?></small></td>
                                <td><?php echo htmlspecialchars($a->ward_name . ' / ' . $a->bed_label); ?></td>
                                <td><?php echo date('d M Y H:i', strtotime($a->admitted_at)); ?></td>
                                <td><?php echo htmlspecialchars($a->admitted_by_name ?? '-'); ?></td>
                                <td><?php echo ucfirst($a->status); ?></td>
                                <td><?php echo $a->discharged_at ? date('d M Y H:i', strtotime($a->discharged_at)) : '-'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.ward-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.table { width: 100%; border-collapse: collapse; }
.table th, .table td { text-align: left; padding: 10px 14px; border-bottom: 1px solid #eef1f4; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
</style>
