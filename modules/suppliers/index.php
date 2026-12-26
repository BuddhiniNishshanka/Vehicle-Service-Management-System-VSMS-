<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('suppliers');

$pageTitle = 'Suppliers';

if (isPost() && post('action') === 'save') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $id = (int) post('id', 0);
        $name = trim((string) post('name'));
        $contact = trim((string) post('contact_person'));
        $phone = trim((string) post('phone'));
        $email = trim((string) post('email'));
        $address = trim((string) post('address'));
        $city = trim((string) post('city'));
        $notes = trim((string) post('notes'));
        $status = post('status', 'active');
        if ($name) {
            if ($id) {
                db()->prepare('UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=?, city=?, notes=?, status=? WHERE id=?')
                    ->execute([$name, $contact ?: null, $phone ?: null, $email ?: null, $address ?: null, $city ?: null, $notes ?: null, $status, $id]);
                flash('success', 'Supplier updated.');
            } else {
                $code = nextCode('suppliers', 'supplier_code', 'SUP');
                db()->prepare('INSERT INTO suppliers (supplier_code, name, contact_person, phone, email, address, city, notes, status) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$code, $name, $contact ?: null, $phone ?: null, $email ?: null, $address ?: null, $city ?: null, $notes ?: null, $status]);
                flash('success', 'Supplier added.');
            }
            redirect('index.php');
        }
    }
}

$suppliers = db()->query('SELECT s.*, (SELECT COUNT(*) FROM spare_parts sp WHERE sp.supplier_id=s.id) AS part_count FROM suppliers s ORDER BY s.name')->fetchAll();
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <h5 class="mb-0">Suppliers</h5>
    <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#supModal" onclick="resetSup()"><i class="bi bi-plus-lg me-1"></i>Add Supplier</button>
</div>
<div class="card"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr><th>Code</th><th>Name</th><th>Contact</th><th>Phone</th><th>Email</th><th>City</th><th>Parts</th><th>Status</th><th width="80">Edit</th></tr></thead>
<tbody>
<?php foreach ($suppliers as $s): ?>
<tr>
    <td><code><?= e($s['supplier_code']) ?></code></td>
    <td><strong><?= e($s['name']) ?></strong></td>
    <td><?= e($s['contact_person'] ?? '-') ?></td>
    <td><?= e($s['phone'] ?? '-') ?></td>
    <td><?= e($s['email'] ?? '-') ?></td>
    <td><?= e($s['city'] ?? '-') ?></td>
    <td><?= (int)$s['part_count'] ?></td>
    <td><?= statusBadge($s['status']) ?></td>
    <td><button class="btn btn-sm btn-outline-secondary btn-action" onclick='editSup(<?= json_encode($s) ?>)'><i class="bi bi-pencil"></i></button></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div></div></div>

<div class="modal fade" id="supModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="supId" value="0">
<div class="modal-header"><h5 class="modal-title" id="supTitle">Add Supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3"><label class="form-label">Name *</label><input type="text" name="name" id="supName" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Contact Person</label><input type="text" name="contact_person" id="supContact" class="form-control"></div>
    <div class="row g-2 mb-3">
        <div class="col-6"><label class="form-label">Phone</label><input type="text" name="phone" id="supPhone" class="form-control"></div>
        <div class="col-6"><label class="form-label">Email</label><input type="email" name="email" id="supEmail" class="form-control"></div>
    </div>
    <div class="mb-3"><label class="form-label">Address</label><textarea name="address" id="supAddress" class="form-control" rows="2"></textarea></div>
    <div class="row g-2">
        <div class="col-6"><label class="form-label">City</label><input type="text" name="city" id="supCity" class="form-control"></div>
        <div class="col-6"><label class="form-label">Status</label><select name="status" id="supStatus" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
    </div>
    <div class="mt-3"><label class="form-label">Notes</label><textarea name="notes" id="supNotes" class="form-control" rows="2"></textarea></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
</form>
</div></div></div>
<?php
$extraJs = '<script>
function resetSup(){ document.getElementById("supId").value=0; document.getElementById("supTitle").textContent="Add Supplier";
    ["supName","supContact","supPhone","supEmail","supAddress","supCity","supNotes"].forEach(id=>document.getElementById(id).value=""); document.getElementById("supStatus").value="active"; }
function editSup(s){ document.getElementById("supId").value=s.id; document.getElementById("supTitle").textContent="Edit Supplier";
    document.getElementById("supName").value=s.name; document.getElementById("supContact").value=s.contact_person||"";
    document.getElementById("supPhone").value=s.phone||""; document.getElementById("supEmail").value=s.email||"";
    document.getElementById("supAddress").value=s.address||""; document.getElementById("supCity").value=s.city||"";
    document.getElementById("supNotes").value=s.notes||""; document.getElementById("supStatus").value=s.status;
    new bootstrap.Modal(document.getElementById("supModal")).show(); }
</script>';
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
