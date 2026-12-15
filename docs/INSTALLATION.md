# Installation

Requirements: PHP 8.2+, PDO, PDO_MYSQL, MySQL 8+ or MariaDB 10.6+.

1. Create a dedicated database and least-privilege database user.
2. Copy config.example.php to config.php in the repository root.
3. Set database credentials and generate a random application key with: php -r "echo bin2hex(random_bytes(32));"
4. Import database/schema.sql.
5. Point Apache/Nginx Document Root to public/.
6. Block HTTP access to config.php, database/, docs/ and .git/.
7. Enable HTTPS before handling user accounts or student records.

Local smoke test: php -S 127.0.0.1:8080 -t public (development only).

Do not deploy until authentication, role enforcement, exam lifecycle, server-side scoring, rate limiting, accessibility and security tests are complete.

## Create the first administrator
Run from the repository root after importing the schema:

```sh
SCT_ADMIN_PASSWORD='use-a-unique-long-password' php bin/create-admin.php
```
The script prompts for the administrator email and display name. The password is read from the environment, not echoed in the terminal. Use a unique password and avoid shell history on shared systems.

## Import the ICDL package

```sh
php bin/import-exam.php content/icdl-40-questions.fa.json
```
The importer leaves the exam unpublished. Sign in at /admin.php, review the questions and source attribution, then publish it.
