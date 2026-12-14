#!/usr/bin/env bash
# Run only against the isolated, seeded test database and local PHP dev server.
set -euo pipefail
BASE="http://127.0.0.1:8080"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
get() {
  local jar="$1" page="$2"
  curl --fail --silent --show-error -b "$jar" -c "$jar" "$BASE/$page"
}
sign_in() {
  local jar="$1" page="$2" login="$3" expected="$4" token
  touch "$jar"
  get "$jar" "$page" > "$tmp/signin.html"
  token="$(sed -n 's/.*name="_csrf_token" value="\([^"]*\)".*/\1/p' "$tmp/signin.html" | head -n1)"
  test "${#token}" -eq 64
  curl --fail --silent --show-error -b "$jar" -c "$jar" -D "$tmp/headers" -o /dev/null --data-urlencode "_csrf_token=$token" --data-urlencode "identifier=$login" --data-urlencode 'password=password' "$BASE/$page"
  grep -qi "^Location: /$expected" "$tmp/headers"
}
sign_in "$tmp/admin.jar" admin-login.php admin@booknest.edu admin/dashboard.php
sign_in "$tmp/student.jar" login.php aarav.sharma@college.edu student/dashboard.php
for page in admin/dashboard.php admin/books.php 'admin/books.php?new=1' 'admin/books.php?edit=1' admin/categories.php admin/students.php 'admin/student-profile.php?id=1' 'admin/member-card.php?id=1' admin/issue-return.php 'admin/receipt.php?id=1' admin/reservations.php admin/renewals.php admin/fines.php admin/reports.php 'admin/reports.php?type=student_borr' 'admin/reports.php?type=circulation' 'admin/reports.php?type=fines' admin/inquiries.php admin/settings.php; do
    get "$tmp/admin.jar" "$page" > "$tmp/page"
    grep -qi BookNest "$tmp/page"
    echo "PASS admin: $page"
done
for page in student/dashboard.php student/books.php student/issued-books.php student/reservations.php student/fines.php student/library-card.php student/profile.php; do
    get "$tmp/student.jar" "$page" > "$tmp/page"
    grep -qi BookNest "$tmp/page"
    echo "PASS student: $page"
done
# Check denied cross-role requests and guest access.
status="$(curl --silent -o /dev/null -w '%{http_code}' -b "$tmp/student.jar" "$BASE/admin/dashboard.php")"
test "$status" = "302"
status="$(curl --silent -o /dev/null -w '%{http_code}' "$BASE/student/dashboard.php")"
test "$status" = "302"
status="$(curl --silent -o /dev/null -w '%{http_code}' -b "$tmp/student.jar" "$BASE/api/search.php?type=students&q=Aarav")"
test "$status" = "403"
get "$tmp/admin.jar" 'api/search.php?type=students&q=Aarav' | grep -qi 'Aarav'
echo "PASS: login, all role pages, cross-role access and protected API"
