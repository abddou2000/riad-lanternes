# Plan de test et matrice de couverture — Riad Lanternes

Version du 13/12/2026. Méthode : couverture mesurée ligne par ligne (PCOV), puis un test écrit pour chaque partie non couverte, chaque écran, chaque adresse, chaque champ de formulaire. Le test de mutation vérifie ensuite que les tests détectent vraiment les erreurs.

## 1. Chiffres avant / après

| Indicateur | Avant | Après |
|---|---|---|
| Lignes de code exécutées par les tests | 91,7 % | **99,2 %** |
| Fonctions entièrement testées | 80,9 % | **98,0 %** |
| Fichiers testés à 100 % | 57,7 % | **94,9 %** |
| Tests PHPUnit (exécutions) | 204 | **298** |
| Vérifications (assertions) | 7 691 | 8 171 |
| Parcours navigateur réels | 11 | 11 |
| Écrans contrôlés (sombre + clair) | 370 | 382 (+ pages 404) |
| Test de mutation | 34/34 | 34/34 |

Lignes restantes non mesurées : uniquement des **gardes de concurrence** (deux clients ou deux réceptionnistes au même instant : nouvel essai, unité suivante, relecture de la réservation existante). Elles sont testées par de vrais processus parallèles (`tests/Feature/Booking/ConcurrencyTest.php`, `tests/Integration/ParallelProcessesTest.php`), que l'outil de couverture ne peut pas mesurer car ils tournent dans d'autres processus.

## 2. Niveaux de test

| Niveau | Dossier | Ce qui est vérifié | Nombre |
|---|---|---|---|
| Unitaire | `tests/Unit` | calculs purs : prix, saisons, dates, argent, calendriers iCal, signature CMI, listes fermées | 43 |
| Schéma de base | `tests/Feature/Database` | clés étrangères, montants, statuts, unicité, ordre des dates, historique protégé, **chaque relation de chaque modèle** | 21 |
| Écrans admin | `tests/Feature/Admin` | chaque formulaire (valide / invalide), chaque bouton de tableau, cas d'échec, photos, droits | 20 |
| Fonctionnement | `tests/Feature` | moteur de réservation, surbooking, paiement, factures, e-mails, iCal, site anglais, cas limites | 116 |
| Intégration | `tests/Integration` | enchaînements entre modules, tâches planifiées, processus parallèles | 15 |
| Parcours métier | `tests/Functional` | client, réception, droits par rôle, sécurité, **inventaire de toutes les adresses**, **matrice de validation champ par champ (47 cas)**, pages d'erreur | 37 (+47 cas) |
| Navigateur | `tests/e2e/run.mjs`, `run2.mjs` | 11 parcours Chrome réels PC / mobile, FR / EN | 11 |
| Visuel | `tests/e2e/sweep.mjs` | 191 écrans × 2 thèmes : erreurs JS, débordements, images, statut HTTP | 382 |
| Accessibilité | `tests/e2e/a11y.mjs` | axe-core, pages publiques + admin, 2 thèmes | 0 violation |
| Mutation | `tests/Mutation/run.php` | 34 règles critiques cassées volontairement | 34/34 détectées |

## 3. Garanties automatiques (un oubli fait échouer la suite)

- **Nouvelle adresse sans test** → `RouteInventoryTest` échoue.
- **Nouvelle relation entre tables** → `ModelRelationsTest` la vérifie automatiquement.
- **Nouvelle colonne d'argent, de statut ou de lien** → `SchemaIntegrityTest` exige la bonne règle en base.
- **Phrase de l'admin non traduite** → `TranslationsTest` échoue.
- **Nouvelle liste fermée sans libellé** → `EnumsTest` échoue.

## 4. Matrice : chaque élément du code → ses tests

Les éléments marqués « indirect » sont exécutés par les tests d'écrans, d'adresses ou de parcours (couverture mesurée), sans être nommés dans un test.

### Actions/Billing

