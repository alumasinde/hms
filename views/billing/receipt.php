<!-- views/billing/receipt.php (printable) -->
<?php
$methodLabels = [
    'cash' => 'Cash', 'mpesa' => 'M-Pesa', 'card' => 'Card',
    'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque',
    'insurance' => 'Insurance', 'waiver' => 'Waiver'
];
$orgName = defined('APP_NAME') ? APP_NAME : 'Hospital';
?>
<div class="receipt-container">
    <div class="receipt">
        <div class="receipt-header">
            <h2><?php echo htmlspecialchars($orgName); ?></h2>
            <p>OFFICIAL RECEIPT</p>
            <p class="rcpt-no"><?php echo htmlspecialchars($payment->receipt_no); ?></p>
        </div>

        <div class="receipt-body">
            <div class="rcpt-row"><span>Date:</span><strong><?php echo date('d M Y H:i', strtotime($payment->paid_at)); ?></strong></div>
            <div class="rcpt-row"><span>Received from:</span><strong><?php echo htmlspecialchars($patient->name ?? 'Walk-in'); ?></strong></div>
            <?php if ($patient && $patient->patient_no): ?>
                <div class="rcpt-row"><span>Patient no:</span><strong><?php echo htmlspecialchars($patient->patient_no); ?></strong></div>
            <?php endif; ?>
            <div class="rcpt-row"><span>Payment method:</span><strong><?php echo $methodLabels[$payment->method] ?? $payment->method; ?></strong></div>
            <?php if ($payment->transaction_code): ?>
                <div class="rcpt-row"><span>Transaction code:</span><strong><?php echo htmlspecialchars($payment->transaction_code); ?></strong></div>
            <?php endif; ?>
            <?php if ($payment->phone): ?>
                <div class="rcpt-row"><span>Phone:</span><strong><?php echo htmlspecialchars($payment->phone); ?></strong></div>
            <?php endif; ?>
        </div>

        <table class="rcpt-table">
            <thead><tr><th>Invoice</th><th>Amount (KES)</th></tr></thead>
            <tbody>
                <?php foreach ($payment->allocations as $a): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($a->invoice_no); ?> (<?php echo htmlspecialchars($a->patient_name); ?>)</td>
                        <td><?php echo number_format($a->amount, 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td><strong>Total received</strong></td><td><strong><?php echo number_format($payment->amount, 2); ?></strong></td></tr>
            </tfoot>
        </table>

        <?php if ($payment->notes): ?>
            <p class="rcpt-notes">Notes: <?php echo htmlspecialchars($payment->notes); ?></p>
        <?php endif; ?>

        <div class="receipt-footer">
            <p>Thank you.</p>
            <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
</div>

<style>
.receipt-container { display: flex; justify-content: center; padding: 30px; font-family: 'Segoe UI', Tahoma, sans-serif; background: #f8f9fa; min-height: 80vh; }
.receipt { background: #fff; width: 420px; padding: 30px; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
.receipt-header { text-align: center; border-bottom: 2px dashed #dee2e6; padding-bottom: 15px; margin-bottom: 15px; }
.receipt-header h2 { margin: 0 0 4px; font-size: 18px; color: #1e2b37; }
.receipt-header p { margin: 2px 0; color: #6c757d; font-size: 12px; letter-spacing: 1px; }
.rcpt-no { font-size: 15px; font-weight: 700; color: #0066cc !important; }
.rcpt-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 14px; }
.rcpt-row span { color: #6c757d; }
.rcpt-table { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 14px; }
.rcpt-table th { text-align: left; border-bottom: 1px solid #dee2e6; padding: 6px 4px; font-size: 12px; color: #6c757d; }
.rcpt-table td { padding: 7px 4px; border-bottom: 1px solid #f1f3f5; }
.rcpt-table td:last-child, .rcpt-table th:last-child { text-align: right; }
.rcpt-table tfoot td { border-top: 2px solid #1e2b37; border-bottom: none; font-size: 15px; }
.rcpt-notes { font-size: 12px; color: #6c757d; }
.receipt-footer { text-align: center; border-top: 2px dashed #dee2e6; padding-top: 15px; }
.btn-print { margin-top: 10px; padding: 10px 24px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
@media print {
    .btn-print, .sidebar, header, nav, .alert { display: none !important; }
    .receipt-container { padding: 0; background: #fff; }
    .receipt { box-shadow: none; width: 100%; }
    .main-content { margin: 0 !important; }
}
</style>
