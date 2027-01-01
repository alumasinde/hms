<!-- views/billing/view.php -->
<?php
$statusBadge = [
    'draft' => 'badge-info', 'open' => 'badge-warning', 'partially-paid' => 'badge-primary',
    'paid' => 'badge-success', 'cancelled' => 'badge-danger', 'waived' => 'badge-info'
];
$methodLabels = [
    'cash' => 'Cash', 'mpesa' => 'M-Pesa', 'card' => 'Card',
    'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque',
    'insurance' => 'Insurance', 'waiver' => 'Waiver'
];
$canPay = in_array($invoice->status, ['open', 'partially-paid']);
?>
<div class="invoice-container">
    <div class="page-header">
        <div>
            <h1>Invoice <?php echo htmlspecialchars($invoice->invoice_no); ?></h1>
            <p class="subtitle">
                <?php echo htmlspecialchars($invoice->patient_name); ?> ·
                <span class="badge <?php echo $statusBadge[$invoice->status]; ?>"><?php echo ucfirst($invoice->status); ?></span> ·
                <?php echo date('d M Y', strtotime($invoice->created_at)); ?>
            </p>
        </div>
        <div class="header-actions">
            <?php if ($invoice->visit_ref): ?>
                <a href="<?php echo BASE_URL; ?>visit/views/<?php echo $invoice->visit_ref; ?>" class="btn-alt">Visit</a>
            <?php endif; ?>
            <?php if ($invoice->insurer_name && Auth::can('manage_insurance')): ?>
                <a href="<?php echo BASE_URL; ?>insurance/createClaim?invoice_id=<?php echo $invoice->id; ?>" class="btn-alt">
                    <i class="fas fa-file-invoice"></i> Create claim
                </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>billing/invoicePdf/<?php echo $invoice->id; ?>" class="btn-alt">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
            <?php if ((float)$invoice->paid_amount == 0 && Auth::can('cancel_invoice')): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>billing/cancel/<?php echo $invoice->id; ?>" style="display:inline" onsubmit="return confirm('Cancel this invoice?')">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-alt danger"><i class="fas fa-ban"></i> Cancel</button>
                </form>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>billing/list" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="invoice-meta">
        <div class="meta-box">
            <span class="meta-label">Patient</span>
            <a href="<?php echo BASE_URL; ?>patient/views/<?php echo $invoice->patient_id; ?>">
                <?php echo htmlspecialchars($invoice->patient_name); ?>
            </a>
            <small class="muted"><?php echo htmlspecialchars($invoice->patient_no ?? ''); ?> <?php echo $invoice->patient_phone ? '· ' . htmlspecialchars($invoice->patient_phone) : ''; ?></small>
        </div>
        <div class="meta-box">
            <span class="meta-label">Payer</span>
            <strong><?php echo $invoice->insurer_name ? htmlspecialchars($invoice->insurer_name) : 'Cash / self-pay'; ?></strong>
        </div>
        <div class="meta-box">
            <span class="meta-label">Created by</span>
            <?php echo htmlspecialchars($invoice->created_by_name ?? '-'); ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3><i class="fas fa-list"></i> Items</h3></div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Description</th><th>Qty</th><th>Unit price</th><th>Total</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($item->description); ?>
                                <?php if ($item->service_code): ?><small class="muted">(<?php echo htmlspecialchars($item->service_code); ?>)</small><?php endif; ?>
                            </td>
                            <td><?php echo rtrim(rtrim(number_format($item->quantity, 2), '0'), '.'); ?></td>
                            <td><?php echo number_format($item->unit_price, 2); ?></td>
                            <td><?php echo number_format($item->total, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="3" class="tfoot-label">Subtotal</td><td><?php echo number_format($invoice->subtotal, 2); ?></td></tr>
                    <?php if ((float)$invoice->discount > 0): ?>
                        <tr><td colspan="3" class="tfoot-label">Discount</td><td>-<?php echo number_format($invoice->discount, 2); ?></td></tr>
                    <?php endif; ?>
                    <tr class="total-row"><td colspan="3" class="tfoot-label"><strong>Total (KES)</strong></td><td><strong><?php echo number_format($invoice->total, 2); ?></strong></td></tr>
                    <tr><td colspan="3" class="tfoot-label">Paid</td><td class="paid-txt"><?php echo number_format($invoice->paid_amount, 2); ?></td></tr>
                    <tr class="balance-row"><td colspan="3" class="tfoot-label"><strong>Balance</strong></td><td><strong><?php echo number_format($invoice->balance, 2); ?></strong></td></tr>
                </tfoot>
            </table>
        </div>
    </div>

    <?php if ($canPay): ?>
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-money-bill-wave"></i> Record payment</h3></div>
            <div class="card-body">
                <form method="POST" action="<?php echo BASE_URL; ?>billing/pay/<?php echo $invoice->id; ?>" class="pay-form">
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label>Amount (KES)</label>
                        <input type="number" step="0.01" min="0.01" max="<?php echo $invoice->balance; ?>"
                               name="amount" value="<?php echo number_format($invoice->balance, 2, '.', ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Method</label>
                        <select name="method" id="payMethod" onchange="toggleMpesa()">
                            <?php foreach ($methodLabels as $k => $v): ?>
                                <option value="<?php echo $k; ?>"><?php echo $v; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mpesa-field" id="txnField" style="display:none;">
                        <label>M-Pesa confirmation code</label>
                        <input type="text" name="transaction_code" placeholder="e.g. QHK7PL2ZXC" maxlength="60">
                    </div>
                    <div class="form-group mpesa-field" id="phoneField" style="display:none;">
                        <label>Phone</label>
                        <input type="text" name="phone" placeholder="07XXXXXXXX" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <input type="text" name="payment_notes" maxlength="500">
                    </div>
                    <div class="form-group btn-cell">
                        <button type="submit" class="btn-submit"><i class="fas fa-check"></i> Record payment</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3><i class="fas fa-mobile-alt"></i> M-Pesa STK push</h3></div>
            <div class="card-body">
                <form method="POST" action="<?php echo BASE_URL; ?>billing/stkPush/<?php echo $invoice->id; ?>" class="pay-form">
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label>Payer phone</label>
                        <input type="text" name="phone" placeholder="07XXXXXXXX" maxlength="20" required>
                    </div>
                    <div class="form-group">
                        <label>Amount (KES)</label>
                        <input type="number" step="0.01" min="1" max="<?php echo $invoice->balance; ?>"
                               name="amount" value="<?php echo number_format($invoice->balance, 2, '.', ''); ?>" required>
                    </div>
                    <div class="form-group btn-cell">
                        <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Send STK push</button>
                    </div>
                </form>
                <?php if (!empty($mpesaTxns)): ?>
                    <table class="items-table" style="margin-top:12px">
                        <thead><tr><th>Phone</th><th>Amount</th><th>Status</th><th>Receipt</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($mpesaTxns as $t): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($t->phone); ?></td>
                                    <td><?php echo number_format($t->amount, 2); ?></td>
                                    <td><span class="badge <?php echo $t->status === 'success' ? 'paid' : ($t->status === 'pending' ? 'open' : 'cancelled'); ?>"><?php echo ucfirst($t->status); ?></span></td>
                                    <td><?php echo htmlspecialchars($t->mpesa_receipt ?? '-'); ?></td>
                                    <td>
                                        <?php if ($t->status === 'pending'): ?>
                                            <form method="POST" action="<?php echo BASE_URL; ?>billing/mpesaStatus/<?php echo $t->id; ?>" style="display:inline">
                                                <?php echo csrf_field(); ?>
                                                <button type="submit" class="btn-alt" style="padding:4px 10px;font-size:12px">Check status</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($payments)): ?>
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-receipt"></i> Payments received</h3></div>
            <div class="card-body" style="padding:0;">
                <table class="table">
                    <thead>
                        <tr><th>Receipt</th><th>Method</th><th>Amount</th><th>Reference</th><th>Received by</th><th>Date</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($p->receipt_no); ?></td>
                                <td><?php echo $methodLabels[$p->method] ?? $p->method; ?></td>
                                <td><?php echo number_format($p->allocated, 2); ?></td>
                                <td><?php echo htmlspecialchars($p->transaction_code ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($p->received_by_name ?? '-'); ?></td>
                                <td><?php echo date('d M Y H:i', strtotime($p->paid_at)); ?></td>
                                <td><a href="<?php echo BASE_URL; ?>billing/receipt/<?php echo $p->id; ?>" class="btn-sm btn-primary" target="_blank"><i class="fas fa-print"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleMpesa() {
    var isMpesa = document.getElementById('payMethod').value === 'mpesa';
    document.getElementById('txnField').style.display = isMpesa ? '' : 'none';
    document.getElementById('phoneField').style.display = isMpesa ? '' : 'none';
}
toggleMpesa();
</script>

<style>
.invoice-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
.page-header h1 { font-size: 24px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.header-actions { display: flex; gap: 8px; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.btn-alt { padding: 8px 14px; background: #e9ecef; color: #495057; border-radius: 8px; text-decoration: none; border: none; cursor: pointer; font-size: 13px; }
.btn-alt.danger { background: #f8d7da; color: #721c24; }
.invoice-meta { display: flex; gap: 14px; margin-bottom: 18px; flex-wrap: wrap; }
.meta-box { background: #fff; padding: 12px 18px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.06); display: flex; flex-direction: column; gap: 3px; }
.meta-label { font-size: 11px; text-transform: uppercase; color: #6c757d; letter-spacing: .5px; }
.badge-primary { background: #0066cc; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.card { margin-bottom: 18px; }
.tfoot-label { text-align: right; color: #495057; }
.total-row td { border-top: 2px solid #1e2b37; }
.balance-row td { color: #dc3545; }
.paid-txt { color: #28a745; }
.pay-form { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; }
.pay-form .form-group { min-width: 150px; }
.pay-form label { display: block; font-weight: 600; margin-bottom: 5px; font-size: 13px; color: #495057; }
.pay-form input, .pay-form select { padding: 8px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; }
.btn-cell { margin-left: auto; }
.btn-submit { padding: 9px 20px; background: #28a745; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
.muted { color: #6c757d; }
.btn-sm { text-decoration: none; }
</style>
