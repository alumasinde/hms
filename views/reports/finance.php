<!-- views/reports/finance.php -->
<div class="fin-container">
    <div class="page-header">
        <div>
            <h1>Finance report</h1>
            <p class="subtitle">Revenue, billing and claims for the last <?php echo $days; ?> days</p>
        </div>
        <div class="range-tabs">
            <?php foreach ([7, 30, 90] as $d): ?>
                <a href="<?php echo BASE_URL; ?>report/finance?days=<?php echo $d; ?>"
                   class="filter-btn <?php echo $days === $d ? 'active' : ''; ?>"><?php echo $d; ?>d</a>
            <?php endforeach; ?>
            <a href="<?php echo BASE_URL; ?>report/finance?days=<?php echo $days; ?>&export=csv"
               class="filter-btn"><i class="fas fa-file-csv"></i> CSV</a>
        </div>
    </div>

    <div class="fin-grid">
        <div class="card"><div class="card-body">
            <h3>Collections by method</h3>
            <table class="table">
                <thead><tr><th>Method</th><th>Receipts</th><th>Total (KES)</th></tr></thead>
                <tbody>
                    <?php foreach ($byMethod as $r): ?>
                        <tr><td><?php echo ucfirst($r->method); ?></td><td><?php echo $r->receipts; ?></td>
                            <td><?php echo number_format($r->total, 2); ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($byMethod)): ?><tr><td colspan="3" class="empty">No payments in range</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>

        <div class="card"><div class="card-body">
            <h3>Invoices by status</h3>
            <table class="table">
                <thead><tr><th>Status</th><th>Count</th><th>Invoiced</th><th>Outstanding</th></tr></thead>
                <tbody>
                    <?php foreach ($invoiced as $r): ?>
                        <tr><td><?php echo ucfirst($r->status); ?></td><td><?php echo $r->c; ?></td>
                            <td><?php echo number_format($r->invoiced, 2); ?></td>
                            <td><?php echo number_format($r->outstanding, 2); ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($invoiced)): ?><tr><td colspan="4" class="empty">No invoices in range</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>

        <div class="card"><div class="card-body">
            <h3>Insurance claims pipeline</h3>
            <table class="table">
                <thead><tr><th>Status</th><th>Count</th><th>Claimed</th><th>Approved</th></tr></thead>
                <tbody>
                    <?php foreach ($claims as $r): ?>
                        <tr><td><?php echo ucfirst($r->status); ?></td><td><?php echo $r->c; ?></td>
                            <td><?php echo number_format($r->claimed, 2); ?></td>
                            <td><?php echo number_format($r->approved, 2); ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($claims)): ?><tr><td colspan="4" class="empty">No claims in range</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>

        <div class="card"><div class="card-body">
            <h3>Daily collections</h3>
            <table class="table">
                <thead><tr><th>Day</th><th>Receipts</th><th>Total (KES)</th></tr></thead>
                <tbody>
                    <?php foreach ($byDay as $r): ?>
                        <tr><td><?php echo $r->day; ?></td><td><?php echo $r->receipts; ?></td>
                            <td><?php echo number_format($r->total, 2); ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (empty($byDay)): ?><tr><td colspan="3" class="empty">No payments in range</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>
</div>

