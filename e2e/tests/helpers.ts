import { expect, type Page } from '@playwright/test';

export type Role = 'admin' | 'staff' | 'viewer';

/** Collects uncaught page errors so a test can assert the page ran clean. */
export function trackErrors(page: Page): string[] {
  const errors: string[] = [];
  page.on('pageerror', (e) => errors.push(e.message));
  return errors;
}

/**
 * Signs in through the real form. The demo account buttons on the sign-in page carry the
 * credentials, so no password lives in this repo's test code.
 */
export async function signIn(page: Page, role: Role): Promise<void> {
  await page.goto('/');
  await page.locator(`.demo-btn[data-user="${role}"]`).click();
  await page.locator('#loginSubmit').click();
  await expect(page.locator('#logoutBtn')).toBeAttached();
  await expect(page.locator('meta[name="user-role"]')).toHaveAttribute('content', role);
}

/** Calls the app's API with the page's session and CSRF token; returns status + JSON body. */
export async function api(page: Page, url: string, init: { method?: string; body?: unknown } = {}): Promise<{ status: number; data: Record<string, unknown> }> {
  return page.evaluate(async ({ url, init }) => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const res = await fetch(url, {
      method: init.method ?? 'GET',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: init.body === undefined ? undefined : JSON.stringify(init.body),
      credentials: 'same-origin',
    });
    let data: Record<string, unknown> = {};
    try { data = await res.json(); } catch { data = {}; }
    return { status: res.status, data };
  }, { url, init });
}

export async function expectToast(page: Page, text: string | RegExp): Promise<void> {
  await expect(page.locator('#toastContainer .toast').filter({ hasText: text }).first()).toBeVisible();
}

export const isDemoLocked = async (page: Page): Promise<boolean> =>
  (await page.locator('meta[name="demo-lock"]').count()) > 0;
