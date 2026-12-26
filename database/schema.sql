-- =====================================================
-- Vehicle Service Management System (VSMS)
-- Complete MySQL Database Schema
-- PHP 8+ / MySQL 8.0+
-- Includes: Technician Payroll/Payslips + Vehicle-Type
-- (SUV / Car / Van) Service Package Categories
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

CREATE DATABASE IF NOT EXISTS vsms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vsms;

-- -----------------------------------------------------
-- Table: roles
-- -----------------------------------------------------
CREATE TABLE roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    display_name VARCHAR(100) NOT NULL,
    description TEXT,
    permissions JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: users
-- -----------------------------------------------------
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    avatar VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    last_login DATETIME DEFAULT NULL,
    login_attempts INT DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
    INDEX idx_users_role (role_id),
    INDEX idx_users_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: customers
-- -----------------------------------------------------
CREATE TABLE customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_code VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    postal_code VARCHAR(20),
    loyalty_points INT UNSIGNED DEFAULT 0,
    notes TEXT,
    status ENUM('active','inactive','blacklisted') DEFAULT 'active',
    service_reminder_days INT DEFAULT 90,
    last_service_date DATE DEFAULT NULL,
    next_service_due DATE DEFAULT NULL,
    created_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_customers_phone (phone),
    INDEX idx_customers_name (full_name),
    INDEX idx_customers_status (status),
    INDEX idx_customers_code (customer_code)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: vehicles
-- -----------------------------------------------------
CREATE TABLE vehicles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    vehicle_number VARCHAR(20) NOT NULL UNIQUE,
    brand VARCHAR(80) NOT NULL,
    model VARCHAR(80) NOT NULL,
    year YEAR,
    engine_number VARCHAR(50),
    chassis_number VARCHAR(50),
    fuel_type ENUM('Petrol','Diesel','CNG','Electric','Hybrid','Other') DEFAULT 'Petrol',
    color VARCHAR(50),
    current_mileage INT UNSIGNED DEFAULT 0,
    insurance_expiry DATE DEFAULT NULL,
    registration_expiry DATE DEFAULT NULL,
    notes TEXT,
    status ENUM('active','inactive','scrapped') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    INDEX idx_vehicles_customer (customer_id),
    INDEX idx_vehicles_number (vehicle_number),
    INDEX idx_vehicles_brand_model (brand, model)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: service_packages
-- -----------------------------------------------------
CREATE TABLE service_packages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    package_code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estimated_duration INT UNSIGNED DEFAULT 60 COMMENT 'Duration in minutes',
    category VARCHAR(80) DEFAULT 'General',
    vehicle_type ENUM('Car','SUV','Van') NOT NULL DEFAULT 'Car',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_packages_active (is_active),
    INDEX idx_packages_code (package_code),
    INDEX idx_packages_vehicle_type (vehicle_type)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: suppliers
-- -----------------------------------------------------
CREATE TABLE suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supplier_code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(150),
    address TEXT,
    city VARCHAR(100),
    notes TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_suppliers_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: spare_parts
-- -----------------------------------------------------
CREATE TABLE spare_parts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    part_number VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(80) DEFAULT 'General',
    description TEXT,
    cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    selling_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    quantity INT NOT NULL DEFAULT 0,
    reorder_level INT UNSIGNED DEFAULT 10,
    unit VARCHAR(30) DEFAULT 'pcs',
    supplier_id INT UNSIGNED DEFAULT NULL,
    location VARCHAR(100),
    status ENUM('active','inactive','discontinued') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    INDEX idx_parts_number (part_number),
    INDEX idx_parts_category (category),
    INDEX idx_parts_quantity (quantity),
    INDEX idx_parts_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: stock_movements
