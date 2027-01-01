<!-- views/notify/list.php -->
<div class="notif-container">
    <div class="page-header">
        <div>
            <h1>Notifications</h1>
            <p class="subtitle">Unread alerts for you and your roles</p>
        </div>
        <?php if (!empty($notifications)): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>notify/readAll">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn-back">Mark all read</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <?php if (empty($notifications)): ?>
                <p class="empty-cell">You're all caught up.</p>
            <?php else: ?>
                <ul class="notif-list">
                    <?php foreach ($notifications as $n): ?>
                        <li class="notif notif-<?php echo htmlspecialchars($n->type); ?>">
                            <div>
                                <strong><?php echo htmlspecialchars($n->title); ?></strong>
                                <?php if ($n->body): ?><p><?php echo htmlspecialchars($n->body); ?></p><?php endif; ?>
                                <small class="muted"><?php echo date('d M Y H:i', strtotime($n->created_at)); ?></small>
                            </div>
                            <div class="notif-actions">
                                <?php if ($n->link): ?>
                                    <a href="<?php echo BASE_URL . htmlspecialchars($n->link); ?>" class="btn-sm btn-primary">Open</a>
                                <?php endif; ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>notify/read/<?php echo $n->id; ?>" style="display:inline">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn-sm btn-muted btn-plain">Dismiss</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.notif-container { max-width: 800px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
.notif-list { list-style: none; margin: 0; padding: 0; }
.notif { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #eef1f4; }
.notif p { margin: 4px 0; font-size: 14px; color: #495057; }
.notif-warning { background: #fff8e6; }
.notif-actions { display: flex; gap: 8px; flex-shrink: 0; }
.btn-sm { text-decoration: none; padding: 6px 12px; border-radius: 6px; font-size: 12px; }
.btn-primary { background: #0066cc; color: #fff; }
.btn-muted { background: #e9ecef; color: #495057; }
.btn-plain { border: none; cursor: pointer; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
</style>
