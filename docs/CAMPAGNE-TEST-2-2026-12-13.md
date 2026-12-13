# Campagne de test n°2 — 13/12/2026

Demande : « test unitaire, test fonctionnel, schématique… refais un test exhaustif ».
Résultat : **0 erreur**. 3 défauts réels trouvés et corrigés, 7 règles ajoutées à la base.

## Résultat par catégorie

| Catégorie | Ce qui est vérifié | Nombre | Résultat |
|---|---|---|---|
| Tests unitaires | calcul des prix et saisons, dates de séjour, argent (centimes, arrondis), lecture des calendriers Airbnb/Booking, signature de paiement CMI | 37 (+22) | 37/37 |
| Schéma de la base | chaque lien entre tables protégé, montants en centimes entiers jamais négatifs, statuts limités à une liste, références et jetons uniques, dates dans le bon ordre, historique impossible à effacer | 20 (+7) | 20/20 |
| Tests de fonctionnement (Feature) | moteur de réservation, surbooking, admin, factures, paiement, e-mails, exports | 100 (+4) | 100/100 |
| Tests d'intégration | enchaînements complets entre modules (réservation → facture → e-mail → planning), concurrence réelle | 15 | 15/15 |
| Tests fonctionnels (parcours métier) | client, réception, droits par rôle, sécurité | 30 (+1) | 30/30 |
| Test de mutation | on casse volontairement 34 règles importantes du code : un test doit échouer à chaque fois | 34 | 34/34 tués après correction (1er passage 33/35) |
| Parcours navigateur (Chrome réel) | 11 parcours : réservation PC/mobile FR/EN, réception, expérience seule, double clic, clavier seul, fermeture admin → chambre retirée du site, annulation admin → chambre de nouveau proposée, mode clair gardé | 11 (+6) | 11/11 |
| Écrans | 185 écrans × mode sombre + mode clair (PC, tablette, mobile) : erreurs JS, débordements, textes coupés, images cassées | 370 | 370/370 |
| Accessibilité (axe) | contrastes, noms des boutons, titres, formulaires | toutes les pages | 0 problème |
| Traductions admin | chaque phrase de Filament existe en français (nouveau test automatique) | 1 test | OK |
| Sécurité | fichiers sensibles, admin sans connexion, injections, XSS, CSRF, méthodes HTTP, jetons secrets, `composer audit`, `npm audit` | 20 sondes + 2 audits | 0 faille |
| Vitesse | 10 pages publiques | 10 | toutes < 50 ms |
| Style du code | Pint (norme Laravel) | tout le projet | conforme |

**Total PHPUnit : 204 tests, 7 691 vérifications, 204/204.**

## Défauts trouvés et corrigés

1. **La réception pouvait supprimer un calendrier Airbnb/Booking** (trouvé par le test de mutation). La règle « la réception ne supprime rien » existait mais n'était branchée sur aucun écran. Corrigé : bouton Supprimer réservé à l'admin sur les calendriers externes et les réservations d'expériences + test.
2. **Phrases de l'admin non traduites** : Filament 5.12 n'a pas toutes ses phrases en français ; certaines s'affichaient comme des codes (ex. le lecteur d'écran lisait « filament::components/required-mark.label » au lieu de « obligatoire »). Corrigé : traductions ajoutées dans `lang/vendor/` + test qui échoue si une phrase manque.
3. **Code mort dans le moteur de disponibilité** (paramètre jamais utilisé, trouvé par le test de mutation) : retiré.

## Base de données : 7 règles ajoutées (migration `2026_12_13_100000_harden_schema_constraints`)

- jeton public des réservations d'expériences unique ;
- prix des expériences cohérent (total = prix × personnes si prix par personne) ;
- statuts de l'historique limités aux 7 statuts connus ;
- total de facture strictement positif ;
- état de synchronisation des calendriers limité à ok / conflit / erreur ;
- source des avis limitée à une liste ;
- devise = MAD partout.

## Lancer les tests

```
php artisan test                 # 204 tests (unitaires, schéma, fonctionnement, intégration, parcours)
npm run mutation                 # test de mutation (~10 min, ne rien lancer d'autre en même temps)
npm run e2e && npm run e2e:plus  # 11 parcours navigateur (attendre 61 s entre les deux : anti-spam)
npm run sweep                    # 185 écrans (THEME=light pour le mode clair)
npm run a11y                     # accessibilité
```

## Recommandation (non bloquante)

Ajouter une politique de sécurité de contenu (CSP) au moment de la mise en ligne, une fois le domaine et les scripts de paiement définitifs connus.
