# XAMPP & phpMyAdmin Installation Guide — BookNest

## Prerequisites
- **XAMPP** with **PHP 8.2+** and **MySQL / MariaDB** (InnoDB enabled)
- Modern web browser (Chrome, Edge, Firefox, Safari)

## Step-by-Step Local Setup

### 1. Place Project Files
Extract or clone the `booknest` folder into your XAMPP web root:
- **Windows:** `C:\xampp\htdocs\booknest`
- **macOS:** `/Applications/XAMPP/htdocs/booknest`
- **Linux:** `/opt/lampp/htdocs/booknest`

### 2. Start Services
Open the **XAMPP Control Panel** and click **Start** on both **Apache** and **MySQL**.

### 3. Configure Environment
Inside the `booknest/` directory:
1. Duplicate `.env.example` and rename the copy to `.env`.
2. Review the default local settings:
   ```ini
   APP_ENV=development
   APP_BASE_URL=/booknest
   APP_TIMEZONE=Asia/Kolkata
   SESSION_LIFETIME=7200

   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=booknest_db
   DB_USER=root
   DB_PASS=
   ```
   > If you host BookNest at the domain root (e.g. `https://library.college.edu`), set `APP_BASE_URL=` (empty).

### 4. Import the MySQL Database
1. Navigate to **`http://localhost/phpmyadmin`**.
2. Click **Import** in the top bar.
3. Choose `booknest/database/database.sql` and click **Import** (this creates `booknest_db`, all 12 InnoDB UTF8MB4 tables, foreign keys, indexes, and default library rules).
4. *(Recommended for testing; import only into a new empty database)* Click **Import** again, select `booknest/database/sample_data.sql`, and click **Import** to seed the admin account, 8 students, 8 categories, 32 books, loans, reservations, renewals, and fine payments.

For an empty production-style installation, skip sample data and create the administrator from a terminal in the project folder:

```bat
C:\xampp\php\php.exe scripts\create-admin.php
```

**Existing installations:** Back up your database first. The schema no longer drops existing tables. If you have installed the original AI Studio schema, the optional one-time `database/migrate_original.sql` adds the new per-loan fine rate. Do not import sample data again over existing records.

### 5. Verify Folder Permissions (Linux/macOS)
Ensure Apache can write uploaded covers and student avatars:
```bash
chmod -R 755 uploads/
```

### 6. Launch BookNest
- **Public Website:** `http://localhost/booknest/`
- **Student Login:** `http://localhost/booknest/login.php`
- **Admin Login:** `http://localhost/booknest/admin-login.php`

## Shared Hosting Notes
- Upload contents of `booknest/` to `public_html/` (or a subdirectory).
- Create a MySQL database & user in cPanel/DirectAdmin, import `database/database.sql`, and update `.env` with `APP_ENV=production` and your database credentials. Shared hosting often assigns a database name: remove the `CREATE DATABASE` and `USE booknest_db` statements before import and select the hosting database in phpMyAdmin. Never import sample users into production; use the CLI admin creator. Configure the college, contact information and opening hours in Admin Settings.
- Confirm Apache `mod_rewrite` and `AllowOverride All` are enabled so `.htaccess` protects internal directories.
