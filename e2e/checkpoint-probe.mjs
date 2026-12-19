// Probe: can a headed Chromium pass the Vercel Security Checkpoint on the hosted demo?
import { chromium } from '@playwright/test';

const url = process.argv[2] ?? 'https://gad-system-prototype-demo.vercel.app/';
const browser = await chromium.launch({ headless: false, args: ['--disable-blink-features=AutomationControlled'] });
try {
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  await page.goto(url, { waitUntil: 'domcontentloaded' });
  for (let i = 0; i < 12; i++) {
    const hasLogin = await page.locator('#loginForm').count();
    if (hasLogin) { console.log(`passed after ${i * 2}s`); break; }
    await page.waitForTimeout(2000);
  }
  console.log('title:', await page.title());
  console.log('body:', (await page.locator('body').innerText()).slice(0, 120).replace(/\n/g, ' | '));
} finally {
  await browser.close();
}
