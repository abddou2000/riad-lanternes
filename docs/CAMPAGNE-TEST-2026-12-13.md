# Campagne de test exhaustive — 13 décembre 2026

**Résultat : 0 erreur à la livraison.** 6 défauts trouvés pendant la campagne, tous corrigés puis revérifiés.

## Ce qui a été testé

| Volet | Outil | Couverture | Résultat final |
|---|---|---|---|
| Tests automatiques | PHPUnit (`php artisan test`) | 166 tests, 6 461 vérifications : unitaires, intégration (processus parallèles, surréservation, factures, paiement), fonctionnels (parcours, droits, sécurité, budget de performance) | 166/166 |
| Parcours réels | Playwright (`npm run e2e`) | Réservation PC FR jusqu'à la confirmation imprimable, mobile FR, mobile EN, erreurs de formulaire, réception (connexion, confirmation, planning) | 5/5, 4 passages de suite |
| Tous les écrans | Playwright (`npm run sweep`, `THEME=light`) | 185 écrans : site FR/EN sur PC, tablette et mobile, tout l'admin, 8 onglets de réglages ; en mode sombre et en mode clair | 0 problème (HTTP, JavaScript, images, débordement) |
| Accessibilité | axe-core WCAG 2.1 A/AA (`npm run a11y`) | 36 pages du site (FR/EN × sombre/clair) + 7 écrans admin | 0 violation |
| Sécurité | tests + sondes + audits | Fichiers sensibles (.env, .git, logs), admin sans connexion, injections dans l'URL, méthodes HTTP, en-têtes, CSRF, prix forcés par le navigateur, `composer audit`, `npm audit` | 0 faille |
| Performance | curl + test de budget | 10 pages publiques | toutes < 60 ms, page la plus lourde 25 Ko |

## Défauts trouvés et corrigés

1. **Admin, erreur JavaScript intermittente** après « Confirmer » sur une réservation (composant « copier » de Filament pendant le rafraîchissement). Les boutons « copier » sont retirés des réservations et clients ; l'e-mail du client devient un lien pour écrire directement.
2. **Titres coupés** (bas des lettres g, p, q) dans les bandeaux animés, visibles sur tablette depuis la nouvelle police. Masque des lignes agrandi.
3. **Planning illisible** : texte blanc sur vert/orange clair (contraste 2 à 3,3). Couleurs foncées (contraste ≥ 4,5).
4. **Mode clair** : nom du riad et menu clair sur fond blanc avant le défilement. Léger voile sombre derrière l'en-tête.
5. **Lecteurs d'écran** : bouton EN/FR et bouton « Filtre » de l'admin annonçaient un nom différent du texte affiché ; photos des chambres/expériences sans description dans l'admin.
6. **Lecteurs d'écran** : cellules vides des tableaux admin (téléphone, pays) = liens sans texte. Elles affichent « — ».

## Relancer la campagne
```
php artisan config:clear && php artisan test
npm run e2e        # ADMIN_EMAIL / ADMIN_PASSWORD
npm run sweep      # IDS_FILE, THEME=light pour le mode clair
npm run a11y       # IDS_FILE, ADMIN_EMAIL / ADMIN_PASSWORD
composer audit && npm audit
```
Ne jamais lancer les tests sur la base du PC (protection intégrée : base `*_test` obligatoire).
