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

// group entries by stage for sectioned display
$byStage = [];
foreach ($entries as $e) {
    $byStage[$e->stage][] = $e;
}
$visibleStages = $stage ? [$stage] : $stages;
$baseQ = 'date=' . urlencode($date) . ($showAll ? '&all=1' : '');

// Render a one-button POST action (queue mutations must not use GET links)
function queueAction($action, $label, $btnClass, $icon, $confirm = null)
{
    $confirmAttr = $confirm ? ' onsubmit="return confirm(\'' . addslashes($confirm) . '\')"' : '';
    return '<form method="POST" action="' . BASE_URL . $action . '" style="display:inline"' . $confirmAttr . '>'
        . CSRF::field()
        . '<button type="submit" class="btn-sm ' . $btnClass . '"><i class="fas ' . $icon . '"></i> ' . $label . '</button>'
        . '</form>';
}
?>
<div class="queue-container">
    <div class="page-header">
        <div>
            <h1>OPD Queue</h1>
            <p class="subtitle">
                <?php echo $isToday ? 'Live patient queue' : 'Queue history'; ?> for <?php echo htmlspecialchars($date); ?>
                <span id="live-dot" class="live-dot" title="Auto-refreshing every 20s"></span>
            </p>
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

    <?php if ($myStage && $isToday): ?>
        <div class="station-banner" id="station-banner">
            <div class="station-info">
                <i class="fas fa-user-nurse"></i>
                <div>
                    <strong>Your station: <?php echo $stageLabels[$myStage]; ?></strong>
                    <span id="station-detail">
                        <?php
                        $mine = $counts[$myStage] ?? ['waiting' => 0, 'serving' => 0];
                        echo $mine['waiting'] . ' waiting' . ($mine['serving'] ? ', ' . $mine['serving'] . ' being served' : '');
                        ?>
                    </span>
                </div>
            </div>
            <div class="station-next" id="station-next">
                <?php if ($nextAtMine): ?>
                    <span>Next: <strong>#<?php echo $nextAtMine->queue_no; ?> <?php echo htmlspecialchars($nextAtMine->patient_name); ?></strong></span>
                    <form method="POST" action="<?php echo BASE_URL; ?>queue/callNext/<?php echo $myStage; ?>" style="display:inline">
                        <?php echo CSRF::field(); ?>
                        <button type="submit" class="btn-call-next"><i class="fas fa-bullhorn"></i> Call next</button>
                    </form>
                <?php else: ?>
                    <span class="muted">No one waiting</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="filter-tabs">
        <a href="<?php echo BASE_URL; ?>queue/board?<?php echo $baseQ; ?>&all_stages=1"
           class="filter-btn <?php echo !$stage ? 'active' : ''; ?>">All stages</a>
        <?php foreach ($stages as $s):
            $w = $counts[$s]['waiting'] ?? 0;
            $sv = $counts[$s]['serving'] ?? 0;
        ?>
            <a href="<?php echo BASE_URL; ?>queue/board?<?php echo $baseQ; ?>&stage=<?php echo $s; ?>"
               class="filter-btn <?php echo $stage === $s ? 'active' : ''; ?> <?php echo $myStage === $s ? 'mine' : ''; ?>">
                <?php echo $stageLabels[$s]; ?>
                <?php if ($w): ?><span class="tab-badge" data-count-stage="<?php echo $s; ?>"><?php echo $w; ?></span><?php endif; ?>
                <?php if ($sv): ?><span class="tab-badge serving"><i class="fas fa-play"></i><?php echo $sv; ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php foreach ($visibleStages as $s):
        $rows = $byStage[$s] ?? [];
        $servingHere = $serving[$s] ?? [];
        $waitingHere = $counts[$s]['waiting'] ?? 0;
        if (!$stage && empty($rows) && empty($servingHere)) continue;
    ?>
        <div class="stage-section" data-stage="<?php echo $s; ?>">
            <div class="stage-head">
                <h2>
                    <i class="fas fa-<?php
                        echo ['registration'=>'clipboard-list','triage'=>'heartbeat','consultation'=>'stethoscope',
                              'laboratory'=>'flask','radiology'=>'x-ray','pharmacy'=>'pills',
                              'billing'=>'file-invoice-dollar','checkout'=>'door-open'][$s] ?? 'circle';
                    ?>"></i>
                    <?php echo $stageLabels[$s]; ?>
                    <span class="stage-meta"><?php echo $waitingHere; ?> waiting</span>
                </h2>
                <div class="stage-head-right">
                    <?php foreach ($servingHere as $sv): ?>
                        <span class="serving-chip <?php echo $sv->status === 'in-progress' ? 'in-progress' : ''; ?>">
                            <i class="fas fa-<?php echo $sv->status === 'in-progress' ? 'play' : 'bullhorn'; ?>"></i>
                            #<?php echo $sv->queue_no; ?> <?php echo htmlspecialchars($sv->patient_name); ?>
                            <?php if ($sv->called_by_name): ?><em>(<?php echo htmlspecialchars($sv->called_by_name); ?>)</em><?php endif; ?>
                        </span>
                    <?php endforeach; ?>
                    <?php if ($waitingHere > 0 && Auth::can('manage_queue_' . $s)): ?>
                        <form method="POST" action="<?php echo BASE_URL; ?>queue/callNext/<?php echo $s; ?>" style="display:inline">
                            <?php echo CSRF::field(); ?>
                            <button type="submit" class="btn-call-next sm"><i class="fas fa-bullhorn"></i> Call next</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card stage-card">
                <div class="card-body" style="padding:0;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:60px;">No.</th>
                                <th>Patient</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Called by</th>
                                <th style="width:280px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rows)): ?>
                                <tr><td colspan="6" class="empty-cell">No patients at this stage</td></tr>
                            <?php else: ?>
                                <?php foreach ($rows as $e): ?>
                                    <tr class="row-<?php echo $e->status; ?>">
                                        <td><strong class="qno"><?php echo $e->queue_no; ?></strong></td>
                                        <td>
                                            <?php echo htmlspecialchars($e->patient_name); ?><br>
                                            <small class="muted"><?php echo htmlspecialchars($e->patient_no ?? ''); ?></small>
                                        </td>
                                        <td><span class="badge <?php echo $priorityBadge[$e->priority] ?? 'badge-info'; ?>"><?php echo ucfirst($e->priority); ?></span></td>
                                        <td><span class="badge <?php echo $statusBadge[$e->status] ?? 'badge-info'; ?>"><?php echo ucfirst($e->status); ?></span></td>
                                        <td><?php echo htmlspecialchars($e->called_by_name ?? '-'); ?></td>
                                        <td class="actions-cell">
                                            <?php
                                            $canAct = Auth::can('manage_queue_' . $e->stage);
                                            $workLabel = [
                                                'registration' => 'Register', 'triage' => 'Triage',
                                                'consultation' => 'Consult', 'laboratory' => 'Lab work',
                                                'radiology' => 'Lab work', 'pharmacy' => 'Dispense',
                                                'billing' => 'Invoice', 'checkout' => 'Discharge'
                                            ][$e->stage] ?? 'Open';
                                            ?>
                                            <?php if (!$canAct): ?>
                                                <span class="muted" title="You do not manage this stage"><i class="fas fa-lock"></i></span>
                                            <?php elseif ($e->status === 'waiting'): ?>
                                                <?php echo queueAction('queue/call/' . $e->id, 'Call', 'btn-primary', 'fa-bullhorn'); ?>
                                                <?php echo queueAction('queue/skip/' . $e->id, '', 'btn-danger', 'fa-forward', 'Skip this patient?'); ?>
                                            <?php elseif ($e->status === 'called'): ?>
                                                <?php echo queueAction('queue/open/' . $e->id, $workLabel, 'btn-success', 'fa-play'); ?>
                                                <?php echo queueAction('queue/skip/' . $e->id, '', 'btn-danger', 'fa-forward', 'Skip this patient?'); ?>
                                            <?php elseif ($e->status === 'in-progress'): ?>
                                                <?php echo queueAction('queue/open/' . $e->id, $workLabel, 'btn-primary', 'fa-arrow-right'); ?>
                                                <?php echo queueAction('queue/complete/' . $e->id, 'Done', 'btn-success', 'fa-check'); ?>
                                            <?php elseif ($e->status === 'skipped'): ?>
                                                <?php echo queueAction('queue/recall/' . $e->id, 'Recall', 'btn-primary', 'fa-undo'); ?>
                                            <?php endif; ?>
                                            <?php if ($canAct && in_array($e->status, ['waiting','called','in-progress','skipped']) && $e->visit_id): ?>
                                                <form method="POST" action="<?php echo BASE_URL; ?>queue/transfer/<?php echo $e->id; ?>" class="transfer-form">
                                                    <?php echo CSRF::field(); ?>
                                                    <select name="stage" onchange="this.form.submit()" title="Move to stage">
                                                        <option value="">Move to…</option>
                                                        <?php foreach ($stages as $st): if ($st === $e->stage) continue; ?>
                                                            <option value="<?php echo $st; ?>"><?php echo $stageLabels[$st]; ?></option>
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
    <?php endforeach; ?>

    <?php if (empty($entries) && empty($serving)): ?>
        <div class="card"><div class="card-body"><p class="empty-cell">The queue is empty</p></div></div>
    <?php endif; ?>

    <?php if ($isToday): ?>
        <div class="board-footer">
            <?php if ($showAll): ?>
                <a href="<?php echo BASE_URL; ?>queue/board?date=<?php echo $date; ?><?php echo $stage ? '&stage=' . $stage : ''; ?>&all_stages=1" class="btn-filter btn-live-only">
                    <i class="fas fa-eye-slash"></i> Live only
                </a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>queue/board?date=<?php echo $date; ?>&all=1<?php echo $stage ? '&stage=' . $stage : ''; ?>" class="btn-filter btn-show-done">
                    <i class="fas fa-history"></i> Show completed<?php echo $doneCount ? " ({$doneCount})" : ''; ?>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<div id="queue-toast" class="queue-toast" hidden>
    <i class="fas fa-bell"></i>
    <span id="queue-toast-text"></span>
