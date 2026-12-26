<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('jobcards');

$pageTitle = 'Create Job Card';
$errors = [];
$apptId = (int) get('appointment_id', 0);

$customers = db()->query('SELECT id, full_name, phone FROM customers WHERE status="active" ORDER BY full_name')->fetchAll();
$technicians = db()->query('SELECT id, full_name FROM technicians WHERE status="active" ORDER BY full_name')->fetchAll();
$packages = db()->query('SELECT id, name, price FROM service_packages WHERE is_active=1 ORDER BY name')->fetchAll();
$parts = db()->query('SELECT id, part_number, name, selling_price, quantity FROM spare_parts WHERE status="active" AND quantity > 0 ORDER BY name')->fetchAll();

$prefill = [];
if ($apptId) {
    $a = db()->prepare('SELECT * FROM appointments WHERE id=?');
    $a->execute([$apptId]);
    $prefill = $a->fetch() ?: [];
}

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $errors[] = 'Invalid token.';
    } else {
        $customerId = (int) post('customer_id');
        $vehicleId = (int) post('vehicle_id');
        $techId = post('technician_id') ? (int) post('technician_id') : null;
        $serviceDate = post('service_date', date('Y-m-d'));
        $mileage = (int) post('mileage_in', 0);
        $complaints = trim((string) post('complaints'));
        $inspection = trim((string) post('inspection_notes'));
        $priority = post('priority', 'normal');
        $status = post('status', 'pending');
        $svcIds = post('services', []) ?: [];
        $partIds = post('parts', []) ?: [];
        $partQtys = post('part_qty', []) ?: [];

        if (!$customerId || !$vehicleId) $errors[] = 'Customer and vehicle required.';

        if (empty($errors)) {
            $jobNo = nextCode('job_cards', 'job_number', getSetting('job_prefix', 'JOB'));
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO job_cards (job_number, appointment_id, customer_id, vehicle_id, technician_id, service_date, mileage_in, complaints, inspection_notes, status, priority, created_by)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
                );
                $stmt->execute([$jobNo, $apptId ?: null, $customerId, $vehicleId, $techId, $serviceDate, $mileage, $complaints ?: null, $inspection ?: null, $status, $priority, Auth::id()]);
                $jobId = (int) $pdo->lastInsertId();

                // Services
                foreach ($svcIds as $sid) {
                    $sid = (int) $sid;
                    $pkg = $pdo->prepare('SELECT name, price FROM service_packages WHERE id=?');
                    $pkg->execute([$sid]);
                    $p = $pkg->fetch();
                    if ($p) {
                        $pdo->prepare('INSERT INTO job_card_services (job_card_id, service_package_id, service_name, unit_price, total_price) VALUES (?,?,?,?,?)')
                            ->execute([$jobId, $sid, $p['name'], $p['price'], $p['price']]);
                    }
                }

                // Parts
                foreach ($partIds as $i => $pid) {
                    $pid = (int) $pid;
                    $qty = max(1, (int) ($partQtys[$i] ?? 1));
                    $pr = $pdo->prepare('SELECT selling_price, quantity, name FROM spare_parts WHERE id=? FOR UPDATE');
                    $pr->execute([$pid]);
                    $part = $pr->fetch();
                    if ($part && $part['quantity'] >= $qty) {
                        $total = $part['selling_price'] * $qty;
                        $pdo->prepare('INSERT INTO job_card_parts (job_card_id, part_id, quantity, unit_price, total_price) VALUES (?,?,?,?,?)')
                            ->execute([$jobId, $pid, $qty, $part['selling_price'], $total]);
                        $pdo->prepare('UPDATE spare_parts SET quantity = quantity - ? WHERE id=?')->execute([$qty, $pid]);
                        $pdo->prepare('INSERT INTO stock_movements (part_id, movement_type, quantity, reference_type, reference_id, created_by) VALUES (?,?,?,?,?,?)')
                            ->execute([$pid, 'out', $qty, 'job_card', $jobId, Auth::id()]);
                    }
                }

                // Update vehicle mileage
                $pdo->prepare('UPDATE vehicles SET current_mileage = GREATEST(current_mileage, ?) WHERE id=?')->execute([$mileage, $vehicleId]);

                // Update appointment status
                if ($apptId) {
                    $pdo->prepare('UPDATE appointments SET status="in_progress" WHERE id=?')->execute([$apptId]);
                }

                $pdo->commit();
                logActivity('create', 'jobcards', $jobId, "Created job card {$jobNo}");
                flash('success', "Job card {$jobNo} created.");
                redirect('view.php?id=' . $jobId);
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $errors[] = 'Failed to create job card: ' . $ex->getMessage();
            }
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-10">
<div class="card"><div class="card-header"><i class="bi bi-clipboard-plus me-2"></i>Create Job Card</div>
<div class="card-body">
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST"><?= csrfField() ?>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Customer *</label>
        <select name="customer_id" id="customerSelect" class="form-select" required>
            <option value="">Select</option>
            <?php foreach ($customers as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ((int)($prefill['customer_id'] ?? post('customer_id')) === (int)$c['id']) ? 'selected' : '' ?>><?= e($c['full_name'].' — '.$c['phone']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Vehicle *</label>
        <select name="vehicle_id" id="vehicleSelect" class="form-select" required>
            <option value="">Select customer first</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Service Date *</label>
        <input type="date" name="service_date" class="form-control" value="<?= e(post('service_date', date('Y-m-d'))) ?>" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Mileage In (km)</label>
        <input type="number" name="mileage_in" class="form-control" value="<?= e(post('mileage_in','0')) ?>" min="0">
    </div>
    <div class="col-md-4">
        <label class="form-label">Technician</label>
        <select name="technician_id" class="form-select">
            <option value="">Unassigned</option>
            <?php foreach ($technicians as $t): ?>
            <option value="<?= $t['id'] ?>"><?= e($t['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Priority</label>
        <select name="priority" class="form-select">
            <?php foreach (['low','normal','high','urgent'] as $p): ?>
            <option value="<?= $p ?>" <?= $p === 'normal' ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="pending">Pending</option>
            <option value="in_progress">In Progress</option>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Customer Complaints</label>
        <textarea name="complaints" class="form-control" rows="2"><?= e(post('complaints','')) ?></textarea>
    </div>
    <div class="col-12">
        <label class="form-label">Inspection Notes</label>
        <textarea name="inspection_notes" class="form-control" rows="2"><?= e(post('inspection_notes','')) ?></textarea>
    </div>
    <div class="col-12">
        <label class="form-label">Services</label>
        <div class="row g-2">
            <?php foreach ($packages as $pkg): ?>
            <div class="col-md-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="services[]" value="<?= $pkg['id'] ?>" id="svc<?= $pkg['id'] ?>"
                        <?= ((int)($prefill['service_package_id'] ?? 0) === (int)$pkg['id']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="svc<?= $pkg['id'] ?>"><?= e($pkg['name']) ?> <small class="text-muted">(Rs.<?= number_format((float)$pkg['price'],2) ?>)</small></label>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-12">
        <label class="form-label">Spare Parts</label>
        <div id="partsArea">
            <div class="row g-2 mb-2 part-row">
                <div class="col-md-7">
                    <select name="parts[]" class="form-select form-select-sm">
                        <option value="">— Select Part —</option>
                        <?php foreach ($parts as $pt): ?>
                        <option value="<?= $pt['id'] ?>"><?= e($pt['name'] . ' (' . $pt['part_number'] . ') — Rs.' . number_format((float)$pt['selling_price'],2) . ' [Stock: ' . $pt['quantity'] . ']') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="number" name="part_qty[]" class="form-control form-control-sm" value="1" min="1" placeholder="Qty">
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary mt-1" onclick="addPartRow()"><i class="bi bi-plus"></i> Add Part</button>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Create Job Card</button>
    <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
</div>
</form>
</div></div></div></div>
<?php
$extraJs = '<script>
const partOptions = `' . implode('', array_map(fn($pt) => '<option value="'.$pt['id'].'">'.e($pt['name'].' ('.$pt['part_number'].')').'</option>', $parts)) . '`;
function addPartRow() {
    const area = document.getElementById("partsArea");
    const div = document.createElement("div");
    div.className = "row g-2 mb-2 part-row";
    div.innerHTML = `<div class="col-md-7"><select name="parts[]" class="form-select form-select-sm"><option value="">— Select Part —</option>${partOptions}</select></div>
        <div class="col-md-3"><input type="number" name="part_qty[]" class="form-control form-control-sm" value="1" min="1"></div>
        <div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'.part-row\').remove()"><i class="bi bi-trash"></i></button></div>`;
    area.appendChild(div);
}
document.getElementById("customerSelect").addEventListener("change", async function() {
    const sel = document.getElementById("vehicleSelect");
    sel.innerHTML = "<option value=\'\'>Loading...</option>";
    if (!this.value) { sel.innerHTML = "<option value=\'\'>Select customer first</option>"; return; }
    const res = await fetch("' . APP_URL . '/api/vehicles_by_customer.php?customer_id=" + this.value);
    const data = await res.json();
    sel.innerHTML = "<option value=\'\'>Select Vehicle</option>";
    (data.vehicles||[]).forEach(v => { sel.innerHTML += `<option value="${v.id}">${v.vehicle_number} — ${v.brand} ${v.model}</option>`; });
    ' . ($prefill ? 'if ('.$prefill['vehicle_id'].') sel.value = "'.$prefill['vehicle_id'].'";' : '') . '
});
' . ($prefill ? 'document.getElementById("customerSelect").dispatchEvent(new Event("change"));' : '') . '
</script>';
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
