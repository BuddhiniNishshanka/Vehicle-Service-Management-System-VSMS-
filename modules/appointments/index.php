<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('appointments');

$pageTitle = 'Appointments';
$filterDate = get('date', date('Y-m-d'));
$status = get('status', '');
$page = max(1, (int) get('page', 1));

$where = ['1=1'];
$params = [];
if ($filterDate) {
    $where[] = 'a.appointment_date = ?';
    $params[] = $filterDate;
}
if ($status) {
    $where[] = 'a.status = ?';
    $params[] = $status;
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM appointments a WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pager = paginate($total, $page);

$stmt = db()->prepare(
    "SELECT a.*, c.full_name, c.phone, v.vehicle_number, v.brand, v.model, sp.name AS package_name
     FROM appointments a
     JOIN customers c ON c.id = a.customer_id
     JOIN vehicles v ON v.id = a.vehicle_id
     LEFT JOIN service_packages sp ON sp.id = a.service_package_id
     WHERE {$whereSql}
     ORDER BY a.appointment_date, a.appointment_time
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="GET" class="d-flex flex-wrap gap-2">
        <input type="date" name="date" class="form-control form-control-sm" value="<?= e($filterDate) ?>">
        <select name="status" class="form-select form-select-sm" style="width:140px">
            <option value="">All Status</option>
            <?php foreach (['pending','confirmed','in_progress','completed','cancelled','no_show'] as $s): ?>
            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i></button>
    </form>
    <a href="create.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>Book Appointment</a>
</div>

<div class="card">
<div class="card-body p-0">
<div class="table-responsive">
<table class="table table-hover mb-0">
<thead>
<tr>
    <th>Code</th><th>Date / Time</th><th>Customer</th><th>Vehicle</th><th>Service</th><th>Status</th><th width="140">Actions</th>
</tr>
</thead>
<tbody>
<?php if (empty($appointments)): ?>
<tr><td colspan="7" class="text-center text-muted py-4">No appointments found</td></tr>
<?php else: foreach ($appointments as $a): ?>
<tr>
    <td><code><?= e($a['appointment_code']) ?></code></td>
    <td>
        <strong><?= formatDate($a['appointment_date']) ?></strong><br>
        <small><?= date('h:i A', strtotime($a['appointment_time'])) ?></small>
    </td>
    <td><?= e($a['full_name']) ?><br><small class="text-muted"><?= e($a['phone']) ?></small></td>
    <td><?= e($a['vehicle_number']) ?><br><small class="text-muted"><?= e($a['brand'].' '.$a['model']) ?></small></td>
    <td><?= e($a['package_name'] ?? '-') ?></td>
    <td><?= statusBadge($a['status']) ?></td>
    <td>
        <?php if (in_array($a['status'], ['pending','confirmed'])): ?>
        <a href="update_status.php?id=<?= $a['id'] ?>&status=confirmed" class="btn btn-sm btn-outline-success btn-action" title="Confirm"><i class="bi bi-check"></i></a>
        <?php endif; ?>
        <a href="create_job.php?appointment_id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="Create Job Card"><i class="bi bi-clipboard-plus"></i></a>
        <a href="?date=<?= e($filterDate) ?>&cancel=<?= $a['id'] ?>" class="btn btn-sm btn-outline-danger btn-action" data-confirm="Cancel this appointment?" title="Cancel"><i class="bi bi-x"></i></a>
    </td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</div>
</div>
<?php
// Handle cancel
if ($cancelId = (int) get('cancel', 0)) {
    db()->prepare('UPDATE appointments SET status="cancelled" WHERE id=? AND status IN ("pending","confirmed")')->execute([$cancelId]);
    logActivity('cancel', 'appointments', $cancelId, 'Appointment cancelled');
    flash('success', 'Appointment cancelled.');
    redirect('index.php?date=' . urlencode($filterDate));
}
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
