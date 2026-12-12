// Tutoriel vidéo (~5 min) : parcours client puis administration, avec sous-titres et curseur visible.
import { chromium } from 'playwright';
import fs from 'node:fs';
const BASE = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const OUT = process.env.OUT_DIR ?? '/tmp/tuto';
const W = 1280, H = 720;
const browser = await chromium.launch(process.env.CHROME ? { executablePath: process.env.CHROME } : {});
const ctx = await browser.newContext({ viewport: { width: W, height: H }, recordVideo: { dir: OUT, size: { width: W, height: H } }, locale: 'fr-FR' });
const p = await ctx.newPage();
const T0 = Date.now(); const chapters = [];
let caption = '';
const wait = (ms) => p.waitForTimeout(ms);
const day = (n) => new Date(Date.now() + n * 864e5).toISOString().slice(0, 10);

async function overlay() {
  await p.evaluate((text) => {
    let c = document.getElementById('tuto-cap');
    if (!c) {
      c = document.createElement('div'); c.id = 'tuto-cap';
      c.style.cssText = 'position:fixed;left:50%;bottom:28px;transform:translateX(-50%);max-width:84%;z-index:2147483647;background:rgba(10,14,28,.88);color:#fff;font:600 21px/1.35 system-ui,Segoe UI,Arial;padding:12px 22px;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,.35);text-align:center;pointer-events:none;border:1px solid rgba(232,170,72,.6)';
      document.body.appendChild(c);
      const m = document.createElement('div'); m.id = 'tuto-mouse';
      m.style.cssText = 'position:fixed;width:22px;height:22px;margin:-11px 0 0 -11px;border-radius:50%;background:rgba(232,170,72,.55);border:2px solid #e8aa48;z-index:2147483647;pointer-events:none;transition:transform .12s;left:-40px;top:-40px';
      document.body.appendChild(m);
      document.addEventListener('mousemove', (e) => { m.style.left = e.clientX + 'px'; m.style.top = e.clientY + 'px'; }, true);
      document.addEventListener('mousedown', () => { m.style.transform = 'scale(.6)'; }, true);
      document.addEventListener('mouseup', () => { m.style.transform = 'scale(1)'; }, true);
    }
    c.textContent = text; c.style.display = text ? 'block' : 'none';
  }, caption).catch(() => {});
}
async function say(text, ms = 3500) { caption = text; await overlay(); await wait(ms); }
async function go(url) { await p.goto(BASE + url, { waitUntil: 'networkidle' }); await overlay(); }
async function chapter(title, sub = '') {
  chapters.push({ t: Math.round((Date.now() - T0) / 1000), title });
  await p.evaluate(([t, s]) => {
    const d = document.createElement('div'); d.id = 'tuto-card';
    d.style.cssText = 'position:fixed;inset:0;z-index:2147483646;display:grid;place-content:center;text-align:center;background:linear-gradient(135deg,#0b1020,#1c2240);color:#fff;font-family:Georgia,serif';
    d.innerHTML = `<div style="font:600 14px system-ui;letter-spacing:.3em;color:#e8aa48;text-transform:uppercase;margin-bottom:18px">Tutoriel · Riad</div><div style="font-size:54px">${t}</div><div style="font:400 22px system-ui;opacity:.8;margin-top:14px">${s}</div>`;
    document.body.appendChild(d);
  }, [title, sub]).catch(() => {});
  caption = ''; await overlay(); await wait(3200);
  await p.evaluate(() => document.getElementById('tuto-card')?.remove()).catch(() => {});
}
async function moveTo(loc) {
  const b = await loc.boundingBox(); if (!b) return;
  await p.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 18 }); await wait(250);
}
async function click(loc, after = 900) { await loc.scrollIntoViewIfNeeded(); await moveTo(loc); await loc.click(); await wait(after); await overlay(); }
async function type(loc, text) { await loc.scrollIntoViewIfNeeded(); await moveTo(loc); await loc.click(); await loc.pressSequentially(text, { delay: 55 }); await wait(250); }
async function scroll(px, steps = 6, pause = 260) { for (let i = 0; i < steps; i++) { await p.mouse.wheel(0, px / steps); await wait(pause); } await wait(500); }

