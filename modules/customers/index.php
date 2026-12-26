<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('customers');

$pageTitle = 'Customers';
$search = trim((string) get('q', ''));
$status = get('status', '');
$page = max(1, (int) get('page', 1));

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[] = '(c.full_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ? OR c.customer_code LIKE ?)';
    $s = "%{$search}%";
    $params = array_merge($params, [$s, $s, $s, $s]);
}
if ($status !== '') {
    $where[] = 'c.status = ?';
    $params[] = $status;
}

$whereSql = implode(' AND ', $where);
$countStmt = db()->prepare("SELECT COUNT(*) FROM customers c WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page);

$stmt = db()->prepare(
    "SELECT c.*, (SELECT COUNT(*) FROM vehicles v WHERE v.customer_id = c.id) AS vehicle_count
     FROM customers c WHERE {$whereSql}
     ORDER BY c.created_at DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$customers = $stmt->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="filter-bar mb-0">
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, phone, email..." value="<?= e($search) ?>" style="min-width:220px">
            <select name="status" class="form-select form-select-sm" style="width:140px">
                <option value="">All Status</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="blacklisted" <?= $status === 'blacklisted' ? 'selected' : '' ?>>Blacklisted</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
            <?php if ($search || $status): ?>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <a href="create.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Customer</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Vehicles</th>
                        <th>Loyalty</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th width="120">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">No customers found</td></tr>
                <?php else: foreach ($customers as $c): ?>
                    <tr>
                        <td><code><?= e($c['customer_code']) ?></code></td>
                        <td><strong><?= e($c['full_name']) ?></strong></td>
                        <td><?= e($c['phone']) ?></td>
                        <td><?= e($c['email'] ?? '-') ?></td>
                        <td><span class="badge bg-secondary"><?= (int)$c['vehicle_count'] ?></span></td>
                        <td><?= (int)$c['loyalty_points'] ?></td>
                        <td><?= statusBadge($c['status']) ?></td>
                        <td><?= formatDate($c['created_at']) ?></td>
                        <td>
                            <a href="view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="View"><i class="bi bi-eye"></i></a>
                            <a href="edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action" title="Edit"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($pager['total_pages'] > 1): ?>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <small class="text-muted">Showing <?= $pager['offset'] + 1 ?>–<?= min($pager['offset'] + $pager['per_page'], $total) ?> of <?= $total ?></small>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php if ($pager['has_prev']): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $page - 1 ?>&q=<?= e($search) ?>&status=<?= e($status) ?>">Prev</a></li>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $pager['total_pages']; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&q=<?= e($search) ?>&status=<?= e($status) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                <?php if ($pager['has_next']): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $page + 1 ?>&q=<?= e($search) ?>&status=<?= e($status) ?>">Next</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
