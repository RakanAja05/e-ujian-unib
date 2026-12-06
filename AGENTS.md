# AGENTS.md — E-Ujian UNIB

## Stack
- Backend: PHP ^8.4, Laravel ^12.0, `laravel/socialite` ^5.31 (Google OAuth + 6-digit email OTP).
- Database: Supabase PostgreSQL (`pgsql`, `DB_SSLMODE=require`) in `.env.example`; SQLite `:memory:` for PHPUnit (`phpunit.xml`).
- Drivers (`.env.example`): `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`.
- Frontend: Server-rendered Blade (`resources/views/layouts/app.blade.php`) with inline CSS + vanilla JS (`fetch`). No Tailwind, Alpine, Livewire, Inertia, React, or Vue. Vite 5 is installed but unused in layout.

## Commands
- Local server: `php artisan serve` (or Laragon `http://localhost/e-ujian-unib`)
- Storage symlink (avatars & question media): `php artisan storage:link`
- Tests (PHPUnit 11.5, SQLite `:memory:`): `php artisan test`
- Single test file: `php artisan test tests/Feature/ExamEdgeCasesAndConcurrencyTest.php`
- Formatter: `vendor/bin/pint`
- Vite (only if assets wired): `npm run dev` / `npm run build`

## Architecture & Directory Map
- `routes/web.php`: All web & AJAX JSON routes (no `routes/api.php`). Note dual route aliases (`/tes/...` and `/ujian/...`) kept for compatibility.
- `app/Http/Middleware/RoleMiddleware.php`: Role guard (`admin`, `dosen`, `mahasiswa`).
- `app/Http/Controllers/`: Fat-controller pattern (no FormRequest/Service/Policy yet):
  - `AuthController.php`: Email/password login, registration, Google OAuth + OTP, single-device session enforcement.
  - `MahasiswaController.php`: Exam execution & review: `mulai` (attempt init + lock), `autosave` (AJAX), `kirim` (submit + grace period), `remedial`, `hasil`.
  - `DosenController.php`: Bank Tes (`index` at `/dosen/tes`), test CRUD, per-classroom schedules (`classroom_id` ownership validated), question CRUD + media upload, grading (`nilai`, `updateNilai`), `liveMonitoring` (HTML + 3s JSON polling).
  - `ClassroomController.php`: Classroom-First dashboards (`/dosen`, `/mahasiswa`, synced `/dosen/kelas`, `/mahasiswa/kelas`), 3-tab Moodle-style classroom workspaces (`?tab=tes|mahasiswa|nilai`) for dosen (`/dosen/kelas/{classroom}`) and enrolled mahasiswa (`/mahasiswa/kelas/{classroom}`), `attachTest`/`detachTest`, join-code management (`generateKodeKelas`, `toggleOpen`, `removeMahasiswa`), and mahasiswa enrollment (`join`, `leave`).
  - `AdminController.php`: Test overview/detail, `dosen`/`mahasiswa` user CRUD.
  - `ProfileController.php`: User profile & avatar update (`nomor_induk`, `prodi`, `kelas` locked for mahasiswa).
- `app/Models/`: `User`, `Classroom`, `Test`, `Question`, `Attempt`, `Answer`, `TestSchedule`.
  - `Classroom` handles class enrollment (`mahasiswas`) and 6-char join codes (`generateKodeKelas`), linked to `TestSchedule` via `classroom_id`.
  - `Test` handles classroom-based schedule matching (`scheduleFor`, `isAccessibleBy`), active/ended window checks (`berlangsung`, `selesai`), and remedial deduplication (`pickPrimaryAttempt`, `getPrimaryAttempts`, `formatScore`).
  - `Answer` maps `pilihan` accessor/mutator to `jawaban` column.
- `config/exam.php`: `submit_grace_seconds` (default 60s).
- `database/migrations/`: Core exam tables (`tests`, `questions`, `attempts`, `answers`, `classrooms`, `classroom_user`, `test_schedules` with `classroom_id` + `UNIQUE(test_id, classroom_id)`) + default Laravel tables (`users`, `sessions`, `cache`, `jobs`).

## Exam Domain Invariants
- Never trust client timer or client scores: always validate deadlines server-side via `started_at + durasi` (capped at schedule `selesai_at` when `sifat === 'ketat'`).
- Never expose `questions.jawaban_benar` during active attempts or unsubmitted exams.
- Protect attempt creation and submission with DB transactions + row locks (`lockForUpdate`) and keep submit idempotent (`finished_at !== null` must not re-grade).
- Always scope `Question`/`Attempt` access to the authenticated user (`user_id`) or test owner (`dosen_id`) and verify `question_id` belongs to `attempt.question_ids`.
- Essay tests (`tipe_ujian === 'essai'`) submit with `nilai = null` until graded manually by `dosen`.
- Multiple-choice remedial is allowed only when `finished_at !== null`, `nilai < kkm`, and `test.berlangsung($user)` is true.

## Supabase PostgreSQL Rules
- Supabase Transaction Pooler (port `6543`): `config/database.php` `pgsql` connection sets `PDO::ATTR_EMULATE_PREPARES => true` automatically when `DB_PORT=6543`, or explicitly via `DB_PGSQL_EMULATE_PREPARES=true|false`. Keep disabled on Session Pooler (`5432`).
- Keep DB transactions short; avoid N+1 queries inside polling (`liveMonitoring`) and submit loops (`kirim` via batch `Answer::upsert`) to prevent pool exhaustion alongside DB-backed sessions/cache.
- Enforce critical invariants at DB level with Postgres/SQLite-safe constraints/indexes (`answers_attempt_question_unique` on `answers(attempt_id, question_id)`, partial `attempts_active_test_user_unique` on `attempts(test_id, user_id) WHERE finished_at IS NULL`, partial `users_nomor_induk_unique` on `users(nomor_induk) WHERE nomor_induk IS NOT NULL AND nomor_induk <> ''`, `UNIQUE(classroom_id, user_id)` on `classroom_user`, `UNIQUE(test_id, classroom_id)` on `test_schedules`; eager-load `schedules.classroom` and `enrolledClassrooms` before calling `Test::selesai()`/`berlangsung()`).

## Coding & Repo Rules
- Read-only / minimal token budget: never read `vendor/`, `node_modules/`, `public/build/`, `storage/`, `bootstrap/cache/`, or lockfiles.
- Follow existing PHP/Blade style and Indonesian UI copy/route naming. Do not refactor unrelated code.
- Keep edits surgical; write or update PHPUnit feature tests (`tests/Feature/`) using `RefreshDatabase` for every bug fix or behavior change, and run `php artisan test` before claiming completion.
- During the development phase, database schema changes may directly edit base `create_*` migration files to keep `database/migrations/` clean.

## Git & Pull Request Workflow
- Never push directly to `main` or use any `:main` refspec on any remote (`personal` or `origin`).
- Start every new change on a dedicated branch created from `personal/main` using a prefixed name (`feat/*`, `fix/*`, `docs/*`, `chore/*`).
- Default workflow is local auto-commit without running `git push` unless the user gives explicit authorization. When push is explicitly authorized, push only the feature/chore branch (`git push -u personal HEAD`) and merge into `main` via Pull Request.
- Never touch or push to the legacy `origin` remote unless the user explicitly asks to do so.
