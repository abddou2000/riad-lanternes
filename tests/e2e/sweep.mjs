// Balayage écran par écran : chaque page du site (FR/EN, PC/mobile) et chaque écran de l'admin.
// Vérifie : statut HTTP, erreurs JS/console, requêtes en erreur, images cassées, débordement mobile. Capture chaque écran.
import { chromium } from 'playwright';
import fs from 'node:fs';
const BASE = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const OUT = process.env.SHOTS_DIR ?? '/tmp/sweep';
const IDS = JSON.parse(fs.readFileSync(process.env.IDS_FILE, 'utf8'));
const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const issues = []; let checked = 0;
const day = (n) => new Date(Date.now() + n * 864e5).toISOString().slice(0, 10);

async function check(page, url, label, { mobile = false, expect = 200 } = {}) {
  const errs = [];
  const onErr = (e) => errs.push('JS ' + e.message);
  const onCon = (m) => m.type() === 'error' && !(expect !== 200 && m.text().includes(`status of ${expect}`)) && errs.push('console ' + m.text().slice(0, 160));
  const onRes = (r) => r.status() >= 400 && r.status() !== expect && !r.url().includes('favicon') && errs.push(`${r.status()} ${r.url().replace(BASE, '')}`);
  page.on('pageerror', onErr); page.on('console', onCon); page.on('response', onRes);
  let status = 0;
  try {
    const res = await page.goto(BASE + url, { waitUntil: 'networkidle', timeout: 30000 });
    status = res?.status() ?? 0;
    await page.waitForTimeout(400);
    if (status !== expect) errs.push('HTTP ' + status);
    const broken = await page.evaluate(() => [...document.images].filter(i => i.complete && i.naturalWidth === 0 && i.src && !i.src.startsWith('data:')).map(i => i.src));
    broken.forEach(b => errs.push('image cassée ' + b.replace(location.origin, '')));
    if (mobile) {
      const [sw, iw] = await page.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
      if (sw > iw + 1) errs.push(`débordement horizontal ${sw}>${iw}`);
    }
    const isHtml = (await page.evaluate(() => document.contentType)) === 'text/html';
    const txt = isHtml ? await page.locator('body').innerText() : '';
    if (/Whoops|Server Error|ErrorException|Undefined (variable|array key)/.test(txt)) errs.push('page d’erreur Laravel');
    await page.screenshot({ path: `${OUT}/${label}.png`, fullPage: !mobile });
  } catch (e) { errs.push('exception ' + e.message.slice(0, 200)); }
  page.off('pageerror', onErr); page.off('console', onCon); page.off('response', onRes);
  checked++;
  if (errs.length) issues.push({ label, url, errs: [...new Set(errs)] });
}

const b0 = IDS.b[0];
const site = (en) => {
  const p = en ? '/en' : '';
  const m = en ? { rooms: '/rooms', table: '/dining', explore: '/explore', infos: '/info', legal: '/legal-notice', privacy: '/privacy', book: '/book', details: '/book/details', booking: '/booking', print: 'print' }
               : { rooms: '/chambres', table: '/table', explore: '/explorer', infos: '/infos', legal: '/mentions-legales', privacy: '/confidentialite', book: '/reserver', details: '/reserver/coordonnees', booking: '/reservation', print: 'imprimer' };
  const q = `check_in=${day(60)}&nights=2&adults=2`;
  return [
    [p || '/', 'accueil'], [p + m.rooms, 'chambres'], ...IDS.rooms.map(s => [`${p}${m.rooms}/${s}`, 'chambre-' + s]),
    [p + m.table, 'table'], [p + '/experiences', 'experiences'], ...IDS.x.map(s => [`${p}/experiences/${s}`, 'exp-' + s]),
    [p + m.explore, 'explorer'], [p + m.infos, 'infos'], [p + m.legal, 'mentions'], [p + m.privacy, 'confidentialite'],
    [p + m.book, 'reserver-vide'], [`${p}${m.book}?${q}`, 'reserver-resultats'], [`${p}${m.details}?${q}&room=${IDS.rooms[1]}`, 'coordonnees'],
    [`${p}${m.booking}/${b0.reference}?t=${b0.public_token}`, 'confirmation'], [`${p}${m.booking}/${b0.reference}/${m.print}?t=${b0.public_token}`, 'imprimable'],
  ];
};

for (const [vp, tag, mobile] of [[{ width: 1440, height: 900 }, 'pc', false], [{ width: 820, height: 1180 }, 'tablette', true], [{ width: 390, height: 844 }, 'mobile', true]]) {
  for (const en of [false, true]) {
    const ctx = await browser.newContext({ viewport: vp });
    if (process.env.THEME) await ctx.addInitScript(t => localStorage.setItem('site-theme', t), process.env.THEME); // THEME=light : balayage en mode clair
    const page = await ctx.newPage();
    for (const [u, l] of site(en)) await check(page, u, `site-${en ? 'en' : 'fr'}-${tag}-${l}`, { mobile });
    await check(page, en ? '/en/page-introuvable' : '/page-introuvable', `site-${en ? 'en' : 'fr'}-${tag}-404`, { mobile, expect: 404 });
    await ctx.close();
  }
}
for (const u of ['/sitemap.xml', '/robots.txt']) { const ctx = await browser.newContext(); await check(await ctx.newPage(), u, 'seo-' + u.slice(1)); await ctx.close(); }

