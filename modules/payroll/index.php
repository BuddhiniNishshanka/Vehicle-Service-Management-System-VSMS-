<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('payroll');

$pageTitle = 'Payroll & Payslips';

$months = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
    7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
];

// Generate / regenerate a payslip
if (isPost() && post('action') === 'generate') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $techId = (int) post('technician_id');
        $month = (int) post('period_month');
        $year = (int) post('period_year');
        $allowances = (float) post('allowances', 0);
        $deductions = (float) post('deductions', 0);
        $notes = trim((string) post('notes'));

        $tStmt = db()->prepare('SELECT * FROM technicians WHERE id=?');
        $tStmt->execute([$techId]);
        $tech = $tStmt->fetch();

        if ($tech && $month >= 1 && $month <= 12 && $year >= 2000) {
            // Jobs completed by this technician in the period, and the commission
            // base is the total invoiced amount for those job cards.
            $periodStart = sprintf('%04d-%02d-01', $year, $month);
            $periodEnd = date('Y-m-t', strtotime($periodStart));

            $jStmt = db()->prepare(
                'SELECT COUNT(DISTINCT jc.id) AS jobs_completed, COALESCE(SUM(i.total_amount), 0) AS revenue
                 FROM job_cards jc
                 LEFT JOIN invoices i ON i.job_card_id = jc.id
                 WHERE jc.technician_id = ?
                   AND jc.status IN ("completed","delivered")
                   AND jc.service_date BETWEEN ? AND ?'
            );
            $jStmt->execute([$techId, $periodStart, $periodEnd]);
            $job = $jStmt->fetch();

            $jobsCompleted = (int) $job['jobs_completed'];
            $revenue = (float) $job['revenue'];
            $commission = round($revenue * ((float) $tech['commission_percentage'] / 100), 2);
            $basicSalary = (float) $tech['basic_salary'];
            $netSalary = round($basicSalary + $commission + $allowances - $deductions, 2);

            $existing = db()->prepare('SELECT id, payslip_number FROM payslips WHERE technician_id=? AND period_month=? AND period_year=?');
            $existing->execute([$techId, $month, $year]);
            $existingRow = $existing->fetch();

            if ($existingRow) {
                db()->prepare(
                    'UPDATE payslips SET basic_salary=?, jobs_completed=?, commission_amount=?, allowances=?, deductions=?, net_salary=?, notes=?, generated_by=? WHERE id=?'
                )->execute([$basicSalary, $jobsCompleted, $commission, $allowances, $deductions, $netSalary, $notes ?: null, Auth::id(), $existingRow['id']]);
                flash('success', 'Payslip ' . $existingRow['payslip_number'] . ' regenerated for ' . e($tech['full_name']) . '.');
            } else {
                $code = nextCode('payslips', 'payslip_number', 'PSL');
                db()->prepare(
                    'INSERT INTO payslips (payslip_number, technician_id, period_month, period_year, basic_salary, jobs_completed, commission_amount, allowances, deductions, net_salary, notes, generated_by)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
                )->execute([$code, $techId, $month, $year, $basicSalary, $jobsCompleted, $commission, $allowances, $deductions, $netSalary, $notes ?: null, Auth::id()]);
                flash('success', 'Payslip ' . $code . ' generated for ' . e($tech['full_name']) . '.');
            }
            logActivity('generate_payslip', 'payroll', $techId, "Payslip for {$months[$month]} {$year}");
            redirect('index.php');
        } else {
            flash('danger', 'Please select a valid technician and period.');
            redirect('index.php');
        }
    }
}

// Mark a payslip as paid
if (isPost() && post('action') === 'mark_paid') {
    if (verifyCsrf(post(CSRF_TOKEN_NAME))) {
        $id = (int) post('id');
        db()->prepare('UPDATE payslips SET status="paid" WHERE id=?')->execute([$id]);
        flash('success', 'Payslip marked as paid.');
        redirect('index.php');
    }
}

$technicians = db()->query('SELECT id, employee_code, full_name, commission_percentage, basic_salary FROM technicians WHERE status != "inactive" ORDER BY full_name')->fetchAll();

// Filters for payslip history
$filterMonth = (int) get('month', 0);
$filterYear = (int) get('year', 0);
$sql = 'SELECT p.*, t.full_name, t.employee_code FROM payslips p JOIN technicians t ON t.id = p.technician_id WHERE 1=1';
$params = [];
if ($filterMonth) { $sql .= ' AND p.period_month = ?'; $params[] = $filterMonth; }
if ($filterYear) { $sql .= ' AND p.period_year = ?'; $params[] = $filterYear; }
$sql .= ' ORDER BY p.period_year DESC, p.period_month DESC, t.full_name';
$pStmt = db()->prepare($sql);
$pStmt->execute($params);
$payslips = $pStmt->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Payroll &amp; Payslips</h5>
    <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#genModal"><i class="bi bi-file-earmark-plus me-1"></i>Generate Payslip</button>
</div>

