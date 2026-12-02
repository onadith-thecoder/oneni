# ONENI API

Backend of **ONENI**, a supervisor-guided research-sharing web application (*Think | Research | Grow*). It helps school students and university freshers build research skills under the guidance of verified supervisors.

Final-year project, B.Eng (Hons) Software Engineering, Canterbury Christ Church University (Saegis Campus, Sri Lanka). Author: Venuka Onadith. Supervisor: Mr. Udaya Perera.

## Stack

- Laravel 13 (PHP 8.3+), REST API, JSON only
- Laravel Sanctum bearer tokens (expiring, revocable)
- MySQL 8.4
- Tests: PHPUnit (`php artisan test`) on a separate database, `oneni_test`
- Front end (separate folder `web/`): React + Vite + Tailwind CSS

## Repository layout

```
oneni/
  api/    Laravel REST API (this folder)
  web/    React front end
  docs/   diagrams, decisions.md, screenshots, dissertation notes
```

## Roles

Admin (seeded), Supervisor / Teacher, Student, Industry Expert, Visitor (public pages only).
New accounts start as `pending`. An admin approves them after checking the verification documents and video. Under-16 students also need their parent or guardian's consent first.

## First-time setup (Windows, Laragon)

```
cd api
composer install
copy .env.example .env
php artisan key:generate
```

Edit `.env`: set `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` and the mail settings. Create two empty MySQL databases, one for the app and one called `oneni_test`. Then:

```
php artisan migrate --seed
php artisan serve
```

The seeder creates the roles and the admin account (see `database/seeders`). Change the admin password before any demo.

Scheduled clean-up jobs (verification documents, verification videos, audit logs) run with:

```
php artisan schedule:work
```

## Tests

```
php artisan test
```

All tests run on `oneni_test`, never on the real database. Each phase was merged only after the full suite passed.

## Main API areas

| Area | Examples |
|------|----------|
| Accounts | register, login, logout, me, email verification, forgot and reset password, change password |
| Verification | upload documents, record verification video, admin review and approval |
| Rooms | create room, approved student emails, join by code, resources, chat |
| Posts | create, versions (supervisor approves edits), comments, likes, ratings |
| Public dashboard | repost, industry contact requests, monthly board |
| Moderation | report content, admin queue, suspend and unsuspend users |
| Public site | landing summary, news, approved platform reviews, privacy policy |
| Privacy | consent records, guardian consent, data export, account erasure |

Run `php artisan route:list --path=api` for the full list.

## Security and privacy features

- Passwords hashed, minimum 10 characters with letters and numbers
- Expiring Sanctum tokens, revoked on logout, password change, password reset and suspension
- Role and approval middleware on every protected route; admin-only routes under `/api/admin`
- Named rate limiters on login, registration, password reset, uploads, chat and public pages
- Input validation with form requests; plain-text only for user content
- Private file storage with 10-minute signed links; documents and videos deleted automatically
- Security headers on every API response; API errors are always JSON
- Audit log of sensitive actions, kept 12 months
- Consent stored per purpose and policy version; guardian consent for under-16 users (hashed, expiring link)
- Right of access (JSON export) and right to erasure (anonymisation)

Legal basis: Sri Lanka Personal Data Protection Act No. 9 of 2022 (as amended), with the UK/EU GDPR and the ICO Children's Code as international references. See `docs/` for the full privacy policy and references.

## Production notes

- Set `APP_ENV=production` and `APP_DEBUG=false`
- Serve over HTTPS only (see `docs/deployment-notes.md`)
- Never commit `.env`; run `composer audit` regularly
- Use a strong, unique database password and a database user with only the permissions it needs

## Git workflow

One branch per phase (`phase-8e-privacy`), merged into `main` after the tests pass, then tagged (`phase-8e`).
