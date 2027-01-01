<!-- views/control/activity-log.php -->
<div class="log-container">
    <div class="page-header">
        <div>
            <h1>Activity log</h1>
            <p class="subtitle">Recent actions performed in the system</p>
        </div>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>When</th><th>User</th><th>Action</th><th>Description</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="5" class="empty-cell">No activity recorded yet</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td><?php echo date('d M Y H:i', strtotime($l->created_at)); ?></td>
                                <td><?php echo htmlspecialchars($l->user_name ?? 'System'); ?></td>
                                <td><strong><?php echo htmlspecialchars($l->action); ?></strong></td>
                                <td><?php echo htmlspecialchars($l->description ?? ''); ?></td>
                                <td><small class="muted"><?php echo htmlspecialchars($l->ip_address ?? ''); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php require VIEWS_PATH . 'partials' . DS . 'pagination.php'; ?>
        </div>
    </div>
</div>

<style>
.log-container { max-width: 1100px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
</style>
