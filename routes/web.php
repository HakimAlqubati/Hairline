<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Customer\CustomerProfileController;
use App\Http\Controllers\HairlineController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\TrackSiteVisit;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hairline Beauty Salon — Customer-Facing App Routes
|--------------------------------------------------------------------------
*/

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/services/suggestions', [HairlineController::class, 'searchSuggestions'])->name('services.suggestions');

Route::middleware(TrackSiteVisit::class)->group(function (): void {
    Route::get('/', [HairlineController::class, 'show'])->defaults('initialView', 'home')->name('home');
    Route::get('/about', [HairlineController::class, 'show'])->defaults('initialView', 'about')->name('about');
    Route::get('/services', [HairlineController::class, 'show'])->defaults('initialView', 'services')->name('services');
    Route::get('/services/{slug}', [HairlineController::class, 'showServiceCategory'])->name('services.category');
    Route::get('/specialists', [HairlineController::class, 'show'])->defaults('initialView', 'specialists')->name('specialists');
    Route::get('/specialists/{slug}', [HairlineController::class, 'showSpecialist'])->name('specialists.show');
    Route::get('/booking', [HairlineController::class, 'show'])->defaults('initialView', 'booking')->name('booking');
    Route::get('/profile', [HairlineController::class, 'show'])->defaults('initialView', 'account')->name('profile');
    Route::get('/my-bookings', [HairlineController::class, 'show'])->defaults('initialView', 'account')->name('my_bookings');
    Route::get('/bookings', [HairlineController::class, 'show'])->defaults('initialView', 'account')->name('bookings');
    Route::get('/contact', [HairlineController::class, 'show'])->defaults('initialView', 'contact')->name('contact');
    Route::get('/privacy', [HairlineController::class, 'show'])->defaults('initialView', 'privacy')->name('privacy');
});

Route::get('/booking/availability', [BookingController::class, 'getAvailability'])->name('booking.availability');
Route::post('/booking/send-otp', [BookingController::class, 'sendOtp'])->name('booking.send_otp');
Route::post('/booking/verify-otp', [BookingController::class, 'verifyOtpAndConfirmBooking'])->name('booking.verify_otp');
Route::post('/booking/verify-phone', [BookingController::class, 'verifyPhone'])->name('booking.verify_phone');
Route::post('/booking/guest-confirm', [BookingController::class, 'confirmGuestBooking'])->name('booking.guest_confirm');
Route::post('/booking/google-register', [GoogleAuthController::class, 'registerWithGoogle'])->name('booking.google_register');
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirectToGoogle'])->name('booking.google_redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('booking.google_callback');
Route::post('/profile/update', [CustomerProfileController::class, 'updateProfile'])->name('profile.update');
Route::post('/profile/logout', [CustomerProfileController::class, 'logout'])->name('profile.logout');
