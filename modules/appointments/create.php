<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('appointments');

$pageTitle = 'Book Appointment';
$errors = [];

$customers = db()->query('SELECT id, full_name, phone FROM customers WHERE status="active" ORDER BY full_name')->fetchAll();
$packages = db()->query('SELECT id, name, price, estimated_duration FROM service_packages WHERE is_active=1 ORDER BY name')->fetchAll();

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $errors[] = 'Invalid token.';
    } else {
        $customerId = (int) post('customer_id');
        $vehicleId = (int) post('vehicle_id');
        $packageId = post('service_package_id') ? (int) post('service_package_id') : null;
        $date = post('appointment_date');
        $time = post('appointment_time');
        $notes = trim((string) post('notes'));
        $status = post('status', 'pending');

        if (!$customerId || !$vehicleId || !$date || !$time) {
            $errors[] = 'Customer, vehicle, date and time are required.';
        }

        if (empty($errors)) {
            $code = nextCode('appointments', 'appointment_code', getSetting('appointment_prefix', 'APT'));
            $duration = 60;
            if ($packageId) {
                $p = db()->prepare('SELECT estimated_duration FROM service_packages WHERE id=?');
                $p->execute([$packageId]);
                $duration = (int) ($p->fetchColumn() ?: 60);
            }
            $stmt = db()->prepare(
                'INSERT INTO appointments (appointment_code, customer_id, vehicle_id, service_package_id, appointment_date, appointment_time, estimated_duration, status, notes, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$code, $customerId, $vehicleId, $packageId, $date, $time, $duration, $status, $notes ?: null, Auth::id()]);
            $id = (int) db()->lastInsertId();
            logActivity('create', 'appointments', $id, "Booked appointment {$code}");
            flash('success', "Appointment {$code} booked successfully.");
            redirect('index.php?date=' . urlencode($date));
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card"><div class="card-header"><i class="bi bi-calendar-plus me-2"></i>Book Appointment</div>
<div class="card-body">
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" id="apptForm"><?= csrfField() ?>
<div class="row g-3">
    <div class="col-12">
        <label class="form-label">Customer *</label>
        <select name="customer_id" id="customerSelect" class="form-select" required>
            <option value="">Select Customer</option>
            <?php foreach ($customers as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (int)post('customer_id') === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['full_name'] . ' — ' . $c['phone']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Vehicle *</label>
        <select name="vehicle_id" id="vehicleSelect" class="form-select" required>
            <option value="">Select customer first</option>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Service Package</label>
        <select name="service_package_id" class="form-select">
            <option value="">— Optional —</option>
            <?php foreach ($packages as $p): ?>
            <option value="<?= $p['id'] ?>"><?= e($p['name'] . ' — Rs.' . number_format((float)$p['price'], 2) . ' (' . $p['estimated_duration'] . ' min)') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Date *</label>
        <input type="date" name="appointment_date" class="form-control" value="<?= e(post('appointment_date', date('Y-m-d'))) ?>" required min="<?= date('Y-m-d') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Time *</label>
        <input type="time" name="appointment_time" class="form-control" value="<?= e(post('appointment_time', '10:00')) ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="pending">Pending</option>
            <option value="confirmed">Confirmed</option>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="2"><?= e(post('notes','')) ?></textarea>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Book Appointment</button>
    <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
</div>
</form>
</div></div></div></div>
<?php
$extraJs = '<script>
document.getElementById("customerSelect").addEventListener("change", async function() {
    const sel = document.getElementById("vehicleSelect");
    sel.innerHTML = "<option value=\'\'>Loading...</option>";
    if (!this.value) { sel.innerHTML = "<option value=\'\'>Select customer first</option>"; return; }
    try {
        const res = await fetch("' . APP_URL . '/api/vehicles_by_customer.php?customer_id=" + this.value);
        const data = await res.json();
        sel.innerHTML = "<option value=\'\'>Select Vehicle</option>";
        (data.vehicles || []).forEach(v => {
            sel.innerHTML += `<option value="${v.id}">${v.vehicle_number} — ${v.brand} ${v.model}</option>`;
        });
    } catch(e) { sel.innerHTML = "<option value=\'\'>Error loading</option>"; }
});
</script>';
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
