<?php

use App\Http\Controllers\Site\BookingController;
use App\Http\Controllers\Site\ExperienceController;
use App\Http\Controllers\Site\IcalController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\RoomController;
use App\Http\Controllers\Site\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/chambres', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/chambres/{room:slug}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('/table', [PageController::class, 'table'])->name('table');
Route::get('/experiences', [ExperienceController::class, 'index'])->name('experiences.index');
Route::get('/experiences/{experience:slug}', [ExperienceController::class, 'show'])->name('experiences.show');
Route::get('/explorer', [PageController::class, 'explore'])->name('explore');
Route::get('/infos', [PageController::class, 'infos'])->name('infos');
Route::get('/mentions-legales', [PageController::class, 'legal'])->name('legal');
Route::get('/confidentialite', [PageController::class, 'privacy'])->name('privacy');

Route::get('/reserver', [BookingController::class, 'search'])->name('booking.search');
Route::get('/reserver/coordonnees', [BookingController::class, 'details'])->name('booking.details');
Route::post('/reserver', [BookingController::class, 'store'])->middleware('throttle:booking')->name('booking.store');
Route::get('/reservation/{reference}', [BookingController::class, 'show'])->name('booking.show');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/ical/unite/{token}.ics', [IcalController::class, 'unit'])->where('token', '[A-Za-z0-9]{40}')->name('ical.unit');
    Route::get('/ical/calendrier/{token}.ics', [IcalController::class, 'feed'])->where('token', '[A-Za-z0-9]{40}')->name('ical.feed');
});
