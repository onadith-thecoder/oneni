# ONENI

**Think | Research | Grow**

*The Supervisor-Guided Web Application to Bridge the Research Skills Gap among School Students and University Freshers.*

ONENI is a safe, supervisor-led space where school students and university freshers share early research, get guidance from verified supervisors, and (with approval) show their best work to industry experts. Social media is open to everyone and classroom tools stay inside the class. ONENI sits between them.

This is a final-year project for the B.Eng (Hons) Software Engineering degree at Canterbury Christ Church University (Saegis Campus, Sri Lanka), module U19964 Final Dissertation.

| | |
|---|---|
| Author | P. H. Venuka Onadith |
| Supervisor | Mr. Udaya Perera |
| Status | Working academic prototype. It runs locally; a public launch would still need hosting, HTTPS and a legal review. |

**Contents:** [Features](#features) · [Roles](#roles) · [Tech stack](#tech-stack) · [Repository layout](#repository-layout) · [Quick start](#quick-start) · [Tests](#tests) · [Scheduled jobs](#scheduled-jobs) · [API and Postman](#api-and-postman) · [Security and privacy](#security-and-privacy) · [Documentation](#documentation) · [Known limits](#known-limits) · [Troubleshooting](#troubleshooting) · [Licence](#licence)

---

## Features

- **Supervisor-controlled.** Accounts start as *pending*. An admin approves them after checking the verification documents and a short verification video.
- **Rooms.** A supervisor creates a room, lists the approved student emails, and students join with a room code. Rooms have resources and chat.
- **Posts and versions.** Students publish research posts with pictures. Every edit is a new version, and the supervisor approves it before it replaces the old one. Nothing is lost.
- **Feedback.** Comments, likes and star ratings.
- **Public side.** Approved work can be reposted to a public dashboard. Industry experts can send contact requests, and the supervisor introduces the student and the expert safely. A monthly board shows standout work.
- **Moderation by report, not surveillance.** Anyone can report a post, comment or chat message. An admin reviews the report; admins cannot browse chats.
- **Privacy by design.** Consent records, guardian consent for under-16 students, data export, account erasure, automatic deletion of old files, an audit log, and a policy-update notice.
- **Public pages.** Home, About, Vision, Developer, News, platform reviews and the Privacy Policy, all readable without signing in.

## Roles

| Role | What they can do |
|---|---|
| Admin (seeded) | Approve accounts, review reports, manage news, suspend users |
| Supervisor / Teacher | Create rooms, guide students, approve post versions |
| Student | Join rooms, write posts, comment, chat |
| Industry Expert | Browse the public dashboard, send contact requests |
| Visitor | Public pages only |

## Tech stack

| Part | Technology |
|---|---|
| API | Laravel 13 (PHP 8.3+), REST, JSON only |
| Authentication | Laravel Sanctum bearer tokens (expiring, revocable) |
| Database | MySQL 8.4 |
| Web app | React 19, Vite, Tailwind CSS 4, React Router, Axios |
| Verification video check | Python 3 with OpenCV (`api/scripts/check_video.py`). The result is advisory; an admin always decides. |
| Tests | PHPUnit (`php artisan test`) |
| Tools | Git and GitHub, Postman, Figma (wireframes), Laragon and Mailpit for local development |

## Repository layout

```
oneni/
  api/      Laravel REST API (app, routes, database, tests, scripts)
  web/      React front end (src/pages, src/components, src/lib)
  docs/     decisions, deployment notes, admin guide, privacy policy, Postman collection
```

## Quick start

These steps were tested on Windows with [Laragon](https://laragon.org/) (Apache, MySQL, Mailpit). Other systems work too: use `cp` instead of `copy`.

**You need:** PHP 8.3 or newer, Composer 2, Node.js 22 and npm, MySQL 8, Git, and optionally Python 3 (only for the verification-video check). Development used PHP 8.3.30, Composer 2.9.4, Node 22.22.0, npm 10.9.4 and MySQL 8.4.3.

### 1. Get the code

```
git clone https://github.com/onadith-thecoder/oneni.git
cd oneni
```

### 2. Create two empty MySQL databases

Create `oneni` (the app) and `oneni_test` (used only by the tests). Tests never touch the real database.

### 3. Set up the API

```
cd api
composer install
copy .env.example .env
php artisan key:generate
```

Open `api/.env` and set these values. **Choose your own passwords. No passwords are stored in this repository.**

```
APP_ENV=local
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=oneni
DB_USERNAME=<your MySQL user>
DB_PASSWORD=<your MySQL password>

# Emails go to Mailpit (inbox at http://localhost:8025)
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_FROM_ADDRESS="hello@oneni.test"

# Used by the seeders. Each password must be 12 or more characters.
ADMIN_EMAIL=<an email address for the admin account>
ADMIN_PASSWORD=<a strong password you choose>
DEMO_PASSWORD=<a strong password for the demo accounts>

# Optional
PRIVACY_EMAIL=<address for review requests about removed messages>
PYTHON_BIN=python
VERIFICATION_VIDEO_REQUIRED=true
```

Then create the tables and the starting data, and start the API:

```
php artisan migrate --seed
php artisan serve
```

The API now runs at <http://127.0.0.1:8000>. The seeder always creates the roles and the admin account. When `APP_ENV=local` it also creates a demo room and five demo accounts (`kamal@`, `nimal@`, `sithmi@`, `dilan@` and `ruwan@oneni.test`, one supervisor, three students and one industry expert) that use `DEMO_PASSWORD`.

**Optional: the verification-video check.** Install the Python packages once:

```
python -m pip install -r scripts/requirements.txt
```

If you do not want to set up Python, set `VERIFICATION_VIDEO_REQUIRED=false` in `.env`.

### 4. Set up the web app

Open a second terminal:

```
cd web
npm install
copy .env.example .env
npm run dev
```

The web app runs at <http://localhost:5173>. `web/.env` holds one setting, `VITE_API_URL` (default `http://127.0.0.1:8000/api`).

### 5. Sign in

Open <http://localhost:5173> and log in with `ADMIN_EMAIL` and `ADMIN_PASSWORD` from your `.env`. Emails (verification, password reset, approvals) appear in Mailpit at <http://localhost:8025>.

### Production build of the web app

```
cd web
npm run build
npm run preview
```

## Tests

```
cd api
php artisan config:clear
php artisan test
```

There are about 240 automated feature tests (accounts, rooms, posts and versions, comments, ratings, reports, privacy, moderation and more). They run on the separate `oneni_test` database.

The web app can be checked with `npm run lint` inside `web/`.

## Scheduled jobs

Clean-up jobs run daily and delete data when its retention period ends. To run them while developing:

```
cd api
php artisan schedule:work
```

| Command | Purpose |
|---|---|
| `documents:purge` | Deletes verification documents 30 days after the decision |
| `videos:purge` | Deletes verification videos after 30 days |
| `moderation:purge` | Deletes reported chat text 30 days after the report is closed, and old reports after 12 months |
| `audit:purge` | Deletes audit-log entries older than 12 months |

An admin can also announce a new privacy policy version with `php artisan policy:announce --summary="..."` (add `--dry-run` to see how many people would be emailed first). Approved users are emailed and see a notice when they next open the app.

## API and Postman

- All routes are under `/api`. Admin-only routes are under `/api/admin`.
- List them with `php artisan route:list --path=api`.
- Import `docs/postman/ONENI API.postman_collection.json` into Postman. Its variables `admin_email`, `admin_password` and `demo_password` are empty on purpose: fill them in on your own machine and never commit them.

| Area | Examples |
|---|---|
| Accounts | register, login, logout, email verification, forgot and reset password |
| Verification | upload documents, record the verification video, admin review |
| Rooms | create a room, approved student emails, join by code, resources, chat |
| Posts | create, versions, comments, likes, ratings |
| Public dashboard | repost, contact requests, monthly board |
| Moderation | report content, admin queue, suspend and unsuspend users |
| Public site | landing summary, news, platform reviews, privacy policy |
| Privacy | consent records, guardian consent, data export, account erasure |

## Security and privacy

- Passwords are hashed and must be at least 10 characters. Login tokens expire and are revoked on logout, password change, password reset and suspension.
- Role and approval checks run on the server for every protected route. Hiding a button in the web app is only for convenience.
- Rate limits on login, registration, password reset, uploads, chat and public pages.
- User text is plain text only. Input is validated, and API errors are always JSON.
- Private files are served through short-lived signed links and are deleted automatically.
- An audit log records sensitive actions.
- Under-16 students need a parent or guardian's consent first (hashed, expiring link).
- Users can export their data and ask for their account to be erased.

The design follows Sri Lanka's Personal Data Protection Act No. 9 of 2022 (as amended), with the UK/EU GDPR and the ICO Children's Code as international references. This is not legal advice.

## Documentation

| File | What it covers |
|---|---|
| `api/README.md` | More detail about the API |
| `docs/decisions.md` | The rules and design decisions behind the app (rooms, versions, file links and more) |
| `docs/deployment-notes.md` | HTTPS, HSTS, Laravel production settings, secrets, files, camera access |
| `docs/admin-moderation-guide.md` | How an admin handles reports and child-safety concerns |
| `docs/privacy-policy-v1.md` | The Privacy Policy (version 1.0) |

## Known limits

- The pilot is small, so results show perceived improvement and usability, not learning outcomes.
- Chat fetches messages instead of receiving live updates.
- There is no in-app appeal screen for removed messages yet; review requests go by email.
- Guardians of under-16 students are not yet emailed about policy changes.
- The system runs locally. A public launch needs hosting, HTTPS and a legal review.

**Planned next:** a bigger admin panel, real-time chat, more security hardening (strict Content-Security-Policy, two-factor login, upload scanning), a larger pilot with schools, and a sponsor for hosting and support.

## Troubleshooting

| Problem | Fix |
|---|---|
| `could not find driver` | Enable the `pdo_mysql` extension in `php.ini`, then restart the server |
| `No application encryption key has been generated` | Run `php artisan key:generate` |
| Changes to `.env` seem ignored | Run `php artisan config:clear` and restart `php artisan serve` |
| `php artisan migrate --seed` says to set `ADMIN_EMAIL` or a 12+ character password | Fill `ADMIN_EMAIL`, `ADMIN_PASSWORD` and `DEMO_PASSWORD` in `api/.env` |
| The web app shows a network error | Check the API is running and `VITE_API_URL` in `web/.env` is correct. `FRONTEND_URL` in `api/.env` must match the web address (CORS) |
| No emails arrive | Start Mailpit and check `MAIL_MAILER=smtp`, `MAIL_PORT=1025` |
| Camera does not start in the video step | Browsers allow the camera only on `localhost` or HTTPS |
| Tests fail on a clean machine | Make sure the empty `oneni_test` database exists and MySQL is running |

## Licence

Copyright (c) 2026 P. H. Venuka Onadith. This repository is shared publicly for academic assessment. No licence for reuse has been granted; please contact the author before reusing the code.

Author on GitHub: [onadith-thecoder](https://github.com/onadith-thecoder)
