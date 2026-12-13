# Gym Management System

A full-stack gym management platform built for three user roles: Admin, Kasir (Cashier), and Manajer Operasional (Operations Manager). Covers member management, class scheduling, attendance tracking, deposit transactions, and operational reports.

---

## Repository layout

This is a monorepo. Each app keeps its own toolchain; there is no shared build tool.

| Folder | App | Stack | Deploys to |
|---|---|---|---|
| [`apps/api`](apps/api) | Backend API | Laravel 12, PostgreSQL, Sanctum | Railway |
| [`apps/web`](apps/web) | Staff web portal (Admin, Kasir, MO) | Vue 3, Vuetify, Pinia | Vercel |
| [`apps/android`](apps/android) | Mobile app (Member, Instruktur, MO) | Kotlin, Retrofit | APK |

CI in `.github/workflows/` runs only for the app whose folder changed. API tests run on both SQLite and PostgreSQL.

The full Git history of the original API, web and Android repositories is kept: it was imported with `git subtree`, so commits from before the move show the files at their old paths (without the `apps/<name>/` prefix).

---

## Features

**Admin**
- Instructor management (CRUD)

**Kasir**
- Member registration and management
- Membership activation
- Regular and class deposit transactions
- Gym and class attendance tracking
- Member card printing

**Manajer Operasional**
- General and daily class schedule management
- Instructor leave requests
- Revenue, gym activity, class activity, and instructor performance reports

---

## Tech Stack

- **Frontend**: Vue.js 3, Vuetify 3, Pinia, Vue Router, TypeScript
- **Backend**: Laravel 12, PHP, Sanctum (API token auth)
- **Database**: PostgreSQL
- **Mobile**: Kotlin (Android)

---

## Architecture
```
apps/web (Vue)          ─┐
                         ├─ REST /api (Bearer token) ─→ apps/api (Laravel) ─→ PostgreSQL
apps/android (Kotlin)   ─┘
```

---

## Screenshots

![Screenshots of the Gym Management System](https://github.com/user-attachments/assets/0bdf5cb3-23fb-4562-b83e-213c1f88be26)

---

## Local Development

```bash
git clone https://github.com/xkendrickz/gym-management-system
cd gym-management-system
```

**API** (`apps/api`)
```bash
cd apps/api
composer install
cp .env.example .env
php artisan key:generate
# configure .env with your PostgreSQL credentials
php artisan migrate --seed
php artisan serve
```

**Web** (`apps/web`)
```bash
cd apps/web
npm install
cp .env.example .env   # VITE_API_BASE_URL=http://127.0.0.1:8000/api/
npm run dev
```

The web app's API types (`src/api/schema.d.ts`) are generated from `contracts/openapi.json`. After the API changes, run `composer contract` in `apps/api`, then `npm run gen:api` in `apps/web`, and commit both; CI fails when either is out of date. `npm run check:lint` runs oxlint and ESLint as CI does.

**Android** (`apps/android`): open the `apps/android` folder in Android Studio, set `BASE_URL` in `api/RetrofitClient.kt`, and run.

---

## Deployment

Point each hosted service at its folder:

- **Railway (API):** service Settings → Root Directory `apps/api`, Watch Paths `/apps/api/**`. Railway does not look for `railway.toml` inside the root directory, so set the config file path to `/apps/api/railway.toml`.
- **Vercel (web):** Project Settings → Root Directory `apps/web`. To skip builds when the web app did not change, set Ignored Build Step to `git diff --quiet HEAD^ HEAD -- .`
