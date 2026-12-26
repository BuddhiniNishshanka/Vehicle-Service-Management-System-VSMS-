<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
Auth::requireLogin();

$pageTitle = 'Dashboard';

// Stats
$pdo = db();

$todayRevenue = (float) $pdo->query(
    "SELECT COALESCE(SUM(paid_amount),0) FROM invoices WHERE invoice_date = CURDATE() AND payment_status IN ('paid','partial')"
)->fetchColumn();

$monthRevenue = (float) $pdo->query(
    "SELECT COALESCE(SUM(paid_amount),0) FROM invoices WHERE MONTH(invoice_date)=MONTH(CURDATE()) AND YEAR(invoice_date)=YEAR(CURDATE()) AND payment_status IN ('paid','partial')"
)->fetchColumn();

$totalCustomers = (int) $pdo->query("SELECT COUNT(*) FROM customers WHERE status='active'")->fetchColumn();
$totalVehicles  = (int) $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status='active'")->fetchColumn();
$activeJobs     = (int) $pdo->query("SELECT COUNT(*) FROM job_cards WHERE status IN ('pending','in_progress','waiting_parts')")->fetchColumn();
$completedJobs  = (int) $pdo->query("SELECT COUNT(*) FROM job_cards WHERE status='completed' AND MONTH(service_date)=MONTH(CURDATE())")->fetchColumn();
$lowStock       = (int) $pdo->query("SELECT COUNT(*) FROM spare_parts WHERE quantity <= reorder_level AND status='active'")->fetchColumn();
$upcomingAppts  = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date >= CURDATE() AND status IN ('pending','confirmed')")->fetchColumn();

// Recent job cards
$recentJobs = $pdo->query(
    "SELECT jc.job_number, jc.status, jc.service_date, c.full_name, v.vehicle_number, t.full_name AS tech_name
     FROM job_cards jc
     JOIN customers c ON c.id = jc.customer_id
     JOIN vehicles v ON v.id = jc.vehicle_id
     LEFT JOIN technicians t ON t.id = jc.technician_id
     ORDER BY jc.created_at DESC LIMIT 8"
)->fetchAll();

// Upcoming appointments
$upcoming = $pdo->query(
    "SELECT a.appointment_code, a.appointment_date, a.appointment_time, a.status,
            c.full_name, v.vehicle_number, sp.name AS package_name
     FROM appointments a
     JOIN customers c ON c.id = a.customer_id
     JOIN vehicles v ON v.id = a.vehicle_id
     LEFT JOIN service_packages sp ON sp.id = a.service_package_id
     WHERE a.appointment_date >= CURDATE() AND a.status IN ('pending','confirmed')
     ORDER BY a.appointment_date, a.appointment_time LIMIT 6"
)->fetchAll();

// Revenue trend (last 6 months)
$revenueTrend = $pdo->query(
    "SELECT DATE_FORMAT(invoice_date, '%b %Y') AS month_label,
            MONTH(invoice_date) AS m, YEAR(invoice_date) AS y,
            SUM(paid_amount) AS revenue
     FROM invoices
     WHERE invoice_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
       AND payment_status IN ('paid','partial')
     GROUP BY y, m
     ORDER BY y, m"
)->fetchAll();

