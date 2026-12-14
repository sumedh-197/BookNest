# BookNest Database Schema & Relationships

BookNest runs on **MySQL 8.0+ / MariaDB 10.4+** (XAMPP) using **InnoDB** and **UTF8MB4 (`utf8mb4_unicode_ci`)**.

## Six Core Tables

1. **`users`** — Authentication records for `admin` and `student` accounts (`password_hash` created via PHP `password_hash()`).
2. **`members`** — Student membership profiles (`1:1` with `users`), storing `membership_no`, `enrollment_no`, `department`, `course`, `class_year`, `membership_status`, and approval metadata.
3. **`categories`** — Book taxonomy with unique `name` and `slug`.
4. **`books`** — Book inventory (`isbn`, `accession_no`, `title`, `author`, `publisher`, `category_id`, `shelf_no`, `total_copies`, `available_copies`, `status`). Enforces `available_copies <= total_copies` and unsigned counts.
5. **`issue_records`** — Circulation transactions (`receipt_no`, `book_id`, `member_id`, `issued_by`, `returned_to`, `issue_date`, `due_date`, `return_date`, `status`, `renewal_count`, `daily_fine_rate` (captured when the loan is issued), `fine_amount` DECIMAL(10,2), `fine_paid` DECIMAL(10,2), `fine_status`).
6. **`reservations`** — Queue-ordered holds (`reservation_code`, `book_id`, `member_id`, `status` [`waiting`, `ready`, `fulfilled`, `cancelled`, `expired`], `queue_position`, `ready_at`, `expires_at`, `fulfilled_issue_id`).

## Supporting Tables

7. **`renewal_requests`** — Student loan extension requests and admin review history.
8. **`fine_payments`** — Manual full/partial payment ledger (`DECIMAL(10,2)`).
9. **`settings`** — Configurable college branding, contact details, and library rules.
10. **`login_attempts`** — Rate-limiting log per account identifier and IP address.
11. **`activity_logs`** — Audit feed displayed on the Admin Dashboard.
12. **`contact_messages`** — Public contact page inquiries.

## Concurrency & Inventory Safety

All inventory-mutating workflows (`issueBook`, `returnBook`, `reserveBook`, `cancelReservation`, `recordFinePayment`) execute inside MySQL transactions (`BEGIN` / `COMMIT` / `ROLLBACK`) with `SELECT ... FOR UPDATE` row-level locking to maintain consistency. Physical available copies are derived from total copies minus outstanding loans; catalogue free copies exclude active ready holds. Concurrent behavior still requires runtime testing.
