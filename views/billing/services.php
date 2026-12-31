<!-- views/billing/services.php -->
<?php
$categories = ['consultation', 'laboratory', 'radiology', 'pharmacy', 'procedure', 'bed', 'registration', 'other'];
$canEdit = Auth::hasAnyRole([ROLE_ADMIN, ROLE_CASHIER]);
?>
<div class="svc-container">
    <div class="page-header">
        <div>
            <h1>Service price list</h1>
            <p class="subtitle">Chargeable services and their prices (KES)</p>
        </div>
        <a href="<?php echo BASE_URL; ?>billing/list" class="btn-back"><i class="fas fa-arrow-left"></i> Billing</a>
    </div>

    <?php if ($canEdit): ?>
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-plus"></i> Add service</h3></div>
            <div class="card-body">
                <form method="POST" action="<?php echo BASE_URL; ?>billing/storeService" class="add-form">
                    <?php echo csrf_field(); ?>
                    <input type="text" name="code" placeholder="Code (e.g. CONS-GP)" maxlength="30">
                    <input type="text" name="name" placeholder="Service name" required>
                    <select name="category">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo $c; ?>"><?php echo ucfirst($c); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="price" step="0.01" min="0" placeholder="Price (KES)" required>
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Add</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr><th>Code</th><th>Service</th><th>Category</th><th>Price (KES)</th><th>Active</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <form method="POST" action="<?php echo BASE_URL; ?>billing/updateService/<?php echo $s->id; ?>">
                                <?php echo csrf_field(); ?>
                                <td><?php echo htmlspecialchars($s->code ?? '-'); ?></td>
                                <td>
                                    <?php if ($canEdit): ?>
                                        <input type="text" name="name" value="<?php echo htmlspecialchars($s->name); ?>" class="inline-input">
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($s->name); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo ucfirst($s->category); ?></td>
                                <td>
                                    <?php if ($canEdit): ?>
                                        <input type="number" step="0.01" min="0" name="price" value="<?php echo $s->price; ?>" class="inline-input price">
                                    <?php else: ?>
                                        <?php echo number_format($s->price, 2); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($canEdit): ?>
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" name="is_active" value="1" <?php echo $s->is_active ? 'checked' : ''; ?>>
                                    <?php else: ?>
                                        <?php echo $s->is_active ? '<i class="fas fa-check" style="color:#28a745"></i>' : '-'; ?>
                                    <?php endif; ?>
                                </td>
                                <?php if ($canEdit): ?>
                                    <td><button type="submit" class="btn-sm btn-primary"><i class="fas fa-save"></i></button></td>
                                <?php endif; ?>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.svc-container { max-width: 1000px; margin: 0 auto; padding: 25px; font-family: 'Segoe UI', Tahoma, sans-serif; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.page-header h1 { font-size: 26px; font-weight: 800; color: #1e2b37; margin: 0 0 4px; }
.subtitle { color: #6c757d; font-size: 14px; margin: 0; }
.btn-back { padding: 8px 16px; background: #6c757d; color: #fff; border-radius: 8px; text-decoration: none; }
.add-form { display: flex; gap: 10px; flex-wrap: wrap; }
.add-form input, .add-form select { padding: 9px 12px; border: 1px solid #ced4da; border-radius: 8px; font-size: 14px; }
.add-form input[name=name] { flex: 1; min-width: 200px; }
.add-form input[name=price] { width: 130px; }
.btn-submit { padding: 9px 18px; background: #0066cc; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
.inline-input { padding: 6px 9px; border: 1px solid #dee2e6; border-radius: 6px; width: 90%; }
.inline-input.price { width: 110px; }
.btn-sm { border: none; cursor: pointer; }
</style>
