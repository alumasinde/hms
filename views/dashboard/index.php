<!-- views/dashboard/index.php -->

<div class="dashboards-container">
    <!-- Dashboard header -->
    <div class="dashboards-header">
        <div>
            <h1>Smart Dashboard</h1>
            <p class="subtitle">Track high-priority reports, requests and evaluations</p>
        </div>

        <div class="header-date">
            <i class="fas fa-calendar-alt"></i>
            <span><?php echo date('Y-m-d'); ?></span>
        </div>
    </div>

    <!-- Stats cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $todayPrescriptions ?? 0; ?></h3>
                <p>Dispensed today</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $pendingPrescriptions ?? 0; ?></h3>
                <p>Open requests</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-boxes"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $totalItems ?? 0; ?></h3>
                <p>Total items</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-calendar-week"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $weeklyAverage ?? '30'; ?></h3>
                <p>This week's rate</p>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-column"></i> Prescriptions, last 7 days</h3>
            </div>
            <div class="card-body">
                <?php
                $series = $weeklySeries ?? [];
                $maxCount = 1;
                foreach ($series as $d) { $maxCount = max($maxCount, (int)$d['count']); }
                $W = 560; $H = 200; $padT = 26; $padB = 30; $padL = 36; $padR = 12;
                $plotH = $H - $padT - $padB;
                $slot = ($W - $padL - $padR) / max(1, count($series));
                ?>
                <?php if (empty($series)): ?>
                    <p class="empty-chart">No chart data</p>
                <?php else: ?>
                <svg viewBox="0 0 <?php echo $W . ' ' . $H; ?>" class="chart-svg" role="img" aria-label="Prescriptions per day">
                    <?php for ($g = 0; $g <= 4; $g++):
                        $gy = $padT + $plotH * $g / 4;
                        $gv = (int)round($maxCount * (1 - $g / 4)); ?>
                        <line x1="<?php echo $padL; ?>" y1="<?php echo $gy; ?>" x2="<?php echo $W - $padR; ?>" y2="<?php echo $gy; ?>" class="chart-grid"/>
                        <text x="<?php echo $padL - 6; ?>" y="<?php echo $gy + 4; ?>" class="chart-tick" text-anchor="end"><?php echo $gv; ?></text>
                    <?php endfor; ?>
                    <?php foreach ($series as $i => $d):
                        $bh = $plotH * $d['count'] / $maxCount;
                        $bx = $padL + $i * $slot + $slot * 0.2;
                        $bw = $slot * 0.6;
                        $by = $H - $padB - $bh; ?>
                        <rect x="<?php echo round($bx, 1); ?>" y="<?php echo round($by, 1); ?>"
                              width="<?php echo round($bw, 1); ?>" height="<?php echo round(max($bh, 1.5), 1); ?>"
                              rx="4" class="chart-bar">
                            <title><?php echo $d['label'] . ': ' . $d['count']; ?></title>
                        </rect>
                        <text x="<?php echo round($bx + $bw / 2, 1); ?>" y="<?php echo round($by - 6, 1); ?>" class="chart-val" text-anchor="middle"><?php echo $d['count']; ?></text>
                        <text x="<?php echo round($bx + $bw / 2, 1); ?>" y="<?php echo $H - 10; ?>" class="chart-tick" text-anchor="middle"><?php echo $d['label']; ?></text>
                    <?php endforeach; ?>
                </svg>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie"></i> Stock status</h3>
            </div>
            <div class="card-body chart-donut-body">
                <?php
                $bk = $stockBuckets ?? ['good' => 0, 'low' => 0, 'critical' => 0];
                $total = max(0, $bk['good'] + $bk['low'] + $bk['critical']);
                $R = 54; $C = round(2 * M_PI * $R, 2);
                $segs = [
                    ['label' => 'Good', 'count' => $bk['good'], 'color' => '#2e7d32'],
                    ['label' => 'Low', 'count' => $bk['low'], 'color' => '#f57c00'],
                    ['label' => 'Critical', 'count' => $bk['critical'], 'color' => '#dc3545'],
                ];
                $offset = $C * 0.25;
                ?>
                <?php if ($total === 0): ?>
                    <p class="empty-chart">No stock data</p>
                <?php else: ?>
                <svg viewBox="0 0 140 140" class="donut-svg" role="img" aria-label="Stock status">
                    <circle cx="70" cy="70" r="<?php echo $R; ?>" class="donut-track"/>
                    <?php foreach ($segs as $s):
                        if ($s['count'] <= 0) continue;
                        $frac = $s['count'] / $total;
                        $dash = round($frac * $C, 2); ?>
                        <circle cx="70" cy="70" r="<?php echo $R; ?>" fill="none"
                                stroke="<?php echo $s['color']; ?>" stroke-width="22"
                                stroke-dasharray="<?php echo $dash . ' ' . round($C - $dash, 2); ?>"
                                stroke-dashoffset="<?php echo round($offset, 2); ?>">
                            <title><?php echo $s['label'] . ': ' . $s['count']; ?></title>
                        </circle>
                        <?php $offset -= $dash; ?>
                    <?php endforeach; ?>
                    <text x="70" y="66" class="donut-total" text-anchor="middle"><?php echo $total; ?></text>
                    <text x="70" y="84" class="donut-cap" text-anchor="middle">items</text>
                </svg>
                <ul class="donut-legend">
                    <?php foreach ($segs as $s): ?>
                        <li><span class="legend-dot" style="background:<?php echo $s['color']; ?>"></span>
                            <?php echo $s['label']; ?> <b><?php echo $s['count']; ?></b></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-chart-line"></i> Requests impact</h3>
        </div>
        <div class="card-body">
            <div class="impact-grid">
                <div class="impact-item">
                    <span class="impact-label">Requests:</span>
                    <span class="impact-value"><?php echo $impact_row ?? 0; ?></span>
                </div>
                <div class="impact-item">
                    <span class="impact-label">Quantity:</span>
                    <span class="impact-value"><?php echo $impact_quantity ?? 0; ?></span>
                </div>
                <div class="impact-item">
                    <span class="impact-label">Department:</span>
                    <span class="impact-value"><?php echo $impact_department ?? 0; ?></span>
                </div>
                <div class="impact-item">
                    <span class="impact-label">Category:</span>
                    <span class="impact-value"><?php echo $impact_category ?? 0; ?></span>
                </div>
                <div class="impact-item">
                    <span class="impact-label">Rating:</span>
                    <span class="impact-value"><?php echo $impact_rating ?? 0; ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main outputs -->
    <div class="outputs-grid hidden-scroll">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clipboard-list"></i> Outputs</h3>
            </div>
            <div class="card-body">
                <ul class="outputs-list">
                    <li><a href="<?php echo BASE_URL; ?>prescription/list"><i class="fas fa-file-prescription"></i> Requests</a></li>
                    <li><a href="<?php echo BASE_URL; ?>pharmacy/queue"><i class="fas fa-pills"></i> Dispensing</a></li>
                    <li><a href="<?php echo BASE_URL; ?>report/evaluations"><i class="fas fa-star"></i> Evaluations</a></li>
                    <li><a href="<?php echo BASE_URL; ?>report/movements"><i class="fas fa-truck"></i> Editor activity</a></li>
                    <li><a href="<?php echo BASE_URL; ?>report"><i class="fas fa-chart-bar"></i> Reports</a></li>
                </ul>
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-sliders-h"></i> Audit questions</h3>
            </div>
            <div class="card-body">
                <!-- Replace static links with real links -->
                <div class="control-grid">
                    <ul class="outputs-list">
                        <li> <a href="<?php echo BASE_URL; ?>control/updateEditor" class="control-item"><i class="fa fa-file-edit"></i>Update editor </a> </li>
                        <li><a href="<?php echo BASE_URL; ?>control/editEditor" class="control-item"> <i class="fa fa-edit"></i> Edit editor </a></li>
                        <li><a href="<?php echo BASE_URL; ?>control/changeActivity" class="control-item"> <i class="fa fa-exchange"></i>Change status</a></li>
                        <li><a href="<?php echo BASE_URL; ?>control/editSignature" class="control-item"> <i class="fa fa-pen-nib"></i>Edit signature</a></li>
                        <li><a href="<?php echo BASE_URL; ?>control/editActions" class="control-item"> <i class="fa fa-edit"></i>Edit actions</a></li>
                        <li><a href="<?php echo BASE_URL; ?>control/editActions/type/1" class="control-item"> <i class="fa fa-edit"></i>Edit actions</a></li>
                        <li><a href="<?php echo BASE_URL; ?>control/editActions/type/2" class="control-item"> <i class="fa fa-edit"></i>Edit actions</a></li>
                        <li><a href="<?php echo BASE_URL; ?>control/editAchievement" class="control-item"> <i class="fa fa-edit"></i>Edit achievement</a></li>
                        <a href="<?php echo BASE_URL; ?>control/editAchievement/1" class="control-item"> <i class="fa fa-edit"></i>Edit achievement</a>
                        <a href="<?php echo BASE_URL; ?>control/editAchievement/2" class="control-item"> <i class="fa fa-edit"></i>Edit achievement</a>
                        <a href="<?php echo BASE_URL; ?>control/editProduction" class="control-item"> <i class="fa fa-edit"></i>Edit production</a>
                        <a href="<?php echo BASE_URL; ?>control/editProduction/1" class="control-item"> <i class="fa fa-edit"></i>Edit production</a>
                        <a href="<?php echo BASE_URL; ?>control/editProduction/2" class="control-item"> <i class="fa fa-edit"></i>Edit production</a>
                        <a href="<?php echo BASE_URL; ?>control/editProduction/3" class="control-item"> <i class="fa fa-edit"></i>Edit production</a>
                    </ul>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-tachometer-alt"></i> Quick indicators</h3>
            </div>
            <div class="card-body">
                <div class="quick-indicators">

                    <div class="indicator">
                        <span class="label">Current role:</span>

                        <div class="dropdown-center">
                            <span class="value"><?php echo implode(' || ', $_SESSION['user_roles'] ?? ['System administrator']); ?></span>
                        </div>
                    </div>
                    <div class="indicator">
                        <span class="label">Management:</span>

                        <span class="value">Active</span>
                        <i class="text-success  fa fa-circle-check">
                        </i>
                    </div>
                    <div class="indicator">
                        <span class="label">System administrator:</span>
                        <span class="value"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                        <i class="text-success fa fa-computer">
                        </i>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
