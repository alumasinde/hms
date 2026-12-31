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
                <a href="<?php echo BASE_URL; ?>dashboard">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_SECRETARY])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>patient/list">
                        <i class="fas fa-users"></i>
                        <span>Patients</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>prescription/create">
                        <i class="fas fa-prescription"></i>
                        <span>New Prescription</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>prescription/list">
                        <i class="fas fa-list"></i>
                        <span>Prescriptions</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>visit/list">
                        <i class="fas fa-calendar-check"></i>
                        <span>Visit Log</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_SECRETARY, ROLE_NURSE, ROLE_DOCTOR])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>queue/board">
                        <i class="fas fa-stream"></i>
                        <span>OPD Queue</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>appointment/list">
                        <i class="fas fa-calendar-plus"></i>
                        <span>Appointments</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_LAB_TECHNICIAN, ROLE_DOCTOR])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>lab/list">
                        <i class="fas fa-flask"></i>
                        <span>Laboratory</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_CASHIER, ROLE_SECRETARY])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>billing/list">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>Billing</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>insurance/claims">
                        <i class="fas fa-shield-alt"></i>
                        <span>Insurance</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_DOCTOR, ROLE_NURSE, ROLE_SECRETARY])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>referral/list">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Referrals</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_PHARMACIST])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>medicine/list">
                        <i class="fas fa-pills"></i>
                        <span>Medicines</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>pharmacy/queue">
                        <i class="fas fa-clock"></i>
                        <span>Pharmacy Queue</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::hasAnyRole([ROLE_ADMIN, ROLE_PHARMACIST])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>medicine/alerts">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>Alerts</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (Auth::has_role(ROLE_ADMIN)): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>report">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
            <?php endif; ?>

            <li>
                <a href="<?php echo BASE_URL; ?>auth/logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Log Out</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>

<main class="main-content">