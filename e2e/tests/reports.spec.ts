import { test, expect } from '@playwright/test';
import { signIn, trackErrors } from './helpers';

test('viewer: every report previews, prints, and exports xlsx and csv', async ({ page }) => {
  const errors = trackErrors(page);
  await signIn(page, 'viewer');
  await page.goto('/reports.php');
  // Stub the print dialog and count calls.
  await page.evaluate(() => { (window as unknown as { __prints: number }).__prints = 0; window.print = () => { (window as unknown as { __prints: number }).__prints++; }; });

  const types = await page.locator('#repType option').evaluateAll((o) => o.map((x) => (x as HTMLOptionElement).value));
  expect(types).toEqual(expect.arrayContaining(['executive_summary', 'repository', 'drrm', 'internal_office']));

  for (const type of types) {
    await page.locator('#repType').selectOption(type);
    await expect(page.locator('#repMeta')).toContainText('Rows:');
    await expect(page.locator('#repTbody tr').first()).toBeVisible();
    await expect(page.locator('#repTbody .empty-cell')).toHaveCount(0);

    for (const [btn, ext] of [['#exportXlsxBtn', 'xlsx'], ['#exportCsvBtn', 'csv']] as const) {
      const [dl] = await Promise.all([page.waitForEvent('download'), page.locator(btn).click()]);
      expect(dl.suggestedFilename()).toBe(`Legazpi_GAD_${type}_2026.${ext}`);
    }
  }
  await page.locator('#printReportBtn').click();
  expect(await page.evaluate(() => (window as unknown as { __prints: number }).__prints)).toBe(1);
  expect(errors).toEqual([]);
});

test('repository report shows the year as 2026, not 2,026', async ({ page }) => {
  await signIn(page, 'viewer');
  await page.goto('/reports.php?type=repository');
  await expect(page.locator('#repThead th', { hasText: 'Year' })).toBeVisible();
  await expect(page.locator('#repTbody tr').first()).toBeVisible();
  const yearIdx = await page.locator('#repThead th').evaluateAll((ths) => ths.findIndex((t) => t.textContent === 'Year'));
  expect(yearIdx).toBeGreaterThan(-1);
  const cell = page.locator('#repTbody tr').first().locator('td').nth(yearIdx);
  await expect(cell).toHaveText('2026');
  const yearCells = await page.locator(`#repTbody tr td:nth-child(${yearIdx + 1})`).allInnerTexts();
  expect(yearCells.filter((t) => t.includes(','))).toEqual([]);
});
