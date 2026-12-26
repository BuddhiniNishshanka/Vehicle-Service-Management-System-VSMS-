<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('payroll');

$months = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
    7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
];

$id = (int) get('id');
$stmt = db()->prepare(
    'SELECT p.*, t.full_name, t.employee_code, t.phone, t.specialization, t.commission_percentage
     FROM payslips p
     JOIN technicians t ON t.id = p.technician_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$slip = $stmt->fetch();
if (!$slip) die('Payslip not found');

$company = [
    'name' => getSetting('company_name', 'Premium Auto Service Center'),
    'address' => getSetting('company_address', ''),
    'city' => getSetting('company_city', ''),
    'phone' => getSetting('company_phone', ''),
    'email' => getSetting('company_email', ''),
];

$periodLabel = $months[(int) $slip['period_month']] . ' ' . $slip['period_year'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payslip <?= e($slip['payslip_number']) ?></title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI',system-ui,sans-serif;font-size:13px;color:#1a1a1a;padding:30px;max-width:800px;margin:0 auto}
.header{display:flex;justify-content:space-between;margin-bottom:30px;border-bottom:3px solid #ff6b35;padding-bottom:15px}
.company h1{font-size:22px;color:#1a1d29;margin-bottom:4px}
.company p{color:#666;font-size:12px;line-height:1.5}
.slip-meta{text-align:right}
.slip-meta h2{font-size:20px;color:#ff6b35;margin-bottom:6px}
.info-row{display:flex;justify-content:space-between;margin-bottom:25px}
.info-box h4{font-size:11px;text-transform:uppercase;color:#999;margin-bottom:6px;letter-spacing:.5px}
.info-box p{line-height:1.6}
table{width:100%;border-collapse:collapse;margin-bottom:20px}
th{background:#1a1d29;color:#fff;padding:8px 10px;text-align:left;font-size:11px;text-transform:uppercase}
td{padding:8px 10px;border-bottom:1px solid #eee}
.totals{width:320px;margin-left:auto}
.totals tr td{border:none;padding:4px 8px}
.totals .grand td{font-size:16px;font-weight:700;border-top:2px solid #1a1d29;padding-top:8px}
.footer{margin-top:40px;text-align:center;color:#999;font-size:11px;border-top:1px solid #eee;padding-top:15px}
.badge{display:inline-block;padding:3px 10px;border-radius:4px;font-size:11px;font-weight:600}
.badge-paid{background:#d1fae5;color:#065f46}
.badge-generated{background:#fef3c7;color:#92400e}
@media print{body{padding:15px}.no-print{display:none}}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>
<div class="no-print" style="margin-bottom:15px">
    <button onclick="window.print()" style="padding:8px 20px;background:#0d6efd;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px">Print / Save as PDF</button>
    <button id="downloadBtn" onclick="downloadPayslipPdf()" style="padding:8px 20px;background:#16a34a;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px;margin-left:8px">⬇ Download PDF</button>
    <button onclick="window.close()" style="padding:8px 20px;background:#6c757d;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px;margin-left:8px">Close</button>
</div>

<div id="payslipContent">
<div class="header">
    <div class="company">
        <h1><?= e($company['name']) ?></h1>
        <p><?= e($company['address']) ?><br><?= e($company['city']) ?><br>
        Ph: <?= e($company['phone']) ?> | <?= e($company['email']) ?></p>
    </div>
    <div class="slip-meta">
        <h2>PAYSLIP</h2>
        <p><strong><?= e($slip['payslip_number']) ?></strong><br>
        Period: <?= e($periodLabel) ?><br>
        <span class="badge <?= $slip['status'] === 'paid' ? 'badge-paid' : 'badge-generated' ?>"><?= strtoupper($slip['status']) ?></span></p>
    </div>
</div>

<div class="info-row">
    <div class="info-box">
        <h4>Employee</h4>
        <p><strong><?= e($slip['full_name']) ?></strong><br>
        <?= e($slip['employee_code']) ?><br>
        <?= e($slip['specialization'] ?? '-') ?><br>
        <?= e($slip['phone'] ?? '') ?></p>
    </div>
    <div class="info-box" style="text-align:right">
        <h4>Summary</h4>
        <p>Jobs Completed: <strong><?= (int) $slip['jobs_completed'] ?></strong><br>
        Commission Rate: <?= number_format((float) $slip['commission_percentage'], 1) ?>%</p>
    </div>
</div>

<table>
    <thead><tr><th>Earnings</th><th style="text-align:right">Amount</th></tr></thead>
    <tbody>
        <tr><td>Basic Salary</td><td style="text-align:right"><?= formatCurrency((float) $slip['basic_salary']) ?></td></tr>
        <tr><td>Commission (<?= (int) $slip['jobs_completed'] ?> jobs)</td><td style="text-align:right"><?= formatCurrency((float) $slip['commission_amount']) ?></td></tr>
        <tr><td>Allowances</td><td style="text-align:right"><?= formatCurrency((float) $slip['allowances']) ?></td></tr>
        <tr><td>Deductions</td><td style="text-align:right;color:#dc2626">-<?= formatCurrency((float) $slip['deductions']) ?></td></tr>
    </tbody>
</table>

<table class="totals">
    <tr class="grand"><td>Net Salary</td><td style="text-align:right"><?= formatCurrency((float) $slip['net_salary']) ?></td></tr>
</table>

<?php if ($slip['notes']): ?>
<p style="margin-top:20px;color:#666"><strong>Notes:</strong> <?= e($slip['notes']) ?></p>
<?php endif; ?>

<div class="footer">
    <p><?= e($company['name']) ?> — Payroll Department</p>
    <p>This is a computer-generated payslip and does not require a signature.</p>
</div>
</div>
<script>
function downloadPayslipPdf(){
    var btn = document.getElementById('downloadBtn');
    var originalText = btn.innerHTML;
    btn.innerHTML = 'Preparing...';
    btn.disabled = true;
    var element = document.getElementById('payslipContent');
    var opt = {
        margin: 10,
        filename: 'Payslip-<?= e($slip['payslip_number']) ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    html2pdf().set(opt).from(element).save().then(function(){
        btn.innerHTML = originalText;
        btn.disabled = false;
    }).catch(function(){
        btn.innerHTML = originalText;
        btn.disabled = false;
        alert('Could not generate the PDF. Please try Print / Save as PDF instead.');
    });
}
</script>
</body>
</html>