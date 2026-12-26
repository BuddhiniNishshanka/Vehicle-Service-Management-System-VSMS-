<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('customers');

$id = (int) get('id');
$stmt = db()->prepare('SELECT * FROM customers WHERE id = ?');
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) {
    flash('danger', 'Customer not found.');
    redirect('index.php');
}

$pageTitle = $c['full_name'];

$vehicles = db()->prepare('SELECT * FROM vehicles WHERE customer_id = ? ORDER BY created_at DESC');
$vehicles->execute([$id]);
$vehicles = $vehicles->fetchAll();

$jobs = db()->prepare(
    'SELECT jc.*, v.vehicle_number, t.full_name AS tech_name
     FROM job_cards jc
     JOIN vehicles v ON v.id = jc.vehicle_id
     LEFT JOIN technicians t ON t.id = jc.technician_id
     WHERE jc.customer_id = ? ORDER BY jc.service_date DESC LIMIT 20'
);
$jobs->execute([$id]);
$jobs = $jobs->fetchAll();

$invoices = db()->prepare(
    'SELECT * FROM invoices WHERE customer_id = ? ORDER BY invoice_date DESC LIMIT 10'
);
$invoices->execute([$id]);
$invoices = $invoices->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        <span class="ms-2 text-muted"><?= e($c['customer_code']) ?></span>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/modules/vehicles/create.php?customer_id=<?= $id ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-car-front me-1"></i>Add Vehicle</a>
        <a href="edit.php?id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Customer Profile</div>
            <div class="card-body">
                <h5 class="mb-3"><?= e($c['full_name']) ?> <?= statusBadge($c['status']) ?></h5>
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted">Phone</td><td><strong><?= e($c['phone']) ?></strong></td></tr>
                    <tr><td class="text-muted">Email</td><td><?= e($c['email'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Address</td><td><?= e($c['address'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">City</td><td><?= e($c['city'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Loyalty Points</td><td><span class="badge bg-warning text-dark"><?= (int)$c['loyalty_points'] ?></span></td></tr>
                    <tr><td class="text-muted">Registered</td><td><?= formatDate($c['created_at']) ?></td></tr>
                    <tr><td class="text-muted">Last Service</td><td><?= formatDate($c['last_service_date']) ?></td></tr>
                    <tr><td class="text-muted">Next Due</td><td><?= formatDate($c['next_service_due']) ?></td></tr>
                </table>
                <?php if ($c['notes']): ?>
                <hr>
                <p class="small text-muted mb-0"><strong>Notes:</strong> <?= e($c['notes']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between">
                <span>Vehicles (<?= count($vehicles) ?>)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Number</th><th>Brand / Model</th><th>Year</th><th>Fuel</th><th>Mileage</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($vehicles)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">No vehicles registered</td></tr>
                        <?php else: foreach ($vehicles as $v): ?>
                            <tr>
                                <td><a href="<?= APP_URL ?>/modules/vehicles/view.php?id=<?= $v['id'] ?>"><strong><?= e($v['vehicle_number']) ?></strong></a></td>
                                <td><?= e($v['brand'] . ' ' . $v['model']) ?></td>
                                <td><?= e((string)$v['year']) ?></td>
                                <td><?= e($v['fuel_type']) ?></td>
                                <td><?= number_format((int)$v['current_mileage']) ?> km</td>
                                <td><?= statusBadge($v['status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Service History</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Job #</th><th>Date</th><th>Vehicle</th><th>Technician</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($jobs)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">No service history</td></tr>
                        <?php else: foreach ($jobs as $j): ?>
                            <tr>
                                <td><a href="<?= APP_URL ?>/modules/jobcards/view.php?id=<?= $j['id'] ?>"><?= e($j['job_number']) ?></a></td>
                                <td><?= formatDate($j['service_date']) ?></td>
                                <td><?= e($j['vehicle_number']) ?></td>
                                <td><?= e($j['tech_name'] ?? '-') ?></td>
                                <td><?= statusBadge($j['status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Invoices</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Invoice #</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($invoices)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No invoices</td></tr>
                        <?php else: foreach ($invoices as $inv): ?>
                            <tr>
                                <td><a href="<?= APP_URL ?>/modules/billing/view.php?id=<?= $inv['id'] ?>"><?= e($inv['invoice_number']) ?></a></td>
                                <td><?= formatDate($inv['invoice_date']) ?></td>
                                <td><?= formatCurrency((float)$inv['total_amount']) ?></td>
                                <td><?= statusBadge($inv['payment_status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
