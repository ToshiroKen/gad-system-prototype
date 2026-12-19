import { test, expect } from '@playwright/test';
import { signIn, api, expectToast, trackErrors } from './helpers';

test('viewer: searches and filters the repository, read-only', async ({ page }) => {
  const errors = trackErrors(page);
  await signIn(page, 'viewer');
  await page.goto('/repository.php');
  const rows = page.locator('#repoTableBody tr');
  await expect(rows.first().locator('td').first()).toHaveText(/20\d\d/);
  await expect(page.locator('#addRecordBtn')).toHaveCount(0);
  await expect(rows.first().getByRole('button')).toHaveCount(0);

  const total = await page.locator('#sumRecords').innerText();
  const firstCat = await page.locator('#filterCategory option').nth(1).getAttribute('value');
  await page.locator('#filterCategory').selectOption(firstCat ?? '');
  await expect(page.locator('#sumRecords')).not.toHaveText(total);
  await expect(rows.first().locator('code')).toHaveText(firstCat ?? '');

  await page.locator('#filterSearch').fill('zzzz-no-such-barangay');
  await page.locator('#repoFilterForm').evaluate((f) => (f as HTMLFormElement).requestSubmit());
  await expect(page.locator('#repoTableBody .empty-cell')).toHaveText('No matching GAD records found.');
  await page.locator('#resetFilterBtn').click();
  await expect(page.locator('#sumRecords')).toHaveText(total);
  expect(errors).toEqual([]);
});

test('staff: adds, edits and deletes a record', async ({ page }) => {
  const errors = trackErrors(page);
  await signIn(page, 'staff');
  await page.goto('/repository.php');
  await expect(page.locator('#repoTableBody tr').first().locator('td').first()).toHaveText(/20\d\d/);

  // Add a Q4 2025 record (a slot the sample data leaves empty) so the row is easy to find.
  await page.locator('#addRecordBtn').click();
  await expect(page.locator('#recordModal')).toBeVisible();
  await page.locator('#recCategory').selectOption({ index: 0 });
  const brgyLabel = (await page.locator('#recBarangay option').nth(5).innerText()).trim();
  await page.locator('#recBarangay').selectOption({ index: 5 });
  await page.locator('#recYear').fill('2025');
  await page.locator('#recPeriod').selectOption('Q4');
  await page.locator('#recFemale').fill('41');
  await page.locator('#recRemarks').fill('e2e record');
  await page.locator('#recordForm button[type="submit"]').click();
  await expectToast(page, /saved|updated|record/i);
  await expect(page.locator('#recordModal')).toBeHidden();

  await page.locator('#filterYear').selectOption('2025');
  await page.locator('#filterSearch').fill(brgyLabel.replace(/^\d+\s*-\s*/, ''));
  await page.locator('#repoFilterForm').evaluate((f) => (f as HTMLFormElement).requestSubmit());
  const row = page.locator('#repoTableBody tr', { hasText: 'Q4' }).filter({ hasText: brgyLabel }).first();
  await expect(row).toBeVisible();
  await expect(row.locator('td').nth(5)).toHaveText('41');

  // Edit it.
  await row.getByRole('button', { name: 'Edit' }).click();
  await expect(page.locator('#recFemale')).toHaveValue('41');
  await page.locator('#recFemale').fill('42');
  await page.locator('#recordForm button[type="submit"]').click();
  await expectToast(page, /saved|updated|record/i);
  await expect(row.locator('td').nth(5)).toHaveText('42');

  // Delete it.
  page.once('dialog', (d) => d.accept());
  await row.getByRole('button', { name: 'Del' }).click();
  await expectToast(page, 'Record deleted.');
  await expect(page.locator('#repoTableBody tr', { hasText: 'Q4' }).filter({ hasText: brgyLabel })).toHaveCount(0);
  expect(errors).toEqual([]);
});

test('a negative count is refused with a message that says why', async ({ page }) => {
  await signIn(page, 'staff');
  await page.goto('/repository.php');
  const res = await api(page, 'api/records.php', {
    method: 'POST',
    body: { barangay_id: 1, subcategory_id: 1, calendar_year: 2026, reporting_period: 'Annual', male_count: -5, female_count: 1, non_binary_count: 0 },
  });
  expect(res.status).toBe(422);
  expect(String(res.data.error)).toContain('Male count cannot be negative (got -5)');
});
