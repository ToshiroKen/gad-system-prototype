// Lists elements wider than the viewport on each page. Usage: node overflow.mjs <width> [baseUrl] [pages]
import { chromium } from '@playwright/test';

const width = Number(process.argv[2] ?? 390);
const base = process.argv[3] ?? 'http://127.0.0.1:8097';
const pages = (process.argv[4] ?? 'index,repository,upload,drrm,internal_office,reports,admin').split(',');
const browser = await chromium.launch();
try {
  const ctx = await browser.newContext({ viewport: { width, height: 844 }, isMobile: true, hasTouch: true });
  const page = await ctx.newPage();
  await page.goto(`${base}/`);
  await page.locator('.demo-btn[data-user="admin"]').click();
  await page.locator('#loginSubmit').click();
  await page.locator('#logoutBtn').waitFor({ state: 'attached' });
  let bad = 0;
  for (const p of pages) {
    await page.goto(`${base}/${p}.php`);
    await page.waitForLoadState('networkidle');
    const r = await page.evaluate((vw) => {
      const sw = document.documentElement.scrollWidth;
      const offenders = [];
      for (const el of document.querySelectorAll('body *')) {
        const b = el.getBoundingClientRect();
        if (b.width === 0) continue;
        let clipped = false;
        for (let a = el.parentElement; a && a !== document.body; a = a.parentElement) {
          const ox = getComputedStyle(a).overflowX;
          if (ox !== 'visible' && ox !== 'clip' ) { clipped = true; break; }
        }
        if (!clipped && b.right > vw + 1) offenders.push(`${el.tagName.toLowerCase()}#${el.id}.${[...el.classList].join('.')} right=${Math.round(b.right)}`);
      }
      return { sw, offenders: offenders.filter((o) => !o.includes("tab")).slice(0, 8) };
    }, width);
    if (r.sw > width) bad++;
    console.log(`${p}: scrollWidth=${r.sw}${r.offenders.length ? ' :: ' + r.offenders.join(' | ') : ''}`);
  }
  console.log(`pages with sideways scroll at ${width}: ${bad}`);
  process.exitCode = bad ? 1 : 0;
} finally {
  await browser.close();
}
