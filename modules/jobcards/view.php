<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('jobcards');

$id = (int) get('id');
$stmt = db()->prepare(
    'SELECT jc.*, c.full_name, c.phone, c.email, v.vehicle_number, v.brand, v.model, v.year, t.full_name AS tech_name
     FROM job_cards jc
     JOIN customers c ON c.id = jc.customer_id
     JOIN vehicles v ON v.id = jc.vehicle_id
     LEFT JOIN technicians t ON t.id = jc.technician_id
     WHERE jc.id = ?'
);
$stmt->execute([$id]);
$j = $stmt->fetch();
if (!$j) { flash('danger','Job card not found.'); redirect('index.php'); }

$pageTitle = $j['job_number'];

$services = db()->prepare('SELECT * FROM job_card_services WHERE job_card_id = ?');
$services->execute([$id]);
$services = $services->fetchAll();

$parts = db()->prepare(
    'SELECT jcp.*, sp.name AS part_name, sp.part_number FROM job_card_parts jcp
     JOIN spare_parts sp ON sp.id = jcp.part_id WHERE jcp.job_card_id = ?'
);
$parts->execute([$id]);
$parts = $parts->fetchAll();

$svcTotal = array_sum(array_column($services, 'total_price'));
$partTotal = array_sum(array_column($parts, 'total_price'));
$grand = $svcTotal + $partTotal;

// Status update
if (isPost() && post('action') === 'update_status') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $newStatus = post('status');
        $allowed = ['pending','in_progress','waiting_parts','completed','delivered','cancelled'];
        if (in_array($newStatus, $allowed, true)) {
            $upd = db()->prepare('UPDATE job_cards SET status=?, actual_completion=IF(? IN ("completed","delivered"), NOW(), actual_completion) WHERE id=?');
            $upd->execute([$newStatus, $newStatus, $id]);
            if (in_array($newStatus, ['completed','delivered'])) {
                db()->prepare('UPDATE customers SET last_service_date=CURDATE(), next_service_due=DATE_ADD(CURDATE(), INTERVAL service_reminder_days DAY) WHERE id=?')
                    ->execute([$j['customer_id']]);
            }
            logActivity('update_status', 'jobcards', $id, "Status changed to {$newStatus}");
            flash('success', 'Status updated.');
            redirect('view.php?id=' . $id);
        }
    }
}

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    <div class="d-flex gap-2">
        <?php if ($j['status'] === 'completed' || $j['status'] === 'delivered'): ?>
        <a href="<?= APP_URL ?>/modules/billing/create.php?job_card_id=<?= $id ?>" class="btn btn-sm btn-accent"><i class="bi bi-receipt me-1"></i>Generate Invoice</a>
        <?php endif; ?>
        <a href="edit.php?id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between">
                <span>Job Card — <strong><?= e($j['job_number']) ?></strong></span>
                <?= statusBadge($j['status']) ?>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Customer</h6>
                        <p class="mb-0"><strong><?= e($j['full_name']) ?></strong></p>
                        <p class="text-muted small mb-0"><?= e($j['phone']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Vehicle</h6>
                        <p class="mb-0"><strong><?= e($j['vehicle_number']) ?></strong></p>
                        <p class="text-muted small mb-0"><?= e($j['brand'].' '.$j['model'].' ('.$j['year'].')') ?></p>
                    </div>
                    <div class="col-md-3"><h6 class="text-muted">Service Date</h6><p><?= formatDate($j['service_date']) ?></p></div>
                    <div class="col-md-3"><h6 class="text-muted">Mileage In</h6><p><?= number_format((int)$j['mileage_in']) ?> km</p></div>
                    <div class="col-md-3"><h6 class="text-muted">Technician</h6><p><?= e($j['tech_name'] ?? 'Unassigned') ?></p></div>
                    <div class="col-md-3"><h6 class="text-muted">Priority</h6><p><?= statusBadge($j['priority']) ?></p></div>
                </div>
                <?php if ($j['complaints']): ?>
                <hr><h6 class="text-muted">Complaints</h6><p><?= nl2br(e($j['complaints'])) ?></p>
                <?php endif; ?>
                <?php if ($j['inspection_notes']): ?>
                <h6 class="text-muted">Inspection Notes</h6><p><?= nl2br(e($j['inspection_notes'])) ?></p>
                <?php endif; ?>
                <?php if ($j['work_done']): ?>
                <h6 class="text-muted">Work Done</h6><p><?= nl2br(e($j['work_done'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Services</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Service</th><th>Qty</th><th>Price</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($services)): ?>
                    <tr><td colspan="5" class="text-center text-muted">No services</td></tr>
                    <?php else: foreach ($services as $s): ?>
                    <tr>
                        <td><?= e($s['service_name']) ?></td>
                        <td><?= (int)$s['quantity'] ?></td>
                        <td><?= formatCurrency((float)$s['unit_price']) ?></td>
                        <td><?= formatCurrency((float)$s['total_price']) ?></td>
                        <td><?= statusBadge($s['status']) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                    <tfoot><tr><td colspan="3" class="text-end fw-bold">Services Total</td><td colspan="2" class="fw-bold"><?= formatCurrency($svcTotal) ?></td></tr></tfoot>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Spare Parts Used</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Part</th><th>Part No.</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php if (empty($parts)): ?>
                    <tr><td colspan="5" class="text-center text-muted">No parts used</td></tr>
                    <?php else: foreach ($parts as $p): ?>
                    <tr>
                        <td><?= e($p['part_name']) ?></td>
                        <td><code><?= e($p['part_number']) ?></code></td>
                        <td><?= (int)$p['quantity'] ?></td>
                        <td><?= formatCurrency((float)$p['unit_price']) ?></td>
                        <td><?= formatCurrency((float)$p['total_price']) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                    <tfoot><tr><td colspan="4" class="text-end fw-bold">Parts Total</td><td class="fw-bold"><?= formatCurrency($partTotal) ?></td></tr></tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Summary</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><td>Services</td><td class="text-end"><?= formatCurrency($svcTotal) ?></td></tr>
                    <tr><td>Parts</td><td class="text-end"><?= formatCurrency($partTotal) ?></td></tr>
                    <tr class="border-top"><td class="fw-bold">Estimated Total</td><td class="text-end fw-bold fs-5"><?= formatCurrency($grand) ?></td></tr>
                </table>
                <p class="small text-muted mt-2 mb-0">* Final amount may include tax & discount on invoice</p>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Update Status</div>
            <div class="card-body">
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_status">
                    <select name="status" class="form-select mb-3">
                        <?php foreach (['pending','in_progress','waiting_parts','completed','delivered','cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $j['status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary w-100">Update Status</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
