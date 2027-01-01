<!-- views/control/departments.php -->
<div class="staff-container">
    <div class="page-header">
        <div>
            <h1>Departments</h1>
            <p class="subtitle">Clinical and service departments for this facility</p>
        </div>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <div class="card" style="margin-bottom:18px;">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/storeDepartment" class="inline-form">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" placeholder="Department name" required maxlength="150">
                <input type="text" name="code" placeholder="Code (optional)" maxlength="50">
                <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Add department</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead><tr><th>Name</th><th>Code</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($departments as $d): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($d->name); ?></strong></td>
                            <td><?php echo htmlspecialchars($d->code ?? '-'); ?></td>
                            <td>
                                <?php if ($d->is_active): ?><span class="badge badge-success">Active</span>
                                <?php else: ?><span class="badge badge-danger">Inactive</span><?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="<?php echo BASE_URL; ?>control/toggleDepartment/<?php echo $d->id; ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn-sm <?php echo $d->is_active ? 'btn-danger' : 'btn-success'; ?>">
                                        <?php echo $d->is_active ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.staff-container { max-width: 900px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.inline-form { display: flex; gap: 10px; }
.inline-form input { flex: 1; padding: 10px; border: 1px solid #ced4da; border-radius: 8px; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; }
.btn-sm { border: none; cursor: pointer; padding: 5px 10px; border-radius: 6px; font-size: 12px; }
.btn-danger { background: #dc3545; color: #fff; }
.btn-success { background: #28a745; color: #fff; }
.table { width: 100%; border-collapse: collapse; }
.table th, .table td { text-align: left; padding: 10px 14px; border-bottom: 1px solid #eef1f4; }
.badge-success { background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-danger { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
</style>
