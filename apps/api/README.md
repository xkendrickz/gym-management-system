# Gym Management API

REST API backend for the Gym Management System, built with Laravel 13 and PostgreSQL.

## Tech Stack

- **Laravel 13** — PHP web framework
- **PHP 8.3+** (production and CI run 8.4)
- **PostgreSQL** — Primary database
- **Laravel Sanctum** — API token authentication
- **PHPUnit 12** — Testing framework

## API Overview

| Endpoint | Description |
|---|---|
| `POST /api/login` | Login for every account; the answer names the role |
| `POST /api/logout` | Revoke current token |
| `GET /api/jadwalUmum/publik` | Weekly schedule and prices for the app's guest screen (no login) |
| `GET /api/member` | List all members |
| `GET /api/instruktur` | List all instructors |
| `GET /api/jadwalUmum` | General schedules |
| `GET /api/jadwalHarian` | Daily schedules |
| `GET /api/presensiGym` | Gym attendance |
| `GET /api/presensiKelas` | Class attendance |
| `GET /api/laporanPendapatan/{tahun}` | Revenue report |
| `POST /api/bookingKelas` | Member books a class session |
| `GET /api/bookingGym/slots?tanggal=` | Gym slots of a day with places taken |
| `GET /api/me/...` | The signed-in member's or instructor's own profile, bookings and history; the account comes from the token |
| `GET /api/expiring?days=7` | Memberships and packages that end soon or just ended |

Every protected route is limited to the roles that use it (`admin`, `mo`, `kasir`, `member`, `instruktur`); see `routes/api.php` and `app/Http/Middleware/EnsureRole.php`.

Full route list: `php artisan route:list`. Members and instructors never pass their own id: every route that reads their records is under `/api/me/`.

## Prerequisites

- PHP 8.3+
- Composer
- PostgreSQL 14+

## Getting Started
```bash
# Clone the repository
git clone https://github.com/xkendrickz/gym-management-system.git
cd gym-management-system/apps/api

# Install dependencies
composer install

# Setup environment
cp .env.example .env
php artisan key:generate
```

Edit `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=gym_management
DB_USERNAME=postgres
DB_PASSWORD=your_password

SESSION_DRIVER=database
CACHE_STORE=database
```
```bash
# Run migrations
php artisan migrate

# Start development server
php artisan serve
```

Name a new migration with today's date (`php artisan make:migration` does
this). `MigrationsTest` fails on a file dated in the future, because it would
run in a different order on a database that already ran it.

Four migrations were renamed from `2026_12_13_*`/`2026_12_14_*` to
`2026_12_12_000002`..`000005`. A local database that ran them under the old
names needs its `migrations` table updated once:

```sql
UPDATE migrations SET migration = '2026_12_12_000002_add_member_masa_aktif' WHERE migration = '2026_12_13_000001_add_member_masa_aktif';
UPDATE migrations SET migration = '2026_12_12_000003_add_session_status_and_booking_payment' WHERE migration = '2026_12_13_000002_add_session_status_and_booking_payment';
UPDATE migrations SET migration = '2026_12_12_000004_keep_history_and_snapshot_receipts' WHERE migration = '2026_12_13_000003_keep_history_and_snapshot_receipts';
UPDATE migrations SET migration = '2026_12_12_000005_copy_session_details_and_add_checks' WHERE migration = '2026_12_14_000001_copy_session_details_and_add_checks';
```

API runs at `http://localhost:8000`

## Accounts

Create the first admin with a password typed at the prompt:
```bash
php artisan app:create-admin
```

For local development only, `SEED_DEMO=true php artisan db:seed` creates demo `admin`, `mo` and `kasir` accounts (see `database/seeders/PegawaiSeeder.php`). Never set `SEED_DEMO` in production.

## Scheduled Jobs

| Command | When (WIB) | What it does |
|---|---|---|
| `members:expire` | Every day at 00:05 | Deactivates members whose `masa_aktif` ended before today |
| `jadwal:generate` | Every day at 00:10 | Creates the missing sessions of the next seven days from the weekly schedule; existing ones are kept |

On Railway, add a cron service with the schedule `* * * * *` that runs `php artisan schedule:run`.

## Project Structure
```
app/
├── Casts/DateOnly.php   # Date columns read as Carbon, stored and sent as Y-m-d
├── Enums/               # Statuses as backed enums: bookings, sessions, leave, members, staff roles
├── Http/
│   ├── Controllers/     # API controllers
│   ├── Requests/        # Form Requests: validation of each create and edit
│   └── Resources/       # API Resources: the JSON shape of each record, which the contract is built from
├── Models/              # Eloquent models with relationships, casts and scopes (JadwalHarian::taughtBy, takingPlace)
├── Services/            # Business rules: membership, deposits, bookings, schedule, leave, attendance, reports
config/gym.php           # Prices, bonus rule, package sizes, capacities, gym slots
database/
├── migrations/          # Database schema
└── seeders/             # Default data
routes/
├── api.php              # API routes
└── console.php          # Commands and the schedule
```

## Running Tests
```bash
php artisan test
```

Tests use in-memory SQLite by default. Production runs on PostgreSQL, so also run them against Postgres before deploying:
```bash
DB_CONNECTION=pgsql DB_DATABASE=gym_management_test DB_USERNAME=postgres DB_SSLMODE=disable php artisan test
```

CI also checks code style and types. Run the same checks before pushing:
```bash
composer lint        # pint --test and Larastan (phpstan.neon, level 5)
vendor/bin/pint      # fix the style
```

## Deployment (Railway)
```bash
# Set environment variables on Railway dashboard
# railway.toml runs migrations on every deploy; it never seeds
php artisan migrate --force
php artisan app:create-admin   # once, for the first admin
```

## Related

This app lives in the [gym-management-system](https://github.com/xkendrickz/gym-management-system) monorepo:

- [`apps/web`](../web) — Vue.js staff portal and member/instructor app
- [Project overview](../../README.md)
