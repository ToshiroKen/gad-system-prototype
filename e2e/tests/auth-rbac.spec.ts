import { test, expect } from '@playwright/test';
import { signIn, api, trackErrors, type Role } from './helpers';

const NAV: Record<Role, string[]> = {
  admin: ['dashboard', 'repository', 'upload', 'drrm', 'internal_office', 'reports', 'admin'],
  staff: ['dashboard', 'repository', 'upload', 'drrm', 'internal_office', 'reports'],
  viewer: ['dashboard', 'repository', 'drrm', 'internal_office', 'reports'],
};

test.describe('sign in and out', () => {
  for (const role of Object.keys(NAV) as Role[]) {
    test(`${role}: signs in, sees only their pages, signs out`, async ({ page }) => {
      const errors = trackErrors(page);
      await signIn(page, role);
      const navIds = await page.locator('.sidebar-nav .nav-link').evaluateAll((els) => els.map((e) => e.getAttribute('data-nav')));
      expect(navIds).toEqual(NAV[role]);

      await page.locator('#logoutBtn').click();
      await expect(page.locator('#loginForm')).toBeVisible();
      // The session is gone: an app page sends the visitor back to sign in.
      await page.goto('/repository.php');
      await expect(page.locator('#loginForm')).toBeVisible();
      expect(errors).toEqual([]);
    });
  }

  test('wrong password shows an error and stays on the sign-in page', async ({ page }) => {
    await page.goto('/');
    await page.locator('#username').fill('staff');
    await page.locator('#password').fill('not-the-password');
    await page.locator('#loginSubmit').click();
    await expect(page.locator('#loginError')).toBeVisible();
    await expect(page.locator('#loginError')).not.toBeEmpty();
    await expect(page.locator('#logoutBtn')).toHaveCount(0);
  });

  // Sent from the browser (not a bare HTTP client) so the hosted run passes Vercel's checkpoint.
  test('API calls without a session are refused (401)', async ({ page }) => {
    await page.goto('/');
    expect((await api(page, 'api/records.php')).status).toBe(401);
    expect((await api(page, 'api/users.php')).status).toBe(401);
  });
});

test.describe('role denials', () => {
  const denied: Array<[Role, string]> = [
    ['viewer', '/upload.php'],
    ['viewer', '/admin.php'],
    ['staff', '/admin.php'],
  ];
  for (const [role, path] of denied) {
    test(`${role} opening ${path} gets a styled 403 page`, async ({ page }) => {
      await signIn(page, role);
      const res = await page.goto(path);
      expect(res?.status()).toBe(403);
      const card = page.getByTestId('forbidden');
      await expect(card).toBeVisible();
      await expect(card.getByRole('heading')).toHaveText("You don't have access to this page");
      // Still inside the app shell, so the nav and sign-out work.
      await expect(page.locator('#logoutBtn')).toBeAttached();
      await card.getByRole('link', { name: 'Back to the dashboard' }).click();
      await expect(page.locator('#dashKpis')).toBeVisible();
    });
  }

  test('viewer cannot write through the API', async ({ page }) => {
    await signIn(page, 'viewer');
    const rec = await api(page, 'api/records.php', { method: 'POST', body: { barangay_id: 1, subcategory_id: 1, calendar_year: 2026 } });
    expect(rec.status).toBe(403);
    const drrm = await api(page, 'api/drrm.php', { method: 'POST', body: { action: 'save_record' } });
    expect(drrm.status).toBe(403);
    const io = await api(page, 'api/internal_office.php', { method: 'POST', body: { department_id: 1 } });
    expect(io.status).toBe(403);
  });

  test('staff cannot reach admin APIs', async ({ page }) => {
    await signIn(page, 'staff');
    expect((await api(page, 'api/users.php')).status).toBe(403);
    expect((await api(page, 'api/backup.php')).status).toBe(403);
  });
});
