<?php

/*
 * Test de mutation « maison » : on casse volontairement une règle métier (un seul changement à la fois),
 * on relance les tests concernés, et ils DOIVENT échouer (mutant « tué »). Un mutant qui survit = trou dans les tests.
 * Le fichier d'origine est toujours restauré, même en cas d'erreur ou d'arrêt.
 *
 * Usage : php tests/Mutation/run.php [filtre]
 */

$root = dirname(__DIR__, 2);
chdir($root);
$U = 'tests/Unit';
$B = 'tests/Feature/Booking tests/Feature/Database';
$mutants = [
    // [fichier, avant, après, tests à lancer, description]
    ['app/Domain/Availability/StayPeriod.php', '$out->lessThanOrEqualTo($in)', '$out->lessThan($in)', $U, 'départ le jour de l\'arrivée accepté'],
    ['app/Domain/Availability/StayPeriod.php', '$in->diffInDays($out) > $maxNights', '$in->diffInDays($out) >= $maxNights', $U, 'séjour de 30 nuits refusé'],
    ['app/Domain/Availability/StayPeriod.php', '$d->lessThan($this->checkOut)', '$d->lessThanOrEqualTo($this->checkOut)', $U, 'nuit du départ comptée'],
    ['app/Domain/Availability/StayPeriod.php', 'return $this->checkIn->lessThan($other->checkOut)', 'return $this->checkIn->lessThanOrEqualTo($other->checkOut)', $U, 'départ/arrivée le même jour = chevauchement'],
    ['app/Domain/Pricing/PriceCalculator.php', '$r->starts_on->lessThanOrEqualTo($night)', '$r->starts_on->lessThan($night)', $U, 'premier jour de saison au prix de base'],
    ['app/Domain/Pricing/PriceCalculator.php', '$r->ends_on->greaterThan($night)', '$r->ends_on->greaterThanOrEqualTo($night)', $U, 'jour de fin de saison au prix de saison'],
    ['app/Domain/Pricing/PriceCalculator.php', 'max($minNights, $rate->min_nights)', 'min($minNights, $rate->min_nights)', $U, 'minimum de nuits ignoré'],
    ['app/Domain/Availability/AvailabilityService.php', "\$q->where('night', '>=', \$period->checkIn->toDateString())\n                    ->where('night', '<', \$period->checkOut->toDateString());", "\$q->where('night', '>=', \$period->checkIn->toDateString())\n                    ->where('night', '<=', \$period->checkOut->toDateString());", $B, 'nuit du départ bloque l\'unité'],
    ['app/Domain/Availability/AvailabilityService.php', "->where('max_guests', '>=', \$adults + \$children)", "->where('max_guests', '>', \$adults + \$children)", $B.' tests/Functional/GuestJourneysTest.php', 'chambre pleine capacité non proposée'],
    ['app/Domain/Availability/AvailabilityService.php', "->where('max_adults', '>=', \$adults)", '', $B.' tests/Functional/GuestJourneysTest.php', 'capacité adultes non vérifiée à la recherche'],
    ['app/Actions/Booking/CreateBooking.php', '$req->period->nightsCount() < $quote->minNights', 'false', $B.' tests/Feature/SitePagesTest.php', 'minimum de nuits non appliqué à la réservation'],
    ['app/Actions/Booking/CreateBooking.php', 'if ($req->adults > $capAdults || $req->adults + $req->children > $capGuests)', 'if ($req->adults > $capAdults)', $B, 'enfants non comptés dans la capacité'],
    ['app/Actions/Booking/CreateBooking.php', "'total_cents' => \$roomsTotal + \$extrasTotal,", "'total_cents' => \$roomsTotal + \$extrasTotal + 100,", $B, 'total faux'],
    ['app/Actions/Booking/CreateBooking.php', "->addHours((int) \$this->settings->get('pending_hold_hours', 24))", '->addHours(240)', $B.' tests/Feature/Sprint6to9Test.php tests/Integration/SchedulerAndCommandsTest.php', 'délai de réponse réglable ignoré'],
    ['app/Enums/BookingStatus.php', 'self::Pending => [self::Confirmed, self::Cancelled, self::Expired],', 'self::Pending => [self::Confirmed, self::Cancelled, self::Expired, self::Completed],', $U.' '.$B, 'demande terminée sans séjour'],
    ['app/Enums/BookingStatus.php', 'self::Completed, self::Cancelled, self::Expired, self::NoShow => [],', 'self::Completed, self::Expired, self::NoShow => [], self::Cancelled => [self::Confirmed],', $U.' '.$B, 'réservation annulée ressuscitée'],
    ['app/Actions/Booking/ExpirePendingBookings.php', "->where('expires_at', '<', now())", "->where('expires_at', '>', now())", 'tests/Feature tests/Integration/SchedulerAndCommandsTest.php', 'mauvaises demandes expirées'],
    ['app/Domain/Pricing/Money.php', 'if ($factor < 0)', 'if ($factor < -1)', $U, 'montant négatif possible'],
    ['app/Domain/Pricing/Money.php', "\$txt .= ','.str_pad", "\$txt .= '.'.str_pad", $U, 'format des centimes'],
    ['app/Domain/Payments/CmiGateway.php', "return \$given !== '' && hash_equals(", "return \$given !== '' || hash_equals(", $U.' tests/Feature/OnlinePaymentTest.php', 'signature bancaire non vérifiée'],
    ['app/Domain/Payments/StripeGateway.php', 'abs(($now ?? time()) - $t) > self::TOLERANCE_SECONDS', 'false', 'tests/Feature/OnlinePaymentTest.php', 'vieux webhook Stripe rejoué accepté'],
    ['app/Domain/Payments/PaymentService.php', '(int) ceil($booking->total_cents', '(int) floor($booking->total_cents', 'tests/Feature/OnlinePaymentTest.php tests/Functional', 'acompte arrondi vers le bas'],
    ['app/Domain/Payments/PaymentService.php', 'return min($booking->total_cents, $cents);', 'return $cents;', 'tests/Feature/OnlinePaymentTest.php tests/Functional', 'acompte supérieur au total'],
    ['app/Domain/Calendar/IcalParser.php', "=== 'CANCELLED'", "=== 'CANCELED'", $U.' tests/Feature/IcalSyncTest.php', 'réservation Airbnb annulée bloque quand même'],
    ['app/Domain/Calendar/IcalParser.php', '$start->diffInDays($end) > 366', '$start->diffInDays($end) > 36600', $U, 'événement sans fin accepté'],
    ['app/Domain/Calendar/IcalParser.php', '$end <= $notBefore', '$end < $notBefore', $U, 'événement terminé importé'],
    ['app/Actions/Experiences/BookExperience.php', '$taken + $people > $x->daily_capacity', '$taken > $x->daily_capacity', 'tests/Feature/ExperienceBookingTest.php tests/Integration', 'places des expériences dépassées'],
    ['app/Actions/Billing/IssueInvoice.php', '$seq = $last + 1;', '$seq = $last + 2;', 'tests/Feature/InvoiceTest.php tests/Integration', 'trou dans la numérotation des factures'],
    ['app/Http/Controllers/Site/BookingController.php', "abort_unless(is_string(\$t = \$request->query('t')) && hash_equals(\$booking->public_token, \$t), 404);", '', 'tests/Functional/SecurityTest.php tests/Feature/Booking', 'page de réservation lisible sans lien secret'],
    ['app/Http/Controllers/PrintController.php', "abort_unless(is_string(\$t = \$request->query('t')) && hash_equals(\$booking->public_token, \$t), 404);", '', 'tests/Functional/SecurityTest.php', 'confirmation imprimable sans lien secret'],
    ['app/Providers/AppServiceProvider.php', 'Limit::perMinute(6)', 'Limit::perMinute(600)', 'tests/Functional/GuestJourneysTest.php', 'anti-spam des formulaires désactivé'],
    ['app/Filament/Support/AdminOnly.php', 'return $u instanceof User && $u->isAdmin();', 'return $u instanceof User;', 'tests/Functional/ReceptionAndRightsTest.php tests/Feature/AdminPanelTest.php', 'réception accède aux écrans admin'],
    ['app/Filament/Support/ReceptionCannotDelete.php', "canDelete(Model \$record): bool\n    {\n        \$u = Auth::user();\n\n        return \$u instanceof User && \$u->isAdmin();", "canDelete(Model \$record): bool\n    {\n        \$u = Auth::user();\n\n        return \$u instanceof User;", 'tests/Functional/ReceptionAndRightsTest.php', 'réception peut supprimer'],
    ['app/Models/User.php', 'return $this->is_active;', 'return true;', 'tests/Functional/ReceptionAndRightsTest.php tests/Feature/AdminPanelTest.php', 'compte désactivé peut se connecter'],
];

