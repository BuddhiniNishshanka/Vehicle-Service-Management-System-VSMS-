<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('vehicles');

$id = (int) get('id');
$stmt = db()->prepare('SELECT * FROM vehicles WHERE id = ?');
$stmt->execute([$id]);
$v = $stmt->fetch();
if (!$v) { flash('danger','Vehicle not found.'); redirect('index.php'); }

$pageTitle = 'Edit Vehicle';
$errors = [];

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $errors[] = 'Invalid token.';
    } else {
        $vNum = strtoupper(trim((string) post('vehicle_number')));
        $brand = trim((string) post('brand'));
        $model = trim((string) post('model'));
        $year = post('year') ? (int) post('year') : null;
        $fuel = post('fuel_type', 'Petrol');
        $color = trim((string) post('color'));
        $mileage = (int) post('current_mileage', 0);
        $engine = trim((string) post('engine_number'));
        $chassis = trim((string) post('chassis_number'));
        $status = post('status', 'active');
        $insExp = post('insurance_expiry') ?: null;

        if ($vNum === '' || $brand === '' || $model === '') $errors[] = 'Required fields missing.';
        $chk = db()->prepare('SELECT id FROM vehicles WHERE vehicle_number = ? AND id != ?');
        $chk->execute([$vNum, $id]);
        if ($chk->fetch()) $errors[] = 'Vehicle number already exists.';

        if (empty($errors)) {
            $upd = db()->prepare(
                'UPDATE vehicles SET vehicle_number=?, brand=?, model=?, year=?, fuel_type=?, color=?, current_mileage=?, engine_number=?, chassis_number=?, status=?, insurance_expiry=? WHERE id=?'
            );
            $upd->execute([$vNum, $brand, $model, $year, $fuel, $color ?: null, $mileage, $engine ?: null, $chassis ?: null, $status, $insExp, $id]);
            logActivity('update', 'vehicles', $id, "Updated vehicle {$vNum}");
            flash('success', 'Vehicle updated.');
            redirect('view.php?id=' . $id);
        }
    }
} else {
    $_POST = $v;
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
<div class="card"><div class="card-header">Edit Vehicle — <?= e($v['vehicle_number']) ?></div>
<div class="card-body">
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST"><?= csrfField() ?>
<div class="row g-3">
    <div class="col-md-6"><label class="form-label">Vehicle Number *</label>
        <input type="text" name="vehicle_number" class="form-control text-uppercase" value="<?= e(post('vehicle_number')) ?>" required></div>
    <div class="col-md-3"><label class="form-label">Brand *</label>
        <input type="text" name="brand" class="form-control" value="<?= e(post('brand')) ?>" required></div>
    <div class="col-md-3"><label class="form-label">Model *</label>
        <input type="text" name="model" class="form-control" value="<?= e(post('model')) ?>" required></div>
    <div class="col-md-3"><label class="form-label">Year</label>
        <input type="number" name="year" class="form-control" value="<?= e(post('year')) ?>"></div>
    <div class="col-md-3"><label class="form-label">Fuel</label>
        <select name="fuel_type" class="form-select">
            <?php foreach (['Petrol','Diesel','CNG','Electric','Hybrid','Other'] as $f): ?>
            <option value="<?= $f ?>" <?= post('fuel_type') === $f ? 'selected' : '' ?>><?= $f ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-md-3"><label class="form-label">Color</label>
        <input type="text" name="color" class="form-control" value="<?= e(post('color')) ?>"></div>
    <div class="col-md-3"><label class="form-label">Mileage (km)</label>
        <input type="number" name="current_mileage" class="form-control" value="<?= e(post('current_mileage')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Engine Number</label>
        <input type="text" name="engine_number" class="form-control" value="<?= e(post('engine_number')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Chassis Number</label>
        <input type="text" name="chassis_number" class="form-control" value="<?= e(post('chassis_number')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Insurance Expiry</label>
        <input type="date" name="insurance_expiry" class="form-control" value="<?= e(post('insurance_expiry')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Status</label>
        <select name="status" class="form-select">
            <?php foreach (['active','inactive','scrapped'] as $s): ?>
            <option value="<?= $s ?>" <?= post('status') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select></div>
</div>
<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Update</button>
    <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
</div>
</form>
</div></div></div></div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
