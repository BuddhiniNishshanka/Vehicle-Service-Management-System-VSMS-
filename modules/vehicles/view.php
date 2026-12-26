<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('vehicles');

$id = (int) get('id');
$stmt = db()->prepare(
    'SELECT v.*, c.full_name, c.phone, c.email, c.customer_code
     FROM vehicles v JOIN customers c ON c.id = v.customer_id WHERE v.id = ?'
);
$stmt->execute([$id]);
$v = $stmt->fetch();
if (!$v) { flash('danger','Vehicle not found.'); redirect('index.php'); }

$pageTitle = $v['vehicle_number'];

$jobs = db()->prepare(
    'SELECT jc.*, t.full_name AS tech_name FROM job_cards jc
     LEFT JOIN technicians t ON t.id = jc.technician_id
     WHERE jc.vehicle_id = ? ORDER BY jc.service_date DESC LIMIT 15'
);
$jobs->execute([$id]);
$jobs = $jobs->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    <a href="edit.php?id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
</div>
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Vehicle Details</div>
            <div class="card-body">
                <h4><?= e($v['vehicle_number']) ?> <?= statusBadge($v['status']) ?></h4>
                <p class="text-muted mb-3"><?= e($v['brand'] . ' ' . $v['model'] . ' (' . $v['year'] . ')') ?></p>
                <table class="table table-sm table-borderless">
                    <tr><td class="text-muted">Fuel</td><td><?= e($v['fuel_type']) ?></td></tr>
                    <tr><td class="text-muted">Color</td><td><?= e($v['color'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Mileage</td><td><?= number_format((int)$v['current_mileage']) ?> km</td></tr>
                    <tr><td class="text-muted">Engine No.</td><td><?= e($v['engine_number'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Chassis No.</td><td><?= e($v['chassis_number'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Insurance Exp.</td><td><?= formatDate($v['insurance_expiry']) ?></td></tr>
                </table>
                <hr>
                <p class="mb-1"><strong>Owner:</strong> <a href="<?= APP_URL ?>/modules/customers/view.php?id=<?= $v['customer_id'] ?>"><?= e($v['full_name']) ?></a></p>
                <p class="mb-0 text-muted small"><?= e($v['phone']) ?> · <?= e($v['customer_code']) ?></p>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Service Timeline</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Job #</th><th>Date</th><th>Technician</th><th>Mileage In</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($jobs)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">No service records</td></tr>
                    <?php else: foreach ($jobs as $j): ?>
                    <tr>
                        <td><a href="<?= APP_URL ?>/modules/jobcards/view.php?id=<?= $j['id'] ?>"><?= e($j['job_number']) ?></a></td>
                        <td><?= formatDate($j['service_date']) ?></td>
                        <td><?= e($j['tech_name'] ?? '-') ?></td>
                        <td><?= number_format((int)$j['mileage_in']) ?></td>
                        <td><?= statusBadge($j['status']) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
