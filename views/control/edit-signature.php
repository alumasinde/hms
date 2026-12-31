<!-- views/control/edit-signature.php -->
<div class="control-container">
    <div class="page-header">
        <h1>Edit signature</h1>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back">Back</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/editSignaturePost">
                <div class="form-group">
                    <label>Select editor</label>
                    <select name="editor_id" required>
                        <option value="">-- Select --</option>
                        <?php foreach ($editors as $editor): ?>
                            <option value="<?php echo $editor->id; ?>">
                                <?php echo htmlspecialchars($editor->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Electronic signature</label>
                    <textarea name="signature" rows="5" placeholder="Enter signature..."></textarea>
                </div>
                <button type="submit" class="btn-submit">Save signature</button>
            </form>
        </div>
    </div>
</div>