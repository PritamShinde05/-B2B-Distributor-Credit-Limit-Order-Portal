# Multi-Tier B2B Distributor & Credit-Limit Order Portal

A complete, locally runnable B2B Wholesale Distributor & Credit-Limit Order Portal built strictly with **Core PHP 8.x (Custom OOP MVC)**, **MySQL 8.0 (InnoDB + PDO)**, **Bootstrap 5**, **jQuery + AJAX**, and **Dompdf** for GST-compliant PDF invoices.

---

## 1. Required Software & Versions (Windows 10 / 11)

Before starting, ensure the following are installed on your Windows laptop:

1. **PHP 8.1 or higher** (recommended PHP 8.2 / 8.3) with extensions enabled in `php.ini`:
   - `extension=pdo_mysql`
   - `extension=mbstring`
   - `extension=gd` (recommended for Dompdf)
   - `extension=dom` / `extension=xml`
2. **Composer 2.x** (PHP dependency manager)
3. **MySQL 8.0** (MySQL Community Server / MySQL Workbench / XAMPP / Laragon)
4. **Windows Command Prompt (CMD)** or PowerShell
5. **Web Browser**: Latest Google Chrome, Microsoft Edge, or Mozilla Firefox

---

## 2. Verify Installations in Windows CMD

Open **Command Prompt (CMD)** (`Win + R`, type `cmd`, press Enter) and run:

```cmd
php -v
```
Expected output: `PHP 8.x.x ...`

Verify required PHP extensions:
```cmd
php -m | findstr /I "pdo_mysql mbstring"
```

Verify Composer:
```cmd
composer --version
```
Expected output: `Composer version 2.x.x ...`

Verify MySQL client & server connection:
```cmd
mysql --version
```
If the MySQL service is not running yet, start it via Windows Services (`services.msc` -> `MySQL80` -> Start) or from an Administrator CMD:
```cmd
net start MySQL80
```

---

## 3. Create the Project Database

Navigate to the project folder in Windows CMD:
```cmd
cd C:\path\to\distributor-portal
```

Log in to MySQL (it will prompt you for your local MySQL `root` password):
```cmd
mysql -u root -p
```

Inside the `mysql>` prompt, create the database without touching any of your existing databases:
```sql
CREATE DATABASE IF NOT EXISTS distributor_portal_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

---

## 4. Import `schema.sql` and `seed.sql`

From the project root in Windows CMD:

1. Import the database schema:
```cmd
mysql -u root -p distributor_portal_db < database\schema.sql
```

2. Import the demonstration seed data:
```cmd
mysql -u root -p distributor_portal_db < database\seed.sql
```

---

## 5. Configure Your Local `.env` File

Copy `.env.example` to `.env`:
```cmd
copy .env.example .env
```

Open `.env` in Notepad (or VS Code):
```cmd
notepad .env
```

Set your local MySQL password in `DB_PASSWORD`:
```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=distributor_portal_db
DB_USERNAME=root
DB_PASSWORD=your_actual_local_mysql_password
```
Save and close `.env`. Never commit `.env` to version control.

---

## 6. Install Composer Dependencies (Dompdf & PSR-4 Autoloader)

Run from the project root in Windows CMD:
```cmd
composer install
```

This creates the `vendor\` folder and installs `dompdf/dompdf` along with PSR-4 autoloading for `App\*`.

---

## 7. Start the Local PHP Development Server

Run PHP's built-in development server pointing to the `public` directory:
```cmd
php -S 127.0.0.1:8000 -t public
```

Keep this CMD window open while using the application.

---

## 8. Open the Application in Your Browser

Visit:

**http://127.0.0.1:8000**

---

## 9. Demonstration Accounts (Seeded Data)

All seeded accounts use the password: **`Password@123`**

| Role | Name | Email | Password |
| :--- | :--- | :--- | :--- |
| **Admin** | Rajesh Kulkarni | `admin@meridiandist.in` | `Password@123` |
| **Sales Rep 1** | Arjun Mehta | `arjun.mehta@meridiandist.in` | `Password@123` |
| **Sales Rep 2** | Priya Sharma | `priya.sharma@meridiandist.in` | `Password@123` |
| **Credit Manager** | Kavita Nair | `kavita.nair@meridiandist.in` | `Password@123` |
| **Warehouse** | Vikram Joshi | `vikram.joshi@meridiandist.in` | `Password@123` |
| *Inactive Rep (Test)* | Suresh Verma | `inactive.rep@meridiandist.in` | `Password@123` |

*(You can also click any role button on the login screen to auto-fill credentials.)*

---

## 10. Running the Verification & Concurrency Tests

Once your local MySQL database is seeded and `composer install` has finished, open a new Windows CMD in the project root and run:

1. **Functional & Security Test Suite**:
```cmd
php tests\TestRunner.php
```
2. **Parallel Concurrency Credit-Limit Test** (`SELECT ... FOR UPDATE`):
```cmd
php tests\ConcurrencyTest.php
```

*(After running tests, you can reset the database to clean demo state using Section 11 below.)*

---

## 11. How to Reset the Demo Database

To restore the database back to its clean initial seeded state at any time:

```cmd
mysql -u root -p distributor_portal_db < database\schema.sql
mysql -u root -p distributor_portal_db < database\seed.sql
```

---

## 12. Troubleshooting Common Errors

- **`could not find driver` or PDO MySQL error**:
  Open your `php.ini` (find its path with `php --ini`), uncomment `;extension=pdo_mysql` -> `extension=pdo_mysql`, save, and restart the PHP server.
- **`Access denied for user 'root'@'localhost'`**:
  Check `DB_PASSWORD` in `.env` matches your local MySQL `root` password. If your MySQL password contains special characters like `#` or spaces, wrap it in double quotes: `DB_PASSWORD="my#pass"`.
- **Dompdf class not found**:
  Ensure you ran `composer install` in the project root and `vendor\autoload.php` exists.
- **Port 8000 already in use**:
  Run on another port, e.g., `php -S 127.0.0.1:8080 -t public`, and update `APP_URL` in `.env` accordingly.
- **Permission error writing PDFs to `storage\invoices`**:
  Ensure `storage\invoices\` and `storage\logs\` folders exist and are writable by your Windows user account.
