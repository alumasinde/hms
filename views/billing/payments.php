<!-- views/billing/payments.php -->
<?php
$methodLabels = [
    'cash' => 'Cash', 'mpesa' => 'M-Pesa', 'card' => 'Card',
    'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque',
    'insurance' => 'Insurance', 'waiver' => 'Waiver'
];
?>
<div class="payments-container">
    <div class="page-header">
        <div>
            <h1>Payments received</h1>
            <p class="subtitle">Recent receipts across all invoices</p>
        </div>
        <div style="display:flex;gap:8px">
            <a href="<?php echo BASE_URL; ?>billing/payments?export=csv" class="btn-back" style="background:#28a745"><i class="fas fa-file-csv"></i> Export CSV</a>
            <a href="<?php echo BASE_URL; ?>billing/list" class="btn-back"><i class="fas fa-arrow-left"></i> Billing</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Receipt</th><th>Patient</th><th>Method</th><th>Amount (KES)</th><th>Reference</th><th>Received by</th><th>Date</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="8" class="empty-cell">No payments recorded</td></tr>
                    <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($p->receipt_no); ?></strong></td>
                                <td><?php echo htmlspecialchars($p->patient_name ?? '-'); ?></td>
                                <td><?php echo $methodLabels[$p->method] ?? $p->method; ?></td>
                                <td><?php echo number_format($p->amount, 2); ?></td>
                                <td><?php echo htmlspecialchars($p->transaction_code ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($p->received_by_name ?? '-'); ?></td>
                                <td><?php echo date('d M Y H:i', strtotime($p->paid_at)); ?></td>
                                <td><a href="<?php echo BASE_URL; ?>billing/receipt/<?php echo $p->id; ?>" class="btn-sm btn-primary" target="_blank"><i class="fas fa-print"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php require VIEWS_PATH . 'partials' . DS . 'pagination.php'; ?>
        </div>
    </div>
</div>

<style>
.payments-container { max-width: 1100px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
.btn-sm { text-decoration: none; }
</style>
