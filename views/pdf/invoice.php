<?php /* views/pdf/invoice.php - standalone HTML rendered by dompdf.
         Keep CSS inline/simple: dompdf supports CSS 2.1 + basic flex. */ ?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e2b37; margin: 0; }
.header { border-bottom: 3px solid #0066cc; padding-bottom: 12px; margin-bottom: 18px; }
.header table { width: 100%; }
.facility { font-size: 15px; font-weight: bold; }
.facility-sub { color: #555; font-size: 10px; }
.doc-title { text-align: right; }
.doc-title h1 { margin: 0; font-size: 22px; color: #0066cc; letter-spacing: 2px; }
.doc-title .no { font-size: 13px; font-weight: bold; }
.meta { width: 100%; margin-bottom: 16px; }
.meta td { padding: 3px 0; vertical-align: top; }
.meta .label { color: #6c757d; width: 110px; }
.status { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 10px;
          font-weight: bold; text-transform: uppercase; }
.status.open, .status.draft { background: #fff3cd; color: #856404; }
.status.paid { background: #d4edda; color: #155724; }
.status.partially-paid { background: #d1ecf1; color: #0c5460; }
.status.cancelled, .status.waived { background: #f8d7da; color: #721c24; }
table.items { width: 100%; border-collapse: collapse; margin: 8px 0 18px; }
table.items th { background: #1e2b37; color: #fff; padding: 7px 8px; text-align: left; font-size: 10px; }
table.items td { padding: 6px 8px; border-bottom: 1px solid #e9ecef; }
table.items .num { text-align: right; }
table.totals { width: 45%; margin-left: 55%; border-collapse: collapse; }
table.totals td { padding: 4px 8px; }
table.totals .label { color: #6c757d; }
table.totals .num { text-align: right; }
table.totals tr.grand td { border-top: 2px solid #1e2b37; font-size: 13px; font-weight: bold; }
table.totals tr.balance td { color: #c0392b; font-weight: bold; }
.payments { margin-top: 18px; }
.payments h3 { font-size: 11px; margin: 0 0 6px; color: #0066cc; }
.payments table { width: 100%; border-collapse: collapse; }
.payments th { text-align: left; border-bottom: 1px solid #dee2e6; padding: 5px 6px; font-size: 10px; color: #6c757d; }
.payments td { padding: 5px 6px; border-bottom: 1px solid #f1f3f5; font-size: 10px; }
.footer { margin-top: 30px; padding-top: 10px; border-top: 1px dashed #adb5bd;
          color: #6c757d; font-size: 9px; text-align: center; }
.notes { background: #f8f9fa; padding: 8px 10px; margin-top: 14px; font-size: 10px; }
</style>
</head>
<body>

<div class="header">
    <table>
        <tr>
            <td>
                <div class="facility"><?php echo htmlspecialchars($facility['name']); ?></div>
                <div class="facility-sub">
                    <?php echo htmlspecialchars(trim($facility['address'] . ' ' . $facility['phone'] . ' ' . $facility['email'])); ?>
                </div>
            </td>
            <td class="doc-title">
                <h1>INVOICE</h1>
                <div class="no"><?php echo htmlspecialchars($invoice->invoice_no); ?></div>
            </td>
        </tr>
    </table>
</div>

<table class="meta">
    <tr>
        <td>
            <table>
                <tr><td class="label">Bill to:</td>
                    <td><strong><?php echo htmlspecialchars($invoice->patient_name); ?></strong>
                        (<?php echo htmlspecialchars($invoice->patient_no); ?>)</td></tr>
                <?php if (!empty($invoice->patient_phone)): ?>
                    <tr><td class="label">Phone:</td><td><?php echo htmlspecialchars($invoice->patient_phone); ?></td></tr>
                <?php endif; ?>
                <?php if (!empty($invoice->insurer_name)): ?>
                    <tr><td class="label">Payer:</td><td><?php echo htmlspecialchars($invoice->insurer_name); ?></td></tr>
                <?php endif; ?>
            </table>
        </td>
        <td style="text-align:right">
            <table style="margin-left:auto">
                <tr><td class="label">Date:</td><td><?php echo date('d M Y', strtotime($invoice->created_at)); ?></td></tr>
                <tr><td class="label">Status:</td>
                    <td><span class="status <?php echo $invoice->status; ?>"><?php echo $invoice->status; ?></span></td></tr>
                <tr><td class="label">Issued by:</td><td><?php echo htmlspecialchars($invoice->created_by_name ?? ''); ?></td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr><th style="width:55%">Item</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Total</th></tr>
    </thead>
    <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?php echo htmlspecialchars($it->description); ?></td>
                <td class="num"><?php echo rtrim(rtrim(number_format($it->quantity, 2), '0'), '.'); ?></td>
                <td class="num"><?php echo number_format($it->unit_price, 2); ?></td>
                <td class="num"><?php echo number_format($it->total, 2); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table class="totals">
    <tr><td class="label">Subtotal</td><td class="num"><?php echo number_format($invoice->subtotal, 2); ?></td></tr>
    <?php if ((float)$invoice->discount > 0): ?>
        <tr><td class="label">Discount</td><td class="num">-<?php echo number_format($invoice->discount, 2); ?></td></tr>
    <?php endif; ?>
    <?php if ((float)$invoice->tax > 0): ?>
        <tr><td class="label">Tax</td><td class="num"><?php echo number_format($invoice->tax, 2); ?></td></tr>
    <?php endif; ?>
    <tr class="grand"><td class="label">Total (KES)</td><td class="num"><?php echo number_format($invoice->total, 2); ?></td></tr>
    <tr><td class="label">Paid</td><td class="num"><?php echo number_format($invoice->paid_amount, 2); ?></td></tr>
    <tr class="balance"><td class="label">Balance</td><td class="num"><?php echo number_format($invoice->balance, 2); ?></td></tr>
</table>

<?php if (!empty($payments)): ?>
    <div class="payments">
        <h3>Payments received</h3>
        <table>
            <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th style="text-align:right">Amount</th></tr></thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p->receipt_no); ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($p->paid_at)); ?></td>
                        <td><?php echo htmlspecialchars($p->method); ?></td>
                        <td style="text-align:right"><?php echo number_format($p->amount, 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php if (!empty($invoice->notes)): ?>
    <div class="notes">Notes: <?php echo htmlspecialchars($invoice->notes); ?></div>
<?php endif; ?>

<div class="footer">
    Generated <?php echo date('d M Y H:i'); ?> by <?php echo htmlspecialchars($facility['name']); ?> HIMS
</div>

</body>
</html>
