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
| — | Mise en ligne Hostinger | attend l'accord du client |

83 tests automatiques (PHPUnit sur MariaDB réelle), dont 2 tests de **concurrence** :
6 à 8 processus réservent la même chambre au même moment → une seule réservation par unité passe.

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
