<?php
// views/layouts/sidebar.php - grouped, collapsible navigation

$currentRoute = trim($_GET['url'] ?? 'dashboard', '/');

if (!function_exists('navIsActive')) {
    function navIsActive($current, $url)
    {
        return $current === $url || strpos($current, rtrim($url, '/') . '/') === 0;
    }

    function navCanSee($perms)
    {
        foreach ((array)$perms as $p) {
            if (Auth::can($p)) return true;
        }
        return false;
    }
}

$navGroups = [
    [
        'label' => 'Patients & OPD',
        'icon'  => 'fa-hospital-user',
        'links' => [
            ['perm' => ['view_patient_history', 'create_patient'], 'url' => 'patient/list',     'icon' => 'fa-users',           'label' => 'Patients'],
            ['perm' => 'view_queue',                            'url' => 'queue/board',      'icon' => 'fa-stream',          'label' => 'OPD Queue', 'badge' => 'queue'],
            ['perm' => 'manage_appointments',                    'url' => 'appointment/list', 'icon' => 'fa-calendar-plus',   'label' => 'Appointments'],
            ['perm' => ['view_patient_history', 'create_visit'], 'url' => 'visit/list',       'icon' => 'fa-calendar-check',  'label' => 'Visit Log'],
            ['perm' => ['manage_referrals', 'view_patient_history'], 'url' => 'referral/list','icon' => 'fa-exchange-alt',    'label' => 'Referrals'],
        ],
    ],
    [
        'label' => 'Clinical Services',
        'icon'  => 'fa-briefcase-medical',
        'links' => [
            ['perm' => 'manage_lab',          'url' => 'lab/list',            'icon' => 'fa-flask',        'label' => 'Laboratory'],
            ['perm' => 'manage_imaging',      'url' => 'radiology/list',      'icon' => 'fa-x-ray',        'label' => 'Radiology'],
            ['perm' => 'manage_ipd',          'url' => 'ward/board',          'icon' => 'fa-bed',          'label' => 'Wards & beds'],
            ['perm' => 'create_prescription', 'url' => 'prescription/create', 'icon' => 'fa-prescription', 'label' => 'New Prescription'],
            ['perm' => 'view_prescription',   'url' => 'prescription/list',   'icon' => 'fa-list',         'label' => 'Prescriptions'],
        ],
    ],
    [
        'label' => 'Pharmacy',
        'icon'  => 'fa-pills',
        'links' => [
            ['perm' => 'dispense_medication',                     'url' => 'pharmacy/queue', 'icon' => 'fa-clock',                 'label' => 'Dispensing Queue'],
            ['perm' => 'manage_medicines',                        'url' => 'medicine/list',  'icon' => 'fa-pills',                 'label' => 'Medicines'],
            ['perm' => ['manage_medicines', 'manage_inventory'],  'url' => 'medicine/alerts','icon' => 'fa-exclamation-triangle',  'label' => 'Stock Alerts'],
            ['perm' => 'manage_procurement',                      'url' => 'procurement/orders','icon' => 'fa-truck',               'label' => 'Procurement'],
        ],
    ],
    [
        'label' => 'Finance',
        'icon'  => 'fa-wallet',
        'links' => [
            ['perm' => 'manage_billing',   'url' => 'billing/list',     'icon' => 'fa-file-invoice-dollar', 'label' => 'Billing'],
            ['perm' => 'manage_insurance', 'url' => 'insurance/claims', 'icon' => 'fa-shield-alt',          'label' => 'Insurance & Claims'],
            ['perm' => 'view_reports',     'url' => 'report/finance',   'icon' => 'fa-chart-line',          'label' => 'Finance report'],
        ],
    ],
    [
        'label' => 'MOH Reporting',
        'icon'  => 'fa-file-medical',
        'links' => [
            ['perm' => 'view_reports',     'url' => 'report/moh705',    'icon' => 'fa-file-medical',        'label' => 'MOH 705 morbidity'],
            ['perm' => 'view_reports',     'url' => 'report/moh706',    'icon' => 'fa-microscope',          'label' => 'MOH 706 lab services'],
            ['perm' => 'view_reports',     'url' => 'report/moh240',    'icon' => 'fa-clipboard-list',      'label' => 'MOH 240 lab register'],
            ['perm' => 'view_reports',     'url' => 'report/moh717',    'icon' => 'fa-chart-bar',           'label' => 'MOH 717 workload'],
            ['perm' => 'view_reports',     'url' => 'report/moh718',    'icon' => 'fa-vial',                'label' => 'MOH 718 lab workload'],
        ],
    ],
    [
        'label' => 'Settings',
        'icon'  => 'fa-cogs',
        'links' => [
            ['perm' => 'manage_users',     'url' => 'control/staff',       'icon' => 'fa-users-cog',   'label' => 'Staff & accounts'],
            ['perm' => 'manage_users',     'url' => 'control/roles',       'icon' => 'fa-user-tag',    'label' => 'Roles & permissions'],
            ['perm' => 'manage_users',     'url' => 'control/departments', 'icon' => 'fa-building',    'label' => 'Departments'],
            ['perm' => 'manage_users',     'url' => 'control/settings',    'icon' => 'fa-sliders-h',   'label' => 'Facility settings'],
            ['perm' => 'manage_api_tokens','url' => 'control/apiTokens',   'icon' => 'fa-key',         'label' => 'API tokens'],
            ['perm' => 'manage_webhooks',  'url' => 'control/webhooks',    'icon' => 'fa-plug',        'label' => 'Webhooks'],
            ['perm' => 'manage_users',     'url' => 'control/activityLog', 'icon' => 'fa-history',     'label' => 'Activity log'],
            ['perm' => 'manage_settings',  'url' => 'billing/services',    'icon' => 'fa-list-alt',    'label' => 'Service price list'],
            ['perm' => 'manage_insurance', 'url' => 'insurance/insurers',  'icon' => 'fa-hospital-alt','label' => 'Insurers'],
        ],
    ],
];
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <h3><?php echo APP_NAME; ?></h3>
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="<?php echo BASE_URL; ?>dashboard" class="<?php echo navIsActive($currentRoute, 'dashboard') ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <?php foreach ($navGroups as $gi => $group):
                $visible = array_values(array_filter($group['links'], fn($l) => navCanSee($l['perm'])));
                if (empty($visible)) continue;

                // expand the group containing the current page
                $containsActive = false;
                $groupBadge = null;
                foreach ($visible as $l) {
                    if (navIsActive($currentRoute, $l['url'])) { $containsActive = true; }
                    if (!empty($l['badge'])) { $groupBadge = $l['badge']; }
                }
            ?>
                <li class="nav-group<?php echo $containsActive ? ' open' : ''; ?>" data-group="<?php echo $gi; ?>">
                    <button type="button" class="nav-group-toggle">
                        <i class="fas <?php echo $group['icon']; ?>"></i>
                        <span><?php echo $group['label']; ?></span>
                        <?php if ($groupBadge): ?><span class="nav-badge" id="nav-badge-<?php echo $groupBadge; ?>-grp" hidden></span><?php endif; ?>
                        <i class="fas fa-chevron-down nav-chev"></i>
                    </button>
                    <ul class="nav-sub">
                        <?php foreach ($visible as $l): ?>
                            <li>
                                <a href="<?php echo BASE_URL . $l['url']; ?>" class="<?php echo navIsActive($currentRoute, $l['url']) ? 'active' : ''; ?>">
                                    <i class="fas <?php echo $l['icon']; ?>"></i>
                                    <span><?php echo $l['label']; ?></span>
                                    <?php if (!empty($l['badge'])): ?><span class="nav-badge" id="nav-badge-<?php echo $l['badge']; ?>" hidden></span><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php endforeach; ?>

            <?php if (Auth::can('view_reports')): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>report" class="<?php echo navIsActive($currentRoute, 'report') ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
            <?php endif; ?>

            <li>
                <a href="<?php echo BASE_URL; ?>notify/list" class="<?php echo navIsActive($currentRoute, 'notify/list') ? 'active' : ''; ?>">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>control/changePassword">
                    <i class="fas fa-key"></i>
                    <span>My password</span>
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>auth/logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Log Out</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>

