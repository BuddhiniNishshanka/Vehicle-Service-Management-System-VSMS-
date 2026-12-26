<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('jobcards');

$id = (int) get('id');
$stmt = db()->prepare('SELECT * FROM job_cards WHERE id=?');
$stmt->execute([$id]);
$j = $stmt->fetch();
if (!$j) { flash('danger','Not found.'); redirect('index.php'); }

$pageTitle = 'Edit ' . $j['job_number'];
$technicians = db()->query('SELECT id, full_name FROM technicians WHERE status="active" ORDER BY full_name')->fetchAll();
$errors = [];

if (isPost()) {
    if (!verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $errors[] = 'Invalid token.';
    } else {
        $techId = post('technician_id') ? (int) post('technician_id') : null;
        $status = post('status', $j['status']);
        $priority = post('priority', $j['priority']);
        $complaints = trim((string) post('complaints'));
        $inspection = trim((string) post('inspection_notes'));
        $workDone = trim((string) post('work_done'));
        $mileageOut = post('mileage_out') !== '' ? (int) post('mileage_out') : null;

        db()->prepare(
            'UPDATE job_cards SET technician_id=?, status=?, priority=?, complaints=?, inspection_notes=?, work_done=?, mileage_out=?,
             actual_completion=IF(? IN ("completed","delivered") AND actual_completion IS NULL, NOW(), actual_completion) WHERE id=?'
        )->execute([$techId, $status, $priority, $complaints ?: null, $inspection ?: null, $workDone ?: null, $mileageOut, $status, $id]);

        if ($mileageOut) {
            db()->prepare('UPDATE vehicles SET current_mileage=GREATEST(current_mileage,?) WHERE id=?')->execute([$mileageOut, $j['vehicle_id']]);
        }
        logActivity('update', 'jobcards', $id, "Updated job card {$j['job_number']}");
        flash('success', 'Job card updated.');
        redirect('view.php?id=' . $id);
    }
} else {
    $_POST = $j;
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
<div class="card"><div class="card-header">Edit Job Card — <?= e($j['job_number']) ?></div>
<div class="card-body">
<form method="POST"><?= csrfField() ?>
<div class="row g-3">
    <div class="col-md-6"><label class="form-label">Technician</label>
        <select name="technician_id" class="form-select">
            <option value="">Unassigned</option>
            <?php foreach ($technicians as $t): ?>
            <option value="<?= $t['id'] ?>" <?= (int)post('technician_id') === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3"><label class="form-label">Status</label>
        <select name="status" class="form-select">
            <?php foreach (['pending','in_progress','waiting_parts','completed','delivered','cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= post('status') === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3"><label class="form-label">Priority</label>
        <select name="priority" class="form-select">
            <?php foreach (['low','normal','high','urgent'] as $p): ?>
            <option value="<?= $p ?>" <?= post('priority') === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6"><label class="form-label">Mileage Out (km)</label>
        <input type="number" name="mileage_out" class="form-control" value="<?= e(post('mileage_out','')) ?>" min="0"></div>
    <div class="col-12"><label class="form-label">Complaints</label>
        <textarea name="complaints" class="form-control" rows="2"><?= e(post('complaints')) ?></textarea></div>
    <div class="col-12"><label class="form-label">Inspection Notes</label>
        <textarea name="inspection_notes" class="form-control" rows="2"><?= e(post('inspection_notes')) ?></textarea></div>
    <div class="col-12"><label class="form-label">Work Done</label>
        <textarea name="work_done" class="form-control" rows="3"><?= e(post('work_done')) ?></textarea></div>
</div>
<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Update</button>
    <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
</div>
</form>
</div></div></div></div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
