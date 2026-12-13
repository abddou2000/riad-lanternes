// Accessibilité : axe-core (WCAG 2.1 A/AA) sur chaque page publique, FR/EN, sombre/clair, + admin.
// Usage : IDS_FILE=/tmp/ids.json ADMIN_EMAIL=… ADMIN_PASSWORD=… node tests/e2e/a11y.mjs
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
const BASE = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const IDS = JSON.parse(fs.readFileSync(process.env.IDS_FILE, 'utf8'));
const browser = await chromium.launch({ executablePath: process.env.CHROME });
const found = {};
const note = (where, v) => { for (const x of v) { const k = x.id; (found[k] ??= { impact: x.impact, help: x.help, where: new Set(), nodes: new Set() }); found[k].where.add(where); x.nodes.slice(0, 40).forEach(n => found[k].nodes.add(n.target.join(' ') + ' :: ' + (n.failureSummary || '').split('\n')[1]?.trim())); } };
const scan = async (page, where) => {
  await page.evaluate(() => document.querySelectorAll('.rv').forEach(e => e.classList.add('in')));
  await page.waitForTimeout(300);
  const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
  note(where, r.violations);
};
const paths = (en) => {
  const p = en ? '/en' : '';
  const m = en ? { rooms: '/rooms', table: '/dining', exp: '/experiences', explore: '/explore', infos: '/info', book: '/book' } : { rooms: '/chambres', table: '/table', exp: '/experiences', explore: '/explorer', infos: '/infos', book: '/reserver' };
  return [p + '/page-introuvable', p || '/', p + m.rooms, `${p}${m.rooms}/${'nouara'}`, p + m.table, p + m.exp, `${p}${m.exp}/${'hammam-prive'}`, p + m.explore, p + m.infos, p + m.book];
};
for (const theme of ['dark', 'light']) for (const en of [false, true]) {
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  await ctx.addInitScript(t => localStorage.setItem('site-theme', t), theme);
  const page = await ctx.newPage();
  for (const u of paths(en)) { const r = await page.goto(BASE + u, { waitUntil: 'networkidle' }); if (r.status() !== (u.endsWith('/page-introuvable') ? 404 : 200)) { console.log('HTTP', r.status(), u); continue; } await scan(page, `${theme} ${u}`); }
  await ctx.close();
}
// admin
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } }); const page = await ctx.newPage();
await page.goto(BASE + '/admin/login', { waitUntil: 'networkidle' }); await scan(page, 'admin login');
await page.fill('input[type=email]', process.env.ADMIN_EMAIL); await page.fill('input[type=password]', process.env.ADMIN_PASSWORD);
await page.click('button[type=submit]'); await page.waitForURL(/\/admin$/);
for (const u of ['/admin', '/admin/planning', '/admin/bookings', '/admin/bookings/create', '/admin/rooms', '/admin/guests', '/admin/guests/create']) { const r = await page.goto(BASE + u, { waitUntil: 'networkidle' }); if (r.status() === 200) await scan(page, 'admin ' + u); else console.log('HTTP', r.status(), u); }
await browser.close();
const out = Object.entries(found).map(([id, f]) => ({ id, impact: f.impact, help: f.help, pages: f.where.size, where: [...f.where].slice(0, 6), examples: [...f.nodes] }));
fs.writeFileSync(process.env.OUT ?? '/tmp/a11y.json', JSON.stringify(out, null, 1));
console.log(out.length ? out.map(o => `${o.impact} ${o.id} (${o.pages} pages) ${o.help}`).join('\n') : '0 violation');
