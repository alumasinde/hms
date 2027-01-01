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

<style>
.fin-container { max-width: 1150px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.range-tabs { display: flex; gap: 8px; }
.filter-btn { padding: 7px 14px; border-radius: 20px; background: #e9ecef; color: #495057; text-decoration: none; font-size: 13px; }
.filter-btn.active { background: #0066cc; color: #fff; }
.fin-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(380px, 100%), 1fr)); gap: 16px; }
.fin-grid h3 { margin-top: 0; }
.fin-grid .card-body { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; font-size: 14px; }
.table th, .table td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #eef1f4; }
.empty { text-align: center; color: #6c757d; padding: 16px; }
</style>