// ─── 1. SITE ───────────────────────────────────────────
await go('/');
await chapter('Le site du riad', 'Ce que voient vos clients');
await say('Bienvenue ! Voici le site public du riad, tel que vos clients le voient.', 4000);
await say('La page d’accueil présente le riad, les chambres, la table, les expériences et le quartier.', 4000);
await scroll(2600, 14, 380);
await say('Tous ces textes et photos se modifient depuis l’administration, sans toucher au code.', 4000);
await scroll(2600, 12, 380);
await go('/chambres');
await say('La page « Chambres » liste toutes les chambres publiées, avec leur prix de départ.', 4000);
await scroll(900, 6, 300);
await click(p.locator('a[href*="/chambres/"]').first(), 1500);
await say('Chaque chambre a sa propre page : photos, équipements, capacité et prix.', 4500);
await scroll(1400, 8, 350);

await chapter('Réserver en ligne', 'Le parcours du client, en 4 étapes');
await go(`/reserver?check_in=${day(45)}&nights=3&adults=2`);
await say('Étape 1 et 2 : le client choisit ses dates. Seules les chambres réellement libres s’affichent.', 5000);
await say('Le prix est calculé par le site, nuit par nuit, avec les tarifs de saison.', 4000);
await scroll(500, 4, 300);
await click(p.locator('a.btn--primary[href*="room="]').first(), 1500);
await say('Étape 3 : le client donne ses coordonnées.', 3000);
await type(p.locator('input[name=first_name]'), 'Sara');
await type(p.locator('input[name=last_name]'), 'Alaoui');
await type(p.locator('input[name=email]'), 'sara@example.com');
await type(p.locator('input[name=phone]'), '+212 6 61 00 00 00');
await say('Il peut ajouter des options (hammam, dîner…) et une demande particulière.', 3500);
await p.locator('input[name=accept]').scrollIntoViewIfNeeded(); await moveTo(p.locator('input[name=accept]')); await p.check('input[name=accept]'); await wait(600);
await click(p.locator('button[type=submit]'), 2000);
await say('Étape 4 : la demande est enregistrée. Le client reçoit un e-mail avec ce lien de suivi.', 5000);
await say('Impossible de réserver deux fois la même chambre : la base de données l’interdit, même avec des clics simultanés.', 5500);
await click(p.locator('a[href*="/imprimer"]').first(), 1500);
await say('Le client peut imprimer sa confirmation ou l’enregistrer en PDF.', 4000);

await chapter('Version anglaise', 'Un bouton suffit');
await go('/chambres');
await say('Le bouton « EN » en haut passe tout le site en anglais : pages, prix, e-mails.', 4500);
await click(p.locator('a.lang').first(), 1800);
await scroll(800, 5, 300);
await say('Les textes anglais se saisissent dans l’admin. S’il en manque un, le français s’affiche.', 4500);

await chapter('Les expériences', 'Hammam, cuisine, excursions');
await go('/experiences');
await say('Les expériences peuvent être ajoutées à un séjour, ou réservées seules.', 4000);
await scroll(1200, 6, 350);
await go('/experiences/hammam-prive');
await say('Ici, le client choisit une date et un nombre de personnes. Le site respecte les places disponibles par jour.', 5500);
await scroll(700, 5, 300);

// ─── 2. ADMIN ──────────────────────────────────────────
await go('/admin/login');
await chapter('L’administration', 'Le tableau de bord de la réception');
await say('L’administration est à l’adresse /admin. On se connecte avec son e-mail et son mot de passe.', 4000);
await type(p.locator('input[type=email]'), process.env.ADMIN_EMAIL);
await type(p.locator('input[type=password]'), process.env.ADMIN_PASSWORD);
await click(p.locator('button[type=submit]'), 2500);
await say('Le tableau de bord : arrivées et départs du jour, taux d’occupation, demandes à confirmer.', 5500);
await scroll(600, 4, 300);
await say('Deux profils existent : Administrateur (tout) et Réception (réservations seulement).', 4500);

