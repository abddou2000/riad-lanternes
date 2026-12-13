// Campagne n°2 — parcours navigateur supplémentaires : expérience seule, double clic, clavier seul,
// fermeture admin → chambre retirée du site, annulation → chambre de nouveau proposée, mode clair mémorisé.
// Usage : ADMIN_EMAIL=… ADMIN_PASSWORD=… [CHROME=…] node tests/e2e/run2.mjs   (au moins 60 s après run.mjs : anti-spam 6/min)
import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const BASE = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const results = [];
const day = (n) => new Date(Date.now() + n * 864e5).toISOString().slice(0, 10);
const OFFSET = 120 + Math.floor(Math.random() * 300);
const TAG = Date.now().toString(36).toUpperCase();

async function scenario(name, viewport, fn, ctxRef = {}) {
  const ctx = ctxRef.ctx ?? await browser.newContext({ viewport, locale: name.includes('EN') ? 'en-GB' : 'fr-FR' });
  const page = await ctx.newPage();
  const problems = [];
  page.on('pageerror', (e) => problems.push('JS: ' + e.message + ' @ ' + page.url().replace(BASE, '')));
  page.on('console', (m) => m.type() === 'error' && problems.push('console: ' + m.text()));
  page.on('response', (r) => r.status() >= 400 && r.url().startsWith(BASE) && problems.push(`${r.status()} ${r.url().replace(BASE, '')}`));
  const t0 = Date.now();
  try {
    await fn(page);
    assert.deepEqual(problems, [], 'erreurs pendant le parcours');
    results.push({ name, ok: true, ms: Date.now() - t0 });
  } catch (e) {
    await page.screenshot({ path: `/tmp/FAIL-${name.replace(/\W+/g, '-')}.png`, fullPage: true }).catch(() => {});
    results.push({ name, ok: false, error: String(e.message ?? e).slice(0, 700) });
  }
  if (!ctxRef.ctx) await ctx.close(); else await page.close();
}

const roomsOffered = async (page, d) => {
  await page.goto(`${BASE}/reserver?check_in=${d}&nights=1&adults=1`);
  return (await page.locator('a.btn--primary[href*="room="]').count());
};

// connexion admin partagée
const admin = await browser.newContext({ viewport: { width: 1440, height: 900 } });
{
  const p = await admin.newPage();
  await p.goto(BASE + '/admin/login');
  await p.fill('input[type=email]', process.env.ADMIN_EMAIL);
  await p.fill('input[type=password]', process.env.ADMIN_PASSWORD);
  await p.click('button[type=submit]');
  await p.waitForURL('**/admin');
  await p.close();
}

await scenario('Expérience seule FR : réservation du hammam sans chambre', { width: 1280, height: 860 }, async (p) => {
  await p.goto(BASE + '/experiences/hammam-prive');
  await p.fill('input[name=date]', day(OFFSET));
  await p.fill('input[name=people]', '2');
  await p.fill('input[name=first_name]', 'Exp');
  await p.fill('input[name=last_name]', 'Seule ' + TAG);
  await p.fill('input[name=email]', 'exp@example.com');
  await p.fill('input[name=phone]', '+212 6 11 22 33 44');
  await p.check('input[name=accept]');
  await p.click('form button[type=submit]');
  await p.waitForLoadState('networkidle');
  assert.match(await p.locator('body').innerText(), /[A-Z]{2,4}-[A-Z0-9]{6}/, 'référence affichée');
});

let dblRef;
await scenario('Double clic sur « Envoyer » : une seule réservation créée', { width: 1280, height: 860 }, async (p) => {
  await p.goto(`${BASE}/reserver?check_in=${day(OFFSET + 3)}&nights=2&adults=2`);
  await p.locator('a.btn--primary[href*="room="]').first().click();
  await p.waitForURL('**/reserver/coordonnees**');
  await p.fill('input[name=first_name]', 'Double');
  await p.fill('input[name=last_name]', 'Clic ' + TAG);
  await p.fill('input[name=email]', 'double@example.com');
  await p.fill('input[name=phone]', '+212 6 00 00 00 01');
  await p.check('input[name=accept]');
  await Promise.all([p.waitForURL('**/reservation/**'), p.locator('button[type=submit]').dblclick()]);
  dblRef = (await p.locator('body').innerText()).match(/LNT-[A-Z0-9]{6}/)?.[0];
  assert.ok(dblRef);
  const a = await admin.newPage();
  await a.goto(BASE + '/admin/bookings');
  await a.locator('.fi-ta input[type=search]').fill('Clic ' + TAG);
  await a.waitForTimeout(1500);
  assert.equal(await a.locator('table tbody tr', { hasText: 'LNT-' }).count(), 1, 'une seule réservation pour le double clic');
  await a.close();
});

