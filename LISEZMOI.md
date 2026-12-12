# Riad « Lanternes » — Laravel 13 + Blade + Filament 5

Site du riad (design « 02 Lanternes » validé) + réservation en ligne + administration.
Cahier des charges : `cahier-des-charges.md` (dossier projet `sites/riad-lanternes/`).

## État (12/12/2026)

| Sprint | Contenu | État |
|---|---|---|
| 1 | Fondations : structure, enums, `Money`, `StayPeriod`, CI GitHub Actions | ✅ |
| 2 | Design Lanternes découpé en composants Blade, 13 pages branchées sur la BDD | ✅ |
| 3 | Admin Filament (FR), rôles Admin / Réception, réglages, tableau de bord | ✅ |
| 4 | Schéma BDD : 20 tables, FK, `CHECK`, `UNIQUE`, seeders du thème | ✅ |
| 5 | Moteur de réservation transactionnel, expiration, changement de dates, blocages | ✅ |
| 6 | **Planning** chambres × jours (admin → Réservations → Planning) | ✅ |
| 7 | E-mails au client : confirmée, annulée, expirée, dates modifiées (envoyés seulement après succès) | ✅ |
| 8 | Changer l'unité d'une réservation, **exports Excel/CSV** (réservations, clients), **journal d'activité** | ✅ |
| 9 | QA : tests navigateur sans erreur JS, en-têtes de sécurité, `sitemap.xml` / `robots.txt`, guide admin, sauvegardes | ✅ |
| 10 | **Synchro Airbnb / Booking.com** (iCal export + import toutes les 15 min, alertes de conflit) | ✅ |
| 11 | **Version anglaise** `/en` (pages, contenus, réglages, e-mails dans la langue du client) | ✅ |
| 12 | **Factures** numérotées F2026-0001 (continues par année) + confirmation imprimable / PDF | ✅ |
| 13 | **Réserver une expérience seule** (places par jour, suivi dans l'admin) | ✅ |
| 14 | **Paiement en ligne de l'acompte** CMI ou Stripe (désactivé tant que les clés ne sont pas saisies) | ✅ |
| 15 | Tests d'intégration : 660 opérations au hasard, 8 règles de cohérence de la base vérifiées | ✅ |
| 16 | Tests de concurrence multi-processus : réservation vs blocage, factures, expériences, paiements rejoués | ✅ |
| 17 | Tests file d'attente réelle (e-mails seulement après succès, dans la langue du client) | ✅ |
| 18 | Tests des tâches planifiées et commandes | ✅ |
| 19 | Tests fonctionnels : parcours clients complets FR / EN, erreurs, anti-spam, limite 6 envois / min | ✅ |
| 20 | Matrice des droits (25 écrans × 4 profils) + journée complète de la réception | ✅ |
| 21 | Contenu saisi dans l'admin → visible sur le site FR / EN | ✅ |
| 22 | Tests navigateur Chrome PC + mobile (`npm run e2e`) | ✅ |
| 23 | Tests de sécurité (liens secrets, XSS, champs forcés, CSRF, en-têtes, fichiers envoyés) | ✅ |
| — | Mise en ligne Hostinger | attend l'accord du client |

**164 tests automatiques, 6 997 vérifications, tous réussis** (PHPUnit sur MariaDB réelle) + 5 parcours dans un vrai Chrome.

```bash
php artisan config:clear                 # OBLIGATOIRE avant les tests si « optimize » a été lancé
php artisan test                         # tout (refuse de démarrer hors d'une base *_test)
php artisan test --testsuite Integration # intégration (base, concurrence, file, planification)
php artisan test --testsuite Functional  # parcours clients, réception, admin, sécurité
BASE_URL=http://127.0.0.1:8000 ADMIN_EMAIL=… ADMIN_PASSWORD=… npm run e2e   # navigateur (npx playwright install chromium)
```

Sprints vitesse (P1-P3) : page « Réserver » de 17 à 5 requêtes SQL, tableau de bord en un seul appel,
admin en navigation sans rechargement (mode SPA), index ajoutés, liste « Demandes à confirmer » paginée,
et un test `PerformanceBudgetTest` qui échoue si une page dépasse son budget de requêtes ou de poids.

Bugs trouvés par les sprints de tests et corrigés : pages de réservation inutilisables sur téléphone
(grille forcée en ligne), lien de réservation trafiqué → erreur 500 au lieu de « introuvable »,
suppression groupée des clients possible en théorie (fermée).

## Garanties anti-bug de la base

- `room_nights` : une ligne par unité et par nuit, **UNIQUE(room_unit_id, night)** → surréservation impossible, même en cas de clics simultanés.
- La disponibilité n'est jamais stockée (pas de compteur à synchroniser) : elle est calculée.
- Toute écriture multi-tables passe par une Action dans une transaction (`app/Actions`).
- `CHECK` en base : départ > arrivée, total = chambres + options, statut connu, capacité cohérente, prix > 0…
- Prix figés dans la réservation (changer un tarif ne modifie pas les réservations existantes).
- Montants en centimes (entiers). Dates de séjour : arrivée incluse, départ exclu.

## Installation locale

```bash
composer install
npm ci && npm run build
cp .env.example .env && php artisan key:generate
# .env : DB_CONNECTION=mariadb (ou mysql), DB_DATABASE, DB_USERNAME, DB_PASSWORD
#        APP_LOCALE=fr, APP_TIMEZONE=Africa/Casablanca, MAIL_*
php artisan migrate --seed      # affiche l'identifiant admin créé
php artisan storage:link
php artisan serve               # site : http://localhost:8000 · admin : /admin
php artisan test                # base de test : lanternes_test (phpunit.xml)
```

## Hébergement (Hostinger)

- PHP 8.3+, MySQL 8 / MariaDB 10.6+.
- Racine web → dossier `public/`. Lancer `php artisan storage:link`.
- Cron chaque minute : `php /chemin/artisan schedule:run` (expiration des demandes + envoi des e-mails).
- `APP_ENV=production`, `APP_DEBUG=false`. Les commandes destructrices (`migrate:fresh`) sont bloquées en production.
- **Vitesse** (à chaque mise en ligne) : `composer install --no-dev -o`, `php artisan optimize`, `php artisan filament:optimize`.
  OPcache doit être actif (c'est le cas par défaut chez Hostinger). Après un changement du `.env` : relancer `php artisan optimize`.
- Le même cron lance aussi `ical:sync` (Airbnb / Booking.com) toutes les 15 minutes.

## Paiement en ligne (optionnel)

Désactivé par défaut. Quand le riad a son compte :
- **CMI** : `.env` → `CMI_CLIENT_ID`, `CMI_STORE_KEY`, `CMI_GATEWAY_URL` ; donner au CMI l'adresse de retour `https://domaine/paiement/cmi/callback`.
- **Stripe** : `.env` → `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` ; webhook Stripe `checkout.session.completed` → `https://domaine/paiement/stripe/webhook`.
- Puis admin → Réglages → **Paiement** : choisir le prestataire et le % d'acompte (30 % par défaut).

## Facturation

Admin → Réglages → **Facturation** : raison sociale, ICE, IF, RC, patente, taux de TVA (10 % par défaut).
**À faire valider par le comptable du riad avant la première facture** (le numéro est définitif).
Le PDF se fait avec « Imprimer → Enregistrer en PDF » du navigateur.

## À confirmer avec le client (modifiable dans l'admin, sans code)

- Nom réel du riad, adresse, téléphone, WhatsApp, e-mail → **Réglages du riad**.
- Liste réelle des chambres, prix et **nombre d'unités** par chambre → **Chambres**.
- Menus et prix (le déjeuner est un exemple) → **Menus**.
- Avis : ceux du thème sont des exemples → **Avis**.

## Sauvegardes (production)

- Base : `mysqldump --single-transaction --routines lanternes | gzip > backup-$(date +%F).sql.gz` chaque nuit (cron Hostinger), garder 30 jours, copier hors serveur (Google Drive / autre).
- Photos : sauvegarder `storage/app/public` (photos des chambres envoyées depuis l'admin).
- Test de restauration au moins une fois par trimestre sur une base vide (`gunzip < backup.sql.gz | mysql lanternes_restore`).
- Le fichier `.env` (clés, mots de passe) se garde à part, jamais dans Git.

## Guide

Guide d'utilisation de l'admin pour la réception : `GUIDE-ADMIN.md`.
