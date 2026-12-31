<!-- views/queue/board.php -->
<?php
$stages = ['registration', 'triage', 'consultation', 'laboratory', 'radiology', 'pharmacy', 'billing', 'checkout'];
$stageLabels = [
    'registration' => 'Registration', 'triage' => 'Triage', 'consultation' => 'Consultation',
    'laboratory' => 'Laboratory', 'radiology' => 'Radiology', 'pharmacy' => 'Pharmacy',
    'billing' => 'Billing', 'checkout' => 'Checkout'
];
$priorityBadge = ['emergency' => 'badge-danger', 'urgent' => 'badge-warning', 'normal' => 'badge-info'];
$statusBadge = [
    'waiting' => 'badge-warning', 'called' => 'badge-info', 'in-progress' => 'badge-primary',
    'done' => 'badge-success', 'skipped' => 'badge-danger', 'cancelled' => 'badge-danger'
];
?>
<div class="queue-container">
    <div class="page-header">
        <div>
            <h1>OPD Queue</h1>
            <p class="subtitle">Live patient queue for <?php echo htmlspecialchars($date); ?></p>
        </div>
        <div class="header-actions">
            <form method="GET" action="" class="date-filter">
                <input type="hidden" name="url" value="queue/board">
                <input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>">
                <?php if ($stage): ?><input type="hidden" name="stage" value="<?php echo htmlspecialchars($stage); ?>"><?php endif; ?>
                <button type="submit" class="btn-filter"><i class="fas fa-calendar"></i> Go</button>
            </form>
            <button class="btn-refresh" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>

    <div class="filter-tabs">
        <a href="<?php echo BASE_URL; ?>queue/board?date=<?php echo $date; ?>"
           class="filter-btn <?php echo !$stage ? 'active' : ''; ?>">All stages</a>
        <?php foreach ($stages as $s): ?>
            <a href="<?php echo BASE_URL; ?>queue/board?date=<?php echo $date; ?>&stage=<?php echo $s; ?>"
               class="filter-btn <?php echo $stage === $s ? 'active' : ''; ?>">
                <?php echo $stageLabels[$s]; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Patient</th>
                        <th>Stage</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Called by</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($entries)): ?>
                        <tr><td colspan="7" class="empty-cell">The queue is empty</td></tr>
                    <?php else: ?>
                        <?php foreach ($entries as $e): ?>
                            <tr>
                                <td><strong><?php echo $e->queue_no; ?></strong></td>
                                <td>
                                    <?php echo htmlspecialchars($e->patient_name); ?><br>
                                    <small class="muted"><?php echo htmlspecialchars($e->patient_no ?? ''); ?></small>
                                </td>
                                <td><?php echo $stageLabels[$e->stage] ?? $e->stage; ?></td>
                                <td><span class="badge <?php echo $priorityBadge[$e->priority] ?? 'badge-info'; ?>"><?php echo ucfirst($e->priority); ?></span></td>
                                <td><span class="badge <?php echo $statusBadge[$e->status] ?? 'badge-info'; ?>"><?php echo ucfirst($e->status); ?></span></td>
                                <td><?php echo htmlspecialchars($e->called_by_name ?? '-'); ?></td>
                                <td class="actions-cell">
                                    <?php if ($e->status === 'waiting'): ?>
                                        <a href="<?php echo BASE_URL; ?>queue/call/<?php echo $e->id; ?>" class="btn-sm btn-primary" title="Call"><i class="fas fa-bullhorn"></i> Call</a>
                                        <a href="<?php echo BASE_URL; ?>queue/skip/<?php echo $e->id; ?>" class="btn-sm btn-danger" title="Skip"><i class="fas fa-forward"></i></a>
                                    <?php elseif ($e->status === 'called'): ?>
                                        <?php if ($e->stage === 'triage' && $e->visit_id): ?>
                                            <a href="<?php echo BASE_URL; ?>visit/triage/<?php echo $e->visit_id; ?>" class="btn-sm btn-success"><i class="fas fa-heartbeat"></i> Triage</a>
                                        <?php elseif ($e->stage === 'consultation' && $e->visit_id): ?>
                                            <a href="<?php echo BASE_URL; ?>visit/views/<?php echo $e->visit_id; ?>" class="btn-sm btn-success"><i class="fas fa-stethoscope"></i> Consult</a>
                                        <?php else: ?>
                                            <a href="<?php echo BASE_URL; ?>queue/start/<?php echo $e->id; ?>" class="btn-sm btn-success"><i class="fas fa-play"></i> Start</a>
                                        <?php endif; ?>
                                        <a href="<?php echo BASE_URL; ?>queue/skip/<?php echo $e->id; ?>" class="btn-sm btn-danger"><i class="fas fa-forward"></i></a>
                                    <?php elseif ($e->status === 'in-progress'): ?>
                                        <a href="<?php echo BASE_URL; ?>queue/complete/<?php echo $e->id; ?>" class="btn-sm btn-success"><i class="fas fa-check"></i> Done</a>
                                    <?php elseif ($e->status === 'skipped'): ?>
                                        <a href="<?php echo BASE_URL; ?>queue/recall/<?php echo $e->id; ?>" class="btn-sm btn-primary"><i class="fas fa-undo"></i> Recall</a>
                                    <?php endif; ?>
                                    <?php if (in_array($e->status, ['waiting','called','in-progress','skipped']) && $e->visit_id): ?>
                                        <form method="POST" action="<?php echo BASE_URL; ?>queue/transfer/<?php echo $e->id; ?>" class="transfer-form">
                                            <?php echo CSRF::field(); ?>
                                            <select name="stage" onchange="this.form.submit()" title="Move to stage">
                                                <option value="">Move to…</option>
                                                <?php foreach ($stages as $s): if ($s === $e->stage) continue; ?>
                                                    <option value="<?php echo $s; ?>"><?php echo $stageLabels[$s]; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.queue-container { max-width: 1200px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.header-actions { display: flex; gap: 10px; align-items: center; }
.date-filter { display: flex; gap: 8px; }
.date-filter input { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 8px; }
.btn-filter, .btn-refresh { padding: 8px 16px; border: none; border-radius: 8px; background: #0066cc; color: #fff; cursor: pointer; font-size: 14px; }
.btn-refresh { background: #6c757d; }
.filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
.filter-btn { padding: 7px 14px; border-radius: 20px; background: #e9ecef; color: #495057; text-decoration: none; font-size: 13px; }
.filter-btn.active { background: #0066cc; color: #fff; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.actions-cell { white-space: nowrap; }
.actions-cell .btn-sm { margin-right: 4px; text-decoration: none; }
.transfer-form { display: inline-block; margin-left: 6px; }
.transfer-form select { padding: 6px 10px; border: 1px solid #ced4da; border-radius: 6px; font-size: 12px; color: #495057; background: #fff; cursor: pointer; }
.transfer-form select:hover { border-color: #0066cc; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }
</style>
