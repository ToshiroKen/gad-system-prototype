import { test, expect } from '@playwright/test';
import path from 'node:path';
import { signIn, expectToast, trackErrors } from './helpers';

const fixture = (name: string): string => path.join(__dirname, '..', 'fixtures', name);

test.beforeEach(async ({ page }) => {
  await signIn(page, 'staff');
  await page.goto('/upload.php?template=02');
  await expect(page.locator('#uploadTemplate')).toHaveValue('02');
});

test('downloads a blank template as .xlsx', async ({ page }) => {
  const item = page.locator('#templateDownloadGrid .template-item').first();
  const [download] = await Promise.all([page.waitForEvent('download'), item.getByRole('link', { name: 'Download .xlsx' }).click()]);
  expect(download.suggestedFilename()).toMatch(/\.xlsx$/);
});

test('validates and commits a correct CSV', async ({ page }) => {
  const errors = trackErrors(page);
  await page.locator('#uploadYear').fill('2026');
  await page.locator('#uploadFile').setInputFiles(fixture('template02-valid.csv'));
  await expect(page.locator('#commitBtn')).toBeDisabled();
  await page.locator('#validateBtn').click();
  await expect(page.locator('#validationBadge')).toHaveText('PASSED VALIDATION');
  await expect(page.locator('#validationPreviewBody tr').first()).toBeVisible();
  await expect(page.locator('#commitBtn')).toBeEnabled();
  await page.locator('#commitBtn').click();
  await expectToast(page, /import|commit|saved/i);
  await expect(page.locator('#uploadHistoryBody tr').first()).toContainText('template02-valid.csv');
  expect(errors).toEqual([]);
});

test('rejects a negative number with a row-level reason and blocks commit', async ({ page }) => {
  await page.locator('#uploadFile').setInputFiles(fixture('template02-negative.csv'));
  await page.locator('#validateBtn').click();
  await expect(page.locator('#validationBadge')).toHaveText('FAILED VALIDATION');
  const errRow = page.locator('#validationErrorsBody tr').first();
  await expect(errRow).toContainText('Row 8');
  await expect(errRow).toContainText('cannot be negative (got -5)');
  await expect(errRow).not.toContainText('Invalid integer');
  await expect(page.locator('#commitBtn')).toBeDisabled();
});

test('rejects an unknown barangay row', async ({ page }) => {
  await page.locator('#uploadFile').setInputFiles(fixture('template02-unknown-barangay.csv'));
  await page.locator('#validateBtn').click();
  await expect(page.locator('#validationBadge')).toHaveText('FAILED VALIDATION');
  await expect(page.locator('#validationErrorsBody')).toContainText("Unknown Legazpi Barangay: 'Barangay Nowhere'");
  await expect(page.locator('#commitBtn')).toBeDisabled();
});

test('validating with no file says what to do', async ({ page }) => {
  await page.locator('#validateBtn').click();
  await expectToast(page, 'Please choose an .xlsx or .csv file first.');
});
