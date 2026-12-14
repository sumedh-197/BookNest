# BookNest — College Library Management System

**BookNest** is a lightweight, fast-loading, locally installable College Library Management System built strictly with **HTML5, CSS3, Vanilla JavaScript, PHP 8.2+ (PDO), and MySQL (InnoDB / UTF8MB4)** for **XAMPP** and standard PHP/MySQL shared hosting.

---

## Core Modules

### 1. Public Website
- **Home Page (`index.php`)**: Library branding, instant catalogue search, live database statistics, popular categories, featured books, recently added titles, opening hours, and borrowing rules summary.
- **Book Catalogue (`catalogue.php`) & Book Details (`book-details.php`)**: Search by title/author/ISBN/accession number, category & availability filtering, sorting, pagination, shelf locations, and direct reservation for signed-in students.
- **About Library (`about.php`)**, **Library Rules (`rules.php`)** (live from MySQL `settings`), and **Contact Desk (`contact.php`)** (persisted to `contact_messages`).
- **Authentication**: Student Sign In (`login.php`), Student Registration (`register.php` with Admin approval workflow), Dedicated Admin Sign In (`admin-login.php`), and CSRF-protected Logout (`logout.php`).

### 2. Admin Panel (`/admin/`)
- **Dashboard (`dashboard.php`)**: 11 real-time MySQL KPIs (titles, total copies, available, issued, returned, overdue, registered students, pending registrations, active reservations, outstanding fines, collected fines), native HTML5 Canvas Monthly Issue & Return bar and line charts, overdue spotlight, pending student approvals, and recent activity feed.
- **Book Management (`books.php`)**: Add, edit, archive/restore, validated cover uploads, inventory safety checks (cannot set negative stock or reduce total copies below active loans), search, filter, sort, pagination, and CSV export.
- **Category Management (`categories.php`)**: Add, edit, and delete unused categories with live title and copy counts.
- **Student Management (`students.php`, `student-profile.php`, `member-card.php`)**: Approve/reject registrations, add/edit students, activate/suspend accounts, view complete borrowing/fine/reservation profile, and print Library Membership Cards.
- **Issue & Return (`issue-return.php`, `receipt.php`)**: AJAX live search for students and books, transactional issuance with row-level locking (`SELECT ... FOR UPDATE`), automatic due date calculation, physical return processing, automatic overdue fine computation, FIFO reservation queue allocation on return, and printable receipts.
- **Reservations (`reservations.php`)**: Queue ordering, ready-for-collection holds, direct issue from reservation, cancellation, and automatic expiry after the configured collection window.
- **Renewals (`renewals.php`)**: Approve/reject student renewal requests while enforcing maximum renewal limits.
- **Fine Management (`fines.php`)**: Track assessed, paid, and unpaid fines and record manual full or partial counter payments (Cash, UPI counter, POS, Challan).
- **Reports (`reports.php`)**: 7 printable/PDF-ready & CSV-exportable reports (Book Inventory, Available Books, Issued & Returned, Overdue Books, Student Borrowing, Reservations, and Fine Collection) with date-range filters.
- **Inquiries (`inquiries.php`)**: Read contact submissions and manually record external replies.
- **Settings (`settings.php`)**: Configure college branding, contact info, opening hours, borrowing rules, admin profile, and password.

### 3. Student Panel (`/student/`)
- **Dashboard (`dashboard.php`)**: Issued count vs allowance, overdue alerts, remaining borrowing days, active reservations, and unpaid fines.
- **Browse Books (`books.php`)**: Filter by title/ISBN, author, category, and availability with one-click reservation.
- **My Books & History (`issued-books.php`)**: Active loans, renewal request submission & decision tracker, and complete borrowing history.
- **Reservations (`reservations.php`)**: Queue position, ready pickup expiry timer, and ownership-verified cancellation.
- **Fines & Payments (`fines.php`)**: Per-loan fine breakdown and payment receipts.
- **Digital Library Card (`library-card.php`)** & **Profile / Security (`profile.php`)**.

---

## Quick XAMPP Installation

1. Copy the `booknest/` folder into `C:\xampp\htdocs\booknest` (or `/Applications/XAMPP/htdocs/booknest` on macOS).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin` and import:
   - `database/database.sql` (creates `booknest_db` and all tables + default settings)
   - `database/sample_data.sql` (optional development demo data: 32 books, 8 categories, 8 students, loans, reservations, renewals, fine payments; only import into a new empty database)
4. Copy `.env.example` to `.env` inside `booknest/` and confirm database settings (`DB_HOST=127.0.0.1`, `DB_NAME=booknest_db`, `DB_USER=root`, `DB_PASS=`).
5. Visit **`http://localhost/booknest/`**. For real use without demo data, create the first Admin using `C:\xampp\php\php.exe scripts\create-admin.php` from the project folder.

See `docs/XAMPP_INSTALLATION.md` for full setup details and `docs/TESTING_CHECKLIST.md` for the verification suite.

---

## Development Demo Credentials (`sample_data.sql`)

> For local development only. Never import demo accounts into a production database. The known demo password is blocked in production mode.

| Role | Email / Username | Password | Account State |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@booknest.edu` (`admin`) | `password` | Active |
| **Student** | `aarav.sharma@college.edu` | `password` | Active (has active, overdue & renewal records) |
| **Student** | `priya.patel@college.edu` | `password` | Active (has partial fine & ready reservation) |
| **Student** | `rohan.kulkarni@college.edu` | `password` | Active (in reservation queue) |
| **Student** | `ananya.joshi@college.edu` | `password` | Pending Admin approval |
| **Student** | `dev.verma@college.edu` | `password` | Suspended |

---

## Security Safeguards

- Hardened PHP sessions (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`, periodic ID regeneration, idle timeout)
- `password_hash()` / `password_verify()` with automatic `password_needs_rehash()` upgrades
- PDO prepared statements for user-supplied query parameters (`ATTR_EMULATE_PREPARES = false`)
- Constant-time CSRF tokens (`hash_equals`) on every POST form
- HTML output escaping via `e()` (`htmlspecialchars` UTF-8)
- Strict role-based access control (`requireAdmin()`, `requireStudent()`) and student `member_id` ownership scoping
- Database-backed login rate limiting (5 failed attempts / 15 minutes)
- MIME-verified (`finfo` + `getimagesize`) image uploads with randomized filenames and path confinement
- `.htaccess` blocking direct HTTP access to `config/`, `database/`, `includes/`, `services/`, `.env`, and `.sql` files

---

## Version control
Repository: https://github.com/sumedh-197/BookNest. Clone or download the source; the repository contains the actual PHP application, not the AI Studio React preview. Keep `.env` and uploaded files out of Git.

## Verification status
See `docs/AUDIT.md` and `docs/TESTING_CHECKLIST.md`. Static checks, PHP lint, actual MySQL 8.0 import, circulation smoke tests and public HTTP pages passed in [GitHub CI](https://github.com/sumedh-197/BookNest/actions/runs/49264538339). Authenticated Admin and Student page checks, login, cross-role access and the protected API also passed in [the second CI run](https://github.com/sumedh-197/BookNest/actions/runs/49264821099). Actual XAMPP setup and visual desktop/mobile testing remain to be verified.
