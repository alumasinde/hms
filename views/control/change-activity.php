<!-- views/control/change-activity.php -->
<div class="control-container">
    <div class="page-header">
        <h1>Change status</h1>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back">Back</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/changeActivityPost">
                <div class="form-group">
                    <label>Select editor</label>
                    <select name="editor_id" required>
                        <option value="">-- Select --</option>
                        <?php foreach ($editors as $editor): ?>
                            <option value="<?php echo $editor->id; ?>">
                                <?php echo htmlspecialchars($editor->name); ?>
                                (Current: <?php echo $editor->is_active ? 'Active' : 'Inactive'; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>New status</label>
                    <select name="status">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">Change status</button>
            </form>
        </div>
    </div>
</div>