await chapter('Le planning', 'Toutes les chambres, jour par jour');
await go('/admin/planning');
await say('Le planning montre chaque chambre sur 3 semaines. Orange : à confirmer. Vert : confirmée. Bleu : client présent.', 6000);
await say('Violet : nuit réservée sur Airbnb ou Booking.com. Rouge : chambre fermée.', 4500);
await click(p.locator('text=7 jours >> nth=1'), 1500);
await say('On avance ou recule d’une semaine. Un clic sur une case ouvre la réservation.', 4000);

await chapter('Gérer une réservation', 'Confirmer, facturer, modifier');
await go('/admin/bookings');
await say('La liste des réservations : recherche par nom ou référence, filtres, export Excel.', 4500);
const pending = p.locator('table tbody tr', { hasText: 'En attente' }).first();
await click(pending, 2200);
await say('La fiche réservation : séjour, client, chambres, montants et historique complet.', 4500);
await scroll(700, 5, 300); await scroll(-700, 3, 200);
await click(p.getByRole('button', { name: 'Confirmer' }).first(), 1200);
await say('« Confirmer » : le client reçoit automatiquement un e-mail de confirmation dans sa langue.', 4000);
await click(p.locator('.fi-modal-window').getByRole('button', { name: /Confirmer/ }), 2200);
await say('Une fois confirmée, on peut émettre la facture, numérotée automatiquement (F2026-0001…).', 4500);
await moveTo(p.getByRole('button', { name: 'Plus' }).first());
await click(p.getByRole('button', { name: 'Plus' }).first(), 1200);
await say('Le menu « Plus » : modifier les dates (prix recalculé), changer de chambre, notes internes, annuler.', 5500);
await p.keyboard.press('Escape'); await wait(600);
await go('/admin/bookings/create');
await say('Une réservation par téléphone se saisit ici, avec le même contrôle anti-double réservation.', 5000);
await scroll(600, 4, 300);

await chapter('Les chambres', 'Textes, photos, prix, nombre d’unités');
await go('/admin/rooms');
await say('Chaque chambre : textes, photos, capacité, prix de base et publication sur le site.', 4500);
await click(p.locator('table tbody tr').first(), 2200);
await scroll(900, 6, 350);
await say('Le bloc « English » contient la version anglaise des textes.', 3500);
await scroll(1100, 6, 350);
await say('Onglet « Unités » : le nombre de chambres identiques à vendre. Onglet « Tarifs » : prix par saison.', 5500);
await scroll(1200, 6, 350);
await go('/admin/room-blocks');
await say('« Blocages » : fermer une chambre pour travaux. Impossible si une réservation existe déjà.', 4500);

await chapter('Le contenu du site', 'Menus, expériences, lieux, avis, FAQ');
await go('/admin/menus');
await say('Les menus du petit-déjeuner, déjeuner et dîner, avec rubriques et plats.', 4000);
await go('/admin/experiences');
await say('Les expériences : prix, durée, places par jour, réservable seule ou en option.', 4000);
await go('/admin/faqs');
await say('Partout : ajouter, modifier, masquer ou changer l’ordre. Le site se met à jour tout de suite.', 4500);

await chapter('Réglages et synchronisation', 'Une seule fois, au démarrage');
await go('/admin/reglages');
await say('Les réglages : nom du riad, contacts, WhatsApp, textes de l’accueil, conditions.', 4500);
const tabs = p.locator('[role=tab]');
for (const i of [3, 4, 5, 6]) { if (await tabs.count() > i) { await click(tabs.nth(i), 1600); } }
await say('Onglets Facturation (ICE, TVA), Paiement en ligne (CMI ou Stripe) et Anglais.', 5000);
await go('/admin/calendriers');
await say('Synchro Airbnb / Booking : collez le lien du calendrier, les nuits se ferment toutes seules toutes les 15 minutes.', 6000);
await go('/admin/users');
await say('Utilisateurs : créer un compte pour chaque personne de la réception.', 4000);

await go('/admin');
await chapter('C’est tout !', 'Guide détaillé : GUIDE-ADMIN.md');
await say('Le guide écrit (GUIDE-ADMIN) reprend toutes ces étapes. Bonne utilisation !', 4500);

const video = p.video(); await ctx.close(); await browser.close();
const path = await video.path();
fs.writeFileSync(`${OUT}/chapitres.json`, JSON.stringify(chapters, null, 1));
console.log('video', path, 'durée ~', Math.round((Date.now() - T0) / 1000), 's');
