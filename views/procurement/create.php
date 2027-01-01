<!-- views/procurement/create.php -->
<div class="form-container">
    <div class="page-header">
        <div>
            <h1>New purchase order</h1>
            <p class="subtitle">Draft an order; receiving lines adds stock to the ledger</p>
        </div>
        <a href="<?php echo BASE_URL; ?>procurement/orders" class="btn-back"><i class="fas fa-arrow-left"></i> Orders</a>
    </div>

    <?php if (!empty($lowStock)): ?>
        <div class="card" style="margin-bottom:14px;background:#fff8e6;">
            <div class="card-body">
                <strong>Low stock to consider:</strong>
                <?php foreach ($lowStock as $m): ?>
                    <span class="chip"><?php echo htmlspecialchars($m->name); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>procurement/store">
                <?php echo csrf_field(); ?>

                <label>Supplier</label>
                <select name="supplier_id">
                    <option value="">No supplier...</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?php echo $s->id; ?>"><?php echo htmlspecialchars($s->name); ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Items</label>
                <div id="items">
                    <div class="item-row">
                        <select name="item_medicine_id[]" class="med-select">
                            <option value="">Custom item...</option>
                            <?php foreach ($medicines as $m): ?>
                                <option value="<?php echo $m->id; ?>"><?php echo htmlspecialchars($m->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="item_description[]" placeholder="Description" required>
                        <input type="number" name="item_qty[]" placeholder="Qty" min="1" required>
                        <input type="number" name="item_cost[]" placeholder="Unit cost" min="0" step="0.01">
                    </div>
                </div>
                <button type="button" class="btn-link" onclick="addItem()">+ Add line</button>

                <label>Notes</label>
                <textarea name="notes" maxlength="1000"></textarea>

                <button type="submit" class="btn-primary">Draft order</button>
            </form>
        </div>
    </div>
</div>

<script>
function addItem() {
    var row = document.querySelector('#items .item-row').cloneNode(true);
    row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
    row.querySelector('select').value = '';
    document.getElementById('items').appendChild(row);
}
document.getElementById('items').addEventListener('change', function (e) {
    if (e.target.classList.contains('med-select') && e.target.value) {
        var name = e.target.options[e.target.selectedIndex].text;
        e.target.closest('.item-row').querySelector('input[name="item_description[]"]').value = name;
    }
});
</script>

<style>
.form-container { max-width: 720px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.chip { display: inline-block; background: #fff; border: 1px solid #e0c98a; border-radius: 14px; padding: 3px 10px; margin: 3px; font-size: 12px; }
label { display: block; font-weight: 600; margin: 14px 0 5px; }
input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 8px; box-sizing: border-box; font-size: 14px; }
textarea { min-height: 60px; }
.item-row { display: grid; grid-template-columns: 1.4fr 1.6fr 0.6fr 0.8fr; gap: 8px; margin-bottom: 8px; }
.btn-link { background: none; border: none; color: #0066cc; cursor: pointer; padding: 6px 0; }
.btn-primary { margin-top: 18px; background: #0066cc; color: #fff; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; }
</style>
