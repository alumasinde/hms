<!-- views/control/roles.php -->
<div class="roles-container">
    <div class="page-header">
        <div>
            <h1>Roles &amp; permissions</h1>
            <p class="subtitle">What each role is allowed to do. Changes apply immediately on next login/page load.</p>
        </div>
        <a href="<?php echo BASE_URL; ?>control/staff" class="btn-back"><i class="fas fa-users"></i> Staff list</a>
    </div>

    <?php if ($msg = Session::flash('success')): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <?php if ($msg = Session::flash('error')): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <?php foreach ($roles as $role): ?>
    <div class="card role-card">
        <div class="card-header role-head" onclick="this.parentElement.classList.toggle('open')">
            <h3>
                <i class="fas fa-user-tag"></i> <?php echo htmlspecialchars($role->name); ?>
                <span class="perm-count"><?php echo count($assigned[$role->id] ?? []); ?> permissions</span>
            </h3>
            <i class="fas fa-chevron-down chev"></i>
        </div>
        <div class="card-body role-body">
            <?php if ($role->name === 'Admin'): ?>
                <p class="muted"><i class="fas fa-lock"></i> The Admin role always has every permission and cannot be edited.</p>
            <?php else: ?>
            <form method="POST" action="<?php echo BASE_URL; ?>control/saveRolePermissions/<?php echo $role->id; ?>">
                <?php echo CSRF::field(); ?>
                <div class="perm-grid">
                    <?php foreach ($permissions as $perm): ?>
                        <label class="perm-item">
                            <input type="checkbox" name="permissions[]" value="<?php echo $perm->id; ?>"
                                <?php echo !empty($assigned[$role->id][$perm->id]) ? 'checked' : ''; ?>>
                            <span>
                                <strong><?php echo htmlspecialchars($perm->key_name); ?></strong><br>
                                <small class="muted"><?php echo htmlspecialchars($perm->description ?? ''); ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="role-actions">
                    <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save <?php echo htmlspecialchars($role->name); ?></button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<style>
.roles-container { max-width: 1000px; margin: 0 auto; padding: 25px; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 24px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { background: #6c757d; color: #fff; padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 14px; }
.role-card { margin-bottom: 14px; }
.role-head { cursor: pointer; display: flex; justify-content: space-between; align-items: center; }
.role-head h3 { margin: 0; font-size: 16px; }
.perm-count { font-size: 12px; color: #6c757d; font-weight: 400; margin-left: 8px; }
.role-head .chev { color: #6c757d; transition: transform .2s; }
.role-card .role-body { display: none; }
.role-card.open .role-body { display: block; }
.role-card.open .chev { transform: rotate(180deg); }
.perm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px; }
.perm-item { display: flex; gap: 10px; align-items: flex-start; padding: 10px 12px; border: 1px solid #e2e8ef; border-radius: 8px; cursor: pointer; }
.perm-item:hover { background: #f7fafe; border-color: #b9d4f0; }
.perm-item input { margin-top: 3px; }
.role-actions { margin-top: 14px; }
.muted { color: #6c757d; }
</style>
