<!-- views/control/edit-production.php -->
<div class="control-container">
    <div class="page-header">
        <h1><?php echo $id ? 'Edit production' : 'Add new production'; ?></h1>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back">Back</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/editProductionPost/<?php echo $id; ?>">
                <div class="form-group">
                    <label>Product name</label>
                    <input type="text" name="product_name" value="<?php echo htmlspecialchars($production->product_name ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" name="quantity" value="<?php echo $production->quantity ?? 0; ?>" min="1" required>
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <select name="unit">
                        <option value="Piece" <?php echo ($production->unit ?? '') == 'Piece' ? 'selected' : ''; ?>>Piece</option>
                        <option value="Box" <?php echo ($production->unit ?? '') == 'Box' ? 'selected' : ''; ?>>Box</option>
                        <option value="Strip" <?php echo ($production->unit ?? '') == 'Strip' ? 'selected' : ''; ?>>Strip</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Production date</label>
                    <input type="date" name="production_date" value="<?php echo $production->production_date ?? date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="2"><?php echo htmlspecialchars($production->notes ?? ''); ?></textarea>
                </div>
                <button type="submit" class="btn-submit">Save</button>
            </form>
        </div>
    </div>
</div>