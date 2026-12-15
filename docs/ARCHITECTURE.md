# Architecture

- PHP 8.2+ application; web document root must be public/.
- MySQL/MariaDB accessed through PDO with native prepared statements.
- Users, exams, questions and attempts are represented in the relational schema.
- Student pages receive question prompts and options only; answer keys remain in the database.
- Scoring is performed server-side. The initial public flow does not yet persist attempts.
- WordPress integration is maintained in the companion repository and can later use a versioned REST API.

## Trust boundaries
Browser input is untrusted. Every state-changing request requires a CSRF token; database values are escaped on output. Production deployment still requires authentication/management UI, server-enforced exam lifecycle, rate limiting, durable attempt records, audit logging, automated tests and security review.

## Attempt lifecycle and reporting

- Starting a published exam creates an `in_progress` row bound to a SHA-256 hash of the current PHP session ID.
- The submission must present the matching attempt ID, session binding, and CSRF token.
- The server checks the elapsed duration against the exam's configured limit; the browser countdown is only a usability aid.
- A conditional status update prevents a second submission from scoring the same attempt.
- The standalone admin panel lists the latest 50 attempts without exposing answer keys in the summary.
- Attempt timestamps are written in UTC. Deployments should configure database and PHP timezone consistently.
