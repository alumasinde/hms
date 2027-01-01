<?php $hideSidebar = true; // hide the sidebar on the login page ?>

<div class="login-container">
    <div class="login-card">
        <div class="login-brand">
            <div class="login-brand-icon"><i class="fas fa-hospital"></i></div>
            <h1><?php echo htmlspecialchars(setting('facility_name', APP_NAME)); ?></h1>
            <p class="login-brand-tag">Hospital Information Management System</p>
            <ul class="login-brand-points">
                <li><i class="fas fa-check-circle"></i> Patient registration &amp; visits</li>
                <li><i class="fas fa-check-circle"></i> Billing, M-Pesa &amp; insurance</li>
                <li><i class="fas fa-check-circle"></i> Laboratory, pharmacy &amp; wards</li>
            </ul>
        </div>

        <div class="login-panel">
            <h2>Welcome back</h2>
            <p class="login-sub">Sign in to your account to continue</p>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger login-alert" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo BASE_URL; ?>auth/login" id="loginForm">
                <?php echo csrf_field(); ?>

                <div class="form-group login-field">
                    <label for="email">Email address</label>
                    <div class="login-input-wrap">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" required autofocus
                               autocomplete="username" spellcheck="false"
                               value="<?php echo htmlspecialchars($email ?? ''); ?>"
                               placeholder="you@hospital.co.ke">
                    </div>
                </div>

                <div class="form-group login-field">
                    <label for="password">Password</label>
                    <div class="login-input-wrap">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" required
                               autocomplete="current-password" placeholder="Your password">
                        <button type="button" class="login-pw-toggle" id="pwToggle"
                                aria-label="Show password" title="Show password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <small class="login-caps" id="capsHint" hidden>
                        <i class="fas fa-exclamation-triangle"></i> Caps Lock is on
                    </small>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="loginBtn">
                    <span class="login-btn-text">Sign In</span>
                    <span class="login-btn-spin" hidden><i class="fas fa-circle-notch fa-spin"></i> Signing in...</span>
                </button>
            </form>

            <p class="login-foot">
                <i class="fas fa-shield-alt"></i>
                Authorized staff only. All activity is audited.
            </p>
        </div>
    </div>
    <div class="login-version"><?php echo APP_NAME; ?> v<?php echo APP_VERSION; ?></div>
</div>

<script>
(function () {
    var pw = document.getElementById('password');
    var toggle = document.getElementById('pwToggle');
    var caps = document.getElementById('capsHint');
    var form = document.getElementById('loginForm');
    var btn = document.getElementById('loginBtn');

    toggle.addEventListener('click', function () {
        var show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        toggle.title = show ? 'Hide password' : 'Show password';
        toggle.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
        pw.focus();
    });

    pw.addEventListener('keyup', function (e) {
        caps.hidden = !e.getModifierState || !e.getModifierState('CapsLock');
    });

    form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.querySelector('.login-btn-text').hidden = true;
        btn.querySelector('.login-btn-spin').hidden = false;
    });
})();
</script>
