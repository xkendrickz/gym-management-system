# Gym Management Web

Frontend web application for the Gym Management System, built with Vue.js 3 and Vuetify.

## Tech Stack

- **Vue.js 3** — Progressive JavaScript framework
- **TypeScript** — Type safety
- **Vuetify 4** — Material Design component library
- **Vite 8** — dev server and build; Vitest for unit tests, Playwright for smoke tests (`e2e/`)
- **Pinia** — State management
- **Vue Router** — Client-side routing
- **Axios** — HTTP client
- **Vue Toastification** — Toast notifications

## User Roles

| Role | Access |
|---|---|
| **Admin** | Instructor management |
| **Kasir** | Member management, activation, deposits, attendance |
| **Manajer Operasional** | Schedules, leave requests, operational reports |

## Prerequisites

- Node.js 18+
- npm or yarn
- The [API](../api) running

## Getting Started
```bash
# Clone the repository
git clone https://github.com/xkendrickz/gym-management-system.git
cd gym-management-system/apps/web

# Install dependencies
npm install

# Create environment file
cp .env.example .env
```

Edit `.env`:
```env
VITE_API_BASE_URL=http://localhost:8000/api
```
```bash
# Run development server
npm run dev
```

App runs at `http://localhost:5173`

## Project Structure
```
src/
├── components/          # Reusable components
│   ├── AdminDashboard.vue
│   ├── KasirDashboard.vue
│   ├── MODashboard.vue
│   └── DashboardLayout.vue
├── views/               # Page components
│   ├── Admin/
│   ├── Kasir/
│   └── manajerOperasional/
├── stores/              # Pinia stores
│   └── auth.ts
├── router/              # Vue Router config
│   └── index.ts
└── lib/
    └── axios.ts         # Axios instance with interceptors
```

## Build for Production
```bash
npm run build
```

## Related

This app lives in the [gym-management-system](https://github.com/xkendrickz/gym-management-system) monorepo:

- [`apps/api`](../api) — Laravel REST API backend
- [Project overview](../../README.md)