<script>
(function () {
    var KEY = 'hms_nav_groups';
    var saved = {};
    try { saved = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) {}

    document.querySelectorAll('.nav-group').forEach(function (g) {
        var id = g.getAttribute('data-group');
        var btn = g.querySelector('.nav-group-toggle');

        // restore saved collapse state unless this group holds the active page
        if (!g.classList.contains('open') && saved[id] === true) {
            g.classList.add('open');
        }

        btn.addEventListener('click', function () {
            g.classList.toggle('open');
            saved[id] = g.classList.contains('open');
            try { localStorage.setItem(KEY, JSON.stringify(saved)); } catch (e) {}
        });
    });
})();
</script>

<?php if (Auth::can('view_queue')): ?>
<script>
// Live station alerts: poll the queue so staff see arrivals at their
// station from any page, with a badge on the OPD Queue nav item.
(function () {
    var STATUS_URL = <?php echo json_encode(BASE_URL . 'queue/status'); ?>;
    var prevMine = null, audioCtx = null;

    function beep() {
        try {
            audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
            var o = audioCtx.createOscillator(), g = audioCtx.createGain();
            o.type = 'sine'; o.frequency.value = 880;
            g.gain.setValueAtTime(0.08, audioCtx.currentTime);
            g.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.5);
            o.connect(g); g.connect(audioCtx.destination);
            o.start(); o.stop(audioCtx.currentTime + 0.5);
        } catch (e) {}
    }

    function toast(msg) {
        var t = document.getElementById('nav-toast');
        if (!t) {
            t = document.createElement('div');
            t.id = 'nav-toast';
            t.className = 'queue-toast';
            t.innerHTML = '<i class="fas fa-bell"></i><span></span>';
            document.body.appendChild(t);
        }
        t.querySelector('span').textContent = msg;
        t.hidden = false;
        clearTimeout(t._h);
        t._h = setTimeout(function () { t.hidden = true; }, 7000);
    }

    function setBadge(id, n) {
        var b = document.getElementById(id);
        if (!b) return;
        b.textContent = n;
        b.hidden = !n;
    }

    function poll() {
        fetch(STATUS_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                var mine = d.myStage && d.counts[d.myStage] ? d.counts[d.myStage].waiting : 0;
                setBadge('nav-badge-queue', d.myStage ? mine : d.total);
                setBadge('nav-badge-queue-grp', d.myStage ? mine : d.total);

                if (d.myStage && prevMine !== null && mine > prevMine) {
                    var who = d.nextMine ? ('#' + d.nextMine.queue_no + ' ' + d.nextMine.patient) : '';
                    toast('New patient at your station: ' + who);
                    beep();
                }
                prevMine = mine;
            })
            .catch(function () {});
    }

    poll();
    setInterval(poll, 30000);
})();
</script>
<?php endif; ?>

<main class="main-content">
