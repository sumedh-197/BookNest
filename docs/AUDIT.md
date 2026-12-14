# BookNest review and corrections

Reviewed the 60-file PHP/MySQL application exported by AI Studio. The downloadable project contains the PHP app only, not AI Studio's React/TypeScript source-explorer wrapper.

## Changes made
- Removed destructive DROP TABLE statements from the installer. Defaults use INSERT IGNORE. The optional one-time migration is for older installations.
- Reconciled all sample stock, active borrowing limits, reservations and payment totals.
- Derived availability from actual open loans; held copies are excluded from the public/student free-stock display.
- Reworked circulation transactions with book/member locks, FIFO allocation, ownership checks, consistent lock order and deadlock retry. Added per-loan fine-rate snapshots and revalidation of renewal requests.
- Prevented stale, cancelled or mismatched reservations from bypassing existing holds, duplicate renewal submissions, repeat returns and excessive payments.
- Added a working admin inquiry inbox and a CLI administrator creator for clean/non-demo installations.
- Hardened CSRF redirects, session tokens, password limits, private avatar access, safe uploads, protected server folders and demo credential restrictions.
- Removed fictitious institutional contact details and sample student contact numbers and addresses; configure actual college information in Settings.
- Fixed AJAX search response races, report date validation, report availability, and installation instructions.

## Checks executed in the review environment
- Both supplied ZIPs compared by SHA-256: identical.
- Archive extracted successfully.
- Python source check: 12 InnoDB table definitions, 32 book titles, 8 members, 16 open sample loans, sample stock/hold/payment consistency, local PHP route references and expected fields verified.
- JavaScript syntax: node --check completed successfully.
- Development bcrypt hash: verified the password `password` with system libcrypt.
- Examined PHP source, authentication, permissions, queries, key transaction paths, CSS, and JS. This is a source review, not proof of runtime correctness.

## GitHub CI verification
First CI run: https://github.com/sumedh-197/BookNest/actions/runs/49264538339 — successful.
- All PHP files passed PHP lint.
- MySQL 8.0 schema and demo data imported successfully into a disposable database.
- Circulation integration test passed (issue, return, FIFO, renewals, partial and full fine payments, stock reconciliation).
- Public PHP pages responded successfully; no PHP fatal, parse or warning messages were detected by the test.
- Second CI run: https://github.com/sumedh-197/BookNest/actions/runs/49264821099 — successful. Both Admin and Student seeded development logins, 19 Admin page variants, seven Student pages, authorization redirects, and Admin-only search API passed. No PHP fatal, warning or parse errors detected.

## Not yet verified
Apache .htaccess enforcement, concurrent-load simulation, and visual desktop/mobile rendering have not been tested. Use the XAMPP checklist on your actual machine.

The PHP CLI integration test at `tests/smoke.php` requires a freshly imported disposable database named with the suffix `_test`. It writes test records. Never run against live data. To prepare it, create a separate database, import copies of both SQL scripts with all `booknest_db` database names changed to `booknest_test`, and run in PowerShell:
```powershell
$env:DB_NAME = "booknest_test"
$env:DB_USER = "root"
$env:DB_PASS = ""
$env:APP_ENV = "development"
& C:\xampp\php\php.exe tests\smoke.php
```
Delete the test database after the run. The test asserts reservation ownership and queue order, duplicate prevention, stock changes, fines, overpayment prevention, renewal approvals and final inventory. It passed in the first GitHub CI run; this local review workspace does not contain PHP/MySQL.

The attached project report has six entities including different column names; the implementation preserves the six core tables and adds six operational tables for renewals, payments, settings, security logs and inquiries. The academic report's ERD and sample screenshots should be updated after live testing so they match the implemented schema.