| Élément | Tests |
|---|---|
| IssueInvoice | Feature/Database/ModelRelationsTest.php, Feature/EdgeCasesTest.php, Feature/InvoiceTest.php, Functional/ReceptionAndRightsTest.php … |

### Actions/Booking

| Élément | Tests |
|---|---|
| ChangeBookingDates | Feature/Booking/BookingEngineTest.php, Feature/Sprint6to9Test.php, Integration/RandomizedOperationsTest.php |
| ChangeBookingUnit | Feature/Sprint6to9Test.php, Integration/RandomizedOperationsTest.php |
| CreateBooking | Feature/AdminActionsTest.php, Feature/EdgeCasesTest.php, Integration/QueuedMailTest.php, Integration/RandomizedOperationsTest.php … |
| ExpirePendingBookings | Feature/Booking/BookingEngineTest.php, Feature/Sprint6to9Test.php, Integration/QueuedMailTest.php, Integration/RandomizedOperationsTest.php … |
| TransitionBooking | Feature/Admin/AdminScreensTest.php, Feature/Booking/BookingEngineTest.php, Feature/EnglishSiteTest.php, Feature/InvoiceTest.php … |

### Actions/Calendar

| Élément | Tests |
|---|---|
| DeleteIcalFeed | Feature/IcalSyncTest.php |
| SyncIcalFeed | Feature/EdgeCasesTest.php, Feature/IcalSyncTest.php |

### Actions/Experiences

| Élément | Tests |
|---|---|
| BookExperience | Feature/Admin/AdminScreensTest.php, Feature/Database/ModelRelationsTest.php, Feature/EdgeCasesTest.php, Feature/ExperienceBookingTest.php … |
| SetExperienceBookingStatus | Feature/ExperienceBookingTest.php |

### Actions/Payments

| Élément | Tests |
|---|---|
| CompletePayment | Feature/EdgeCasesTest.php, Support/worker.php |

### Actions/Rooms

| Élément | Tests |
|---|---|
| BlockRoomUnit | Feature/Admin/AdminScreensTest.php, Feature/Booking/BookingEngineTest.php, Feature/Database/ModelRelationsTest.php, Feature/EdgeCasesTest.php … |
| ChangeUnitStatus | indirect (écrans / adresses / parcours) |
| DeleteRoom | Feature/Booking/BookingEngineTest.php |
| DeleteRoomUnit | Feature/Booking/BookingEngineTest.php |
| UnblockRoomUnit | Feature/Booking/BookingEngineTest.php, Integration/RandomizedOperationsTest.php |

### Console/Commands

| Élément | Tests |
|---|---|
| SyncCalendars | indirect (écrans / adresses / parcours) |

### Domain/Availability

| Élément | Tests |
|---|---|
| AvailabilityService | Feature/Booking/BookingEngineTest.php, Feature/IcalSyncTest.php, Integration/RandomizedOperationsTest.php, Mutation/run.php |
| StayPeriod | Feature/Admin/AdminScreensTest.php, Feature/Booking/BookingEngineTest.php, Feature/Database/ModelRelationsTest.php, Feature/EdgeCasesTest.php … |

### Domain/Booking

| Élément | Tests |
|---|---|
| BookingException | Feature/Booking/BookingEngineTest.php, Feature/EdgeCasesTest.php, Feature/ExperienceBookingTest.php, Feature/InvoiceTest.php … |
| BookingRequest | Feature/EdgeCasesTest.php, Integration/QueuedMailTest.php, Integration/RandomizedOperationsTest.php, Support/BuildsBookings.php … |

### Domain/Calendar

| Élément | Tests |
|---|---|
| IcalEvent | indirect (écrans / adresses / parcours) |
| IcalExporter | Feature/IcalSyncTest.php |
| IcalParser | Feature/IcalSyncTest.php, Mutation/run.php, Unit/IcalParserTest.php |

### Domain/Payments

