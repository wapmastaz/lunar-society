<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContestMapController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\RenewalController;
use App\Http\Controllers\StripeWebhookController;
use App\Services\Contest;
use Illuminate\Support\Facades\Route;

// Public site
Route::livewire('/', 'pages::home')->name('home');
Route::livewire('claim/{tier?}', 'pages::claim')->name('claim');
Route::livewire('founders', 'pages::founders')->name('founders');
Route::livewire('membership', 'pages::souvenirs')->name('souvenirs');
Route::get('membership/renew/{order}', RenewalController::class)->middleware('throttle:30,1')->name('membership.renew');
Route::livewire('membership/{product}', 'pages::souvenir-checkout')->name('souvenirs.show');
Route::permanentRedirect('souvenirs', 'membership');
Route::get('souvenirs/{product}', fn (string $product) => redirect('membership/'.rawurlencode($product), 301));
Route::livewire('orders/{order}', 'pages::order-status')->name('orders.show');

Route::view('charter', 'site.charter')->name('charter');
Route::view('plaque', 'site.plaque')->name('plaque');
Route::view('supporters', 'site.supporters')->name('supporters');
Route::view('faq', 'site.faq')->name('faq');
Route::view('about', 'site.about')->name('about');
Route::view('terms', 'site.terms')->name('terms');
Route::view('privacy', 'site.privacy')->name('privacy');
Route::view('disclaimer', 'site.disclaimer')->name('disclaimer');
Route::view('fallen-astronauts-fund', 'site.fallen-astronauts-fund')->name('fund');

// Virtual Moon Base Contest
Route::view('game', 'site.game')->name('game');
Route::livewire('moonbase', 'pages::moonbase')->name('moonbase');
// The draft rules stay private until the game opens.
Route::get('moonbase/rules', fn () => Contest::isOpen() ? view('site.moonbase-rules') : redirect()->route('moonbase'))->name('moonbase.rules');
Route::get('moonbase/map.json', ContestMapController::class)->middleware('throttle:120,1')->name('moonbase.map');
Route::livewire('moonbase/me/{player}', 'pages::moonbase-player')->middleware('signed')->name('moonbase.player');

// Stripe Checkout
Route::post('checkout/{order}', [CheckoutController::class, 'start'])->middleware('throttle:30,1')->name('checkout.start');
Route::get('checkout/{order}/return', [CheckoutController::class, 'return'])->name('checkout.return');
Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

// Admin
Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', '/admin')->name('dashboard');
    Route::livewire('admin', 'pages::admin.orders')->name('admin.orders');
    Route::get('admin/exports/engraving.csv', [ExportController::class, 'engraving'])->name('admin.exports.engraving');
    Route::get('admin/exports/shipping.csv', [ExportController::class, 'shipping'])->name('admin.exports.shipping');
    Route::get('admin/exports/contacts.csv', [ExportController::class, 'contacts'])->name('admin.exports.contacts');
    Route::livewire('admin/contest', 'pages::admin.contest')->name('admin.contest');
    Route::get('admin/exports/contest-players.csv', [ExportController::class, 'contestPlayers'])->name('admin.exports.contest-players');
    Route::get('admin/exports/contest-selections.csv', [ExportController::class, 'contestSelections'])->name('admin.exports.contest-selections');
});

require __DIR__.'/settings.php';