await scenario('Clavier seul : chercher des dates sans souris', { width: 1280, height: 860 }, async (p) => {
  await p.goto(BASE + '/reserver');
  await p.keyboard.press('Tab'); // lien d'évitement
  const skip = await p.evaluate(() => document.activeElement?.className);
  assert.equal(skip, 'skip', 'premier Tab = « Aller au contenu »');
  const date = p.locator('[data-book] input[type=date], input[name=check_in]').first();
  await date.focus();
  await date.fill(day(OFFSET + 10)); // le format de saisie du calendrier natif dépend du navigateur
  await p.keyboard.press('Enter');
  await p.waitForLoadState('networkidle');
  assert.ok(await p.locator('a.btn--primary[href*="room="]').count() > 0, 'des chambres sont proposées');
  const outline = await p.evaluate(() => { const a = document.querySelector('a.btn--primary[href*="room="]'); a.focus(); return getComputedStyle(a).outlineStyle; });
  assert.notEqual(outline, 'none', 'le focus clavier est visible');
});

await scenario('Fermeture dans l\'admin → la chambre disparaît du site ce jour-là', { width: 1440, height: 900 }, async (p) => {
  const d = day(OFFSET + 40);
  const before = await roomsOffered(p, d);
  const a = await admin.newPage();
  await a.goto(BASE + '/admin/room-blocks/create');
  await a.locator('.fi-fo-field', { hasText: 'Unité' }).locator('.fi-select-input-btn, button, [role=combobox]').first().click();
  await a.locator('.fi-dropdown-panel li, [role=option]').first().click();
  await a.fill('input[id$="reason"]', 'E2E ' + TAG);
  // Le calendrier de Filament est un composant maison : on ouvre le panneau (vrai clic), puis on renseigne la date par son état Livewire.
  await a.locator('.fi-fo-field', { hasText: 'Du (inclus)' }).locator('input[x-ref=button]').click();
  await a.evaluate(([from, to]) => { const w = window.Livewire.find(document.querySelector('.fi-fo-date-time-picker').closest('[wire\\:id]').getAttribute('wire:id')); w.set('data.starts_on', from, false); w.set('data.ends_on', to, false); }, [d, day(OFFSET + 41)]);
  await a.keyboard.press('Escape');
  await a.getByRole('button', { name: /^Créer$/ }).click();
  await a.waitForURL(/room-blocks(\/\d+\/edit)?$/);
  await a.close();
  const after = await roomsOffered(p, d);
  assert.equal(after, before - 1, `une chambre de moins (${before} → ${after})`);
});

await scenario('Annulation dans l\'admin → la chambre est de nouveau proposée', { width: 1440, height: 900 }, async (p) => {
  assert.ok(dblRef, 'réservation du double clic disponible');
  const d = day(OFFSET + 3);
  const before = await p.goto(`${BASE}/reserver?check_in=${d}&nights=2&adults=2`).then(() => p.locator('a.btn--primary[href*="room="]').count());
  const a = await admin.newPage();
  await a.goto(BASE + '/admin/bookings');
  await a.locator('.fi-ta input[type=search]').fill(dblRef);
  await a.locator('table tbody tr', { hasText: dblRef }).first().click();
  await a.waitForURL('**/admin/bookings/*');
  await a.getByRole('button', { name: 'Plus' }).click();
  await a.getByRole('menuitem', { name: /Annuler/ }).or(a.locator('.fi-dropdown-list-item', { hasText: 'Annuler' })).first().click();
  const modal = a.locator('.fi-modal-window');
  if (await modal.locator('textarea').count()) await modal.locator('textarea').fill('Test E2E');
  await modal.getByRole('button', { name: /Annuler la réservation|Confirmer|Annuler/ }).last().click();
  await a.waitForTimeout(1500);
  assert.match(await a.locator('body').innerText(), /Annulée/);
  await a.close();
  await p.goto(`${BASE}/reserver?check_in=${d}&nights=2&adults=2`);
  const after = await p.locator('a.btn--primary[href*="room="]').count();
  assert.equal(after, before + 1, `une chambre de plus après annulation (${before} → ${after})`);
});

await scenario('Mode clair EN : choix gardé de page en page et après rechargement', { width: 390, height: 844 }, async (p) => {
  await p.goto(BASE + '/en');
  await p.click('[data-theme-toggle]');
  for (const u of ['/en/rooms', '/en/experiences', '/chambres']) {
    await p.goto(BASE + u);
    assert.equal(await p.getAttribute('html', 'data-theme'), 'light', `mode clair perdu sur ${u}`);
  }
  await p.reload();
  assert.equal(await p.getAttribute('html', 'data-theme'), 'light');
  await p.click('[data-theme-toggle]');
  assert.equal(await p.getAttribute('html', 'data-theme'), null);
});

await admin.close();
await browser.close();
for (const r of results) console.log(`${r.ok ? '✓' : '✗'} ${r.name}${r.ok ? ` (${r.ms} ms)` : '\n    ' + r.error}`);
const failed = results.filter((r) => !r.ok).length;
console.log(`\n${results.length - failed}/${results.length} parcours OK`);
process.exit(failed ? 1 : 0);
