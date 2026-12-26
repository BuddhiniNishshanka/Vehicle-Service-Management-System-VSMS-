<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('technicians');

$pageTitle = 'Technicians';

if (isPost() && post('action') === 'save') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $id = (int) post('id', 0);
        $name = trim((string) post('full_name'));
        $phone = trim((string) post('phone'));
        $skills = trim((string) post('skills'));
        $spec = trim((string) post('specialization'));
        $comm = (float) post('commission_percentage', 0);
        $status = post('status', 'active');
        if ($name) {
            if ($id) {
                db()->prepare('UPDATE technicians SET full_name=?, phone=?, skills=?, specialization=?, commission_percentage=?, status=? WHERE id=?')
                    ->execute([$name, $phone ?: null, $skills ?: null, $spec ?: null, $comm, $status, $id]);
                flash('success', 'Technician updated.');
            } else {
                $code = nextCode('technicians', 'employee_code', 'TECH');
                db()->prepare('INSERT INTO technicians (employee_code, full_name, phone, skills, specialization, commission_percentage, join_date, status) VALUES (?,?,?,?,?,?,CURDATE(),?)')
                    ->execute([$code, $name, $phone ?: null, $skills ?: null, $spec ?: null, $comm, $status]);
                flash('success', 'Technician added.');
            }
            redirect('index.php');
        }
    }
}

$techs = db()->query(
    'SELECT t.*, (SELECT COUNT(*) FROM job_cards jc WHERE jc.technician_id=t.id AND jc.status IN ("completed","delivered")) AS completed_jobs,
            (SELECT COUNT(*) FROM job_cards jc WHERE jc.technician_id=t.id AND jc.status IN ("pending","in_progress")) AS active_jobs
     FROM technicians t ORDER BY t.full_name'
)->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <h5 class="mb-0">Technicians</h5>
    <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#techModal" onclick="resetTech()"><i class="bi bi-plus-lg me-1"></i>Add Technician</button>
</div>
<div class="card"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Specialization</th><th>Commission</th><th>Active Jobs</th><th>Completed</th><th>Status</th><th width="80">Edit</th></tr></thead>
<tbody>
<?php foreach ($techs as $t): ?>
<tr>
    <td><code><?= e($t['employee_code']) ?></code></td>
    <td><strong><?= e($t['full_name']) ?></strong><br><small class="text-muted"><?= e($t['skills'] ?? '') ?></small></td>
    <td><?= e($t['phone'] ?? '-') ?></td>
    <td><?= e($t['specialization'] ?? '-') ?></td>
    <td><?= number_format((float)$t['commission_percentage'], 1) ?>%</td>
    <td><?= (int)$t['active_jobs'] ?></td>
    <td><?= (int)$t['completed_jobs'] ?></td>
    <td><?= statusBadge($t['status']) ?></td>
    <td><button class="btn btn-sm btn-outline-secondary btn-action" onclick='editTech(<?= json_encode($t) ?>)'><i class="bi bi-pencil"></i></button></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div></div></div>

<div class="modal fade" id="techModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="techId" value="0">
<div class="modal-header"><h5 class="modal-title" id="techTitle">Add Technician</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3"><label class="form-label">Full Name *</label><input type="text" name="full_name" id="techName" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" id="techPhone" class="form-control"></div>
    <div class="mb-3"><label class="form-label">Skills</label><input type="text" name="skills" id="techSkills" class="form-control" placeholder="Engine, Brakes, AC..."></div>
    <div class="mb-3"><label class="form-label">Specialization</label><input type="text" name="specialization" id="techSpec" class="form-control"></div>
    <div class="row g-2">
        <div class="col-6"><label class="form-label">Commission %</label><input type="number" name="commission_percentage" id="techComm" class="form-control" step="0.1" min="0" value="0"></div>
        <div class="col-6"><label class="form-label">Status</label>
            <select name="status" id="techStatus" class="form-select">
                <option value="active">Active</option><option value="inactive">Inactive</option><option value="on_leave">On Leave</option>
            </select>
        </div>
    </div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
</form>
</div></div></div>
<?php
$extraJs = '<script>
function resetTech(){ document.getElementById("techId").value=0; document.getElementById("techTitle").textContent="Add Technician";
    ["techName","techPhone","techSkills","techSpec"].forEach(id=>document.getElementById(id).value=""); document.getElementById("techComm").value=0; document.getElementById("techStatus").value="active"; }
function editTech(t){ document.getElementById("techId").value=t.id; document.getElementById("techTitle").textContent="Edit Technician";
    document.getElementById("techName").value=t.full_name; document.getElementById("techPhone").value=t.phone||"";
    document.getElementById("techSkills").value=t.skills||""; document.getElementById("techSpec").value=t.specialization||"";
    document.getElementById("techComm").value=t.commission_percentage; document.getElementById("techStatus").value=t.status;
    new bootstrap.Modal(document.getElementById("techModal")).show(); }
</script>';
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