| Élément | Tests |
|---|---|
| CmiGateway | Feature/OnlinePaymentTest.php, Mutation/run.php, Unit/CmiGatewayTest.php |
| PaymentException | Feature/EdgeCasesTest.php, Support/worker.php |
| PaymentService | Feature/OnlinePaymentTest.php, Mutation/run.php |
| StripeGateway | Feature/EdgeCasesTest.php, Feature/OnlinePaymentTest.php, Mutation/run.php |

### Domain/Pricing

| Élément | Tests |
|---|---|
| Money | Mutation/run.php, Unit/MoneyTest.php |
| PriceCalculator | Mutation/run.php, Unit/PriceCalculatorTest.php |
| Quote | Unit/PriceCalculatorTest.php |

### Enums

| Élément | Tests |
|---|---|
| BookingSource | Feature/Booking/BookingEngineTest.php, Integration/RandomizedOperationsTest.php, Support/BuildsBookings.php |
| BookingStatus | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Feature/Booking/BookingEngineTest.php, Feature/Booking/BookingFlowTest.php … |
| MealType | indirect (écrans / adresses / parcours) |
| PriceUnit | indirect (écrans / adresses / parcours) |
| TravelMode | indirect (écrans / adresses / parcours) |
| UnitStatus | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Feature/Booking/BookingEngineTest.php, Feature/EdgeCasesTest.php … |
| UserRole | Unit/EnumsTest.php |

### Exports

| Élément | Tests |
|---|---|
| AdminExports | Feature/Sprint6to9Test.php |

### Filament/Pages

| Élément | Tests |
|---|---|
| Calendar | Feature/Admin/AdminScreensTest.php, Feature/EdgeCasesTest.php, Feature/IcalSyncTest.php, Feature/Sprint6to9Test.php … |
| SettingsPage | Feature/AdminActionsTest.php, Functional/ContentManagementTest.php |

### Filament/Resources/ActivityLogs

| Élément | Tests |
|---|---|
| ActivityLogResource | Feature/Admin/AdminScreensTest.php, Feature/Sprint6to9Test.php |

### Filament/Resources/ActivityLogs/Pages

| Élément | Tests |
|---|---|
| ListActivityLogs | indirect (écrans / adresses / parcours) |

### Filament/Resources/Bookings

| Élément | Tests |
|---|---|
| BookingResource | Feature/Admin/AdminScreensTest.php, Functional/ReceptionAndRightsTest.php |

### Filament/Resources/Bookings/Pages

| Élément | Tests |
|---|---|
| CreateBooking | Feature/AdminActionsTest.php, Feature/EdgeCasesTest.php, Integration/QueuedMailTest.php, Integration/RandomizedOperationsTest.php … |
| ListBookings | indirect (écrans / adresses / parcours) |
| ViewBooking | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Feature/InvoiceTest.php, Feature/Sprint6to9Test.php … |

### Filament/Resources/ExperienceBookings

| Élément | Tests |
|---|---|
| ExperienceBookingResource | Feature/Admin/AdminScreensTest.php, Functional/ReceptionAndRightsTest.php |

### Filament/Resources/ExperienceBookings/Pages

| Élément | Tests |
|---|---|
| ListExperienceBookings | Feature/Admin/AdminScreensTest.php, Feature/ExperienceBookingTest.php |

### Filament/Resources/Experiences

| Élément | Tests |
|---|---|
| ExperienceResource | indirect (écrans / adresses / parcours) |

### Filament/Resources/Experiences/Pages

| Élément | Tests |
|---|---|
| CreateExperience | Feature/Admin/AdminScreensTest.php, Functional/ContentManagementTest.php |
| EditExperience | Feature/Admin/AdminScreensTest.php, Functional/ContentManagementTest.php |
| ListExperiences | indirect (écrans / adresses / parcours) |

### Filament/Resources/Faqs

| Élément | Tests |
|---|---|
| FaqResource | indirect (écrans / adresses / parcours) |

### Filament/Resources/Faqs/Pages

