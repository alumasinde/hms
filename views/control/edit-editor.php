<!-- views/control/edit-editor.php -->
<div class="control-container">
    <div class="page-header">
        <h1>Edit editor</h1>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back">Back</a>
    </div>

    <?php if (Session::hasFlash('error')): ?>
        <div class="alert alert-error"><?php echo Session::flash('error'); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/editEditorPost/<?php echo $editor->id; ?>">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($editor->name); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($editor->email); ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone number</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($editor->phone); ?>">
                </div>
                <button type="submit" class="btn-submit">Save changes</button>
            </form>
        </div>
    </div>
</div>