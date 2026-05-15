# SVMS — Student Violation Monitoring System
## PHP + MySQL Web Application

---

## 📁 File Structure

```
svms/
├── index.php               ← Login page
├── dashboard.php           ← Admin dashboard (KPIs + recent log)
├── violations.php          ← Violation records (list, add, delete, filter)
├── students.php            ← Student profile search + add student
├── reports.php             ← Filterable reports + print view
├── users.php               ← User management (Admin only)
│
├── config/
│   └── database.php        ← DB credentials (edit this)
│
└── includes/
    ├── auth.php            ← Login / session / logout logic
    └── layout.php          ← Shared sidebar, topbar, footer, <head>
```

---

## ⚙️ Setup

### 1. Database
Import `student_violation_db.sql` into your MySQL/MariaDB server via phpMyAdmin or CLI:

```bash
mysql -u root -p < student_violation_db.sql
```

### 2. Configure DB connection
Edit `config/database.php` and set your credentials:

```php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');          // your MySQL password
define('DB_NAME', 'student_violation_db');
```

### 3. Serve with PHP
```bash
cd svms
php -S localhost:8000
```
Then open **http://localhost:8000** in your browser.

Or place the `svms/` folder inside your XAMPP/WAMP `htdocs/` and visit:
**http://localhost/mbsiss_web/**

---

## 🔐 Default Login

| Username | Password  | Role  |
|----------|-----------|-------|
| `admin`  | `admin123`| Admin |

> ⚠️ Change the default credentials in `includes/auth.php` before going to production.
> Look for `DEFAULT_USERNAME` and `DEFAULT_PASSWORD`.

---

## 📄 Pages

| Page             | URL                  | Description                                      |
|------------------|----------------------|--------------------------------------------------|
| Login            | `index.php`          | Authentication page                              |
| Dashboard        | `dashboard.php`      | KPIs: today's violations, weekly count, etc.     |
| Violation Records| `violations.php`     | Full list with search/filter, add, delete        |
| Student Profile  | `students.php`       | Search student by ID/name, view violation history|
| Reports          | `reports.php`        | Date/category filter + printable summary         |
| User Management  | `users.php`          | Add/delete system users (Admin only)             |

---

## 🛠 Tech Stack
- PHP 8.x (no frameworks)
- MySQL / MariaDB via `mysqli`
- Tailwind CSS (CDN)
- Google Material Symbols (CDN)
- Google Fonts — Inter + Manrope
