<!-- views/radiology/view.php -->
<?php
$statusBadge = [
    'requested' => 'badge-warning', 'scheduled' => 'badge-info', 'scanning' => 'badge-primary',
    'reported' => 'badge-info', 'verified' => 'badge-success', 'cancelled' => 'badge-danger'
];
?>
<div class="order-container">
    <div class="page-header">
        <div>
            <h1><?php echo htmlspecialchars($order->order_no); ?></h1>
            <p class="subtitle">
                <?php echo strtoupper($order->modality); ?> · <?php echo htmlspecialchars($order->body_part); ?>
                · <span class="badge <?php echo $statusBadge[$order->status]; ?>"><?php echo ucfirst($order->status); ?></span>
            </p>
        </div>
        <a href="<?php echo BASE_URL; ?>radiology/list" class="btn-back"><i class="fas fa-arrow-left"></i> Worklist</a>
    </div>

    <div class="card" style="margin-bottom:16px;">
        <div class="card-body">
            <dl class="facts">
                <dt>Patient</dt><dd><?php echo htmlspecialchars($order->patient_name); ?> (<?php echo htmlspecialchars($order->patient_no ?? ''); ?>)</dd>
                <dt>Ordered by</dt><dd><?php echo htmlspecialchars($order->ordered_by_name ?? '-'); ?></dd>
                <dt>Priority</dt><dd><?php echo strtoupper($order->priority); ?></dd>
                <?php if ($order->clinical_question): ?><dt>Clinical question</dt><dd><?php echo htmlspecialchars($order->clinical_question); ?></dd><?php endif; ?>
                <?php if ($order->scheduled_for): ?><dt>Scheduled</dt><dd><?php echo date('d M Y H:i', strtotime($order->scheduled_for)); ?></dd><?php endif; ?>
                <?php if ($order->report_text): ?>
                    <dt>Report</dt><dd class="report"><?php echo nl2br(htmlspecialchars($order->report_text)); ?></dd>
                    <dt>Reported by</dt><dd><?php echo htmlspecialchars($order->reported_by_name ?? '-'); ?> · <?php echo $order->reported_at ?? ''; ?></dd>
                    <?php if ($order->verified_at): ?><dt>Verified by</dt><dd><?php echo htmlspecialchars($order->verified_by_name ?? '-'); ?> · <?php echo $order->verified_at; ?></dd><?php endif; ?>
                <?php endif; ?>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if ($order->status === 'requested'): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>radiology/schedule/<?php echo $order->id; ?>" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <input type="datetime-local" name="scheduled_for" required>
                    <button type="submit" class="btn-primary">Schedule</button>
                </form>
                <form method="POST" action="<?php echo BASE_URL; ?>radiology/startScan/<?php echo $order->id; ?>" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-primary">Start scan now</button>
                </form>
            <?php elseif ($order->status === 'scheduled'): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>radiology/startScan/<?php echo $order->id; ?>" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-primary">Start scan</button>
                </form>
            <?php elseif (in_array($order->status, ['scanning', 'reported'], true)): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>radiology/saveReport/<?php echo $order->id; ?>">
                    <?php echo csrf_field(); ?>
                    <label>Report</label>
                    <textarea name="report_text" required placeholder="Findings and impression"><?php echo htmlspecialchars($order->report_text ?? ''); ?></textarea>
                    <button type="submit" class="btn-primary">Save report</button>
                </form>
            <?php endif; ?>

            <?php if ($order->status === 'reported' && Auth::can('verify_imaging')): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>radiology/verify/<?php echo $order->id; ?>" class="inline-form">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-success">Verify report</button>
                </form>
            <?php endif; ?>

            <?php if (!in_array($order->status, ['verified', 'cancelled'], true)): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>radiology/cancel/<?php echo $order->id; ?>" class="inline-form"
                      onsubmit="return confirm('Cancel this order?')">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-danger">Cancel order</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.order-container { max-width: 800px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.facts { display: grid; grid-template-columns: 160px 1fr; gap: 8px; margin: 0; }
.facts dt { font-weight: 600; color: #495057; }
.facts dd { margin: 0; }
.report { background: #f8f9fa; padding: 10px; border-radius: 8px; }
.inline-form { display: inline-flex; gap: 10px; margin: 6px 10px 6px 0; align-items: center; }
.inline-form input { padding: 9px; border: 1px solid #ced4da; border-radius: 8px; }
label { display: block; font-weight: 600; margin: 10px 0 5px; }
textarea { width: 100%; min-height: 120px; padding: 10px; border: 1px solid #ced4da; border-radius: 8px; box-sizing: border-box; }
.btn-primary, .btn-success, .btn-danger { border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; color: #fff; }
.btn-primary { background: #0066cc; } .btn-success { background: #28a745; } .btn-danger { background: #dc3545; }
.badge-warning { background: #fff3cd; color: #856404; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-info { background: #17a2b8; color: #fff; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-primary { background: #0066cc; color: #fff; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-success { background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.badge-danger { background: #f8d7da; color: #721c24; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
</style>
