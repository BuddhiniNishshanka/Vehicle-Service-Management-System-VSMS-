<?php
declare(strict_types=1);
Auth::requireLogin();
$user = Auth::user();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$companyName = getSetting('company_name', 'VSMS');
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= e(getSetting('theme_mode', 'light')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Vehicle Service Management System">
    <title><?= e($pageTitle ?? 'Dashboard') ?> | <?= e($companyName) ?></title>
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="shortcut icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
    <?php if (!empty($extraCss)): ?>
        <?= $extraCss ?>
    <?php endif; ?>
</head>
<body>
<div class="app-wrapper">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="brand">
                <img src="<?= APP_URL ?>/assets/img/logo.png" alt="<?= e($companyName) ?>" class="brand-icon" style="width:32px;height:32px;border-radius:8px;object-fit:cover;">
                <span class="brand-text"><?= e($companyName) ?></span>
            </div>
            <button class="btn-close-sidebar d-lg-none" id="closeSidebar"><i class="bi bi-x-lg"></i></button>
        </div>
        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>" href="<?= APP_URL ?>/index.php">
                        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                    </a>
                </li>
                <?php if (Auth::hasPermission('customers')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'customers') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/customers/index.php">
                        <i class="bi bi-people"></i><span>Customers</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('vehicles')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'vehicles') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/vehicles/index.php">
                        <i class="bi bi-car-front"></i><span>Vehicles</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('appointments')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'appointments') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/appointments/index.php">
                        <i class="bi bi-calendar-check"></i><span>Appointments</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('jobcards')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'jobcards') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/jobcards/index.php">
                        <i class="bi bi-clipboard2-check"></i><span>Job Cards</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('services')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'services') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/services/index.php">
                        <i class="bi bi-tools"></i><span>Service Packages</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('inventory')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'inventory') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/inventory/index.php">
                        <i class="bi bi-box-seam"></i><span>Inventory</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('suppliers')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'suppliers') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/suppliers/index.php">
                        <i class="bi bi-truck"></i><span>Suppliers</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('technicians')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'technicians') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/technicians/index.php">
                        <i class="bi bi-person-badge"></i><span>Technicians</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('payroll')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'payroll') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/payroll/index.php">
                        <i class="bi bi-cash-stack"></i><span>Payroll</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('billing')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'billing') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/billing/index.php">
                        <i class="bi bi-receipt"></i><span>Billing</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::hasPermission('expenses') || Auth::hasPermission('reports')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'reports') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/reports/index.php">
                        <i class="bi bi-graph-up-arrow"></i><span>Reports</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (Auth::isRole('owner', 'manager')): ?>
                <li class="nav-item mt-2">
                    <a class="nav-link <?= str_contains($_SERVER['PHP_SELF'], 'settings') ? 'active' : '' ?>" href="<?= APP_URL ?>/modules/settings/index.php">
                        <i class="bi bi-gear"></i><span>Settings</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                <div class="user-meta">
                    <strong><?= e($user['full_name']) ?></strong>
                    <small><?= e(ucfirst(str_replace('_', ' ', $user['role_name']))) ?></small>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="btn btn-link sidebar-toggle" id="sidebarToggle">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title d-none d-md-block"><?= e($pageTitle ?? 'Dashboard') ?></h1>
            </div>
            <div class="topbar-right">
                <button class="btn btn-link theme-toggle" id="themeToggle" title="Toggle dark mode">
                    <i class="bi bi-moon-stars"></i>
                </button>
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle notif-btn" data-bs-toggle="dropdown">
                        <i class="bi bi-bell"></i>
                        <span class="notif-badge" id="notifCount" style="display:none">0</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end notif-dropdown">
                        <li class="dropdown-header">Notifications</li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-muted small" href="#">No new notifications</a></li>
                    </ul>
                </div>
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle user-dropdown" data-bs-toggle="dropdown">
                        <div class="avatar-sm"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text"><strong><?= e($user['full_name']) ?></strong></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= APP_URL ?>/modules/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="page-content">
            <?php
            $flash = getFlash();
            if ($flash):
            ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>