<!-- views/control/staff.php -->
<div class="staff-container">
    <div class="page-header">
        <div>
            <h1>Staff &amp; roles</h1>
            <p class="subtitle">Manage user accounts and their access</p>
        </div>
        <div>
            <a href="<?php echo BASE_URL; ?>control/createStaff" class="btn-add"><i class="fas fa-user-plus"></i> New account</a>
            <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Phone</th><th>Roles</th><th>Last login</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $u): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($u->name); ?></strong>
                                <?php if ((int)$u->id === (int)Auth::id()): ?>
                                    <span class="mini-badge">you</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($u->email ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($u->phone ?? '-'); ?></td>
                            <td>
                                <?php foreach (explode(', ', $u->roles ?? '') as $role): ?>
                                    <?php if ($role): ?><span class="role-badge"><?php echo htmlspecialchars($role); ?></span><?php endif; ?>
                                <?php endforeach; ?>
                            </td>
                            <td><?php echo $u->last_login ? date('d M Y H:i', strtotime($u->last_login)) : 'Never'; ?></td>
                            <td>
                                <?php if ($u->is_active): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                <?php if ((int)$u->id !== (int)Auth::id()): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>control/toggleUser/<?php echo $u->id; ?>"
                                          onsubmit="return confirm('<?php echo $u->is_active ? 'Deactivate' : 'Activate'; ?> this account?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-sm <?php echo $u->is_active ? 'btn-danger' : 'btn-success'; ?>">
                                            <?php echo $u->is_active ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                    <form method="POST" action="<?php echo BASE_URL; ?>control/resetUserPassword/<?php echo $u->id; ?>"
                                          onsubmit="var p=this.password; if(!p.value||p.value.length<8){alert('Password must be 8+ characters');return false;} return confirm('Reset password for this account?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="password" name="password" placeholder="New password" class="pw-input" minlength="8">
                                        <button type="submit" class="btn-sm btn-warn">Reset PW</button>
                                    </form>
                                <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.staff-container { max-width: 1100px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.btn-add { padding: 8px 16px; background: #0066cc; color: #fff; border-radius: 8px; text-decoration: none; margin-right: 8px; }
.row-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.pw-input { width: 120px; padding: 5px 8px; border: 1px solid #ced4da; border-radius: 6px; font-size: 12px; }
.btn-warn { background: #ffc107; color: #1e2b37; }
.role-badge { display: inline-block; font-size: 11px; padding: 2px 8px; border-radius: 10px; background: #e7f3ff; color: #0066cc; margin-right: 4px; }
.mini-badge { display: inline-block; font-size: 10px; padding: 1px 6px; border-radius: 8px; background: #e9ecef; color: #495057; margin-left: 4px; }
.btn-sm { border: none; cursor: pointer; padding: 5px 10px; border-radius: 6px; font-size: 12px; }
.btn-danger { background: #dc3545; color: #fff; }
.btn-success { background: #28a745; color: #fff; }
</style>
