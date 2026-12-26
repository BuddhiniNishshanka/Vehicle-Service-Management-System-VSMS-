<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('vehicles');

$pageTitle = 'Vehicles';
$search = trim((string) get('q', ''));
$page = max(1, (int) get('page', 1));

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(v.vehicle_number LIKE ? OR v.brand LIKE ? OR v.model LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
    $s = "%{$search}%";
    $params = array_merge($params, [$s, $s, $s, $s, $s]);
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM vehicles v JOIN customers c ON c.id = v.customer_id WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page);

$stmt = db()->prepare(
    "SELECT v.*, c.full_name, c.phone
     FROM vehicles v JOIN customers c ON c.id = v.customer_id
     WHERE {$whereSql} ORDER BY v.created_at DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search vehicle, brand, customer..." value="<?= e($search) ?>" style="min-width:250px">
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
    </form>
    <a href="create.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Vehicle</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Vehicle No.</th>
                        <th>Brand / Model</th>
                        <th>Year</th>
                        <th>Fuel</th>
                        <th>Mileage</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th width="100">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($vehicles)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No vehicles found</td></tr>
                <?php else: foreach ($vehicles as $v): ?>
                    <tr>
                        <td><strong><?= e($v['vehicle_number']) ?></strong></td>
                        <td><?= e($v['brand'] . ' ' . $v['model']) ?></td>
                        <td><?= e((string)$v['year']) ?></td>
                        <td><?= e($v['fuel_type']) ?></td>
                        <td><?= number_format((int)$v['current_mileage']) ?> km</td>
                        <td>
                            <a href="<?= APP_URL ?>/modules/customers/view.php?id=<?= $v['customer_id'] ?>"><?= e($v['full_name']) ?></a>
                            <br><small class="text-muted"><?= e($v['phone']) ?></small>
                        </td>
                        <td><?= statusBadge($v['status']) ?></td>
                        <td>
                            <a href="view.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
                            <a href="edit.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
