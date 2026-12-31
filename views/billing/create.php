<!-- views/billing/create.php -->
<div class="invoice-form-container">
    <div class="page-header">
        <div>
            <h1>New invoice</h1>
            <p class="subtitle">Bill a patient for services (amounts in KES)</p>
        </div>
        <a href="<?php echo BASE_URL; ?>billing/list" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?php echo BASE_URL; ?>billing/store" id="invoiceForm">
        <?php echo csrf_field(); ?>
        <?php if ($visitId): ?><input type="hidden" name="visit_id" value="<?php echo (int)$visitId; ?>"><?php endif; ?>

        <div class="card">
            <div class="card-header"><h3><i class="fas fa-user"></i> Patient &amp; payer</h3></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Patient <span class="req">*</span></label>
                        <?php if ($patient): ?>
                            <input type="hidden" name="patient_id" value="<?php echo $patient->id; ?>">
                            <div class="static-field"><?php echo htmlspecialchars(($patient->patient_no ? $patient->patient_no . ' - ' : '') . $patient->name); ?></div>
                        <?php else: ?>
                            <select name="patient_id" required>
                                <option value="">Select patient</option>
                                <?php foreach ($patients as $p): ?>
                                    <option value="<?php echo $p->id; ?>"><?php echo htmlspecialchars(($p->patient_no ? $p->patient_no . ' - ' : '') . $p->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($insurances)): ?>
                        <div class="form-group">
                            <label>Billed to insurer</label>
                            <select name="payer_insurance_id">
                                <option value="">Cash / self-pay</option>
                                <?php foreach ($insurances as $pi): ?>
                                    <option value="<?php echo $pi->insurer_id; ?>">
                                        <?php echo htmlspecialchars($pi->insurer_name); ?> (<?php echo htmlspecialchars($pi->member_no); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> Line items</h3>
                <button type="button" class="btn-sm btn-primary" onclick="addRow()"><i class="fas fa-plus"></i> Add item</button>
            </div>
            <div class="card-body" style="padding:0;">
                <table class="table items-table">
                    <thead>
                        <tr>
                            <th style="width:40%">Service / description</th>
                            <th style="width:12%">Qty</th>
                            <th style="width:18%">Unit price (KES)</th>
                            <th style="width:15%">Total</th>
                            <th style="width:8%"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody"></tbody>
                </table>
            </div>
        </div>

        <div class="card totals-card">
            <div class="card-body">
                <div class="totals-grid">
                    <div class="form-group">
                        <label>Discount (KES)</label>
                        <input type="number" step="0.01" min="0" name="discount" id="discount" value="0" oninput="recalc()">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <input type="text" name="notes" placeholder="Optional">
                    </div>
                    <div class="totals-display">
                        <div>Subtotal: <strong id="subtotalTxt">0.00</strong></div>
                        <div class="grand">Total: <strong id="totalTxt">0.00</strong> KES</div>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="<?php echo BASE_URL; ?>billing/list" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Create invoice</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
var services = <?php echo json_encode(array_map(function ($s) {
    return ['id' => $s->id, 'name' => $s->name, 'price' => (float)$s->price, 'code' => $s->code];
}, $services)); ?>;

function addRow() {
    var tbody = document.getElementById('itemsBody');
    var tr = document.createElement('tr');

    var opts = '<option value="">Custom item</option>';
    services.forEach(function (s) {
        opts += '<option value="' + s.id + '" data-price="' + s.price + '" data-name="' + s.name.replace(/"/g, '&quot;') + '">'
              + (s.code ? s.code + ' - ' : '') + s.name + ' (' + s.price.toLocaleString() + ')</option>';
    });

    tr.innerHTML =
        '<td><select class="svc-select" onchange="pickService(this)">' + opts + '</select>' +
        '<input type="hidden" name="item_service_id[]">' +
        '<input type="text" name="item_description[]" placeholder="Description" required style="margin-top:5px"></td>' +
        '<td><input type="number" name="item_qty[]" value="1" min="0.5" step="0.5" required oninput="recalc()"></td>' +
        '<td><input type="number" name="item_price[]" value="0" min="0" step="0.01" required oninput="recalc()"></td>' +
        '<td class="line-total">0.00</td>' +
        '<td><button type="button" class="btn-sm btn-danger" onclick="this.closest(\'tr\').remove();recalc()"><i class="fas fa-trash"></i></button></td>';

    tbody.appendChild(tr);
}

function pickService(sel) {
    var opt = sel.options[sel.selectedIndex];
    var row = sel.closest('tr');
    row.querySelector('input[name="item_service_id[]"]').value = opt.value || '';
    if (opt.value) {
        row.querySelector('input[name="item_description[]"]').value = opt.dataset.name;
        row.querySelector('input[name="item_price[]"]').value = opt.dataset.price;
    }
    recalc();
}

function recalc() {
    var subtotal = 0;
    document.querySelectorAll('#itemsBody tr').forEach(function (tr) {
        var qty = parseFloat(tr.querySelector('input[name="item_qty[]"]').value) || 0;
        var price = parseFloat(tr.querySelector('input[name="item_price[]"]').value) || 0;
        var line = qty * price;
        tr.querySelector('.line-total').textContent = line.toFixed(2);
        subtotal += line;
    });
    var discount = parseFloat(document.getElementById('discount').value) || 0;
    document.getElementById('subtotalTxt').textContent = subtotal.toFixed(2);
    document.getElementById('totalTxt').textContent = Math.max(0, subtotal - discount).toFixed(2);
}

addRow();
</script>

<style>
.invoice-form-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.card { margin-bottom: 18px; }
.card-header { display: flex; justify-content: space-between; align-items: center; }
.form-group { margin-bottom: 12px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #495057; font-size: 14px; }
.form-group input, .form-group select { width: 100%; padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.req { color: #dc3545; }
.static-field { padding: 9px 12px; background: #e9ecef; border-radius: 8px; font-weight: 600; }
.items-table input, .items-table select { width: 100%; padding: 7px 10px; border: 1px solid #ced4da; border-radius: 6px; box-sizing: border-box; }
.line-total { font-weight: 600; }
.totals-grid { display: grid; grid-template-columns: 1fr 2fr 1fr; gap: 14px; align-items: end; }
.totals-display { text-align: right; font-size: 14px; }
.totals-display .grand { font-size: 18px; color: #0066cc; margin-top: 4px; }
.form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px; }
.btn-cancel { padding: 10px 20px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; }
.btn-submit { padding: 10px 20px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
.btn-sm { border: none; cursor: pointer; }
</style>
