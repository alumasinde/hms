<!-- views/insurance/insurers.php -->
<?php
$payerLabels = ['sha' => 'SHA (national)', 'private' => 'Private', 'corporate' => 'Corporate', 'county' => 'County'];
$payerBadge = ['sha' => 'badge-success', 'private' => 'badge-primary', 'corporate' => 'badge-info', 'county' => 'badge-warning'];
?>
<div class="ins-container">
    <div class="page-header">
        <div>
            <h1>Insurers &amp; payers</h1>
            <p class="subtitle">SHA and private insurance schemes</p>
        </div>
        <div class="header-actions">
            <a href="<?php echo BASE_URL; ?>insurance/assign" class="btn-alt"><i class="fas fa-user-plus"></i> Assign scheme</a>
            <a href="<?php echo BASE_URL; ?>insurance/claims" class="btn-alt"><i class="fas fa-file-invoice"></i> Claims</a>
        </div>
    </div>

    <?php if (Auth::has_role(ROLE_ADMIN)): ?>
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-plus"></i> Add insurer</h3></div>
            <div class="card-body">
                <form method="POST" action="<?php echo BASE_URL; ?>insurance/storeInsurer" class="add-form">
                    <?php echo csrf_field(); ?>
                    <input type="text" name="name" placeholder="Insurer name" required>
                    <select name="payer_type">
                        <?php foreach ($payerLabels as $k => $v): ?>
                            <option value="<?php echo $k; ?>"><?php echo $v; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="contact_phone" placeholder="Phone" maxlength="20">
                    <input type="email" name="contact_email" placeholder="Email" maxlength="150">
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Add</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Name</th><th>Type</th><th>Phone</th><th>Email</th><th>Status</th><?php if (Auth::has_role(ROLE_ADMIN)): ?><th></th><?php endif; ?></tr>
                </thead>
                <tbody>
                    <?php foreach ($insurers as $ins): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($ins->name); ?></strong></td>
                            <td><span class="badge <?php echo $payerBadge[$ins->payer_type]; ?>"><?php echo $payerLabels[$ins->payer_type]; ?></span></td>
                            <td><?php echo htmlspecialchars($ins->contact_phone ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($ins->contact_email ?? '-'); ?></td>
                            <td><?php echo $ins->is_active ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>'; ?></td>
                            <?php if (Auth::has_role(ROLE_ADMIN)): ?>
                                <td>
                                    <form method="POST" action="<?php echo BASE_URL; ?>insurance/updateInsurer/<?php echo $ins->id; ?>" class="inline-edit">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="name" value="<?php echo htmlspecialchars($ins->name); ?>">
                                        <input type="hidden" name="is_active" value="<?php echo $ins->is_active ? 0 : 1; ?>">
                                        <button type="submit" class="btn-sm <?php echo $ins->is_active ? 'btn-danger' : 'btn-success'; ?>">
                                            <?php echo $ins->is_active ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.ins-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.header-actions { display: flex; gap: 8px; }
.btn-alt { padding: 10px 16px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; font-size: 14px; }
.add-form { display: flex; gap: 10px; flex-wrap: wrap; }
.add-form input, .add-form select { padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; }
.add-form input[name=name] { flex: 1; min-width: 180px; }
.btn-submit { padding: 9px 18px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.inline-edit { margin: 0; }
.btn-sm { border: none; cursor: pointer; padding: 5px 10px; border-radius: 6px; font-size: 12px; }
.btn-danger { background: #dc3545; color: #fff; }
.btn-success { background: #28a745; color: #fff; }
</style>