<div class="card mb-3"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr><th>Code</th><th>Technician</th><th>Basic Salary</th><th>Commission %</th><th width="140">Action</th></tr></thead>
<tbody>
<?php foreach ($technicians as $t): ?>
<tr>
    <td><code><?= e($t['employee_code']) ?></code></td>
    <td><strong><?= e($t['full_name']) ?></strong></td>
    <td><?= formatCurrency((float)$t['basic_salary']) ?></td>
    <td><?= number_format((float)$t['commission_percentage'], 1) ?>%</td>
    <td><button class="btn btn-sm btn-outline-primary" onclick='openGen(<?= json_encode($t) ?>)'><i class="bi bi-file-earmark-plus"></i> Payslip</button></td>
</tr>
<?php endforeach; ?>
<?php if (!$technicians): ?>
<tr><td colspan="5" class="text-center text-muted py-3">No technicians found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div></div></div>

<div class="d-flex justify-content-between align-items-center mb-2 mt-4">
    <h6 class="mb-0">Payslip History</h6>
    <form method="GET" class="d-flex gap-2">
        <select name="month" class="form-select form-select-sm" style="width:auto">
            <option value="0">All Months</option>
            <?php foreach ($months as $num => $label): ?>
            <option value="<?= $num ?>" <?= $filterMonth === $num ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <select name="year" class="form-select form-select-sm" style="width:auto">
            <option value="0">All Years</option>
            <?php for ($y = (int)date('Y'); $y >= (int)date('Y') - 4; $y--): ?>
            <option value="<?= $y ?>" <?= $filterYear === $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
</div>
<div class="card"><div class="card-body p-0"><div class="table-responsive">
<table class="table table-hover mb-0">
<thead><tr><th>Payslip #</th><th>Technician</th><th>Period</th><th>Jobs</th><th>Net Salary</th><th>Status</th><th width="140">Actions</th></tr></thead>
<tbody>
<?php foreach ($payslips as $p): ?>
<tr>
    <td><code><?= e($p['payslip_number']) ?></code></td>
    <td><?= e($p['full_name']) ?> <small class="text-muted"><?= e($p['employee_code']) ?></small></td>
    <td><?= e($months[(int)$p['period_month']]) ?> <?= (int)$p['period_year'] ?></td>
    <td><?= (int)$p['jobs_completed'] ?></td>
    <td><strong><?= formatCurrency((float)$p['net_salary']) ?></strong></td>
    <td><?= statusBadge($p['status']) ?></td>
    <td>
        <a class="btn btn-sm btn-outline-secondary btn-action" href="print.php?id=<?= $p['id'] ?>" target="_blank" title="Print"><i class="bi bi-printer"></i></a>
        <?php if ($p['status'] !== 'paid'): ?>
        <form method="POST" class="d-inline"><?= csrfField() ?>
            <input type="hidden" name="action" value="mark_paid"><input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-success btn-action" title="Mark Paid"><i class="bi bi-check-lg"></i></button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
<?php if (!$payslips): ?>
<tr><td colspan="7" class="text-center text-muted py-3">No payslips generated yet.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div></div></div>

<!-- Generate Payslip Modal -->
<div class="modal fade" id="genModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
<form method="POST"><?= csrfField() ?><input type="hidden" name="action" value="generate">
<div class="modal-header"><h5 class="modal-title">Generate Payslip</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label">Technician *</label>
        <select name="technician_id" id="genTech" class="form-select" required>
            <option value="">-- Select --</option>
            <?php foreach ($technicians as $t): ?>
            <option value="<?= $t['id'] ?>"><?= e($t['full_name']) ?> (<?= e($t['employee_code']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="row g-2">
        <div class="col-6">
            <label class="form-label">Month *</label>
            <select name="period_month" id="genMonth" class="form-select" required>
                <?php foreach ($months as $num => $label): ?>
                <option value="<?= $num ?>" <?= $num === (int)date('n') ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6">
            <label class="form-label">Year *</label>
            <select name="period_year" id="genYear" class="form-select" required>
                <?php for ($y = (int)date('Y'); $y >= (int)date('Y') - 4; $y--): ?>
                <option value="<?= $y ?>" <?= $y === (int)date('Y') ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    <div class="row g-2 mt-1">
        <div class="col-6"><label class="form-label">Allowances (Rs.)</label><input type="number" name="allowances" class="form-control" step="0.01" min="0" value="0"></div>
        <div class="col-6"><label class="form-label">Deductions (Rs.)</label><input type="number" name="deductions" class="form-control" step="0.01" min="0" value="0"></div>
    </div>
    <div class="mt-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2" placeholder="Optional remarks"></textarea></div>
    <p class="small text-muted mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>Basic salary and commission are calculated automatically from the technician's profile and completed jobs for the selected month.</p>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Generate</button></div>
</form>
</div></div></div>
<?php
$extraJs = '<script>
function openGen(t){
    document.getElementById("genTech").value = t.id;
    new bootstrap.Modal(document.getElementById("genModal")).show();
}
</script>';
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
