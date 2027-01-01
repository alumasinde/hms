<!-- views/procurement/suppliers.php -->
<div class="staff-container">
    <div class="page-header">
        <div>
            <h1>Suppliers</h1>
            <p class="subtitle">Vendors for medicines and consumables</p>
        </div>
        <a href="<?php echo BASE_URL; ?>procurement/orders" class="btn-back">Purchase orders</a>
    </div>

    <div class="card" style="margin-bottom:18px;">
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>procurement/storeSupplier" class="supplier-form">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" placeholder="Supplier name" required maxlength="255">
                <input type="text" name="contact_name" placeholder="Contact person" maxlength="255">
                <input type="text" name="phone" placeholder="Phone" maxlength="30">
                <input type="email" name="email" placeholder="Email" maxlength="150">
                <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Add supplier</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead><tr><th>Name</th><th>Contact</th><th>Phone</th><th>Email</th></tr></thead>
                <tbody>
                    <?php if (empty($suppliers)): ?>
                        <tr><td colspan="4" class="empty-cell">No suppliers yet</td></tr>
                    <?php else: ?>
                        <?php foreach ($suppliers as $s): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($s->name); ?></strong></td>
                                <td><?php echo htmlspecialchars($s->contact_name ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($s->phone ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($s->email ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.staff-container { max-width: 900px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.supplier-form { display: grid; grid-template-columns: 2fr 1.5fr 1fr 1.5fr auto; gap: 8px; }
.supplier-form input { padding: 10px; border: 1px solid #ced4da; border-radius: 8px; }
.btn-primary { background: #0066cc; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; }
.table { width: 100%; border-collapse: collapse; }
.table th, .table td { text-align: left; padding: 10px 14px; border-bottom: 1px solid #eef1f4; }
.empty-cell { text-align: center; padding: 30px; color: #6c757d; }
</style>