| Élément | Tests |
|---|---|
| CreateFaq | Functional/ContentManagementTest.php |
| EditFaq | Functional/ContentManagementTest.php |
| ListFaqs | indirect (écrans / adresses / parcours) |

### Filament/Resources/Guests

| Élément | Tests |
|---|---|
| GuestResource | Functional/ReceptionAndRightsTest.php |

### Filament/Resources/Guests/Pages

| Élément | Tests |
|---|---|
| CreateGuest | indirect (écrans / adresses / parcours) |
| EditGuest | Feature/Admin/AdminScreensTest.php |
| ListGuests | indirect (écrans / adresses / parcours) |

### Filament/Resources/IcalFeeds

| Élément | Tests |
|---|---|
| IcalFeedResource | Functional/ReceptionAndRightsTest.php |

### Filament/Resources/IcalFeeds/Pages

| Élément | Tests |
|---|---|
| CreateIcalFeed | Feature/Admin/AdminScreensTest.php |
| EditIcalFeed | indirect (écrans / adresses / parcours) |
| ListIcalFeeds | Feature/Admin/AdminScreensTest.php, Functional/ReceptionAndRightsTest.php |

### Filament/Resources/Menus

| Élément | Tests |
|---|---|
| MenuResource | indirect (écrans / adresses / parcours) |

### Filament/Resources/Menus/Pages

| Élément | Tests |
|---|---|
| CreateMenu | Feature/AdminActionsTest.php, Functional/ContentManagementTest.php |
| EditMenu | indirect (écrans / adresses / parcours) |
| ListMenus | indirect (écrans / adresses / parcours) |

### Filament/Resources/Places/Pages

| Élément | Tests |
|---|---|
| CreatePlace | Functional/ContentManagementTest.php |
| EditPlace | Feature/Admin/AdminScreensTest.php |
| ListPlaces | indirect (écrans / adresses / parcours) |

### Filament/Resources/Places

| Élément | Tests |
|---|---|
| PlaceResource | indirect (écrans / adresses / parcours) |

### Filament/Resources/Reviews/Pages

| Élément | Tests |
|---|---|
| CreateReview | Functional/ContentManagementTest.php |
| EditReview | Feature/Admin/AdminScreensTest.php |
| ListReviews | indirect (écrans / adresses / parcours) |

### Filament/Resources/Reviews

| Élément | Tests |
|---|---|
| ReviewResource | indirect (écrans / adresses / parcours) |

### Filament/Resources/RoomBlocks/Pages

| Élément | Tests |
|---|---|
| CreateRoomBlock | Feature/Admin/AdminScreensTest.php |
| ListRoomBlocks | Feature/Admin/AdminScreensTest.php |

### Filament/Resources/RoomBlocks

| Élément | Tests |
|---|---|
| RoomBlockResource | Feature/Admin/AdminScreensTest.php |

### Filament/Resources/Rooms/Pages

| Élément | Tests |
|---|---|
| CreateRoom | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Functional/ContentManagementTest.php |
| EditRoom | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Functional/ContentManagementTest.php, Functional/SecurityTest.php |
| ListRooms | Feature/Admin/AdminScreensTest.php |

### Filament/Resources/Rooms/RelationManagers

| Élément | Tests |
|---|---|
| PhotosRelationManager | Feature/Admin/AdminScreensTest.php |
| RatesRelationManager | Feature/Admin/AdminScreensTest.php |
| UnitsRelationManager | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php |

### Filament/Resources/Rooms

| Élément | Tests |
|---|---|
| RoomResource | indirect (écrans / adresses / parcours) |

### Filament/Resources/Users/Pages

| Élément | Tests |
|---|---|
| CreateUser | Feature/Admin/AdminScreensTest.php |
| EditUser | Feature/Admin/AdminScreensTest.php |
| ListUsers | indirect (écrans / adresses / parcours) |

### Filament/Resources/Users

