<!-- views/control/api-tokens.php -->
<div class="staff-container">
    <div class="page-header">
        <div>
            <h1>API Tokens</h1>
            <p class="subtitle">Bearer tokens for the /api/v1 REST API used by integrations</p>
        </div>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <div class="card" style="margin-bottom:18px;">
        <div class="card-body">
            <h3 style="margin-top:0">Issue a new token</h3>
            <form method="POST" action="<?php echo BASE_URL; ?>control/storeApiToken">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <input type="text" name="name" placeholder="Token name (e.g. Mobile app, Lab analyzer)" required maxlength="100">
                    <select name="user_id" required>
                        <option value="">Act as user...</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?php echo $u->id; ?>"><?php echo htmlspecialchars($u->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="rate_limit" placeholder="Requests/min (default 240)" min="1">
                    <input type="date" name="expires_at" title="Expiry date (optional)">
                </div>
                <details style="margin:10px 0">
                    <summary>Limit to specific permissions (optional)</summary>
                    <div class="scope-grid">
                        <?php foreach ($permissions as $p): ?>
                            <label><input type="checkbox" name="scopes[]" value="<?php echo htmlspecialchars($p->key_name); ?>">
                                <?php echo htmlspecialchars($p->key_name); ?></label>
                        <?php endforeach; ?>
                    </div>
                    <p class="hint">If none are selected, the token inherits all of the user's permissions.</p>
                </details>
                <button type="submit" class="btn-primary"><i class="fas fa-key"></i> Create token</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Name</th><th>User</th><th>Prefix</th><th>Scopes</th><th>Last used</th><th>Expires</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($tokens as $t): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($t->name); ?></strong></td>
                            <td><?php echo htmlspecialchars($t->user_name); ?></td>
                            <td><code><?php echo htmlspecialchars($t->token_prefix); ?>...</code></td>
                            <td>
                                <?php
                                $sc = $t->scopes ? json_decode($t->scopes, true) : null;
                                echo $sc ? count($sc) . ' scope(s)' : 'full';
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($t->last_used_at ?? 'never'); ?></td>
                            <td><?php echo htmlspecialchars($t->expires_at ?? '-'); ?></td>
                            <td>
                                <?php if ($t->revoked_at): ?>
                                    <span class="badge badge-danger">Revoked</span>
                                <?php elseif ($t->expires_at && strtotime($t->expires_at) < time()): ?>
                                    <span class="badge badge-danger">Expired</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Active</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$t->revoked_at): ?>
                                    <form method="POST" action="<?php echo BASE_URL; ?>control/revokeApiToken/<?php echo $t->id; ?>"
                                          style="display:inline" onsubmit="return confirm('Revoke this token?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn-sm btn-danger">Revoke</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($tokens)): ?>
                        <tr><td colspan="8" style="text-align:center;color:#6c757d">No tokens issued yet</td></tr>
                    <?php endif; ?>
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
.form-grid { display: grid; grid-template-columns: 2fr 1.5fr 1fr 1fr; gap: 10px; }
.form-grid input, .form-grid select { padding: 10px; border: 1px solid #ced4da; border-radius: 8px; }
.scope-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px; padding: 10px 0; }
.hint { color: #6c757d; font-size: 12px; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; }
.btn-sm { border: none; cursor: pointer; padding: 5px 10px; border-radius: 6px; font-size: 12px; }
.btn-danger { background: #dc3545; color: #fff; }
.table { width: 100%; border-collapse: collapse; font-size: 14px; }
.table th, .table td { text-align: left; padding: 10px 14px; border-bottom: 1px solid #eef1f4; }
.badge-success { background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-danger { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
</style>