// Service distribution
$serviceDist = $pdo->query(
    "SELECT jcs.service_name, COUNT(*) AS cnt
     FROM job_card_services jcs
     JOIN job_cards jc ON jc.id = jcs.job_card_id
     WHERE jc.service_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
     GROUP BY jcs.service_name
     ORDER BY cnt DESC LIMIT 6"
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon icon-green"><i class="bi bi-currency-dollar"></i></div>
                <div>
                    <div class="stat-value"><?= formatCurrency($todayRevenue) ?></div>
                    <div class="stat-label">Today's Revenue</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon icon-blue"><i class="bi bi-graph-up"></i></div>
                <div>
                    <div class="stat-value"><?= formatCurrency($monthRevenue) ?></div>
                    <div class="stat-label">Monthly Revenue</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon icon-purple"><i class="bi bi-people"></i></div>
                <div>
                    <div class="stat-value"><?= $totalCustomers ?></div>
                    <div class="stat-label">Total Customers</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon icon-orange"><i class="bi bi-car-front"></i></div>
                <div>
                    <div class="stat-value"><?= $totalVehicles ?></div>
                    <div class="stat-label">Total Vehicles</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon icon-indigo"><i class="bi bi-clipboard2-pulse"></i></div>
                <div>
                    <div class="stat-value"><?= $activeJobs ?></div>
                    <div class="stat-label">Active Jobs</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon icon-teal"><i class="bi bi-check2-circle"></i></div>
                <div>
                    <div class="stat-value"><?= $completedJobs ?></div>
                    <div class="stat-label">Completed (Month)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon icon-red"><i class="bi bi-exclamation-triangle"></i></div>
                <div>
                    <div class="stat-value"><?= $lowStock ?></div>
                    <div class="stat-label">Low Stock Items</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon icon-pink"><i class="bi bi-calendar-event"></i></div>
                <div>
                    <div class="stat-value"><?= $upcomingAppts ?></div>
                    <div class="stat-label">Upcoming Appointments</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts + Tables -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart me-2"></i>Revenue Trend (6 Months)</span>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart me-2"></i>Service Distribution</div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="serviceChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <span><i class="bi bi-clipboard2-check me-2"></i>Recent Job Cards</span>
                <a href="<?= APP_URL ?>/modules/jobcards/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Job #</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Technician</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentJobs)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No job cards yet</td></tr>
                        <?php else: foreach ($recentJobs as $job): ?>
                            <tr>
                                <td><strong><?= e($job['job_number']) ?></strong></td>
                                <td><?= e($job['full_name']) ?></td>
                                <td><?= e($job['vehicle_number']) ?></td>
                                <td><?= e($job['tech_name'] ?? '-') ?></td>
                                <td><?= statusBadge($job['status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <span><i class="bi bi-calendar-check me-2"></i>Upcoming Appointments</span>
                <a href="<?= APP_URL ?>/modules/appointments/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date/Time</th>
                                <th>Customer</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($upcoming)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">No upcoming appointments</td></tr>
                        <?php else: foreach ($upcoming as $apt): ?>
                            <tr>
                                <td>
                                    <strong><?= formatDate($apt['appointment_date']) ?></strong><br>
                                    <small class="text-muted"><?= date('h:i A', strtotime($apt['appointment_time'])) ?></small>
                                </td>
                                <td>
                                    <?= e($apt['full_name']) ?><br>
                                    <small class="text-muted"><?= e($apt['vehicle_number']) ?></small>
                                </td>
                                <td><?= statusBadge($apt['status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraJs = '<script>
const revLabels = ' . json_encode(array_column($revenueTrend, 'month_label')) . ';
const revData = ' . json_encode(array_map("floatval", array_column($revenueTrend, "revenue"))) . ';
const svcLabels = ' . json_encode(array_column($serviceDist, 'service_name')) . ';
const svcData = ' . json_encode(array_map("intval", array_column($serviceDist, "cnt"))) . ';

new Chart(document.getElementById("revenueChart"), {
    type: "bar",
    data: {
        labels: revLabels.length ? revLabels : ["No data"],
        datasets: [{
            label: "Revenue (Rs)",
            data: revData.length ? revData : [0],
            backgroundColor: "rgba(13, 110, 253, 0.7)",
            borderRadius: 6,
            borderSkipped: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: "rgba(0,0,0,0.05)" } },
            x: { grid: { display: false } }
        }
    }
});

new Chart(document.getElementById("serviceChart"), {
    type: "doughnut",
    data: {
        labels: svcLabels.length ? svcLabels : ["No data"],
        datasets: [{
            data: svcData.length ? svcData : [1],
            backgroundColor: ["#0d6efd","#ff6b35","#22c55e","#a855f7","#14b8a6","#ef4444"],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "bottom", labels: { boxWidth: 12, padding: 12 } } }
    }
});
</script>';
require_once __DIR__ . '/includes/footer.php';
?>
