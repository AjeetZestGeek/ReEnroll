# ReEnroll

ReEnroll is a Laravel and MySQL college re-admission portal. It supports configurable academic sessions, semesters, and application cycles; student admission histories; server-side eligibility checks; and an administrator review workflow.

## Requirements

- PHP and extensions required by `composer.json`
- Composer
- MySQL or MariaDB
- Node.js and npm

## Local setup

1. Install PHP dependencies:

   ```powershell
   composer install
   ```

2. Create a local environment file and configure it for your database and mail transport. `.env.example` defaults to SQLite; for the assignment's MySQL/MariaDB setup, set `DB_CONNECTION=mysql` and configure `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` to match your local server. Do not commit `.env`:

   ```powershell
   Copy-Item .env.example .env
   ```

3. Generate an application key, apply additive migrations, and seed the baseline semester catalog:

   ```powershell
   php artisan key:generate
   php artisan migrate
   php artisan db:seed --class=AcademicFoundationSeeder
   ```

   `migrate:fresh` is not required and must not be used with a database containing application data.

   If using SQLite instead, create `database\database.sqlite` if it does not exist and keep `DB_CONNECTION=sqlite`.

4. Install and build frontend assets. In PowerShell on Windows, use `npm.cmd` if the `npm` script is blocked by the execution policy:

   ```powershell
   npm.cmd install
   npm.cmd run build
   ```

5. Start the application:

   ```powershell
   php artisan serve
   ```

For password reset, configure a working mail transport. In production, use HTTPS and set `APP_ENV=production` so session cookies use secure defaults.

## Accounts and roles

Registration creates a student-role account. An administrator must link it to a student profile and initial admission-history record before applications are available. No default administrator account or credentials are created.

To provision the first administrator, register the trusted account using a unique, strong password, then run this command from a secure terminal, replacing the example email with that account's exact email:

```powershell
php artisan tinker --execute="App\Models\User::where('email', 'first-admin@your-domain.example')->firstOrFail()->update(['role' => App\Models\User::ROLE_ADMIN]);"
```

The command fails if the account does not exist and changes only its role. Sign out and back in, verify access to `/admin`, and then manage subsequent roles from **User roles**. The application prevents an administrator from demoting their own account.

### Optional demo dataset (local development only)

The optional `DemoDataSeeder` creates one administrator and five students, four academic sessions, the eight-semester catalog, six admission cycles, histories, and submitted/approved/rejected application examples. Four sessions are needed to represent two intervening missed cycles using the existing eligibility rules and unique session/semester cycle constraint. The seeder is never called by the default `DatabaseSeeder`.

Set these values only in your ignored local `.env` file. Use unique passwords of at least 16 characters; the admin and student accounts have separate passwords, and the five student accounts share the student password. Passwords are hashed by the existing `User` model cast and are never printed by the seeder.

```dotenv
REENROLL_DEMO_SEEDING=true
REENROLL_DEMO_ADMIN_PASSWORD=choose-a-unique-local-admin-password
REENROLL_DEMO_STUDENT_PASSWORD=choose-a-unique-local-student-password
```

After editing `.env`, clear cached configuration if this application has previously cached it:

```powershell
php artisan config:clear
```

Run the explicit seeder command from a local development environment:

```powershell
php artisan db:seed --class=DemoDataSeeder
```

The seeder refuses to run outside `local`/`testing` or unless the explicit flag is enabled. It uses `firstOrCreate` for demo records and never deletes or resets existing records; rerunning it will not reset an application that an administrator has already reviewed. Demo sign-in emails are `admin.demo@reenroll.test`, `rahul.sharma@reenroll.test`, `priya.singh@reenroll.test`, `amit.kumar@reenroll.test`, `neha.verma@reenroll.test`, and `vikash.gupta@reenroll.test`. Use the corresponding local `.env` password. Do not copy demo passwords to a public deployment or commit them.

## Re-admission workflow

1. Administrators configure academic sessions and the ordered semester catalog.
2. Administrators create re-admission cycles with application windows, backlog policy, and an optional maximum missed-cycle limit.
3. Administrators create a student profile and initial admission-history record. The student list can be filtered by the category on each student's latest admission-history record.
4. Students see currently open cycles, eligibility explanations, prior admission history, and application statuses on their dashboard.
5. On submission, the server re-evaluates eligibility inside a transaction. It enforces the next required semester, open application window, backlog rules, missed-cycle limit, pending-application restriction, and database-level duplicate constraint.
6. Administrators approve or reject submitted applications. Approval appends an admission-history record; rejection does not alter admission history. Each status transition is logged.
7. An administrator records semester completion once on the relevant history row. This preserves that admission record and allows the eligibility service to evaluate progression to the next configured semester.

If a student misses one or more eligible cycles, those cycles remain absent from the student's admission history. The eligibility service derives the missed-cycle count from configured cycles and uses it to classify a later eligible application as backlog/ex-regular. A student cannot skip a pending semester.

## Main database relationships

```mermaid
erDiagram
    USERS ||--o| STUDENTS : has
    USERS o|--o{ READMISSION_APPLICATIONS : reviews
    USERS o|--o{ ADMISSION_HISTORIES : records
    USERS o|--o{ APPLICATION_STATUS_LOGS : changes
    STUDENTS ||--o{ READMISSION_APPLICATIONS : submits
    STUDENTS ||--o{ ADMISSION_HISTORIES : accumulates
    ACADEMIC_SESSIONS ||--o{ ADMISSION_CYCLES : configures
    ACADEMIC_SESSIONS ||--o{ ADMISSION_HISTORIES : records
    SEMESTERS ||--o{ ADMISSION_CYCLES : configures
    SEMESTERS ||--o{ ADMISSION_HISTORIES : records
    ADMISSION_CYCLES ||--o{ READMISSION_APPLICATIONS : receives
    ADMISSION_CYCLES o|--o{ ADMISSION_HISTORIES : admits
    READMISSION_APPLICATIONS o|--o| ADMISSION_HISTORIES : produces
    READMISSION_APPLICATIONS ||--o{ APPLICATION_STATUS_LOGS : tracks
```

The assignment's two roles are stored as a constrained application-level role value on `users`; a separate permissions package is not used for this small, fixed role set. Foreign keys restrict deletion of academic and admission records, and unique constraints prevent duplicate student-cycle applications and duplicate student/session/semester history.

## Security and validation

Laravel's authentication, CSRF middleware, password hashing, and password-reset flow are used. Student and admin routes are role-protected; student records and applications are scoped to the authenticated student. Form Requests validate submissions, reviews, role changes, history completion, and administrative filters. Login throttling is provided by Laravel Breeze; application submission, application review, role changes, and history completion also have route-level rate limits.

## Tests

Run the automated suite with:

```powershell
php artisan test
```

The feature tests use an isolated SQLite in-memory database and cover authentication, authorization, eligibility, missed-cycle classification, duplicate prevention, application review, and preservation of admission history.