| Élément | Tests |
|---|---|
| UserResource | Feature/Admin/AdminScreensTest.php |

### Filament/Support

| Élément | Tests |
|---|---|
| AdminOnly | Mutation/run.php |
| Fields | indirect (écrans / adresses / parcours) |
| FrenchLabels | indirect (écrans / adresses / parcours) |
| HandlesPhotoUploads | indirect (écrans / adresses / parcours) |
| LocalAvatarProvider | indirect (écrans / adresses / parcours) |
| PhotoUploads | Feature/Admin/AdminScreensTest.php |
| ReceptionCannotDelete | Mutation/run.php |

### Filament/Widgets

| Élément | Tests |
|---|---|
| PendingBookings | indirect (écrans / adresses / parcours) |
| StayStats | indirect (écrans / adresses / parcours) |

### Http/Controllers

| Élément | Tests |
|---|---|
| Controller | indirect (écrans / adresses / parcours) |
| PaymentController | indirect (écrans / adresses / parcours) |
| PrintController | Mutation/run.php |

### Http/Controllers/Site

| Élément | Tests |
|---|---|
| BookingController | Mutation/run.php |
| ExperienceController | indirect (écrans / adresses / parcours) |
| IcalController | indirect (écrans / adresses / parcours) |
| PageController | indirect (écrans / adresses / parcours) |
| RoomController | indirect (écrans / adresses / parcours) |
| SeoController | indirect (écrans / adresses / parcours) |

### Http/Middleware

| Élément | Tests |
|---|---|
| SecurityHeaders | indirect (écrans / adresses / parcours) |
| SetLocale | indirect (écrans / adresses / parcours) |

### Http/Requests

| Élément | Tests |
|---|---|
| BookExperienceRequest | indirect (écrans / adresses / parcours) |
| SearchAvailabilityRequest | indirect (écrans / adresses / parcours) |
| StoreBookingRequest | indirect (écrans / adresses / parcours) |

### Models

| Élément | Tests |
|---|---|
| ActivityLog | Feature/Admin/AdminScreensTest.php |
| Amenity | indirect (écrans / adresses / parcours) |
| Booking | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Feature/Booking/BookingEngineTest.php, Feature/Booking/BookingFlowTest.php … |
| BookingExtra | indirect (écrans / adresses / parcours) |
| BookingRoom | Feature/EdgeCasesTest.php |
| BookingStatusHistory | Functional/ReceptionAndRightsTest.php, Integration/ParallelProcessesTest.php |
| Experience | Feature/Admin/AdminScreensTest.php, Feature/AdminPanelTest.php, Feature/Booking/BookingEngineTest.php, Feature/Booking/BookingFlowTest.php … |
| ExperienceBooking | Feature/ExperienceBookingTest.php, Functional/ContentManagementTest.php, Functional/GuestJourneysTest.php, Functional/ValidationMatrixTest.php … |
| Faq | Feature/EnglishSiteTest.php, Functional/ContentManagementTest.php, Functional/SecurityTest.php |
| Guest | Feature/Database/ConstraintsTest.php, Feature/Database/SchemaIntegrityTest.php, Feature/EdgeCasesTest.php |
| IcalFeed | Feature/Admin/AdminScreensTest.php, Feature/Database/ModelRelationsTest.php, Feature/EdgeCasesTest.php, Feature/IcalSyncTest.php … |
| Invoice | Feature/InvoiceTest.php, Functional/ReceptionAndRightsTest.php, Integration/ParallelProcessesTest.php |
| Menu | Feature/AdminActionsTest.php, Feature/AdminPanelTest.php, Functional/ReceptionAndRightsTest.php |
| MenuItem | indirect (écrans / adresses / parcours) |
| MenuSection | indirect (écrans / adresses / parcours) |
| Payment | Feature/Admin/AdminScreensTest.php, Feature/EdgeCasesTest.php, Feature/OnlinePaymentTest.php, Functional/GuestJourneysTest.php … |
| Place | Feature/Admin/AdminScreensTest.php |
| Review | Feature/Admin/AdminScreensTest.php |
| Room | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Feature/AdminPanelTest.php, Feature/Booking/BookingEngineTest.php … |
| RoomBlock | Feature/Admin/AdminScreensTest.php, Feature/IcalSyncTest.php, Integration/ParallelProcessesTest.php, Integration/RandomizedOperationsTest.php … |
| RoomNight | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Feature/Booking/BookingEngineTest.php, Feature/Booking/BookingFlowTest.php … |
| RoomRate | Feature/Admin/AdminScreensTest.php, Unit/PriceCalculatorTest.php |
| RoomUnit | Feature/Admin/AdminScreensTest.php, Feature/Database/ModelRelationsTest.php, Feature/EdgeCasesTest.php, Functional/ReceptionAndRightsTest.php … |
| Setting | indirect (écrans / adresses / parcours) |
| User | Feature/Admin/AdminScreensTest.php, Feature/AdminActionsTest.php, Feature/AdminPanelTest.php, Feature/ExperienceBookingTest.php … |

