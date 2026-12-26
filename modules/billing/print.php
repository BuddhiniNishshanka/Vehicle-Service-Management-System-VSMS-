<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('billing');

$id = (int) get('id');
$stmt = db()->prepare(
    'SELECT i.*, c.full_name, c.phone, c.email, c.address, c.city, c.customer_code,
            v.vehicle_number, v.brand, v.model, v.year
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     LEFT JOIN vehicles v ON v.id = i.vehicle_id
     WHERE i.id = ?'
);
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) die('Invoice not found');

$items = db()->prepare('SELECT * FROM invoice_items WHERE invoice_id=?');
$items->execute([$id]);
$items = $items->fetchAll();

$company = [
    'name' => getSetting('company_name', 'Premium Auto Service Center'),
    'address' => getSetting('company_address', ''),
    'city' => getSetting('company_city', ''),
    'phone' => getSetting('company_phone', ''),
    'email' => getSetting('company_email', ''),
    'gstin' => getSetting('company_gstin', ''),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice <?= e($inv['invoice_number']) ?></title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI',system-ui,sans-serif;font-size:13px;color:#1a1a1a;padding:30px;max-width:800px;margin:0 auto}
.header{display:flex;justify-content:space-between;margin-bottom:30px;border-bottom:3px solid #ff6b35;padding-bottom:15px}
.company h1{font-size:22px;color:#1a1d29;margin-bottom:4px}
.company p{color:#666;font-size:12px;line-height:1.5}
.invoice-meta{text-align:right}
.invoice-meta h2{font-size:20px;color:#ff6b35;margin-bottom:6px}
.info-row{display:flex;justify-content:space-between;margin-bottom:25px}
.info-box h4{font-size:11px;text-transform:uppercase;color:#999;margin-bottom:6px;letter-spacing:.5px}
.info-box p{line-height:1.6}
table{width:100%;border-collapse:collapse;margin-bottom:20px}
th{background:#1a1d29;color:#fff;padding:8px 10px;text-align:left;font-size:11px;text-transform:uppercase}
td{padding:8px 10px;border-bottom:1px solid #eee}
.totals{width:280px;margin-left:auto}
.totals tr td{border:none;padding:4px 8px}
.totals .grand td{font-size:16px;font-weight:700;border-top:2px solid #1a1d29;padding-top:8px}
.footer{margin-top:40px;text-align:center;color:#999;font-size:11px;border-top:1px solid #eee;padding-top:15px}
.badge{display:inline-block;padding:3px 10px;border-radius:4px;font-size:11px;font-weight:600}
.badge-paid{background:#d1fae5;color:#065f46}
.badge-unpaid{background:#fee2e2;color:#991b1b}
.badge-partial{background:#fef3c7;color:#92400e}
@media print{body{padding:15px}.no-print{display:none}}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>
<div class="no-print" style="margin-bottom:15px">
    <button onclick="window.print()" style="padding:8px 20px;background:#0d6efd;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px">Print / Save as PDF</button>
    <button id="downloadBtn" onclick="downloadInvoicePdf()" style="padding:8px 20px;background:#16a34a;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px;margin-left:8px">⬇ Download PDF</button>
    <button onclick="window.close()" style="padding:8px 20px;background:#6c757d;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px;margin-left:8px">Close</button>
</div>

<div id="invoiceContent">
<div class="header">
    <div class="company">
        <h1><?= e($company['name']) ?></h1>
        <p><?= e($company['address']) ?><br><?= e($company['city']) ?><br>
        Ph: <?= e($company['phone']) ?> | <?= e($company['email']) ?><br>
        <?php if ($company['gstin']): ?>GSTIN: <?= e($company['gstin']) ?><?php endif; ?></p>
    </div>
    <div class="invoice-meta">
        <h2>INVOICE</h2>
        <p><strong><?= e($inv['invoice_number']) ?></strong><br>
        Date: <?= formatDate($inv['invoice_date']) ?><br>
        <?php
        $badgeClass = match($inv['payment_status']) { 'paid' => 'badge-paid', 'partial' => 'badge-partial', default => 'badge-unpaid' };
        ?>
        <span class="badge <?= $badgeClass ?>"><?= strtoupper($inv['payment_status']) ?></span></p>
    </div>
</div>

<div class="info-row">
    <div class="info-box">
        <h4>Bill To</h4>
        <p><strong><?= e($inv['full_name']) ?></strong><br>
        <?= e($inv['customer_code']) ?><br>
        <?= e($inv['phone']) ?><br>
        <?= e($inv['email'] ?? '') ?><br>
        <?= e($inv['address'] ?? '') ?> <?= e($inv['city'] ?? '') ?></p>
    </div>
    <?php if ($inv['vehicle_number']): ?>
    <div class="info-box" style="text-align:right">
        <h4>Vehicle</h4>
        <p><strong><?= e($inv['vehicle_number']) ?></strong><br>
        <?= e($inv['brand'] . ' ' . $inv['model']) ?><br>
        Year: <?= e((string)$inv['year']) ?></p>
    </div>
    <?php endif; ?>
</div>

<table>
    <thead><tr><th>#</th><th>Description</th><th>Qty</th><th>Rate</th><th style="text-align:right">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i => $it): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($it['description']) ?></td>
        <td><?= $it['quantity'] ?></td>
        <td><?= formatCurrency((float)$it['unit_price']) ?></td>
        <td style="text-align:right"><?= formatCurrency((float)$it['total_price']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<table class="totals">
    <tr><td>Subtotal</td><td style="text-align:right"><?= formatCurrency((float)$inv['subtotal']) ?></td></tr>
    <?php if ((float)$inv['discount_amount'] > 0): ?>
    <tr><td>Discount</td><td style="text-align:right;color:#dc2626">-<?= formatCurrency((float)$inv['discount_amount']) ?></td></tr>
    <?php endif; ?>
    <tr><td>Tax (<?= $inv['tax_percentage'] ?>%)</td><td style="text-align:right"><?= formatCurrency((float)$inv['tax_amount']) ?></td></tr>
    <tr class="grand"><td>Total</td><td style="text-align:right"><?= formatCurrency((float)$inv['total_amount']) ?></td></tr>
    <tr><td>Paid</td><td style="text-align:right;color:#16a34a"><?= formatCurrency((float)$inv['paid_amount']) ?></td></tr>
    <tr><td>Balance</td><td style="text-align:right;font-weight:600"><?= formatCurrency((float)$inv['balance_amount']) ?></td></tr>
</table>

<?php if ($inv['notes']): ?>
<p style="margin-top:20px;color:#666"><strong>Notes:</strong> <?= e($inv['notes']) ?></p>
<?php endif; ?>

<div class="footer">
    <p>Thank you for choosing <?= e($company['name']) ?>!</p>
    <p>This is a computer-generated invoice.</p>
</div>
</div>
<script>
function downloadInvoicePdf(){
    var btn = document.getElementById('downloadBtn');
    var originalText = btn.innerHTML;
    btn.innerHTML = 'Preparing...';
    btn.disabled = true;
    var element = document.getElementById('invoiceContent');
    var opt = {
        margin: 10,
        filename: 'Invoice-<?= e($inv['invoice_number']) ?>.pdf',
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