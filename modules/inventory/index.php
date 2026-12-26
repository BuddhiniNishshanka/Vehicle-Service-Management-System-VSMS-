<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('inventory');

$pageTitle = 'Spare Parts Inventory';
$search = trim((string) get('q', ''));
$lowOnly = get('low', '') === '1';
$page = max(1, (int) get('page', 1));

$where = ['sp.status != "discontinued"'];
$params = [];
if ($search) {
    $where[] = '(sp.name LIKE ? OR sp.part_number LIKE ? OR sp.category LIKE ?)';
    $s = "%{$search}%";
    $params = array_merge($params, [$s, $s, $s]);
}
if ($lowOnly) $where[] = 'sp.quantity <= sp.reorder_level';
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM spare_parts sp WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page);

$stmt = db()->prepare(
    "SELECT sp.*, s.name AS supplier_name FROM spare_parts sp
     LEFT JOIN suppliers s ON s.id = sp.supplier_id
     WHERE {$whereSql} ORDER BY sp.name LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$parts = $stmt->fetchAll();

// Stock in
if (isPost() && post('action') === 'stock_in') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $partId = (int) post('part_id');
        $qty = (int) post('quantity');
        $cost = (float) post('unit_cost', 0);
        if ($partId && $qty > 0) {
            db()->prepare('UPDATE spare_parts SET quantity = quantity + ? WHERE id=?')->execute([$qty, $partId]);
            db()->prepare('INSERT INTO stock_movements (part_id, movement_type, quantity, unit_cost, reference_type, created_by) VALUES (?,?,?,?,?,?)')
                ->execute([$partId, 'in', $qty, $cost, 'manual', Auth::id()]);
            logActivity('stock_in', 'inventory', $partId, "Stock in +{$qty}");
            flash('success', 'Stock added successfully.');
            redirect('index.php');
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search parts..." value="<?= e($search) ?>" style="min-width:200px">
        <label class="form-check-label d-flex align-items-center gap-1 small">
            <input type="checkbox" name="low" value="1" class="form-check-input" <?= $lowOnly ? 'checked' : '' ?> onchange="this.form.submit()"> Low Stock
        </label>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
    </form>
    <div class="d-flex gap-2">
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#stockInModal"><i class="bi bi-box-arrow-in-down me-1"></i>Stock In</button>
        <a href="create.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Part</a>
    </div>
</div>
<div class="card"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr><th>Part No.</th><th>Name</th><th>Category</th><th>Cost</th><th>Selling</th><th>Qty</th><th>Reorder</th><th>Supplier</th><th>Status</th></tr></thead>
<tbody>
<?php if (empty($parts)): ?>
<tr><td colspan="9" class="text-center text-muted py-4">No parts found</td></tr>
<?php else: foreach ($parts as $p):
    $isLow = (int)$p['quantity'] <= (int)$p['reorder_level'];
?>
<tr class="<?= $isLow ? 'table-warning' : '' ?>">
    <td><code><?= e($p['part_number']) ?></code></td>
    <td><strong><?= e($p['name']) ?></strong></td>
    <td><?= e($p['category']) ?></td>
    <td><?= formatCurrency((float)$p['cost_price']) ?></td>
    <td><?= formatCurrency((float)$p['selling_price']) ?></td>
    <td><strong class="<?= $isLow ? 'text-danger' : '' ?>"><?= (int)$p['quantity'] ?></strong> <?= e($p['unit']) ?></td>
    <td><?= (int)$p['reorder_level'] ?></td>
    <td><?= e($p['supplier_name'] ?? '-') ?></td>
    <td><?= $isLow ? '<span class="badge bg-danger">Low</span>' : statusBadge($p['status']) ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div></div></div>

<!-- Stock In Modal -->
<div class="modal fade" id="stockInModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="stock_in">
<div class="modal-header"><h5 class="modal-title">Stock In</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3"><label class="form-label">Part</label>
        <select name="part_id" class="form-select" required>
            <option value="">Select Part</option>
            <?php
            $allParts = db()->query('SELECT id, part_number, name FROM spare_parts WHERE status="active" ORDER BY name')->fetchAll();
            foreach ($allParts as $ap): ?>
            <option value="<?= $ap['id'] ?>"><?= e($ap['name'] . ' (' . $ap['part_number'] . ')') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="row g-2">
        <div class="col-6"><label class="form-label">Quantity</label><input type="number" name="quantity" class="form-control" min="1" required></div>
        <div class="col-6"><label class="form-label">Unit Cost (Rs.)</label><input type="number" name="unit_cost" class="form-control" step="0.01" min="0"></div>
    </div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Add Stock</button></div>
</form>
</div></div></div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
