<!-- views/control/webhooks.php -->
<div class="staff-container">
    <div class="page-header">
        <div>
            <h1>Webhooks</h1>
            <p class="subtitle">Signed HTTP callbacks for external integrations</p>
        </div>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <div class="card" style="margin-bottom:18px;">
        <div class="card-body">
            <h3 style="margin-top:0">Register an endpoint</h3>
            <form method="POST" action="<?php echo BASE_URL; ?>control/storeWebhook">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <input type="url" name="url" placeholder="https://example.org/hook" required maxlength="500">
                    <input type="text" name="secret" placeholder="Signing secret (optional)" maxlength="120">
                </div>
                <div class="scope-grid">
                    <?php foreach ($events as $ev): ?>
                        <label><input type="checkbox" name="events[]" value="<?php echo htmlspecialchars($ev); ?>">
                            <?php echo htmlspecialchars($ev); ?></label>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-plug"></i> Add endpoint</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead><tr><th>URL</th><th>Events</th><th>Deliveries</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($endpoints as $e): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($e->url); ?></code></td>
                            <td><?php echo count(json_decode($e->events, true) ?: []); ?> event(s)</td>
                            <td><?php echo (int)$e->delivered; ?>/<?php echo (int)$e->deliveries; ?></td>
                            <td>
                                <?php if ($e->is_active): ?><span class="badge badge-success">Active</span>
                                <?php else: ?><span class="badge badge-danger">Paused</span><?php endif; ?>
                            </td>
                            <td style="white-space:nowrap">
                                <form method="POST" action="<?php echo BASE_URL; ?>control/toggleWebhook/<?php echo $e->id; ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn-sm btn-muted"><?php echo $e->is_active ? 'Pause' : 'Resume'; ?></button>
                                </form>
                                <form method="POST" action="<?php echo BASE_URL; ?>control/deleteWebhook/<?php echo $e->id; ?>" style="display:inline"
                                      onsubmit="return confirm('Delete this endpoint?')">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($endpoints)): ?>
                        <tr><td colspan="5" style="text-align:center;color:#6c757d">No endpoints registered</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p class="hint">Deliveries are POSTed JSON signed with <code>X-HIMS-Signature</code> (HMAC-SHA256 of the body)
    when a secret is set. The cron runner (<code>php cron.php</code>) retries failed deliveries.</p>
</div>

<style>
.staff-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.form-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 10px; margin-bottom: 10px; }
.form-grid input { padding: 10px; border: 1px solid #ced4da; border-radius: 8px; }
.scope-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px; padding: 10px 0; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; }
.btn-sm { border: none; cursor: pointer; padding: 5px 10px; border-radius: 6px; font-size: 12px; }
.btn-danger { background: #dc3545; color: #fff; }
.btn-muted { background: #e9ecef; color: #495057; }
.table { width: 100%; border-collapse: collapse; font-size: 14px; }
.table th, .table td { text-align: left; padding: 10px 14px; border-bottom: 1px solid #eef1f4; }
.badge-success { background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-danger { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.hint { color: #6c757d; font-size: 13px; }
</style>
