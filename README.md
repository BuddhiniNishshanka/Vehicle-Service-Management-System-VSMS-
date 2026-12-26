# Vehicle Service Management System (VSMS)

**Enterprise-grade Vehicle Service Management System** built with PHP 8+, MySQL, Bootstrap 5, Chart.js, and modern web technologies.

Designed for commercial vehicle service centers, garages, automobile workshops, and multi-technician service businesses.

---

## Features

### Core Modules
| Module | Description |
|--------|-------------|
| **Dashboard** | Real-time analytics, revenue charts, active jobs, low stock alerts |
| **Customers** | Registration, profiles, loyalty points, service history, search |
| **Vehicles** | Multi-vehicle per customer, mileage tracking, insurance expiry |
| **Appointments** | Booking, calendar filtering, status workflow, job card conversion |
| **Job Cards** | Inspection, checklist, technician assignment, parts usage, status tracking |
| **Service Packages** | Full service, oil change, brake service, custom packages |
| **Inventory** | Stock in/out, low stock alerts, supplier linkage, parts tracking |
| **Suppliers** | Profiles, contact management |
| **Technicians** | Skills, commission %, job statistics, performance |
| **Billing** | Invoices, multi-payment methods, tax, discounts, printable PDF |
| **Reports** | Revenue, expenses, profit, service distribution, technician performance |
| **Settings** | Company info, tax, WhatsApp API, code prefixes, theme |

### Security
- Password hashing (bcrypt)
- Role-based access control (Owner, Manager, Service Advisor, Technician, Cashier)
- Prepared statements (SQL injection prevention)
- CSRF protection
- XSS escaping
- Secure session management
- Activity/audit logs
- Login lockout after failed attempts

### UI/UX
- Premium automotive dark sidebar theme
- Responsive (desktop, tablet, mobile)
- Dark mode support
- Bootstrap 5 + Inter font
- Chart.js analytics
- Modal forms, data tables, status badges

---

## Requirements

- PHP 8.0 or higher (8.1+ recommended)
- MySQL 5.7+ / MariaDB 10.3+ / MySQL 8.0
- Apache / Nginx with mod_rewrite
- Extensions: PDO, pdo_mysql, mbstring, json, session

---

## Installation

### 1. Clone / Upload

```bash
# Place the `vsms` folder in your web root
# e.g. /var/www/html/vsms  or  C:\xampp\htdocs\vsms
```

### 2. Database Setup

```bash
# Create database and import schema
mysql -u root -p < database/schema.sql
```

Or via phpMyAdmin:
1. Create database `vsms` (utf8mb4)
2. Import `database/schema.sql`

### 3. Configuration

Edit `config/config.php`:

```php
define('APP_URL', 'http://localhost/vsms');  // Your base URL (no trailing slash)
define('DB_HOST', 'localhost');
define('DB_NAME', 'vsms');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('APP_ENV', 'production');  // or 'development'
```

### 4. Permissions

```bash
chmod -R 755 vsms
chmod -R 775 vsms/uploads vsms/logs
```

### 5. Demo Login

| Username | Role | Password |
|----------|------|----------|
| owner | Owner | password |
| manager | Manager | password |
| advisor | Service Advisor | password |
| tech1 | Technician | password |
| cashier | Cashier | password |

> **Important:** Change all passwords immediately after first login in production.
> Generate a new hash: `php -r "echo password_hash('YourNewPassword', PASSWORD_BCRYPT);"`

---

## Folder Structure

```
vsms/
├── api/                  # AJAX endpoints
├── assets/
│   ├── css/style.css     # Premium theme
│   └── js/app.js         # Core JS
├── config/
│   ├── config.php        # App config
│   └── database.php      # PDO singleton
├── database/
│   └── schema.sql        # Full schema + sample data
├── includes/
│   ├── Auth.php          # Authentication & RBAC
│   ├── helpers.php       # Utility functions
│   ├── header.php        # Layout header + sidebar
│   ├── footer.php        # Layout footer
│   └── init.php          # Bootstrap
├── modules/
│   ├── auth/             # Login / Logout
│   ├── customers/        # Customer CRUD + history
│   ├── vehicles/         # Vehicle management
│   ├── appointments/     # Booking & scheduling
│   ├── jobcards/         # Job cards & tracking
│   ├── services/         # Service packages
│   ├── inventory/        # Spare parts stock
│   ├── suppliers/        # Supplier management
│   ├── technicians/      # Technician management
│   ├── billing/          # Invoices, payments, print
│   ├── reports/          # Analytics dashboard
│   └── settings/         # System settings
├── uploads/              # Documents, invoices
├── logs/                 # Application logs
├── index.php             # Dashboard
├── .htaccess             # Security headers
└── README.md
```

---

## Roles & Permissions

| Permission | Owner | Manager | Advisor | Technician | Cashier |
|------------|:-----:|:-------:|:-------:|:----------:|:-------:|
| Dashboard | ✓ | ✓ | ✓ | ✓ | ✓ |
| Customers | ✓ | ✓ | ✓ | | view |
| Vehicles | ✓ | ✓ | ✓ | | |
| Appointments | ✓ | ✓ | ✓ | | |
| Job Cards | ✓ | ✓ | ✓ | view/update | |
| Services | ✓ | ✓ | ✓ | | |
| Inventory | ✓ | ✓ | | | |
| Suppliers | ✓ | ✓ | | | |
| Technicians | ✓ | ✓ | | | |
| Billing | ✓ | ✓ | view | | ✓ |
| Reports | ✓ | ✓ | | | |
| Settings | ✓ | ✓ | | | |

---

## WhatsApp Integration

1. Go to **Settings → WhatsApp Integration**
2. Enable and enter your provider API URL + Token
3. Templates are stored in `whatsapp_templates` table
4. Variables: `{{customer_name}}`, `{{vehicle_number}}`, `{{date}}`, `{{time}}`, `{{amount}}`, `{{company_name}}`

Supported use cases:
- Appointment confirmation
- Service due reminders
- Vehicle ready notification
- Promotional messages

---

## Printable Invoices

- Open any invoice → **Print / PDF**
- Browser print dialog → "Save as PDF"
- Clean professional layout with company branding

---

## Production Checklist

- [ ] Set `APP_ENV` to `production`
- [ ] Change all default passwords
- [ ] Configure HTTPS and uncomment HTTPS redirect in `.htaccess`
- [ ] Set strong DB credentials
- [ ] Restrict `config/`, `includes/`, `database/`, `logs/` via web server
- [ ] Enable regular database backups
- [ ] Configure WhatsApp API if needed
- [ ] Update company details in Settings

---

## Technology Stack

- **Backend:** PHP 8+ (strict types, PDO)
- **Database:** MySQL 8 / MariaDB
- **Frontend:** HTML5, CSS3, Bootstrap 5.3, JavaScript (ES6)
- **Charts:** Chart.js 4
- **Icons:** Bootstrap Icons
- **Font:** Inter (Google Fonts)

---

## License

Proprietary / Commercial use. Customize freely for your workshop.

---

**VSMS v1.0.0** — Built for real-world vehicle service businesses.
