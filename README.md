# E-Ujian UNIB — Campus Online Examination Platform

A classroom-first university Computer-Based Testing (CBT) and online examination platform built for **Universitas Bengkulu** with **Laravel 12** and **PostgreSQL (Supabase)**. Engineered with server-authoritative timers, database-level concurrency locks, single-device session enforcement, and real-time lecturer monitoring.

[![CI](https://github.com/RakanAja05/e-ujian-unib/actions/workflows/ci.yml/badge.svg)](https://github.com/RakanAja05/e-ujian-unib/actions/workflows/ci.yml)
![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PostgreSQL / Supabase](https://img.shields.io/badge/PostgreSQL-Supabase-3ECF8E?logo=postgresql&logoColor=white)
![FrankenPHP](https://img.shields.io/badge/Runtime-FrankenPHP-162D59)

---

## Live Demo & Demo Accounts

> **Live Demo:** [https://e-ujian-unib.vercel.app](https://e-ujian-unib.vercel.app)

Run `php artisan migrate:fresh --seed` locally to populate the QA accounts below (all passwords: `password`):

| Role | Email | Password | Status | Seeded Scenario |
| :--- | :--- | :--- | :--- | :--- |
| Admin | `admin@unib.ac.id` | `password` | Active | Platform administrator |
| Lecturer (`dosen`) | `dosen@unib.ac.id` | `password` | Active | Owns SDA, AKA, and PWB classrooms & exams |
| Lecturer (`dosen`) | `dosen2@unib.ac.id` | `password` | Active | Owns JK classroom (`JK26AA`, isolation test) |
| Student (`mahasiswa`) | `mhs1@unib.ac.id` | `password` | Active | Class A; fresh active MC & Essay exams, passed archive (`80`) |
| Student (`mahasiswa`) | `mhs2@unib.ac.id` | `password` | Active | Class A; passed MC remedial (`40 -> 80`), live Essay |
| Student (`mahasiswa`) | `mhs3@unib.ac.id` | `password` | Active | Class B & `JK26AA`; failed MC (`50`), ungraded Essay |
| Student (`mahasiswa`) | `mhs4@unib.ac.id` | `password` | Active | Unenrolled; test joining a classroom via join code (e.g. `SDAA26`) |
| Student (`mahasiswa`) | `mhs5@unib.ac.id` | `password` | Active | Class A; live MC (5 saved answers), graded Essay (`85`) |
| Student (`mahasiswa`) | `mhs_nonaktif@unib.ac.id` | `password` | Inactive | Verifies login and OTP blocking for inactive accounts |

---

## Screenshots

| Lecturer Classrooms | Student Classrooms & Join Code |
| :---: | :---: |
| ![Lecturer Classrooms](docs/screenshots/lecturer-classrooms.png) | ![Student Classrooms](docs/screenshots/student-classrooms.png) |
| **Classroom Workspace (3-Tab)** | **Exam Interface (Timer & Autosave)** |
| ![Classroom Workspace](docs/screenshots/classroom-workspace.png) | ![Exam Interface](docs/screenshots/exam-interface.png) |
| **Live Monitoring (3s Polling)** | **Essay Grading Workspace** |
| ![Live Monitoring](docs/screenshots/live-monitoring.png) | ![Essay Grading Workspace](docs/screenshots/essay-grading.png) |

---

## Key Features

### Admin
- Global overview and detail audit across all scheduled exams.
- Full Lecturer (`dosen`) and Student (`mahasiswa`) user management (create, edit, inspect, and activate/deactivate accounts).

### Lecturer (`Dosen`)
- **Classroom-First 3-Tab Workspace:** Moodle-style workspace (`Tes`, `Mahasiswa`, `Nilai`) with 6-character unique join codes, open/closed enrollment toggles, and student removal.
- **Reusable Test Bank & Per-Class Scheduling:** Manage exams in `Bank Tes` and attach them to multiple classrooms with independent dates, time windows, duration, KKM threshold, and schedule mode (`fleksibel` vs `ketat`).
- **Question Bank (MC & Essay):** Author Multiple-Choice (`pilihan_ganda`) and Essay (`essai`) questions with optional image/media attachments and randomized question subset delivery (`jumlah_soal_tampil`).
- **Live Monitoring:** 3-second AJAX polling view showing active/expired/submitted status, attempt counts, and saved answer progress per student.
- **Essay Grading Workspace:** Dedicated master-detail and per-question grading UI (`0–100` scale) with classroom, status, and search filters.

### Student (`Mahasiswa`)
- **Classroom Enrollment:** Join or leave classrooms using 6-character codes (`SDAA26`, etc.) and view scheduled exams inside each classroom workspace.
- **Resilient Exam Execution:** Randomized question subset, server-synced countdown timer, AJAX answer autosave, and idempotent submission.
- **KKM-Based Remedial Flow:** Automatic remedial eligibility for submitted Multiple-Choice attempts scoring below the exam's `kkm` while the class schedule remains active.
- **Result Review:** Immediate score summary after submission, with answer-key visibility held back until the student's classroom schedule window ends.

---

## Engineering Highlights

### Concurrency & Data Integrity
- **Race-Condition Prevention:** Attempt initialization and finalization wrap user-row `DB::transaction` + `lockForUpdate()` to serialize concurrent requests per student and prevent double attempts.
- **Idempotent Submission & Batch Upsert:** Re-submitting a finalized attempt (`finished_at !== null`) is a safe no-op that never re-grades or errors; final submissions persist answers via batch `Answer::upsert`.
- **Server-Side Deadlines & Grace Period:** Deadlines are computed server-side from `started_at + durasi` (capped at the classroom schedule's `selesai_at` in `ketat` mode) with a configurable submit grace period (`config/exam.php`, default `60` seconds).
- **Database-Level Invariants (PostgreSQL & SQLite):**
  - Partial unique index `attempts_active_test_user_unique` on `attempts(test_id, user_id) WHERE finished_at IS NULL` prevents parallel active attempts at the DB layer.
  - Partial unique index `users_nomor_induk_unique` on `users(nomor_induk) WHERE nomor_induk IS NOT NULL AND nomor_induk <> ''`.
  - Composite unique constraints on `answers(attempt_id, question_id)` (`answers_attempt_question_unique`), `classroom_user(classroom_id, user_id)`, and `test_schedules(test_id, classroom_id)`.

### Security & Exam Integrity
- **Single Active Device Policy:** Successful login invalidates prior sessions for that user in the `sessions` table, and students with an active ongoing exam are blocked from logging in on another device until submission or schedule expiration.
- **Google OAuth + Rate-Limited Email OTP:** `laravel/socialite` authentication paired with a 6-digit email OTP challenge (`throttle:5,1` on verification, max 5 attempts, `throttle:1,1` on resend) and inactive-account enforcement.
- **Anti-IDOR Access Control:** Routes and controllers strictly scope tests, schedules, attempts, and questions to the owning `dosen_id` or enrolled classroom membership, and autosave rejects any `question_id` outside `attempt.question_ids`.
- **Answer-Key & XSS Protection:** `Question::$hidden = ['jawaban_benar']` prevents answer-key serialization leaks during exams, and Live Monitoring builds student/answer DOM nodes using `document.createElement` and `textContent` (zero `innerHTML` for untrusted student or answer payloads).

### Architecture & UI
- **Zero Frontend Framework Bloat:** Server-rendered Laravel Blade views paired with a custom CSS design system (`public/css/app.css`) featuring WCAG AA semantic contrast tokens, skip-link navigation, and vanilla JS `fetch` for autosave and live polling.

### Testing & Production Readiness
- **Automated Test Suite:** **74 feature tests (816 assertions)** covering concurrency/edge cases, security & auth hardening, Google OTP flow, classroom integration, essay grading, and live monitoring.
- **CI Pipeline:** GitHub Actions testing on **PHP 8.4** (`.github/workflows/ci.yml`).
- **Containerized Runtime:** Multi-stage **FrankenPHP** + Caddy image (`Dockerfile`, `Caddyfile`) configured for Vercel Container deployment.
- **Supabase PostgreSQL Pooler Support:** `config/database.php` automatically enables `PDO::ATTR_EMULATE_PREPARES => true` when `DB_PORT=6543` (Supabase PgBouncer Transaction Pooler), overrideable via `DB_PGSQL_EMULATE_PREPARES`.

---

## Local Setup & Running Tests

### Prerequisites
- PHP `^8.4` (`intl`, `pdo_pgsql` or `pdo_sqlite` / `pdo_mysql`)
- Composer
- PostgreSQL / Supabase (or SQLite / MySQL for local dev)

### Installation

```bash
git clone https://github.com/ikhwnmkt/e-ujian-unib.git
cd e-ujian-unib

composer install
cp .env.example .env
php artisan key:generate
```

Configure database credentials in `.env` (see `.env.example` for Supabase Session/Transaction Pooler or local MySQL comments), then migrate, seed, and serve:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

### Tests & Code Style

PHPUnit runs against SQLite `:memory:` configured in `phpunit.xml`:

```bash
php artisan test
php vendor/bin/pint --test
```

---

## Production Deployment (Vercel Container + Supabase)

1. Connect the repository to a **Vercel** project using the Container preset (`Dockerfile` + `Caddyfile` with FrankenPHP on PHP 8.4).
2. Configure environment variables (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL`, PostgreSQL credentials with `DB_SSLMODE=require`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, mail settings, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`).
3. Set the Google OAuth redirect URI to `https://<your-domain>/auth/google/callback` (derived automatically from `APP_URL` unless overridden with `GOOGLE_REDIRECT_URI`).
4. Run `php artisan migrate --force` once from a trusted release environment against the production database.

---

## Known Limitations & Roadmap

- **Ephemeral Media Storage on Containers:** Uploaded user avatars and question media currently write to the local `public` filesystem disk. On ephemeral container runtimes such as Vercel, uploads do not persist across deployments; migrating storage to S3, Cloudflare R2, or Supabase Storage is required before relying on media uploads in production.
- **Planned Roadmap:**
  - Persistent object storage adapter (S3 / R2 / Supabase Storage) for avatars and question media.
  - Browser fullscreen / tab-switch anti-cheat telemetry.
  - Gradebook export (CSV / Excel).
  - Refactoring controllers into dedicated `FormRequest`, `Policy`, and `Service` classes.

## License

Licensed under the [MIT License](https://opensource.org/licenses/MIT).
