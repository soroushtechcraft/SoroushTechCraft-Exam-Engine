# Security baseline

- PDO prepared statements for every query.
- password_hash()/password_verify() for credentials.
- Rotate session IDs after authentication; use HttpOnly, SameSite and HTTPS Secure cookies.
- CSRF tokens for state-changing requests.
- Role and object-level authorization on every management action.
- Contextual output escaping with htmlspecialchars().
- Validate IDs, slugs, durations, option sets and uploaded files.
- Keep answer keys out of student HTML; score only on the server.
- Add login/attempt rate limits, security headers and audit events.
- No eval, obfuscation, hidden network calls, remote code loading or unbounded filesystem writes.

Release gate: PHP lint, static analysis, dependency review, automated auth/CSRF/XSS/SQLi/IDOR/scoring/timer tests, staging install/uninstall, backup/restore and ZIP inspection.

No checklist guarantees identical antivirus or hosting-firewall classification on every server. Investigate alerts against the exact file and scanner report. This architecture is not a security certification and must not process real student data yet.
