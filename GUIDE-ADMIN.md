# Guide de l'administration — réception du riad

Adresse : `https://<domaine>/admin` · connexion avec votre e-mail et mot de passe.
Deux rôles : **Administrateur** (tout) et **Réception** (réservations, clients, planning, fermetures, calendriers Airbnb/Booking, demandes d'expériences, factures ; pas de contenu du site, pas de suppression, pas de réglages).

## Tous les jours

1. **Tableau de bord** : arrivées / départs du jour, demandes à confirmer.
2. **Réservations → Planning** : vue chambres × jours. Orange = à confirmer, vert = confirmée, bleu = client présent, rouge = fermée, violet = réservé sur Airbnb / Booking.com (nom de la plateforme affiché). Cliquer une case ouvre la réservation.
3. **Demandes du site** (orange) : ouvrir → **Confirmer**. Le client reçoit un e-mail. Sans réponse avant le délai (24 h par défaut, dans Réglages), la demande expire seule, la chambre est libérée et le client est prévenu.

## Une réservation

- **Client arrivé** puis **Départ / terminer** le jour J.
- Menu **Plus** : modifier les dates (prix recalculé, e-mail au client), **changer d'unité** (même chambre, même prix), notes internes, non présenté, annuler (e-mail au client).
- Une réservation par téléphone : **Réservations → Nouvelle**. Même contrôle anti-double réservation que le site.

- **Facture** : sur une réservation confirmée, **Émettre la facture** (numéro définitif F2026-0001, F2026-0002…), puis **Facture F…** pour l'imprimer ou l'enregistrer en PDF.
- **Paiements en ligne** (si activés) : visibles dans la réservation ; un acompte payé confirme la demande automatiquement.

## Airbnb / Booking.com

- **Calendriers** : pour chaque unité, coller le lien iCal donné par Airbnb ou Booking.com. Le site importe toutes les 15 minutes et ferme ces nuits.
- Dans Airbnb / Booking.com, coller en retour le lien iCal du site (colonne « Lien iCal » de l'onglet **Unités** de la chambre).
- Si une nuit est déjà réservée sur le site **et** sur une plateforme : rien n'est écrasé, la réception reçoit un e-mail « conflit » à régler à la main.

## Expériences réservées seules

**Demandes d'expériences** (pastille = en attente) : confirmer ou annuler ; le client reçoit un e-mail dans sa langue. Le nombre de places par jour se règle dans la fiche de l'expérience.

## Chambres

- **Chambres** : textes, prix de base, photos, capacité, publication.
- Onglet **Unités** : le nombre de chambres identiques (ex. 3 « Doubles patio »). Ajouter une unité = une chambre de plus à vendre. Une unité déjà réservée ne se supprime pas : la passer en « Maintenance » ou « Retirée ».
- Onglet **Tarifs** : prix par période (haute saison, fêtes…).
- **Blocages (fermetures)** : fermer une unité pour travaux ; impossible si une réservation existe sur ces nuits.

## Contenu du site

Menus (petit-déjeuner, déjeuner, dîner), Expériences / activités, Explorer (lieux), Avis, FAQ : ajouter, modifier, masquer (« Publié »), changer l'ordre.

**Anglais** : chaque fiche a un bloc « English (site /en) ». Un champ laissé vide affiche le texte français. Les textes de l'accueil en anglais sont dans **Réglages → English**.

## Exports et suivi

- **Réservations** et **Clients** : bouton **Exporter (Excel / CSV)**.
- **Réglages → Journal d'activité** (administrateur) : qui a modifié quoi et quand.
- **Réglages du riad** : nom, contacts, WhatsApp, textes de l'accueil, délai de confirmation, mentions légales, **Facturation** (ICE, IF, RC, TVA), **Paiement** (prestataire, % d'acompte).
