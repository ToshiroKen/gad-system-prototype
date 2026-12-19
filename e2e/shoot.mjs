// Screenshots every page (and key states) at one width. Usage: node shoot.mjs <width> <outDir> [baseUrl]
import { chromium } from '@playwright/test';
import { mkdirSync } from 'node:fs';

const width = Number(process.argv[2] ?? 390);
const outDir = process.argv[3];
const base = process.argv[4] ?? 'http://127.0.0.1:8097';
const height = width < 600 ? 844 : 900;
mkdirSync(outDir, { recursive: true });

const pages = ['index', 'repository', 'upload', 'drrm', 'internal_office', 'reports', 'admin'];

const browser = await chromium.launch();
try {
  const ctx = await browser.newContext({ viewport: { width, height }, reducedMotion: 'reduce', deviceScaleFactor: 1, isMobile: width < 600, hasTouch: width < 600 });
  const page = await ctx.newPage();
  const shot = async (name, full = true) => page.screenshot({ path: `${outDir}/${name}-${width}.png`, fullPage: full });
  const settle = async () => { await page.waitForLoadState('networkidle'); await page.waitForTimeout(400); };

  await page.goto(`${base}/`);
  await settle();
  await shot('login');

  await page.locator('.demo-btn[data-user="admin"]').click();
  await page.locator('#loginSubmit').click();
  await page.locator('#logoutBtn').waitFor({ state: 'attached' });

  const report = [];
  for (const p of pages) {
    await page.goto(`${base}/${p}.php`);
    await settle();
    const sw = await page.evaluate(() => document.documentElement.scrollWidth);
    report.push(`${p}: scrollWidth=${sw} viewport=${width}`);
    await shot(p);
  }

  // States: menu open (phone), record dialog, staffing dialog, DRRM encode.
  await page.goto(`${base}/repository.php`);
  await settle();
  const toggle = page.locator('#sidebarToggle');
  if (await toggle.isVisible()) { await toggle.click(); await page.waitForTimeout(300); await shot('state-menu', false); await page.keyboard.press('Escape'); }
  const more = page.locator('#moreTab');
  if (await more.isVisible()) { await more.click(); await page.waitForTimeout(300); await shot('state-more', false); await page.keyboard.press('Escape'); }
  await page.locator('#addRecordBtn').click();
  await page.waitForTimeout(300);
  await shot('state-record-dialog', false);
  await page.locator('#cancelRecordModal').click();

  // On a phone a row's buttons sit in its detail sheet: tap the row, then the button.
  const rowAction = async (rowSel, name, sheetShot) => {
    const row = page.locator(rowSel).first();
    const direct = row.getByRole('button', { name });
    if (await direct.isVisible()) { await direct.click(); return; }
    await row.click();
    await page.waitForTimeout(300);
    if (sheetShot) await shot(sheetShot, false);
    await page.locator('#rowSheet').getByRole('button', { name }).click();
  };
  await rowAction('#repoTableBody tr', 'Edit', 'state-row-sheet');
  await page.keyboard.press('Escape');

  await page.goto(`${base}/internal_office.php`);
  await settle();
  await rowAction('#ioTableBody tr', 'Edit');
  await page.waitForTimeout(300);
  await shot('state-io-dialog', false);

  await page.goto(`${base}/drrm.php`);
  await settle();
  await rowAction('#drrmMatrixBody tr', 'Encode');
  await page.waitForTimeout(300);
  await shot('state-drrm-encode', false);

  // 403 as viewer.
  await page.goto(`${base}/index.php`);
  await page.locator('#logoutBtn').evaluate((b) => b.click());
  await page.waitForURL(/index\.php|\/$/);
  await page.locator('.demo-btn[data-user="viewer"]').click();
  await page.locator('#loginSubmit').click();
  await page.locator('#logoutBtn').waitFor({ state: 'attached' });
  await page.goto(`${base}/admin.php`);
  await settle();
  await shot('state-403');
  console.log(report.join('\n'));
} finally {
  await browser.close();
}
