<!-- views/control/change-password.php -->
<div class="staff-container">
    <div class="page-header">
        <div>
            <h1>Change my password</h1>
            <p class="subtitle">Update your own login password</p>
        </div>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/updatePassword">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label>Current password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>New password (min 8 characters)</label>
                    <input type="password" name="new_password" required minlength="8">
                </div>
                <div class="form-group">
                    <label>Confirm new password</label>
                    <input type="password" name="confirm_password" required minlength="8">
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-key"></i> Update password</button>
            </form>
        </div>
    </div>
</div>

<style>
.staff-container { max-width: 520px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; }
.form-group input { width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 8px; box-sizing: border-box; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; }
</style>