### Models/Concerns

| Élément | Tests |
|---|---|
| HasTranslations | indirect (écrans / adresses / parcours) |
| LogsActivity | indirect (écrans / adresses / parcours) |

### Notifications

| Élément | Tests |
|---|---|
| BookingReceived | Feature/Booking/BookingFlowTest.php, Feature/EnglishSiteTest.php, Integration/QueuedMailTest.php |
| BookingUpdated | Feature/EdgeCasesTest.php, Feature/EnglishSiteTest.php, Feature/Sprint6to9Test.php, Functional/ReceptionAndRightsTest.php |
| ExperienceBookingNotice | Feature/EdgeCasesTest.php, Feature/ExperienceBookingTest.php |
| IcalConflict | Feature/EdgeCasesTest.php, Feature/IcalSyncTest.php |

### Providers

| Élément | Tests |
|---|---|
| AppServiceProvider | Mutation/run.php |

### Providers/Filament

| Élément | Tests |
|---|---|
| AdminPanelProvider | indirect (écrans / adresses / parcours) |

### Support

| Élément | Tests |
|---|---|
| CsvExport | Feature/Sprint6to9Test.php |
| Settings | Feature/AdminActionsTest.php, Feature/Booking/BookingEngineTest.php, Feature/Database/ModelRelationsTest.php, Feature/EdgeCasesTest.php … |
| helpers | Functional/GuestJourneysTest.php |

## 5. Défauts trouvés par cette campagne et corrigés

1. **Fiche réservation laissée ouverte pendant qu'un collègue la modifie** : au clic suivant, l'écran plantait en mode développement (et faisait des requêtes en trop en production). Corrigé : les informations liées sont rechargées à chaque clic (`ViewBooking::hydrate`).
2. **Réservation d'expérience toute neuve sans devise** : le calcul du total plantait si on l'utilisait juste après la création (avant relecture). Corrigé : devise MAD connue dès la création (réservations et réservations d'expériences).
3. **Page « introuvable » en anglais brut, sans le design du riad** (« 404 Not Found ») : remplacée par des pages d'erreur au design du site, en français ou en anglais selon l'adresse (403, 404, 419, 429), et des pages 500 / 503 qui s'affichent même si la base de données est en panne.
4. **Code mort retiré** (jamais appelé) : calcul d'occupation par jour, deux fonctions de traduction, un compteur de personnes.

## 6. Lancer les tests

```
php artisan test                                  # 298 tests
php -d pcov.enabled=1 vendor/bin/phpunit --coverage-html=couverture   # rapport de couverture ligne par ligne
npm run mutation                                  # test de mutation (seul, ~12 min)
npm run e2e && sleep 61 && npm run e2e:plus       # 11 parcours navigateur
npm run sweep                                     # 191 écrans (THEME=light pour le mode clair)
npm run a11y                                      # accessibilité
```
