import { defineConfig, devices } from '@playwright/test'

// Smoke tests of the real app: the Laravel API on a database migrated and
// seeded with the demo staff accounts (SEED_DEMO=true), and the built web
// app. e2e/seed.ts adds classes, instructors, a schedule and a member
// through the API before the tests run.
const API = 'http://127.0.0.1:8000'
const WEB = 'http://127.0.0.1:4173'

export default defineConfig({
  testDir: './e2e',
  globalSetup: './e2e/seed.ts',
  // The tests share one database, so they run one after another
  workers: 1,
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: {
    baseURL: WEB,
    timezoneId: 'Asia/Jakarta',
    locale: 'id-ID',
    trace: 'retain-on-failure',
    launchOptions: process.env.PW_CHROMIUM ? { executablePath: process.env.PW_CHROMIUM } : {},
  },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] }, testMatch: /staff\.spec\.ts/ },
    { name: 'phone', use: { ...devices['Pixel 7'] }, testMatch: /app\.spec\.ts/ },
  ],
  webServer: [
    {
      // PHP's own server rather than `artisan serve`, whose worker processes
      // outlive it and keep Playwright waiting after the tests end
      command:
        'php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
      cwd: '../api/public',
      url: `${API}/api/jadwalUmum/publik`,
      reuseExistingServer: !process.env.CI,
      timeout: 60_000,
    },
    {
      command: 'npx vite build && npx vite preview --host 127.0.0.1 --port 4173 --strictPort',
      url: WEB,
      env: { VITE_API_BASE_URL: `${API}/api/` },
      reuseExistingServer: !process.env.CI,
      timeout: 180_000,
    },
  ],
})