// Admin
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } }); const page = await ctx.newPage();
await page.goto(BASE + '/admin/login'); await page.screenshot({ path: `${OUT}/admin-login.png` });
await page.fill('input[type=email]', process.env.ADMIN_EMAIL); await page.fill('input[type=password]', process.env.ADMIN_PASSWORD);
await page.click('button[type=submit]'); await page.waitForURL('**/admin');
const A = [
  ['/admin', 'tableau-de-bord'], ['/admin/planning', 'planning'],
  ['/admin/bookings', 'reservations'], ['/admin/bookings/create', 'reservation-nouvelle'], ...IDS.b.slice(0, 3).map(x => [`/admin/bookings/${x.id}`, 'reservation-' + x.id]),
  ['/admin/experience-bookings', 'exp-reservees'], ['/admin/guests', 'clients'], ['/admin/guests/create', 'client-nouveau'], [`/admin/guests/${IDS.guest}/edit`, 'client-modifier'],
  ['/admin/calendriers', 'synchro'], ['/admin/calendriers/create', 'synchro-nouveau'],
  ['/admin/rooms', 'chambres'], ['/admin/rooms/create', 'chambre-nouvelle'], ...IDS.rooms.slice(0, 2).map(s => [`/admin/rooms/${s}/edit`, 'chambre-' + s]),
  ['/admin/room-blocks', 'blocages'], ['/admin/room-blocks/create', 'blocage-nouveau'],
  ['/admin/menus', 'menus'], ['/admin/menus/create', 'menu-nouveau'], [`/admin/menus/${IDS.menu}/edit`, 'menu-modifier'],
  ['/admin/experiences', 'experiences'], ['/admin/experiences/create', 'experience-nouvelle'], [`/admin/experiences/${IDS.xid}/edit`, 'experience-modifier'],
  ['/admin/places', 'lieux'], ['/admin/places/create', 'lieu-nouveau'], [`/admin/places/${IDS.place}/edit`, 'lieu-modifier'],
  ['/admin/reviews', 'avis'], ['/admin/reviews/create', 'avis-nouveau'], [`/admin/reviews/${IDS.review}/edit`, 'avis-modifier'],
  ['/admin/faqs', 'faq'], ['/admin/faqs/create', 'faq-nouvelle'], [`/admin/faqs/${IDS.faq}/edit`, 'faq-modifier'],
  ['/admin/users', 'utilisateurs'], ['/admin/users/create', 'utilisateur-nouveau'], [`/admin/users/${IDS.user}/edit`, 'utilisateur-modifier'],
  ['/admin/journal', 'journal'], ['/admin/reglages', 'reglages'],
];
for (const [u, l] of A) await check(page, u, 'admin-' + l);
// onglets des réglages
await page.goto(BASE + '/admin/reglages', { waitUntil: 'networkidle' });
const tabs = await page.locator('[role=tab]').allInnerTexts();
for (const [i, t] of tabs.entries()) {
  await page.locator('[role=tab]').nth(i).click(); await page.waitForTimeout(300);
  await page.screenshot({ path: `${OUT}/admin-reglages-onglet-${i + 1}.png`, fullPage: true });
}
// planning : semaines suivante / précédente
await page.goto(BASE + '/admin/planning', { waitUntil: 'networkidle' });
for (const name of ['7 jours >> nth=1', "Aujourd'hui", '7 jours >> nth=0']) { await page.click(`text=${name}`); await page.waitForTimeout(500); }
// filtres et recherche des réservations
await page.goto(BASE + '/admin/bookings', { waitUntil: 'networkidle' });
await page.locator('.fi-ta input[type=search]').fill(IDS.b[1].reference); await page.waitForTimeout(900);
const rows = await page.locator('table tbody tr').count();
if (rows !== 1) issues.push({ label: 'admin-recherche', url: '/admin/bookings', errs: [`recherche par référence : ${rows} lignes`] });
await ctx.close(); await browser.close();

fs.writeFileSync(`${OUT}/rapport.json`, JSON.stringify({ checked, settingsTabs: tabs, issues }, null, 1));
console.log(`${checked} écrans vérifiés, ${tabs.length} onglets de réglages, ${issues.length} avec problème`);
for (const i of issues) console.log('✗', i.label, i.url, '\n   ', i.errs.join('\n    '));
process.exit(issues.length ? 1 : 0);
