import { test, expect } from '@playwright/test';
import { signIn, api, expectToast, trackErrors } from './helpers';

test('viewer: DRRM and Internal Office are read-only', async ({ page }) => {
  const errors = trackErrors(page);
  await signIn(page, 'viewer');
  await page.goto('/drrm.php');
  await expect(page.locator('#drrmMatrixBody tr').first().locator('td').first()).not.toHaveText(/Loading/);
  await expect(page.locator('#newEventBtn')).toHaveCount(0);
  await expect(page.locator('#drrmMatrixBody').getByRole('button')).toHaveCount(0);

  await page.goto('/internal_office.php');
  await expect(page.locator('#ioTableBody tr').first().locator('td').first()).not.toHaveText(/Loading/);
  await expect(page.locator('#ioTableBody').getByRole('button')).toHaveCount(0);
  expect(errors).toEqual([]);
});

test('staff: creates and edits a disaster event, then encodes a barangay', async ({ page }) => {
  const errors = trackErrors(page);
  await signIn(page, 'staff');
  await page.goto('/drrm.php');
  await expect(page.locator('#drrmEventSelect option').first()).toBeAttached();

  const name = `E2E Typhoon ${Date.now()}`;
  await page.locator('#newEventBtn').click();
  await page.locator('#evName').fill(name);
  await page.locator('#evDate').fill('2026-11-02');
  await page.locator('#drrmEventForm button[type="submit"]').click();
  await expectToast(page, /event/i);
  await expect(page.locator('#drrmEventSelect option:checked')).toContainText(name);

  await page.locator('#editEventBtn').click();
  await expect(page.locator('#evName')).toHaveValue(name);
  await page.locator('#evAlert').fill('Signal No. 2');
  await page.locator('#drrmEventForm button[type="submit"]').click();
  await expectToast(page, /event/i);
  await expect(page.locator('#eventMetaBar')).toContainText('Signal No. 2');

  const row = page.locator('#drrmMatrixBody tr').first();
  await row.getByRole('button', { name: 'Encode' }).click();
  await expect(page.locator('#drrmBrgyModal')).toBeVisible();
  await page.locator('#drrmModalRows tr').first().locator('.drrm-f').fill('12');
  await page.locator('#drrmBrgyForm button[type="submit"]').click();
  await expectToast(page, 'Barangay DRRM SADD indicators saved.');
  await expect(page.locator('#drrmBrgyModal')).toBeHidden();
  expect(errors).toEqual([]);
});

test('staff: a negative DRRM count names the indicator', async ({ page }) => {
  await signIn(page, 'staff');
  await page.goto('/drrm.php');
  const events = await api(page, 'api/drrm.php');
  const ev = (events.data.events as Array<{ id: number }>)[0];
  const ind = (events.data.indicators as Array<{ name: string }>)[0];
  const res = await api(page, 'api/drrm.php', {
    method: 'POST',
    body: { action: 'save_barangay_batch', event_id: ev.id, barangay_id: 1, items: { [ind.name]: { male: -3, female: 0, nb: 0 } } },
  });
  expect(res.status).toBe(422);
  expect(String(res.data.error)).toBe(`${ind.name} (Male) cannot be negative (got -3). Enter 0 or a positive whole number.`);
});

test('staff: edits a department staffing complement', async ({ page }) => {
  const errors = trackErrors(page);
  await signIn(page, 'staff');
  await page.goto('/internal_office.php');
  await expect(page.locator('#ioTableBody tr').first().getByRole('button', { name: 'Edit' })).toBeVisible();
  // Pin the department by name: the table can re-sort after a save.
  const deptName = (await page.locator('#ioTableBody tr').first().locator('td').nth(1).locator('strong').innerText()).trim();
  const row = page.locator('#ioTableBody tr').filter({ hasText: deptName }).first();
  await row.getByRole('button', { name: 'Edit' }).click();
  await expect(page.locator('#ioEditModal')).toBeVisible();
  const before = Number(await page.locator('#f_jo_female').inputValue());
  await page.locator('#f_jo_female').fill(String(before + 1));
  // The table reloads after the save; wait for that GET so the next Edit reads fresh data.
  const reloaded = page.waitForResponse((r) => r.url().includes('api/internal_office.php') && r.request().method() === 'GET');
  await page.locator('#ioEditForm button[type="submit"]').click();
  await expectToast(page, /saved|updated|staffing/i);
  await expect(page.locator('#ioEditModal')).toBeHidden();
  await reloaded;

  await row.getByRole('button', { name: 'Edit' }).click();
  await expect(page.locator('#f_jo_female')).toHaveValue(String(before + 1));
  await page.locator('#cancelIoModal').click();
  expect(errors).toEqual([]);
});
