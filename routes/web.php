<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\Site\BookingController;
use App\Http\Controllers\Site\ExperienceController;
use App\Http\Controllers\Site\IcalController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\RoomController;
use App\Http\Controllers\Site\SeoController;
use Illuminate\Support\Facades\Route;

/*
 * Pages du site, en français (sans préfixe) et en anglais (/en, routes « en.* »).
 * Dans les vues, toujours lroute('nom') : la bonne langue est choisie automatiquement.
 */
$site = function (array $p): void {
    Route::get('/', [PageController::class, 'home'])->name('home');
    Route::get($p['rooms'], [RoomController::class, 'index'])->name('rooms.index');
    Route::get($p['rooms'].'/{room:slug}', [RoomController::class, 'show'])->name('rooms.show');
    Route::get($p['table'], [PageController::class, 'table'])->name('table');
    Route::get('/experiences', [ExperienceController::class, 'index'])->name('experiences.index');
    Route::get('/experiences/{experience:slug}', [ExperienceController::class, 'show'])->name('experiences.show');
    Route::post('/experiences/{experience:slug}', [ExperienceController::class, 'book'])->middleware('throttle:booking')->name('experiences.book');
    Route::get($p['xbooking'].'/{reference}', [ExperienceController::class, 'booking'])->name('experience-booking.show');
    Route::get($p['explore'], [PageController::class, 'explore'])->name('explore');
    Route::get($p['gallery'], [PageController::class, 'gallery'])->name('gallery');
    Route::get($p['infos'], [PageController::class, 'infos'])->name('infos');
    Route::get($p['legal'], [PageController::class, 'legal'])->name('legal');
    Route::get($p['privacy'], [PageController::class, 'privacy'])->name('privacy');

    Route::get($p['book'], [BookingController::class, 'search'])->name('booking.search');
    Route::get($p['book'].$p['details'], [BookingController::class, 'details'])->name('booking.details');
    Route::post($p['book'], [BookingController::class, 'store'])->middleware('throttle:booking')->name('booking.store');
    Route::get($p['booking'].'/{reference}', [BookingController::class, 'show'])->name('booking.show');
    Route::get($p['booking'].'/{reference}/'.$p['pay'], [PaymentController::class, 'start'])->middleware('throttle:booking')->name('booking.pay');
    Route::get($p['booking'].'/{reference}/'.$p['print'], [PrintController::class, 'confirmation'])->name('booking.print');
};

Route::middleware('locale:fr')->group(fn () => $site([
    'rooms' => '/chambres', 'table' => '/table', 'explore' => '/explorer', 'gallery' => '/galerie', 'infos' => '/infos',
    'legal' => '/mentions-legales', 'privacy' => '/confidentialite',
    'book' => '/reserver', 'details' => '/coordonnees', 'booking' => '/reservation', 'print' => 'imprimer', 'pay' => 'paiement', 'xbooking' => '/experience',
]));

Route::prefix('en')->name('en.')->middleware('locale:en')->group(fn () => $site([
    'rooms' => '/rooms', 'table' => '/dining', 'explore' => '/explore', 'gallery' => '/gallery', 'infos' => '/info',
    'legal' => '/legal-notice', 'privacy' => '/privacy',
    'book' => '/book', 'details' => '/details', 'booking' => '/booking', 'print' => 'print', 'pay' => 'pay', 'xbooking' => '/experience-booking',
]));

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/ical/unite/{token}.ics', [IcalController::class, 'unit'])->where('token', '[A-Za-z0-9]{40}')->name('ical.unit');
    Route::get('/ical/calendrier/{token}.ics', [IcalController::class, 'feed'])->where('token', '[A-Za-z0-9]{40}')->name('ical.feed');
});

// Factures imprimables (équipe connectée à l'admin)
Route::middleware(['auth'])->get('/admin/factures/{invoice}', [PrintController::class, 'invoice'])->name('invoice.print');

// Retours des banques (serveur à serveur, signés ; sans CSRF ni session)
Route::post('/paiement/cmi/callback', [PaymentController::class, 'cmiCallback'])->name('payments.cmi.callback');
Route::post('/paiement/stripe/webhook', [PaymentController::class, 'stripeWebhook'])->name('payments.stripe.webhook');
