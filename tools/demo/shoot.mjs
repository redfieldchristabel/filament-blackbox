// Screenshots for the README and the plugin directory cover.
// Needs the demo running (tools/demo/run.sh) and Playwright with Chromium:
//   npm i -D playwright && npx playwright install chromium   (or set PLAYWRIGHT=/path/to/playwright/index.mjs)
// Usage: node tools/demo/shoot.mjs   -> raw shots in tools/demo/shots/, then tools/demo/finish.sh
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const { chromium } = await import(process.env.PLAYWRIGHT || 'playwright');
const here = path.dirname(fileURLToPath(import.meta.url));
const out = path.join(here, 'shots');
const base = process.env.DEMO_URL || 'http://127.0.0.1:8765';
fs.mkdirSync(out, { recursive: true });

const browser = await chromium.launch();

async function session({ dark = false, width = 1440, height = 900, video = false } = {}) {
  const ctx = await browser.newContext({
    viewport: { width, height },
    deviceScaleFactor: video ? 1 : 2,
    colorScheme: dark ? 'dark' : 'light',
    ...(video ? { recordVideo: { dir: out, size: { width, height } } } : {}),
  });
  await ctx.addInitScript((t) => localStorage.setItem('theme', t), dark ? 'dark' : 'light');
  const page = await ctx.newPage();
  page.setDefaultTimeout(60000);
  await page.goto(base + '/admin/login');
  await page.fill('input[type=email]', 'aisha@example.test');
  await page.fill('input[type=password]', 'password');
  await page.click('button[type=submit]');
  await page.waitForURL((u) => !u.pathname.endsWith('/login'));
  return { ctx, page };
}

async function settle(page) {
  await page.waitForLoadState('networkidle');
  await page.evaluate(() => Promise.all([...document.images].map((i) => i.complete ? 0 : new Promise((r) => { i.onload = i.onerror = r; }))));
  await page.waitForTimeout(600);
}

async function openSlideOver(page, title = 'Q3 pricing update') {
  await page.goto(base + '/admin/posts');
  await settle(page);
  const row = page.locator('tr', { hasText: title }).first();
  await row.getByRole('button', { name: 'Blackbox' }).click();
  await page.locator('.fi-modal-slide-over-window, .fi-modal-window').first().waitFor({ state: 'visible' });
  await settle(page);
}

// 1. Blackbox page: the whole timeline with filters.
{
  const { ctx, page } = await session();
  await page.goto(base + '/admin/blackbox');
  await settle(page);
  await page.screenshot({ path: path.join(out, 'page.png') });

  // 3. One updated audit, old vs new: the edit that changed title, status and body.
  const card = page.locator('[wire\\:key^="audit-row-"]').first();
  await card.scrollIntoViewIfNeeded();
  const more = card.getByText(/show more/i).first();
  if (await more.count()) { await more.click(); await page.waitForTimeout(500); }
  await card.screenshot({ path: path.join(out, 'diff.png') });

  // 4. Revert confirmation with its preview.
  await card.getByRole('button', { name: 'Revert' }).first().click();
  await page.locator('.fi-modal-window').last().waitFor({ state: 'visible' });
  await settle(page);
  await page.screenshot({ path: path.join(out, 'revert.png') });
  await ctx.close();
}

// 2. Slide-over on a resource table.
{
  const { ctx, page } = await session();
  await openSlideOver(page);
  await page.screenshot({ path: path.join(out, 'slideover.png') });
  await ctx.close();
}

// 5. Dark mode.
{
  const { ctx, page } = await session({ dark: true });
  await openSlideOver(page);
  await page.screenshot({ path: path.join(out, 'dark.png') });
  await ctx.close();
}

// 6. Cover: exactly 1280x720 (shot at 2x, scaled down by finish.sh).
{
  const { ctx, page } = await session({ width: 1280, height: 720 });
  await openSlideOver(page);
  await page.screenshot({ path: path.join(out, 'cover.png') });
  await ctx.close();
}

// 7. Short clip for the animated preview: open the slide-over, scroll its timeline.
{
  const { ctx, page } = await session({ width: 1280, height: 800, video: true });
  await page.goto(base + '/admin/posts');
  await settle(page);
  await page.waitForTimeout(900);
  const row = page.locator('tr', { hasText: 'Q3 pricing update' }).first();
  await row.getByRole('button', { name: 'Blackbox' }).hover();
  await page.waitForTimeout(500);
  await row.getByRole('button', { name: 'Blackbox' }).click();
  await page.locator('.fi-modal-slide-over-window, .fi-modal-window').first().waitFor({ state: 'visible' });
  await settle(page);
  await page.waitForTimeout(1200);
  const panel = page.locator('.fi-modal-slide-over-window .fi-modal-content, .fi-modal-window .fi-modal-content').first();
  for (let i = 0; i < 6; i++) { await panel.evaluate((el) => el.scrollBy({ top: 180, behavior: 'smooth' })); await page.waitForTimeout(650); }
  await page.waitForTimeout(900);
  const v = page.video();
  await ctx.close();
  fs.renameSync(await v.path(), path.join(out, 'clip.webm'));
}

await browser.close();
console.log('SHOTS_OK', fs.readdirSync(out).join(' '));
