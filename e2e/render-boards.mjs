// Renders each .board .phone in proposed.html to <outDir>/<id>.png. Usage: node render-boards.mjs <html> <outDir>
import { chromium } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const [html, outDir] = process.argv.slice(2);
mkdirSync(outDir, { recursive: true });
const browser = await chromium.launch();
try {
  const page = await browser.newPage({ viewport: { width: 1800, height: 1000 } });
  await page.goto(pathToFileURL(html).href);
  await page.evaluate(() => document.fonts.ready);
  const ids = await page.locator('.board').evaluateAll((els) => els.map((e) => e.id));
  for (const id of ids) {
    await page.locator(`#${id} .phone`).screenshot({ path: `${outDir}/${id}.png` });
  }
  console.log(`rendered ${ids.length}: ${ids.join(', ')}`);
} finally {
  await browser.close();
}
