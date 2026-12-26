<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/init.php';
Auth::requireLogin();
Auth::requirePermission('reports');

$pageTitle = 'Reports & Analytics';
$from = get('from', date('Y-m-01'));
$to = get('to', date('Y-m-d'));

$pdo = db();

// Revenue
$revenue = (float) $pdo->prepare(
    "SELECT COALESCE(SUM(paid_amount),0) FROM invoices WHERE invoice_date BETWEEN ? AND ? AND payment_status IN ('paid','partial')"
)->execute([$from, $to]) ? $pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM invoices WHERE invoice_date BETWEEN '{$from}' AND '{$to}' AND payment_status IN ('paid','partial')")->fetchColumn() : 0;

$stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM invoices WHERE invoice_date BETWEEN ? AND ? AND payment_status IN ('paid','partial')");
$stmt->execute([$from, $to]);
$revenue = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?");
$stmt->execute([$from, $to]);
$expenses = (float) $stmt->fetchColumn();

$profit = $revenue - $expenses;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM job_cards WHERE service_date BETWEEN ? AND ?");
$stmt->execute([$from, $to]);
$totalJobs = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM job_cards WHERE service_date BETWEEN ? AND ? AND status IN ('completed','delivered')");
$stmt->execute([$from, $to]);
$completedJobs = (int) $stmt->fetchColumn();

// Daily revenue for chart
$stmt = $pdo->prepare(
    "SELECT invoice_date, SUM(paid_amount) AS rev FROM invoices
     WHERE invoice_date BETWEEN ? AND ? AND payment_status IN ('paid','partial')
     GROUP BY invoice_date ORDER BY invoice_date"
);
$stmt->execute([$from, $to]);
$dailyRev = $stmt->fetchAll();

// Top services
$stmt = $pdo->prepare(
    "SELECT jcs.service_name, COUNT(*) AS cnt, SUM(jcs.total_price) AS revenue
     FROM job_card_services jcs JOIN job_cards jc ON jc.id=jcs.job_card_id
     WHERE jc.service_date BETWEEN ? AND ?
     GROUP BY jcs.service_name ORDER BY cnt DESC LIMIT 8"
);
$stmt->execute([$from, $to]);
$topServices = $stmt->fetchAll();

// Technician performance
$stmt = $pdo->prepare(
    "SELECT t.full_name, COUNT(jc.id) AS jobs, SUM(CASE WHEN jc.status IN ('completed','delivered') THEN 1 ELSE 0 END) AS completed
     FROM technicians t
     LEFT JOIN job_cards jc ON jc.technician_id = t.id AND jc.service_date BETWEEN ? AND ?
     WHERE t.status='active'
     GROUP BY t.id ORDER BY jobs DESC"
);
$stmt->execute([$from, $to]);
$techPerf = $stmt->fetchAll();

// Expense breakdown
$stmt = $pdo->prepare(
    "SELECT category, SUM(amount) AS total FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY category ORDER BY total DESC"
);
$stmt->execute([$from, $to]);
$expBreakdown = $stmt->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="GET" class="d-flex gap-2 align-items-center">
        <label class="small text-muted">From</label>
        <input type="date" name="from" class="form-control form-control-sm" value="<?= e($from) ?>">
        <label class="small text-muted">To</label>
        <input type="date" name="to" class="form-control form-control-sm" value="<?= e($to) ?>">
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat-card"><div class="d-flex align-items-center gap-3"><div class="stat-icon icon-green"><i class="bi bi-currency-rupee"></i></div><div><div class="stat-value"><?= formatCurrency($revenue) ?></div><div class="stat-label">Revenue</div></div></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="d-flex align-items-center gap-3"><div class="stat-icon icon-red"><i class="bi bi-wallet2"></i></div><div><div class="stat-value"><?= formatCurrency($expenses) ?></div><div class="stat-label">Expenses</div></div></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="d-flex align-items-center gap-3"><div class="stat-icon icon-blue"><i class="bi bi-graph-up-arrow"></i></div><div><div class="stat-value"><?= formatCurrency($profit) ?></div><div class="stat-label">Profit</div></div></div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="d-flex align-items-center gap-3"><div class="stat-icon icon-purple"><i class="bi bi-clipboard-check"></i></div><div><div class="stat-value"><?= $completedJobs ?>/<?= $totalJobs ?></div><div class="stat-label">Jobs Completed</div></div></div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100"><div class="card-header">Daily Revenue</div><div class="card-body"><div class="chart-container"><canvas id="dailyChart"></canvas></div></div></div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-header">Expense Breakdown</div><div class="card-body"><div class="chart-container"><canvas id="expChart"></canvas></div></div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card"><div class="card-header">Top Services</div><div class="card-body p-0">
            <table class="table table-hover mb-0"><thead><tr><th>Service</th><th>Count</th><th>Revenue</th></tr></thead>
            <tbody>
            <?php if (empty($topServices)): ?><tr><td colspan="3" class="text-center text-muted">No data</td></tr>
            <?php else: foreach ($topServices as $s): ?>
            <tr><td><?= e($s['service_name']) ?></td><td><?= (int)$s['cnt'] ?></td><td><?= formatCurrency((float)$s['revenue']) ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody></table>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header">Technician Performance</div><div class="card-body p-0">
            <table class="table table-hover mb-0"><thead><tr><th>Technician</th><th>Jobs</th><th>Completed</th></tr></thead>
            <tbody>
            <?php if (empty($techPerf)): ?><tr><td colspan="3" class="text-center text-muted">No data</td></tr>
            <?php else: foreach ($techPerf as $t): ?>
            <tr><td><?= e($t['full_name']) ?></td><td><?= (int)$t['jobs'] ?></td><td><?= (int)$t['completed'] ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody></table>
        </div></div>
    </div>
</div>

<?php
$extraJs = '<script>
new Chart(document.getElementById("dailyChart"), {
    type: "line",
    data: {
        labels: ' . json_encode(array_column($dailyRev, 'invoice_date')) . ',
        datasets: [{
            label: "Revenue",
            data: ' . json_encode(array_map("floatval", array_column($dailyRev, "rev"))) . ',
            borderColor: "#0d6efd",
            backgroundColor: "rgba(13,110,253,0.1)",
            fill: true,
            tension: 0.3
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});
new Chart(document.getElementById("expChart"), {
    type: "doughnut",
    data: {
        labels: ' . json_encode(array_map(fn($e) => ucwords(str_replace('_',' ',$e['category'])), $expBreakdown)) . ',
        datasets: [{
            data: ' . json_encode(array_map("floatval", array_column($expBreakdown, "total") ?: [1])) . ',
            backgroundColor: ["#ef4444","#f97316","#eab308","#22c55e","#3b82f6","#a855f7","#ec4899"]
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } } }
});
</script>';
require_once dirname(__DIR__, 2) . '/includes/footer.php';
?>
