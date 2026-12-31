<?php $hideSidebar = true; // hide the sidebar on the login page ?>

<div class="login-container">
    <div class="login-box">
        <h2><?php echo APP_NAME; ?></h2>
        <p>Sign in to the system</p>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="<?php echo BASE_URL; ?>auth/login">
            <div class="form-group">
                <?php  echo csrf_field();?>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>
    </div>
</div>

<?php

//echo password_hash('admin', PASSWORD_BCRYPT, ['cost' => 12]);
?>