-- -----------------------------------------------------
CREATE TABLE stock_movements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    part_id INT UNSIGNED NOT NULL,
    movement_type ENUM('in','out','adjustment','return') NOT NULL,
    quantity INT NOT NULL,
    reference_type VARCHAR(50) COMMENT 'purchase, job_card, adjustment',
    reference_id INT UNSIGNED DEFAULT NULL,
    unit_cost DECIMAL(12,2) DEFAULT 0.00,
    notes TEXT,
    created_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (part_id) REFERENCES spare_parts(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_stock_part (part_id),
    INDEX idx_stock_type (movement_type),
    INDEX idx_stock_date (created_at)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: technicians
-- -----------------------------------------------------
CREATE TABLE technicians (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    employee_code VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(150),
    skills TEXT COMMENT 'Comma separated or JSON',
    specialization VARCHAR(100),
    commission_percentage DECIMAL(5,2) DEFAULT 0.00,
    basic_salary DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    join_date DATE,
    status ENUM('active','inactive','on_leave') DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_tech_status (status),
    INDEX idx_tech_code (employee_code)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: payslips
-- -----------------------------------------------------
CREATE TABLE payslips (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payslip_number VARCHAR(20) NOT NULL UNIQUE,
    technician_id INT UNSIGNED NOT NULL,
    period_month TINYINT UNSIGNED NOT NULL COMMENT '1-12',
    period_year SMALLINT UNSIGNED NOT NULL,
    basic_salary DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    jobs_completed INT UNSIGNED NOT NULL DEFAULT 0,
    commission_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    allowances DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    deductions DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    net_salary DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    notes TEXT,
    status ENUM('generated','paid') DEFAULT 'generated',
    generated_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_payslip_period (technician_id, period_month, period_year),
    FOREIGN KEY (technician_id) REFERENCES technicians(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_payslip_period (period_year, period_month),
    INDEX idx_payslip_tech (technician_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: technician_attendance
-- -----------------------------------------------------
CREATE TABLE technician_attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    technician_id INT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    check_in TIME,
    check_out TIME,
    status ENUM('present','absent','half_day','leave') DEFAULT 'present',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_tech_date (technician_id, attendance_date),
    FOREIGN KEY (technician_id) REFERENCES technicians(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: appointments
-- -----------------------------------------------------
CREATE TABLE appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_code VARCHAR(20) NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NOT NULL,
    service_package_id INT UNSIGNED DEFAULT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    estimated_duration INT UNSIGNED DEFAULT 60,
    status ENUM('pending','confirmed','in_progress','completed','cancelled','no_show') DEFAULT 'pending',
    notes TEXT,
    reminder_sent TINYINT(1) DEFAULT 0,
    created_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (service_package_id) REFERENCES service_packages(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_appt_date (appointment_date),
    INDEX idx_appt_status (status),
    INDEX idx_appt_customer (customer_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: job_cards
-- -----------------------------------------------------
CREATE TABLE job_cards (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_number VARCHAR(20) NOT NULL UNIQUE,
    appointment_id INT UNSIGNED DEFAULT NULL,
    customer_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NOT NULL,
    technician_id INT UNSIGNED DEFAULT NULL,
    service_date DATE NOT NULL,
    mileage_in INT UNSIGNED DEFAULT 0,
    mileage_out INT UNSIGNED DEFAULT NULL,
    complaints TEXT,
    inspection_notes TEXT,
    diagnosis TEXT,
    work_done TEXT,
    status ENUM('pending','in_progress','waiting_parts','completed','delivered','cancelled') DEFAULT 'pending',
    priority ENUM('low','normal','high','urgent') DEFAULT 'normal',
    estimated_completion DATETIME DEFAULT NULL,
    actual_completion DATETIME DEFAULT NULL,
    created_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (technician_id) REFERENCES technicians(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_job_number (job_number),
    INDEX idx_job_status (status),
    INDEX idx_job_date (service_date),
    INDEX idx_job_tech (technician_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: job_card_services
-- -----------------------------------------------------
CREATE TABLE job_card_services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_card_id INT UNSIGNED NOT NULL,
    service_package_id INT UNSIGNED DEFAULT NULL,
    service_name VARCHAR(150) NOT NULL,
    description TEXT,
    quantity INT UNSIGNED DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','in_progress','completed') DEFAULT 'pending',
    FOREIGN KEY (job_card_id) REFERENCES job_cards(id) ON DELETE CASCADE,
    FOREIGN KEY (service_package_id) REFERENCES service_packages(id) ON DELETE SET NULL,
    INDEX idx_jcs_job (job_card_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: job_card_parts
-- -----------------------------------------------------
CREATE TABLE job_card_parts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_card_id INT UNSIGNED NOT NULL,
    part_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (job_card_id) REFERENCES job_cards(id) ON DELETE CASCADE,
    FOREIGN KEY (part_id) REFERENCES spare_parts(id) ON DELETE RESTRICT,
    INDEX idx_jcp_job (job_card_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: job_checklist
-- -----------------------------------------------------
CREATE TABLE job_checklist (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_card_id INT UNSIGNED NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    is_checked TINYINT(1) DEFAULT 0,
    notes TEXT,
    checked_by INT UNSIGNED DEFAULT NULL,
    checked_at DATETIME DEFAULT NULL,
    FOREIGN KEY (job_card_id) REFERENCES job_cards(id) ON DELETE CASCADE,
    FOREIGN KEY (checked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: invoices
-- -----------------------------------------------------
CREATE TABLE invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(20) NOT NULL UNIQUE,
    job_card_id INT UNSIGNED DEFAULT NULL,
    customer_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED DEFAULT NULL,
    invoice_date DATE NOT NULL,
    due_date DATE DEFAULT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_type ENUM('fixed','percentage') DEFAULT 'fixed',
    discount_value DECIMAL(12,2) DEFAULT 0.00,
    discount_amount DECIMAL(12,2) DEFAULT 0.00,
    tax_percentage DECIMAL(5,2) DEFAULT 0.00,
    tax_amount DECIMAL(12,2) DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(12,2) DEFAULT 0.00,
    balance_amount DECIMAL(12,2) DEFAULT 0.00,
    payment_status ENUM('unpaid','partial','paid','refunded') DEFAULT 'unpaid',
    payment_method ENUM('cash','card','bank_transfer','mobile_payment','other') DEFAULT NULL,
    payment_reference VARCHAR(100),
    notes TEXT,
    created_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (job_card_id) REFERENCES job_cards(id) ON DELETE SET NULL,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_invoice_number (invoice_number),
    INDEX idx_invoice_date (invoice_date),
    INDEX idx_invoice_status (payment_status),
    INDEX idx_invoice_customer (customer_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: invoice_items
-- -----------------------------------------------------
CREATE TABLE invoice_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    item_type ENUM('service','part','other') NOT NULL,
    item_id INT UNSIGNED DEFAULT NULL,
    description VARCHAR(255) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    INDEX idx_ii_invoice (invoice_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: payments
-- -----------------------------------------------------
CREATE TABLE payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    payment_date DATE NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cash','card','bank_transfer','mobile_payment','other') NOT NULL,
    reference_number VARCHAR(100),
    notes TEXT,
    received_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_payments_invoice (invoice_id),
    INDEX idx_payments_date (payment_date)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: expenses
-- -----------------------------------------------------
CREATE TABLE expenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_date DATE NOT NULL,
    category ENUM('rent','utilities','salaries','parts_purchases','maintenance','marketing','miscellaneous') NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(50),
    reference_number VARCHAR(100),
    supplier_id INT UNSIGNED DEFAULT NULL,
    receipt_path VARCHAR(255),
    created_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_expenses_date (expense_date),
    INDEX idx_expenses_category (category)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: purchases
-- -----------------------------------------------------
CREATE TABLE purchases (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    purchase_number VARCHAR(20) NOT NULL UNIQUE,
    supplier_id INT UNSIGNED NOT NULL,
    purchase_date DATE NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(12,2) DEFAULT 0.00,
    payment_status ENUM('unpaid','partial','paid') DEFAULT 'unpaid',
    notes TEXT,
    created_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_purchases_supplier (supplier_id),
    INDEX idx_purchases_date (purchase_date)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: purchase_items
-- -----------------------------------------------------
CREATE TABLE purchase_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    purchase_id INT UNSIGNED NOT NULL,
    part_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_cost DECIMAL(12,2) NOT NULL,
    total_cost DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
    FOREIGN KEY (part_id) REFERENCES spare_parts(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: activity_logs
-- -----------------------------------------------------
CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50),
    record_id INT UNSIGNED DEFAULT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_logs_user (user_id),
    INDEX idx_logs_action (action),
    INDEX idx_logs_date (created_at)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: notifications
-- -----------------------------------------------------
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notif_user (user_id),
    INDEX idx_notif_read (is_read)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: settings
-- -----------------------------------------------------
CREATE TABLE settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_group VARCHAR(50) DEFAULT 'general',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: whatsapp_templates
-- -----------------------------------------------------
CREATE TABLE whatsapp_templates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_key VARCHAR(50) NOT NULL UNIQUE,
    template_name VARCHAR(100) NOT NULL,
    message_body TEXT NOT NULL,
    variables JSON COMMENT 'List of available variables',
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Table: csrf_tokens
-- -----------------------------------------------------
CREATE TABLE csrf_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(64) NOT NULL UNIQUE,
    user_id INT UNSIGNED,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_csrf_token (token),
    INDEX idx_csrf_expires (expires_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- DEFAULT ROLES & LOGIN USERS ONLY
-- (No other sample/demo data included)
-- =====================================================

INSERT INTO roles (id, name, display_name, description, permissions) VALUES
(1, 'owner', 'Owner', 'Full system access', '["*"]'),
(2, 'manager', 'Manager', 'Manage operations, reports, staff', '["dashboard","customers","vehicles","appointments","jobcards","services","inventory","suppliers","technicians","payroll","billing","reports","expenses","notifications"]'),
(3, 'service_advisor', 'Service Advisor', 'Handle customers, appointments, job cards', '["dashboard","customers","vehicles","appointments","jobcards","services","billing.view"]'),
(4, 'technician', 'Technician', 'View assigned jobs and update status', '["dashboard","jobcards.view","jobcards.update"]'),
(5, 'cashier', 'Cashier', 'Handle billing and payments', '["dashboard","billing","customers.view","invoices"]');

-- Default password for all demo users: password
-- Hash generated with password_hash('password', PASSWORD_BCRYPT) -- verified working bcrypt hash
INSERT INTO users (role_id, username, email, password, full_name, phone, status) VALUES
(1, 'owner', 'owner@vsms.local', '$2b$10$Al8ZyaxHoDVwSwBHqQUIW.uCy1w4cbg9oqwhb/Y7Da2LpS198uJJi', 'System Owner', '9000000001', 'active'),
(2, 'manager', 'manager@vsms.local', '$2b$10$Al8ZyaxHoDVwSwBHqQUIW.uCy1w4cbg9oqwhb/Y7Da2LpS198uJJi', 'Workshop Manager', '9000000002', 'active'),
(3, 'advisor', 'advisor@vsms.local', '$2b$10$Al8ZyaxHoDVwSwBHqQUIW.uCy1w4cbg9oqwhb/Y7Da2LpS198uJJi', 'Service Advisor', '9000000003', 'active'),
(4, 'tech1', 'tech1@vsms.local', '$2b$10$Al8ZyaxHoDVwSwBHqQUIW.uCy1w4cbg9oqwhb/Y7Da2LpS198uJJi', 'Rajesh Kumar', '9000000004', 'active'),
(5, 'cashier', 'cashier@vsms.local', '$2b$10$Al8ZyaxHoDVwSwBHqQUIW.uCy1w4cbg9oqwhb/Y7Da2LpS198uJJi', 'Priya Sharma', '9000000005', 'active');

-- IMPORTANT: This is a demo/dev hash for the plain word "password" - change all
-- passwords before deploying to production.