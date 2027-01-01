<!-- views/control/staff-create.php -->
<div class="staff-container">
    <div class="page-header">
        <div>
            <h1>New staff account</h1>
            <p class="subtitle">Create a login and assign roles</p>
        </div>
        <a href="<?php echo BASE_URL; ?>control/staff" class="btn-back"><i class="fas fa-arrow-left"></i> Staff list</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/storeStaff">
                <?php echo csrf_field(); ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Full name *</label>
                        <input type="text" name="name" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required maxlength="150">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label>Temporary password *</label>
                        <input type="password" name="password" required minlength="8">
                        <small class="muted">Minimum 8 characters. Ask the user to change it on first login.</small>
                    </div>
                </div>
                <div class="form-group">
                    <label>Roles *</label>
                    <div class="role-checks">
                        <?php foreach ($roles as $r): ?>
                            <label class="role-check">
                                <input type="checkbox" name="roles[]" value="<?php echo (int)$r->id; ?>">
                                <?php echo htmlspecialchars($r->name); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-user-plus"></i> Create account</button>
            </form>
        </div>
    </div>
</div>

<style>
.staff-container { max-width: 760px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; }
.form-group input[type=text], .form-group input[type=email], .form-group input[type=password] {
    width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 8px; box-sizing: border-box;
}
.role-checks { display: flex; flex-wrap: wrap; gap: 10px; }
.role-check { background: #f1f3f5; padding: 8px 14px; border-radius: 8px; cursor: pointer; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; }
.muted { color: #6c757d; font-size: 12px; }
</style>
