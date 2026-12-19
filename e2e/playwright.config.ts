import { defineConfig } from '@playwright/test';

/** Local default matches the README's `php -S` router run; set E2E_BASE_URL for the hosted demo. */
const baseURL = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8097';
// Vercel's Security Checkpoint refuses headless Chromium from some networks; a headed browser
// (run under `xvfb-run` on a machine with no display) passes it. Local runs stay headless.
const headed = Boolean(process.env.E2E_BASE_URL) && process.env.E2E_HEADLESS !== '1';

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
    headless: !headed,
    launchOptions: headed ? { args: ['--disable-blink-features=AutomationControlled'] } : {},
    viewport: { width: 1440, height: 900 },
    actionTimeout: 10_000,
    navigationTimeout: 20_000,
    acceptDownloads: true,
    trace: 'retain-on-failure',
  },
});
