# ONENI deployment notes (security)

## 1. HTTPS everywhere
- Serve both the API and the web app over HTTPS only. Redirect all HTTP to HTTPS at the web server.
- Bearer tokens, passwords and personal data must never travel over plain HTTP.
- Use a certificate from Let's Encrypt or the hosting provider.

## 2. HSTS (HTTP Strict Transport Security)
Set it on the web server, not in local development. Example (nginx):

```
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
```

Start with a short `max-age` (for example 300) while testing, then raise it to one year.

## 3. Laravel settings
```
APP_ENV=production
APP_DEBUG=false
LOG_LEVEL=warning
```
Then run `php artisan config:cache` and `php artisan route:cache`. After any `.env` change run `php artisan config:clear` (or cache again).

## 4. Secrets
- `.env` is never committed (it is in `api/.gitignore`).
- Database user: its own account with only SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP on the ONENI database. No root.
- Rotate the database password if it was ever shared, pasted or committed.

## 5. Files
- Verification documents and videos live on the private disk (`storage/app`), never in `public/`.
- Do not run `php artisan storage:link` for private folders.
- Keep disk and database backups encrypted; delete old backups.

## 6. Maintenance
- `composer audit` and `npm audit` before every release.
- Keep PHP, MySQL and Composer packages updated.
- Run `php artisan schedule:run` every minute (cron / Task Scheduler) so clean-up jobs work.

## 7. Breach procedure (short)
1. Contain: revoke tokens (`DELETE FROM personal_access_tokens`), change passwords and keys.
2. Assess what data and which people are affected.
3. Notify the supervisor and, once the Sri Lanka Data Protection Authority is operating, follow its rules on notification.
4. Tell affected users plainly what happened and what to do.
5. Record the incident and the fix.

## 8. Camera access
- browsers allow the camera only on localhost or on HTTPS, so the live site must use HTTPS for the video step.