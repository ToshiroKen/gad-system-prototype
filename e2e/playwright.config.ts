import { defineConfig } from '@playwright/test';

/** Local default matches the README's `php -S` router run; set E2E_BASE_URL for the hosted demo. */
const baseURL = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8097';

export default defineConfig({
  testDir: './tests',
  // Each test signs in itself; one worker keeps the shared demo data predictable.
  workers: 1,
  fullyParallel: false,
  timeout: 45_000,
  expect: { timeout: 10_000 },
  retries: process.env.E2E_BASE_URL ? 1 : 0,
  reporter: [['list']],
  use: {
    baseURL,
    viewport: { width: 1440, height: 900 },
    actionTimeout: 10_000,
    navigationTimeout: 20_000,
    acceptDownloads: true,
    trace: 'retain-on-failure',
  },
});
