<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('inventory');

$pageTitle = 'Add Spare Part';
$errors = [];
$suppliers = db()->query('SELECT id, name FROM suppliers WHERE status="active" ORDER BY name')->fetchAll();

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $errors[] = 'Invalid token.';
    } else {
        $partNo = strtoupper(trim((string) post('part_number')));
        $name = trim((string) post('name'));
        $category = trim((string) post('category', 'General'));
        $cost = (float) post('cost_price', 0);
        $selling = (float) post('selling_price', 0);
        $qty = (int) post('quantity', 0);
        $reorder = (int) post('reorder_level', 10);
        $supplierId = post('supplier_id') ? (int) post('supplier_id') : null;
        $unit = trim((string) post('unit', 'pcs'));

        if ($partNo === '' || $name === '') $errors[] = 'Part number and name required.';
        $chk = db()->prepare('SELECT id FROM spare_parts WHERE part_number=?');
        $chk->execute([$partNo]);
        if ($chk->fetch()) $errors[] = 'Part number already exists.';

        if (empty($errors)) {
            db()->prepare(
                'INSERT INTO spare_parts (part_number, name, category, cost_price, selling_price, quantity, reorder_level, supplier_id, unit)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            )->execute([$partNo, $name, $category, $cost, $selling, $qty, $reorder, $supplierId, $unit]);
            $id = (int) db()->lastInsertId();
            if ($qty > 0) {
                db()->prepare('INSERT INTO stock_movements (part_id, movement_type, quantity, unit_cost, reference_type, created_by) VALUES (?,?,?,?,?,?)')
                    ->execute([$id, 'in', $qty, $cost, 'initial', Auth::id()]);
            }
            logActivity('create', 'inventory', $id, "Added part {$partNo}");
            flash('success', 'Part added successfully.');
            redirect('index.php');
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card"><div class="card-header">Add Spare Part</div><div class="card-body">
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST"><?= csrfField() ?>
<div class="row g-3">
    <div class="col-md-6"><label class="form-label">Part Number *</label><input type="text" name="part_number" class="form-control text-uppercase" value="<?= e(post('part_number','')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Name *</label><input type="text" name="name" class="form-control" value="<?= e(post('name','')) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Category</label><input type="text" name="category" class="form-control" value="<?= e(post('category','General')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Unit</label><input type="text" name="unit" class="form-control" value="<?= e(post('unit','pcs')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Cost Price (Rs.)</label><input type="number" name="cost_price" class="form-control" step="0.01" min="0" value="<?= e(post('cost_price','0')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Selling Price (Rs.)</label><input type="number" name="selling_price" class="form-control" step="0.01" min="0" value="<?= e(post('selling_price','0')) ?>"></div>
    <div class="col-md-4"><label class="form-label">Initial Qty</label><input type="number" name="quantity" class="form-control" min="0" value="<?= e(post('quantity','0')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Reorder Level</label><input type="number" name="reorder_level" class="form-control" min="0" value="<?= e(post('reorder_level','10')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Supplier</label>
        <select name="supplier_id" class="form-select">
            <option value="">— None —</option>
            <?php foreach ($suppliers as $s): ?>
            <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Save Part</button>
    <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
</div>
</form>
</div></div></div></div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
