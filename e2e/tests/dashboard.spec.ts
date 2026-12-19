import { test, expect } from '@playwright/test';
import { signIn, trackErrors, type Role } from './helpers';

for (const role of ['admin', 'staff', 'viewer'] as Role[]) {
  test(`${role}: dashboard loads figures, charts and recent uploads`, async ({ page }) => {
    const errors = trackErrors(page);
    await signIn(page, role);
    await expect(page.locator('#kpiGrandTotal')).toHaveText(/^\d[\d,]*$/);
    await expect(page.locator('#kpiMale')).toHaveText(/^\d[\d,]*$/);
    await expect(page.locator('#ioDeptCount')).toHaveText(/^\d+ \/ \d+$/);
    await expect(page.locator('#categoryBarChart')).not.toBeEmpty();
    await expect(page.locator('#topBarangaysChart')).not.toBeEmpty();
    await expect(page.locator('#recentUploadsBody tr').first()).toBeVisible();

    // Changing the year reloads the figures without errors.
    const years = await page.locator('#dashYearSelect option').evaluateAll((o) => o.map((x) => (x as HTMLOptionElement).value));
    if (years.length > 1) {
      await page.locator('#dashYearSelect').selectOption(years[1]);
      await expect(page.locator('#kpiGrandTotal')).toHaveText(/^\d[\d,]*$/);
    }
    expect(errors).toEqual([]);
  });
}
