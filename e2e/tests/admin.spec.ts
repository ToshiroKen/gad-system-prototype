import { test, expect } from '@playwright/test';
import { signIn, api, isDemoLocked, trackErrors } from './helpers';

test.beforeEach(async ({ page }) => {
  await signIn(page, 'admin');
  await page.goto('/admin.php');
  await expect(page.locator('#usersTableBody tr').first()).not.toContainText('Loading');
});

test('lists users and the audit trail', async ({ page }) => {
  const errors = trackErrors(page);
  await expect(page.locator('#usersTableBody')).toContainText('admin');
  await expect(page.locator('#usersTableBody')).toContainText('staff');
  await expect(page.locator('#usersTableBody')).toContainText('viewer');
  await expect(page.locator('#statRepo')).toHaveText(/^\d[\d,]*$/);
  // Signing in writes an audit row, so the trail is never empty here.
  await expect(page.locator('#auditLogsBody tr').first().locator('code')).toBeVisible();
  await expect(page.locator('#auditLogsBody')).toContainText('LOGIN');
  expect(errors).toEqual([]);
});

test('downloads SQL and JSON backups', async ({ page }) => {
  for (const [name, ext] of [['Download SQL Dump (.sql)', '.sql'], ['Download JSON Snapshot (.json)', '.json']] as const) {
    const [dl] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name }).click()]);
    expect(dl.suggestedFilename().endsWith(ext)).toBe(true);
  }
});

test('every demo-locked control is disabled and says why', async ({ page }) => {
  test.skip(!(await isDemoLocked(page)), 'demo lock is off (MySQL path)');
  const locked = ['#newUserBtn', '#restoreSubmitBtn', '#openCleanupBtn'];
  for (const sel of locked) {
    const btn = page.locator(sel);
    await expect(btn).toBeDisabled();
    await expect(btn).toHaveAttribute('title', 'Disabled in the demo');
    await expect(btn.locator('xpath=..').locator('.lock-note')).toHaveText('Disabled in the demo');
  }
  const userRows = page.locator('#usersTableBody tr');
  const n = await userRows.count();
  for (let i = 0; i < n; i++) {
    const r = userRows.nth(i);
    await expect(r.locator('select')).toBeDisabled();
    await expect(r.locator('select')).toHaveAttribute('title', 'Disabled in the demo');
    await expect(r.getByRole('button')).toBeDisabled();
    await expect(r.locator('.lock-note')).toHaveText('Disabled in the demo');
  }
});

test('the server refuses locked actions with the same reason', async ({ page }) => {
  test.skip(!(await isDemoLocked(page)), 'demo lock is off (MySQL path)');
  const calls: Array<[string, Record<string, unknown>]> = [
    ['api/users.php', { action: 'create', username: 'e2e_x', role: 'viewer', full_name: 'E2E', password: 'Abcdefgh1!' }],
    ['api/users.php', { action: 'toggle_active', user_id: 2 }],
    ['api/users.php', { action: 'update_role', user_id: 2, role: 'admin' }],
    ['api/users.php', { action: 'reset_password', user_id: 2, password: 'Abcdefgh1!' }],
    ['api/backup.php', { action: 'cleanup_sample_data', confirm: 'CLEANUP' }],
  ];
  for (const [url, body] of calls) {
    const res = await api(page, url, { method: 'POST', body });
    expect(res.status, `${url} ${String(body.action)}`).toBe(403);
    expect(res.data.demo_locked).toBe(true);
    expect(String(res.data.error)).toContain('Disabled in the demo');
  }
});
