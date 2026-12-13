// Sprint 22 — tests navigateur de bout en bout (vrai Chrome), PC + mobile, FR + EN, puis la réception dans l'admin.
// Usage : BASE_URL=http://127.0.0.1:8000 ADMIN_EMAIL=… ADMIN_PASSWORD=… [CHROME=/usr/bin/google-chrome] node tests/e2e/run.mjs
import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const BASE = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const SHOTS = process.env.SHOTS_DIR ?? null;
const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const results = [];
const day = (n) => new Date(Date.now() + n * 864e5).toISOString().slice(0, 10);
// date lointaine et aléatoire (le site accepte jusqu’à 18 mois) : ne gêne pas les données existantes
const OFFSET = 200 + Math.floor(Math.random() * 300);

async function scenario(name, viewport, fn) {
  const ctx = await browser.newContext({ viewport, locale: name.includes('EN') ? 'en-GB' : 'fr-FR' });
  const page = await ctx.newPage();
  const problems = [];
  page.on('pageerror', (e) => problems.push('JS: ' + e.message + ' @ ' + page.url().replace(BASE, '') + (process.env.E2E_STACK ? ' ' + (e.stack || '').split('\n').slice(1, 3).join(' | ') : '')));
  page.on('console', (m) => m.type() === 'error' && problems.push('console: ' + m.text()));
  page.on('response', (r) => r.status() >= 400 && r.url().startsWith(BASE) && !r.url().includes('favicon') && problems.push(`${r.status()} ${r.url()}`));
  const t0 = Date.now();
  try {
    await fn(page);
    assert.deepEqual(problems, [], 'erreurs pendant le parcours');
    results.push({ name, ok: true, ms: Date.now() - t0 });
  } catch (e) {
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/FAIL-${name.replace(/\W+/g, '-')}.png`, fullPage: true }).catch(() => {});
    results.push({ name, ok: false, error: String(e.message ?? e).slice(0, 600) });
  }
  await ctx.close();
}

async function noHorizontalScroll(page) {
  const [sw, iw] = await page.evaluate(() => [document.documentElement.scrollWidth, window.innerWidth]);
  assert.ok(sw <= iw + 1, `débordement horizontal ${sw} > ${iw} sur ${page.url()}`);
}

async function book(page, prefix, lang) {
  await page.goto(`${BASE}${prefix}${lang === 'en' ? '/book' : '/reserver'}?check_in=${day(OFFSET)}&nights=2&adults=2`);
  await noHorizontalScroll(page);
  await page.locator(`a.btn--primary[href*="room="]`).first().click();
  await page.waitForURL(lang === 'en' ? '**/en/book/details**' : '**/reserver/coordonnees**');
  await noHorizontalScroll(page);
  await page.fill('input[name=first_name]', 'E2E');
  await page.fill('input[name=last_name]', lang === 'en' ? 'Browser EN' : 'Navigateur FR');
  await page.fill('input[name=email]', `e2e-${lang}@example.com`);
  await page.fill('input[name=phone]', '+212 6 00 00 00 00');
  await page.check('input[name=accept]');
  await page.click('button[type=submit]');
  await page.waitForURL(lang === 'en' ? '**/en/booking/**' : '**/reservation/**');
  const ref = (await page.locator('body').innerText()).match(/LNT-[A-Z0-9]{6}/)?.[0];
  assert.ok(ref, 'référence affichée après la demande');
  await noHorizontalScroll(page);
  return ref;
}

const refs = {};

// en premier : le site limite à 6 envois par minute et par adresse IP
await scenario('Formulaire : erreurs visibles, rien envoyé si conditions non cochées', { width: 1280, height: 800 }, async (p) => {
  await p.goto(`${BASE}/reserver/coordonnees?check_in=${day(OFFSET + 5)}&nights=1&adults=1&room=` + (await (async () => {
    await p.goto(`${BASE}/reserver?check_in=${day(OFFSET + 5)}&nights=1&adults=1`);
    return new URL(await p.locator('a.btn--primary[href*="room="]').first().getAttribute('href'), BASE).searchParams.get('room');
  })()));
  await p.fill('input[name=first_name]', 'X');
  await p.fill('input[name=last_name]', 'Y');
  await p.fill('input[name=email]', 'pas-un-email');
  await p.fill('input[name=phone]', '+33 6 00 00 00 00');
  await p.click('button[type=submit]');
  await p.waitForLoadState('networkidle');
  assert.match(p.url(), /coordonnees/, 'reste sur le formulaire');
  assert.match(await p.locator('body').innerText(), /conditions|e-mail/i);
});

await scenario('PC FR : accueil → chambre → réservation → confirmation imprimable', { width: 1440, height: 900 }, async (p) => {
  await p.goto(BASE + '/');
  assert.equal(await p.getAttribute('html', 'lang'), 'fr');
  for (const u of ['/chambres', '/table', '/experiences', '/explorer', '/infos']) { await p.goto(BASE + u); await noHorizontalScroll(p); }
  refs.fr = await book(p, '', 'fr');
  await p.locator('a[href*="/imprimer"]').first().click();
  await p.waitForURL('**/imprimer**');
  assert.match(await p.locator('body').innerText(), new RegExp(refs.fr));
  if (SHOTS) await p.screenshot({ path: `${SHOTS}/e2e-fr-print.png` });
});

await scenario('Mobile EN : menu, changement de langue, réservation', { width: 390, height: 844 }, async (p) => {
  await p.goto(BASE + '/chambres');
  await p.click('[data-nav-toggle]');
  assert.equal(await p.getAttribute('[data-nav-toggle]', 'aria-expanded'), 'true', 'menu mobile ouvert');
  await p.locator('a.lang').first().click();
  await p.waitForURL('**/en/rooms');
  assert.equal(await p.getAttribute('html', 'lang'), 'en');
  for (const u of ['/en', '/en/rooms', '/en/dining', '/en/experiences', '/en/explore', '/en/info']) { await p.goto(BASE + u); await noHorizontalScroll(p); }
  refs.en = await book(p, '/en', 'en');
  const text = await p.locator('body').innerText();
  assert.ok(!/nuits|Réservation|Votre demande/.test(text), 'aucun texte français sur la page anglaise');
  if (SHOTS) await p.screenshot({ path: `${SHOTS}/e2e-en-mobile.png`, fullPage: true });
});

await scenario('Mobile FR : réservation complète au téléphone', { width: 360, height: 740 }, async (p) => {
  await book(p, '', 'fr');
  await p.locator('a[href*="/imprimer"]').first().click();
  await p.waitForURL('**/imprimer**');
  if (SHOTS) await p.screenshot({ path: `${SHOTS}/e2e-fr-mobile-print.png`, fullPage: true });
});

await scenario('Réception : connexion, confirmer la demande, la voir au planning', { width: 1440, height: 900 }, async (p) => {
  assert.ok(process.env.ADMIN_EMAIL && process.env.ADMIN_PASSWORD, 'ADMIN_EMAIL / ADMIN_PASSWORD requis');
  assert.ok(refs.fr, 'la demande FR doit exister');
  await p.goto(BASE + '/admin/login');
  await p.fill('input[type=email]', process.env.ADMIN_EMAIL);
  await p.fill('input[type=password]', process.env.ADMIN_PASSWORD);
  await p.click('button[type=submit]');
  await p.waitForURL('**/admin');
  await p.goto(BASE + '/admin/bookings');
  // champ de recherche du tableau (pas la recherche globale en haut)
  await p.locator('.fi-ta input[type=search]').fill(refs.fr);
  await p.locator('table tbody tr', { hasText: refs.fr }).first().click();
  await p.waitForURL('**/admin/bookings/*');
  await p.getByRole('button', { name: 'Confirmer' }).first().click();
  await p.locator('.fi-modal-window').getByRole('button', { name: /Confirmer/ }).click();
  await p.waitForTimeout(1500);
  assert.match(await p.locator('body').innerText(), /Confirmée/);
  if (SHOTS) await p.screenshot({ path: `${SHOTS}/e2e-admin-confirmed.png` });
});

await browser.close();
for (const r of results) console.log(`${r.ok ? '✓' : '✗'} ${r.name}${r.ok ? ` (${r.ms} ms)` : '\n    ' + r.error}`);
const failed = results.filter((r) => !r.ok).length;
console.log(`\n${results.length - failed}/${results.length} parcours OK`);
process.exit(failed ? 1 : 0);
