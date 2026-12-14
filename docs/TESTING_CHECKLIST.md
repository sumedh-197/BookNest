# BookNest XAMPP Testing & Quality Assurance Checklist

> **Honest Verification Notice:** The AI Studio and review environments do not include a PHP or MySQL runtime. PHP syntax, MySQL 8.0 imports, circulation integration tests and public HTTP pages passed in GitHub CI (run 49264538339). The second CI run (49264821099) also verified Admin and Student sign-in, protected page responses and cross-role access. The remaining checklist is for your local environment. Run the checklist below on your local **XAMPP (PHP 8.2+ / MySQL)** environment to verify full runtime behavior.

## 1. PHP Syntax & Environment Check (PowerShell CLI)
Run inside `C:\xampp\htdocs\booknest` using XAMPP's PHP binary:
```bash
& C:\xampp\php\php.exe -v
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```
All files should report `No syntax errors detected`.

## 2. Database & Schema Verification
- [ ] Import `database/database.sql` into phpMyAdmin without errors.
- [ ] Import `database/sample_data.sql` into phpMyAdmin without errors (fresh database only).
- [ ] Confirm all 6 core tables (`users`, `members`, `categories`, `books`, `issue_records`, `reservations`) + 6 supporting tables use `InnoDB` and `utf8mb4_unicode_ci`.
- [ ] Confirm `http://localhost/booknest/.env` and `http://localhost/booknest/config/database.php` return `403 Forbidden` via `.htaccess`.

## 3. Public Website & Authentication
- [ ] Home page displays live DB counts (32 titles, active copies, students), categories, featured books, and recent additions.
- [ ] Book Catalogue search, category filter, availability filter, sorting, and pagination return accurate results.
- [ ] Book Details shows shelf number, ISBN, availability, and related titles.
- [ ] Contact form submits and persists a new row in `contact_messages`; Admin Inquiries can read and mark a message replied externally.
- [ ] Student Registration creates a `pending` account that cannot log in until approved by Admin.
- [ ] Entering 5 wrong passwords triggers the 15-minute rate-limit notice.
- [ ] Admin Login rejects student accounts; Student Login rejects admin accounts.

## 4. Admin Panel Verification
- [ ] Dashboard loads all 11 DB statistics and renders both Monthly Bar and Line charts cleanly in Light & Dark modes.
- [ ] Add, edit, upload cover image, archive, and restore a book; verify invalid copy counts (`total < issued + ready holds`) are blocked.
- [ ] Category delete button appears only for categories with 0 books.
- [ ] Approve a pending student (`Ananya Joshi`) and verify she can now log in to Student Panel.
- [ ] Issue a book via AJAX live search; verify `available_copies` decrements by 1 and printable receipt renders.
- [ ] Attempt to issue a duplicate copy of the same book to the same student or exceed max books limit (3) — confirm blocked.
- [ ] Return an overdue book; verify `available_copies` increments by 1, overdue fine calculates at `₹2.00/day`, and next waiting reservation promotes to `ready`.
- [ ] Approve a pending renewal request; verify `due_date` extends by 7 days and `renewal_count` increments.
- [ ] Record a partial and full manual fine payment; verify `fine_paid` and `fine_status` update accurately.
- [ ] Test all 7 Reports, CSV downloads, and browser Print/PDF output.
- [ ] Update library rules in Settings and confirm `rules.php` reflects the updated numbers immediately.

## 5. Student Panel & Ownership Security
- [ ] Log in as `aarav.sharma@college.edu` / `password` and confirm Dashboard shows only Aarav's loans, fines, and reservations.
- [ ] Reserve a book from `student/books.php`; verify duplicate reservation is prevented.
- [ ] Request a loan renewal and confirm status displays as `Pending Approval`.
- [ ] Cancel an active reservation and verify queue re-sequences.
- [ ] Print Digital Library Card (`student/library-card.php`).
- [ ] Update profile phone/photo and change password (`student/profile.php`).
- [ ] Verify Light/Dark mode toggle and mobile/tablet responsive layouts have zero horizontal overflow or console errors.
