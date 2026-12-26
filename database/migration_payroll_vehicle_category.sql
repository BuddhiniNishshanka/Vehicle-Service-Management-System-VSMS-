-- =====================================================
-- VSMS Migration: Technician Payslips + Vehicle-Type
-- Service Package Categories (SUV / Car / Van)
-- Run this against your EXISTING vsms database:
--   mysql -u root -p vsms < database/migration_payroll_vehicle_category.sql
-- =====================================================

USE vsms;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------
-- 1. Technicians: add a basic salary field (payslip needs
--    a fixed base pay on top of commission earnings)
-- -----------------------------------------------------
ALTER TABLE technicians
    ADD COLUMN IF NOT EXISTS basic_salary DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER commission_percentage;

-- -----------------------------------------------------
-- 2. Table: payslips
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS payslips (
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
-- 3. Service packages: vehicle-type category
--    (SUV / Car / Van)
-- -----------------------------------------------------
ALTER TABLE service_packages
    ADD COLUMN IF NOT EXISTS vehicle_type ENUM('Car','SUV','Van') NOT NULL DEFAULT 'Car' AFTER category;

-- -----------------------------------------------------
-- 4. Grant the manager role access to the new Payroll
--    module (Owner already has full '*' access)
-- -----------------------------------------------------
UPDATE roles
SET permissions = '["dashboard","customers","vehicles","appointments","jobcards","services","inventory","suppliers","technicians","payroll","billing","reports","expenses","notifications"]'
WHERE name = 'manager';

SET FOREIGN_KEY_CHECKS = 1;
