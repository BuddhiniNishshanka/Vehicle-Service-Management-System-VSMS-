<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('jobcards');

$pageTitle = 'Job Cards';
$status = get('status', '');
$search = trim((string) get('q', ''));
$page = max(1, (int) get('page', 1));

$where = ['1=1'];
$params = [];
if ($status) { $where[] = 'jc.status = ?'; $params[] = $status; }
if ($search) {
    $where[] = '(jc.job_number LIKE ? OR c.full_name LIKE ? OR v.vehicle_number LIKE ?)';
    $s = "%{$search}%";
    $params = array_merge($params, [$s, $s, $s]);
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM job_cards jc JOIN customers c ON c.id=jc.customer_id JOIN vehicles v ON v.id=jc.vehicle_id WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page);

$stmt = db()->prepare(
    "SELECT jc.*, c.full_name, v.vehicle_number, t.full_name AS tech_name
     FROM job_cards jc
     JOIN customers c ON c.id = jc.customer_id
     JOIN vehicles v ON v.id = jc.vehicle_id
     LEFT JOIN technicians t ON t.id = jc.technician_id
     WHERE {$whereSql}
     ORDER BY jc.created_at DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search job, customer, vehicle..." value="<?= e($search) ?>" style="min-width:220px">
        <select name="status" class="form-select form-select-sm" style="width:150px">
            <option value="">All Status</option>
            <?php foreach (['pending','in_progress','waiting_parts','completed','delivered','cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
    </form>
    <a href="create.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>New Job Card</a>
</div>
<div class="card"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr><th>Job #</th><th>Date</th><th>Customer</th><th>Vehicle</th><th>Technician</th><th>Priority</th><th>Status</th><th width="100">Actions</th></tr></thead>
<tbody>
<?php if (empty($jobs)): ?>
<tr><td colspan="8" class="text-center text-muted py-4">No job cards found</td></tr>
<?php else: foreach ($jobs as $j): ?>
<tr>
    <td><strong><?= e($j['job_number']) ?></strong></td>
    <td><?= formatDate($j['service_date']) ?></td>
    <td><?= e($j['full_name']) ?></td>
    <td><?= e($j['vehicle_number']) ?></td>
    <td><?= e($j['tech_name'] ?? '-') ?></td>
    <td><?= statusBadge($j['priority']) ?></td>
    <td><?= statusBadge($j['status']) ?></td>
    <td>
        <a href="view.php?id=<?= $j['id'] ?>" class="btn btn-sm btn-outline-primary btn-action"><i class="bi bi-eye"></i></a>
        <a href="edit.php?id=<?= $j['id'] ?>" class="btn btn-sm btn-outline-secondary btn-action"><i class="bi bi-pencil"></i></a>
    </td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div></div></div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