$filter = $argv[1] ?? null;
$killed = $survived = 0;
$report = [];
foreach ($mutants as $i => [$file, $from, $to, $tests, $label]) {
    if ($filter && ! str_contains($file.$label, $filter)) {
        continue;
    }
    $orig = file_get_contents($file);
    $n = substr_count($orig, $from);
    if ($n !== 1) {
        fwrite(STDERR, sprintf("✗ #%02d %s : motif trouvé %d fois dans %s (mettre à jour le mutant)\n", $i + 1, $label, $n, $file));
        $report[] = ['#' => $i + 1, 'mutant' => $label, 'result' => 'invalide'];
        $survived++;

        continue;
    }
    file_put_contents($file, str_replace($from, $to, $orig));
    try {
        $t0 = microtime(true);
        exec("php vendor/bin/phpunit --no-output --stop-on-failure --stop-on-error $tests 2>&1", $out, $code);
        $ok = $code !== 0;
    } finally {
        file_put_contents($file, $orig);
    }
    $ok ? $killed++ : $survived++;
    $report[] = ['#' => $i + 1, 'mutant' => $label, 'result' => $ok ? 'tué' : 'SURVIVANT', 's' => round(microtime(true) - $t0, 1)];
    printf("%s #%02d %-55s %5.1fs\n", $ok ? '✓ tué     ' : '✗ SURVIT  ', $i + 1, $label, microtime(true) - $t0);
    $out = [];
}
$total = $killed + $survived;
printf("\nScore de mutation : %d/%d mutants tués (%d %%)\n", $killed, $total, $total ? round(100 * $killed / $total) : 0);
file_put_contents(sys_get_temp_dir().'/mutation.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
exit($survived ? 1 : 0);