</div>

<script>
(function () {
    var MY_STAGE = <?php echo json_encode($myStage); ?>;
    var STATUS_URL = <?php echo json_encode(BASE_URL . 'queue/status'); ?>;
    var prevWaiting = {};
    var firstPoll = true;

    document.querySelectorAll('[data-count-stage]').forEach(function (b) {
        prevWaiting[b.getAttribute('data-count-stage')] = parseInt(b.textContent, 10) || 0;
    });

    function beep() {
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            var o = ctx.createOscillator(), g = ctx.createGain();
            o.type = 'sine'; o.frequency.value = 880;
            g.gain.setValueAtTime(0.08, ctx.currentTime);
            g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);
            o.connect(g); g.connect(ctx.destination);
            o.start(); o.stop(ctx.currentTime + 0.6);
        } catch (e) {}
    }

    function toast(msg) {
        var t = document.getElementById('queue-toast');
        document.getElementById('queue-toast-text').textContent = msg;
        t.hidden = false;
        clearTimeout(t._h);
        t._h = setTimeout(function () { t.hidden = true; }, 6000);
    }

    function poll() {
        fetch(STATUS_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;

                // update tab badges
                document.querySelectorAll('[data-count-stage]').forEach(function (b) {
                    var s = b.getAttribute('data-count-stage');
                    var w = d.counts[s] ? d.counts[s].waiting : 0;
                    b.textContent = w;
                    b.style.display = w ? '' : 'none';
                });

                // alert if my station gained a waiting patient
                if (MY_STAGE && d.counts[MY_STAGE]) {
                    var w = d.counts[MY_STAGE].waiting;
                    if (!firstPoll && w > (prevWaiting[MY_STAGE] || 0)) {
                        var who = d.nextMine ? ('#' + d.nextMine.queue_no + ' ' + d.nextMine.patient) : '';
                        toast('New patient at your station: ' + who);
                        beep();
                        document.getElementById('station-banner').classList.add('flash');
                        setTimeout(function () {
                            var b = document.getElementById('station-banner');
                            if (b) b.classList.remove('flash');
                        }, 3000);
                    }
                    prevWaiting[MY_STAGE] = w;

                    var det = document.getElementById('station-detail');
                    if (det) {
                        var sv = d.counts[MY_STAGE].serving || 0;
                        det.textContent = w + ' waiting' + (sv ? ', ' + sv + ' being served' : '');
                    }
                    var nx = document.getElementById('station-next');
                    if (nx && d.nextMine) {
                        nx.innerHTML = '<span>Next: <strong>#' + d.nextMine.queue_no + ' ' +
                            d.nextMine.patient + '</strong></span>';
                    }
                }
                firstPoll = false;
            })
            .catch(function () {});
    }

    setInterval(poll, 20000);
})();
</script>

