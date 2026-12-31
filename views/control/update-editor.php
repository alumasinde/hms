<!-- views/control/update-editor.php -->
<div class="control-container">
    <div class="page-header">
        <h1>Add new editor</h1>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back">Back to dashboard</a>
    </div>

    <?php if (Session::hasFlash('error')): ?>
        <div class="alert alert-error"><?php echo Session::flash('error'); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/updateEditorPost">
                <div class="form-group">
                    <label>Full name <span class="required">*</span></label>
                    <input type="text" name="name" required placeholder="Enter the full name">
                </div>
                <div class="form-group">
                    <label>Email <span class="required">*</span></label>
                    <input type="email" name="email" required placeholder="example@domain.com">
                </div>
                <div class="form-group">
                    <label>Phone number</label>
                    <input type="text" name="phone" placeholder="05xxxxxxxx">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role">
                        <option value="editor">Editor</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">Add editor</button>
            </form>
        </div>
    </div>
</div>