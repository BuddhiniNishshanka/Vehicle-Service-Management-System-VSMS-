<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('vehicles');

$pageTitle = 'Add Vehicle';
$errors = [];
$preCustomer = (int) get('customer_id', 0);

$customers = db()->query('SELECT id, full_name, phone, customer_code FROM customers WHERE status="active" ORDER BY full_name')->fetchAll();

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $errors[] = 'Invalid security token.';
    } else {
        $customerId = (int) post('customer_id');
        $vNum = strtoupper(trim((string) post('vehicle_number')));
        $brand = trim((string) post('brand'));
        $model = trim((string) post('model'));
        $year = post('year') ? (int) post('year') : null;
        $engine = trim((string) post('engine_number'));
        $chassis = trim((string) post('chassis_number'));
        $fuel = post('fuel_type', 'Petrol');
        $color = trim((string) post('color'));
        $mileage = (int) post('current_mileage', 0);

        if (!$customerId) $errors[] = 'Customer is required.';
        if ($vNum === '') $errors[] = 'Vehicle number is required.';
        if ($brand === '') $errors[] = 'Brand is required.';
        if ($model === '') $errors[] = 'Model is required.';

        $chk = db()->prepare('SELECT id FROM vehicles WHERE vehicle_number = ?');
        $chk->execute([$vNum]);
        if ($chk->fetch()) $errors[] = 'Vehicle number already registered.';

        if (empty($errors)) {
            $stmt = db()->prepare(
                'INSERT INTO vehicles (customer_id, vehicle_number, brand, model, year, engine_number, chassis_number, fuel_type, color, current_mileage)
                 VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$customerId, $vNum, $brand, $model, $year, $engine ?: null, $chassis ?: null, $fuel, $color ?: null, $mileage]);
            $id = (int) db()->lastInsertId();
            logActivity('create', 'vehicles', $id, "Registered vehicle {$vNum}");
            flash('success', "Vehicle {$vNum} registered successfully.");
            redirect('view.php?id=' . $id);
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
<div class="card-header"><i class="bi bi-car-front me-2"></i>Register Vehicle</div>
<div class="card-body">
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST">
<?= csrfField() ?>
<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Customer *</label>
        <select name="customer_id" class="form-select" required>
            <option value="">Select Customer</option>
            <?php foreach ($customers as $cu): ?>
            <option value="<?= $cu['id'] ?>" <?= ($preCustomer == $cu['id'] || (int)post('customer_id') == $cu['id']) ? 'selected' : '' ?>>
                <?= e($cu['full_name'] . ' (' . $cu['phone'] . ') — ' . $cu['customer_code']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Vehicle Number *</label>
        <input type="text" name="vehicle_number" class="form-control text-uppercase" value="<?= e(post('vehicle_number','')) ?>" required placeholder="e.g. MH12AB1234">
    </div>
    <div class="col-md-3">
        <label class="form-label">Brand *</label>
        <input type="text" name="brand" class="form-control" value="<?= e(post('brand','')) ?>" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Model *</label>
        <input type="text" name="model" class="form-control" value="<?= e(post('model','')) ?>" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Year</label>
        <input type="number" name="year" class="form-control" value="<?= e(post('year','')) ?>" min="1980" max="<?= date('Y')+1 ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Fuel Type</label>
        <select name="fuel_type" class="form-select">
            <?php foreach (['Petrol','Diesel','CNG','Electric','Hybrid','Other'] as $f): ?>
            <option value="<?= $f ?>" <?= post('fuel_type','Petrol') === $f ? 'selected' : '' ?>><?= $f ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Color</label>
        <input type="text" name="color" class="form-control" value="<?= e(post('color','')) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Current Mileage (km)</label>
        <input type="number" name="current_mileage" class="form-control" value="<?= e(post('current_mileage','0')) ?>" min="0">
    </div>
    <div class="col-md-6">
        <label class="form-label">Engine Number</label>
        <input type="text" name="engine_number" class="form-control" value="<?= e(post('engine_number','')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Chassis Number</label>
        <input type="text" name="chassis_number" class="form-control" value="<?= e(post('chassis_number','')) ?>">
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Save Vehicle</button>
    <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
</div>
</form>
</div>
</div>
</div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