<style>
    .dashboards-container {
        padding: 20px;
    }

    .dashboards-header {
        margin-bottom: 30px;
    }

    .dashboards-header h1 {
        font-size: 28px;
        font-weight: 800;
        color: #000;
        margin-bottom: 5px;
    }

    .dashboards-header .subtitle {
        color: #000;
        font-size: 16px;
        background-color: #ffffffff;
    }


    .header-date {
        background: white;
        padding: 10px 20px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        left: 0;
    }

    .header-date i {
        color: #0066cc;
    }

    .hidden-scroll {
        overflow-y: scroll;
        /* or auto */
        scrollbar-width: none;
        /* Firefox */
    }

    .hidden-scroll::-webkit-scrollbar {
        width: 0;
        height: 0;
        display: none;
    }

    .card-header i {
        color: #33475bff;
    }

    .impact-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 15px;
    }

    .impact-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .impact-label {
        color: #6c757d;
        font-weight: 500;
    }

    .impact-value {
        color: #4573a1;

        font-weight: 700;
        font-size: 18px;
    }

    .charts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    .chart-svg {
        width: 100%;
        height: auto;
        display: block;
    }

    .chart-grid {
        stroke: #e9ecef;
        stroke-width: 1;
    }

    .chart-tick {
        fill: #6c757d;
        font-size: 11px;
    }

    .chart-bar {
        fill: #0066cc;
    }

    .chart-bar:hover {
        fill: #3385d6;
    }

    .chart-val {
        fill: #1e2b37;
        font-size: 12px;
        font-weight: 600;
    }

    .chart-donut-body {
        display: flex;
        align-items: center;
        gap: 24px;
    }

    .donut-svg {
        width: 140px;
        height: 140px;
        flex-shrink: 0;
    }

    .donut-track {
        fill: none;
        stroke: #e9ecef;
        stroke-width: 22;
    }

    .donut-total {
        fill: #1e2b37;
        font-size: 22px;
        font-weight: 700;
    }

    .donut-cap {
        fill: #6c757d;
        font-size: 12px;
    }

    .donut-legend {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .donut-legend li {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #1e2b37;
        font-size: 14px;
    }

    .donut-legend b {
        color: #6c757d;
    }

    .legend-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        display: inline-block;
    }

    .empty-chart {
        color: #6c757d;
        text-align: center;
        padding: 30px 0;
        margin: 0;
    }

    .outputs-grid,
    .control-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .outputs-list,
    .control-list {
        list-style: none;
        padding: 0;
    }

    .outputs-list li,
    .control-list li {
        margin-bottom: 10px;
    }

    .outputs-list a,
    .control-list a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 15px;
        background: #f8f9fa;
        color: #000;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s;
    }

    .outputs-list a i,
    .control-list a i {
        width: 20px;
        color: #4573a1;
    }

    .outputs-list a:hover,
    .control-list a:hover {
        background: #425567ff;
        color: white;
        transform: translateX(-5px);
    }

    .outputs-list a:hover i,
    .control-list a:hover i {
        color: white;
    }

    .control-grid {
        height: 22rem;
        overflow: auto;
        scrollbar-width: none;
    }

    .quick-indicators {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .indicator {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid #e9ecef;
    }

    .indicator .label {
        color: #6c757d;
        font-weight: 500;
    }

    .indicator .value {
        color: #1e2b37;
        font-weight: 600;
    }

    .made-with {
        margin-top: 30px;
        text-align: center;
        color: #6c757d;
        font-size: 12px;
        opacity: 0.7;
    }
</style>