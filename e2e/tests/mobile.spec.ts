import { test, expect } from '@playwright/test';
import { signIn, trackErrors, type Role } from './helpers';

test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

const MORE: Record<Role, string[]> = {
  admin: ['Excel Upload', 'Internal Office', 'Admin & Backups'],
  staff: ['Excel Upload', 'Internal Office'],
  viewer: ['Internal Office'],
};
const PAGES = ['index', 'repository', 'upload', 'drrm', 'internal_office', 'reports', 'admin'];

for (const role of Object.keys(MORE) as Role[]) {
  test(`${role}: phone shell has a labelled tab bar and a More sheet, no sidebar`, async ({ page }) => {
    const errors = trackErrors(page);
    await signIn(page, role);
    await expect(page.locator('#appSidebar')).toBeHidden();
    const tabs = page.locator('.tabbar .tab');
    await expect(tabs).toHaveText(['Home', 'Records', 'DRRM', 'Reports', 'More']);
    await expect(page.locator('.phone-greeting')).toContainText('Welcome back');

    await page.locator('#moreTab').click();
    await expect(page.locator('#moreSheet')).toBeVisible();
    await expect(page.locator('#moreSheet .more-link')).toHaveText(MORE[role]);
    await page.keyboard.press('Escape');
    await expect(page.locator('#moreSheet')).toBeHidden();

    await tabs.filter({ hasText: 'Records' }).click();
    await expect(page.locator('.phone-title')).toHaveText('GAD Repository');
    await page.locator('.phone-back').click();
    await expect(page.locator('#dashKpis')).toBeVisible();

    await page.locator('#moreTab').click();
    await page.locator('#moreSheet').getByRole('button', { name: 'Sign Out' }).click();
    await expect(page.locator('#loginForm')).toBeVisible();
    expect(errors).toEqual([]);
  });
}

test('staff: a repository row opens its detail sheet, and Edit works from it', async ({ page }) => {
  await signIn(page, 'staff');
  await page.goto('/repository.php');
  const row = page.locator('#repoTableBody tr').first();
  await expect(row.locator('td.m-title')).toBeVisible();
  await expect(row.locator('.actions-col')).toBeHidden();
  const name = (await row.locator('td.m-title').innerText()).trim();
  await row.click();
  const sheet = page.locator('#rowSheet');
  await expect(sheet).toBeVisible();
  await expect(sheet.getByRole('heading')).toHaveText(name);
  await expect(sheet.locator('.sheet-kv', { hasText: 'Total' })).toBeVisible();
  await sheet.getByRole('button', { name: 'Edit' }).click();
  await expect(sheet).toBeHidden();
  await expect(page.locator('#recordModal')).toBeVisible();
  await expect(page.locator('#recordModalTitle')).toContainText(name);
});

test('staff: DRRM barangay Encode and staffing Edit open from the row sheet', async ({ page }) => {
  await signIn(page, 'staff');
  await page.goto('/drrm.php');
  await page.locator('#drrmMatrixBody tr').first().click();
  await page.locator('#rowSheet').getByRole('button', { name: 'Encode' }).click();
  await expect(page.locator('#drrmBrgyModal')).toBeVisible();

  await page.goto('/internal_office.php');
  await page.locator('#ioTableBody tr').first().click();
  await page.locator('#rowSheet').getByRole('button', { name: 'Edit' }).click();
  await expect(page.locator('#ioEditModal')).toBeVisible();
});

test('no page scrolls sideways from 320 to 430px', async ({ page }) => {
  await signIn(page, 'admin');
  const bad: string[] = [];
  for (const p of PAGES) {
    await page.goto(`/${p}.php`);
    await page.waitForLoadState('networkidle');
    for (let w = 320; w <= 430; w += 10) {
      await page.setViewportSize({ width: w, height: 844 });
      const sw = await page.evaluate(() => document.documentElement.scrollWidth);
      if (sw > w) bad.push(`${p}@${w}: ${sw}`);
    }
    await page.setViewportSize({ width: 390, height: 844 });
  }
  expect(bad).toEqual([]);
});

test('tab bar and header controls are at least 44px', async ({ page }) => {
  await signIn(page, 'admin');
  await page.goto('/repository.php');
  for (const sel of ['.tabbar .tab', '.phone-back']) {
    const boxes = await page.locator(sel).evaluateAll((els) => els.map((e) => e.getBoundingClientRect()).map((b) => Math.min(b.width, b.height)));
    expect(Math.min(...boxes), sel).toBeGreaterThanOrEqual(44);
  }
});
