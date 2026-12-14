# Gym Management System

A full-stack gym management platform for staff (Admin, Kasir, Manajer Operasional), members and instructors. Covers member management, class scheduling, bookings, attendance tracking, deposit transactions, and operational reports.

---

## Repository layout

This is a monorepo. Each app keeps its own toolchain; there is no shared build tool.

| Folder | App | Stack | Deploys to |
|---|---|---|---|
| [`apps/api`](apps/api) | Backend API | Laravel 13, PostgreSQL, Sanctum | Railway |
| [`apps/web`](apps/web) | Staff portal (Admin, Kasir, MO) and installable app for members and instructors (PWA) | Vue 3, Vuetify, Pinia | Vercel |

CI in `.github/workflows/` runs only for the app whose folder changed. API tests run on both SQLite and PostgreSQL, and a Playwright smoke suite (`e2e.yml`) runs the built web app against the API on PostgreSQL.

The full Git history of the original API, web and Android repositories is kept (the Android app was removed in favour of the web app's member and instructor screens): it was imported with `git subtree`, so commits from before the move show the files at their old paths (without the `apps/<name>/` prefix).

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
- Instructor leave requests and instructor attendance (start and end times)
- Revenue, gym activity, class activity, and instructor performance reports

**Member** (installable app)
- Book and cancel classes (package or regular deposit) and gym slots
- Attendance and transaction history, profile with deposits and packages

**Instruktur** (installable app)
- Today's participants and marking them present
- Teaching schedule and leave requests
- Teaching history and lateness

**Guests**
- Weekly class schedule at `/jadwal`, no login

Everyone signs in on the same page; the app opens the screens of the account's role. On a phone, open the site in Chrome or Safari and choose "Install app" / "Add to Home Screen" to use it like a native app. The app shell works offline; API answers are never cached.

---

## Tech Stack

- **Frontend**: Vue.js 3, Vuetify 4, Pinia, Vue Router, TypeScript, Vite 8
- **Backend**: Laravel 13, PHP, Sanctum (API token auth)
- **Database**: PostgreSQL
- **Mobile**: the web app as an installable PWA (vite-plugin-pwa)

---

## Architecture
```
apps/web (Vue, PWA) ─ REST /api (Bearer token) ─→ apps/api (Laravel) ─→ PostgreSQL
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

The API runs on PHP 8.4 (Docker image and CI). `composer.json` pins the platform to PHP 8.3, the oldest version Laravel 13 supports, so `composer update` only picks packages that install on 8.3 and newer.

**Web** (`apps/web`)
```bash
cd apps/web
npm install
cp .env.example .env   # VITE_API_BASE_URL=http://127.0.0.1:8000/api/
npm run dev
```

The web app's API types (`src/api/schema.d.ts`) are generated from `contracts/openapi.json`. After the API changes, run `composer contract` in `apps/api`, then `npm run gen:api` in `apps/web`, and commit both; CI fails when either is out of date. `npm run check:lint` runs oxlint and ESLint as CI does, and `npm run check:format` checks Prettier formatting (`npm run format` fixes it).

Screens call the API through typed modules in `apps/web/src/api/index.ts` (one per resource, types from the contract) and never build URLs or import axios themselves. Lists use `useList` (pages or "Muat lagi") with `useDelete`, forms `useForm`, screens `useResource` and `useAction`.

`npm run e2e` in `apps/web` runs the Playwright smoke tests in `apps/web/e2e/`: staff log in, add a class, top up a balance and print the receipt, approve leave and print a report on desktop, and members and instructors book, cancel and ask for leave on a phone screen. It starts the API with PHP's built-in server and a production build on port 4173 unless they already run. Use a PostgreSQL database seeded with `SEED_DEMO=true php artisan migrate:fresh --seed`; `e2e/seed.ts` adds the classes, schedule, instructor and member through the API. Run `npx playwright install chromium` once first.

Colours come from the one dark Vuetify theme in `apps/web/src/plugins/vuetify.ts`. Components use theme names (`color="primary"`), and CSS reads them as `rgb(var(--v-theme-<name>))`; avoid hex values in pages.

---

## Deployment

Point each hosted service at its folder:

- **Railway (API):** service Settings → Root Directory `apps/api`, Watch Paths `/apps/api/**`. Railway does not look for `railway.toml` inside the root directory, so set the config file path to `/apps/api/railway.toml`.
- **Vercel (web):** Project Settings → Root Directory `apps/web`. To skip builds when the web app did not change, set Ignored Build Step to `git diff --quiet HEAD^ HEAD -- .`