<style>
.queue-container { max-width: 1200px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.header-actions { display: flex; gap: 10px; align-items: center; }
.date-filter { display: flex; gap: 8px; }
.date-filter input { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 8px; }
.btn-filter, .btn-refresh { padding: 8px 16px; border: none; border-radius: 8px; background: #0066cc; color: #fff; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
.btn-refresh { background: #6c757d; }
.live-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #28a745; margin-left: 6px; animation: pulse 2s infinite; }
@keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: .3; } }

.station-banner {
    display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap;
    background: linear-gradient(90deg, #0b5ed7, #0066cc); color: #fff;
    border-radius: 10px; padding: 14px 18px; margin-bottom: 18px;
    box-shadow: 0 2px 8px rgba(0,102,204,.25); transition: box-shadow .3s;
}
.station-banner.flash { box-shadow: 0 0 0 4px rgba(255,193,7,.8); }
.station-info { display: flex; align-items: center; gap: 12px; }
.station-info > i { font-size: 26px; opacity: .9; }
.station-info strong { display: block; font-size: 15px; }
.station-info span { font-size: 13px; opacity: .9; }
.station-next { display: flex; align-items: center; gap: 12px; font-size: 14px; }
.station-next .muted { color: rgba(255,255,255,.75); }

.btn-call-next {
    background: #ffc107; color: #1e2b37; border: none; border-radius: 8px;
    padding: 8px 14px; font-weight: 700; font-size: 13px; text-decoration: none;
    display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; cursor: pointer;
}
.actions-cell form { display: inline; }
.actions-cell .btn-sm { cursor: pointer; border: none; padding: 5px 10px; border-radius: 6px; font-size: 12px; }
.btn-call-next:hover { background: #ffca2c; color: #1e2b37; }
.btn-call-next.sm { padding: 5px 10px; font-size: 12px; }

.filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
.filter-btn { padding: 7px 14px; border-radius: 20px; background: #e9ecef; color: #495057; text-decoration: none; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; }
.filter-btn.active { background: #0066cc; color: #fff; }
.filter-btn.mine { outline: 2px solid #ffc107; outline-offset: 1px; }
.tab-badge { background: #dc3545; color: #fff; border-radius: 999px; min-width: 20px; height: 20px; padding: 0 6px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
.tab-badge.serving { background: #28a745; gap: 3px; }
.filter-btn.active .tab-badge { background: #fff; color: #0066cc; }
.filter-btn.active .tab-badge.serving { background: #fff; color: #28a745; }

.stage-section { margin-bottom: 22px; }
.stage-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 8px; }
.stage-head h2 { font-size: 16px; font-weight: 700; color: #1e2b37; margin: 0; display: flex; align-items: center; gap: 8px; }
.stage-head h2 i { color: #0066cc; }
.stage-meta { font-size: 12px; font-weight: 600; color: #6c757d; background: #e9ecef; border-radius: 999px; padding: 2px 10px; }
.stage-head-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.serving-chip { background: #e7f1ff; border: 1px solid #b8d4f5; color: #0b5ed7; border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
.serving-chip.in-progress { background: #e8f7ee; border-color: #b7e4c7; color: #1e7e34; }
.serving-chip em { font-style: normal; opacity: .75; }
.stage-card { border-radius: 10px; }

.qno { font-size: 16px; color: #0066cc; }
.row-called { background: #f0f7ff; }
.row-in-progress { background: #f2fbf5; }
.row-skipped { opacity: .65; }

.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.actions-cell { white-space: nowrap; }
.actions-cell .btn-sm { margin-right: 4px; text-decoration: none; }
.transfer-form { display: inline-block; margin-left: 6px; }
.transfer-form select { padding: 6px 10px; border: 1px solid #ced4da; border-radius: 6px; font-size: 12px; color: #495057; background: #fff; cursor: pointer; }
.transfer-form select:hover { border-color: #0066cc; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.muted { color: #6c757d; }

.board-footer { margin-top: 4px; text-align: center; }
.btn-show-done, .btn-live-only { background: #495057; font-size: 13px; }

.queue-toast {
    position: fixed; bottom: 24px; right: 24px; z-index: 9999;
    background: #1e2b37; color: #fff; border-radius: 10px;
    padding: 14px 18px; font-size: 14px; display: flex; align-items: center; gap: 10px;
    box-shadow: 0 6px 24px rgba(0,0,0,.3);
    animation: toastIn .25s ease-out;
}
.queue-toast i { color: #ffc107; }
@keyframes toastIn { from { transform: translateY(12px); opacity: 0; } to { transform: none; opacity: 1; } }
</style>
