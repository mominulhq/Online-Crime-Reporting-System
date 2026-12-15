// Captures the README screenshots from a running instance with the demo data.
//   npm install --no-save playwright && npx playwright install chromium
//   BASE_URL=http://localhost:8080 node tests/screenshots.mjs
import { chromium } from 'playwright';

const BASE = process.env.BASE_URL || 'http://localhost:8080';
const OUT = new URL('../docs/screenshots/', import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1');

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1 });

async function shot(name, url, { full = false, wait = 600 } = {}) {
    await page.goto(BASE + url, { waitUntil: 'networkidle' });
    await page.waitForTimeout(wait);
    await page.screenshot({ path: OUT + name + '.png', fullPage: full });
    console.log('saved', name);
}

await shot('home', '/index.php', { full: true });
await shot('statistics', '/statistics.php', { full: true, wait: 1200 });
await shot('report-form', '/report.php?category=general_crime', { full: true });

await page.goto(BASE + '/login.php');
await page.fill('#email', 'admin@ocrs.test');
await page.fill('#password', 'Admin@1234');
await Promise.all([page.waitForNavigation(), page.click('button[type=submit]')]);
await shot('dashboard', '/dashboard/index.php', { full: true, wait: 1200 });
await shot('reports', '/dashboard/reports.php');
await page.goto(BASE + '/dashboard/reports.php?status=resolved');
const href = await page.getAttribute('.report-table tbody tr:first-child a', 'href');
await shot('case', href.replace(/^.*?\/dashboard/, '/dashboard'), { full: true });
const code = (await page.textContent('h1.dash-title')).replace('Report ', '').trim();
await shot('tracking', '/track.php?code=' + code, { full: true });

await browser.close();
