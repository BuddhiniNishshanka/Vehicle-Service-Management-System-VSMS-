<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('services');

$pageTitle = 'Service Packages';

if (isPost() && post('action') === 'toggle') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $id = (int) post('id');
        db()->prepare('UPDATE service_packages SET is_active = NOT is_active WHERE id=?')->execute([$id]);
        flash('success', 'Package status updated.');
        redirect('index.php');
    }
}

if (isPost() && post('action') === 'save') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $id = (int) post('id', 0);
        $name = trim((string) post('name'));
        $desc = trim((string) post('description'));
        $price = (float) post('price');
        $duration = (int) post('estimated_duration', 60);
        $category = trim((string) post('category', 'General'));
        $vehicleType = post('vehicle_type', 'Car');
        if (!in_array($vehicleType, ['Car', 'SUV', 'Van'], true)) {
            $vehicleType = 'Car';
        }
        if ($name && $price >= 0) {
            if ($id) {
                db()->prepare('UPDATE service_packages SET name=?, description=?, price=?, estimated_duration=?, category=?, vehicle_type=? WHERE id=?')
                    ->execute([$name, $desc ?: null, $price, $duration, $category, $vehicleType, $id]);
                flash('success', 'Package updated.');
            } else {
                $code = nextCode('service_packages', 'package_code', 'PKG');
                db()->prepare('INSERT INTO service_packages (package_code, name, description, price, estimated_duration, category, vehicle_type) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$code, $name, $desc ?: null, $price, $duration, $category, $vehicleType]);
                flash('success', 'Package created.');
            }
            redirect('index.php');
        }
    }
}

$vtFilter = get('vehicle_type', '');
if (in_array($vtFilter, ['Car', 'SUV', 'Van'], true)) {
    $stmt = db()->prepare('SELECT * FROM service_packages WHERE vehicle_type=? ORDER BY category, name');
    $stmt->execute([$vtFilter]);
    $packages = $stmt->fetchAll();
} else {
    $packages = db()->query('SELECT * FROM service_packages ORDER BY vehicle_type, category, name')->fetchAll();
}
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Service Packages</h5>
    <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#pkgModal" onclick="resetForm()"><i class="bi bi-plus-lg me-1"></i>Add Package</button>
</div>
<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link <?= $vtFilter === '' ? 'active' : '' ?>" href="index.php">All</a></li>
    <li class="nav-item"><a class="nav-link <?= $vtFilter === 'Car' ? 'active' : '' ?>" href="index.php?vehicle_type=Car"><i class="bi bi-car-front me-1"></i>Car</a></li>
    <li class="nav-item"><a class="nav-link <?= $vtFilter === 'SUV' ? 'active' : '' ?>" href="index.php?vehicle_type=SUV"><i class="bi bi-truck-front me-1"></i>SUV</a></li>
    <li class="nav-item"><a class="nav-link <?= $vtFilter === 'Van' ? 'active' : '' ?>" href="index.php?vehicle_type=Van"><i class="bi bi-bus-front me-1"></i>Van</a></li>
</ul>
<div class="card"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr><th>Code</th><th>Name</th><th>Vehicle Type</th><th>Category</th><th>Price</th><th>Duration</th><th>Status</th><th width="120">Actions</th></tr></thead>
<tbody>
<?php foreach ($packages as $p): ?>
<tr>
    <td><code><?= e($p['package_code']) ?></code></td>
    <td><strong><?= e($p['name']) ?></strong><br><small class="text-muted"><?= e(substr($p['description'] ?? '', 0, 60)) ?></small></td>
    <td><?php
        $vtIcon = match($p['vehicle_type']) { 'SUV' => 'bi-truck-front', 'Van' => 'bi-bus-front', default => 'bi-car-front' };
    ?><span class="badge bg-secondary"><i class="bi <?= $vtIcon ?> me-1"></i><?= e($p['vehicle_type']) ?></span></td>
    <td><?= e($p['category']) ?></td>
    <td><?= formatCurrency((float)$p['price']) ?></td>
    <td><?= (int)$p['estimated_duration'] ?> min</td>
    <td><?= $p['is_active'] ? statusBadge('active') : statusBadge('inactive') ?></td>
    <td>
        <button class="btn btn-sm btn-outline-secondary btn-action" onclick='editPkg(<?= json_encode($p) ?>)'><i class="bi bi-pencil"></i></button>
        <form method="POST" class="d-inline"><?= csrfField() ?>
            <input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-<?= $p['is_active'] ? 'warning' : 'success' ?> btn-action" title="Toggle"><i class="bi bi-toggle-<?= $p['is_active'] ? 'on' : 'off' ?>"></i></button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div></div></div>

<!-- Modal -->
<div class="modal fade" id="pkgModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="pkgId" value="0">
<div class="modal-header"><h5 class="modal-title" id="pkgModalTitle">Add Package</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3"><label class="form-label">Name *</label><input type="text" name="name" id="pkgName" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" id="pkgDesc" class="form-control" rows="2"></textarea></div>
    <div class="row g-2">
        <div class="col-6"><label class="form-label">Price (Rs.) *</label><input type="number" name="price" id="pkgPrice" class="form-control" step="0.01" min="0" required></div>
        <div class="col-6"><label class="form-label">Duration (min)</label><input type="number" name="estimated_duration" id="pkgDuration" class="form-control" value="60" min="15"></div>
    </div>
    <div class="row g-2 mt-1">
        <div class="col-6">
            <label class="form-label">Vehicle Type *</label>
            <select name="vehicle_type" id="pkgVehicleType" class="form-select" required>
                <option value="Car">Car</option>
                <option value="SUV">SUV</option>
                <option value="Van">Van</option>
            </select>
        </div>
        <div class="col-6"><label class="form-label">Category</label><input type="text" name="category" id="pkgCat" class="form-control" value="General"></div>
    </div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
</form>
</div></div></div>
<?php
$extraJs = '<script>
function resetForm(){ document.getElementById("pkgId").value=0; document.getElementById("pkgModalTitle").textContent="Add Package";
    document.getElementById("pkgName").value=""; document.getElementById("pkgDesc").value=""; document.getElementById("pkgPrice").value=""; document.getElementById("pkgDuration").value=60; document.getElementById("pkgCat").value="General"; document.getElementById("pkgVehicleType").value="Car"; }
function editPkg(p){ document.getElementById("pkgId").value=p.id; document.getElementById("pkgModalTitle").textContent="Edit Package";
    document.getElementById("pkgName").value=p.name; document.getElementById("pkgDesc").value=p.description||""; document.getElementById("pkgPrice").value=p.price;
    document.getElementById("pkgDuration").value=p.estimated_duration; document.getElementById("pkgCat").value=p.category; document.getElementById("pkgVehicleType").value=p.vehicle_type||"Car";
    new bootstrap.Modal(document.getElementById("pkgModal")).show(); }
</script>';
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
