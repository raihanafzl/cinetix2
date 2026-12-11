<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeatSelectionController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/film/{film}', [CatalogController::class, 'show'])->name('films.show');

// Webhook Midtrans: publik, dikecualikan dari CSRF (bootstrap/app.php), diverifikasi lewat signature_key.
Route::post('/midtrans/notification', MidtransNotificationController::class)->name('midtrans.notification');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/jadwal/{showtime}/kursi', [SeatSelectionController::class, 'show'])->name('seats.show');
    Route::post('/jadwal/{showtime}/kursi', [SeatSelectionController::class, 'store'])->name('seats.store');
    Route::get('/checkout/{booking}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{booking}/bayar', [PaymentController::class, 'token'])->name('payments.token');
    Route::get('/riwayat', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/pesanan/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/tiket/{booking}', [TicketController::class, 'show'])->name('tickets.show');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('films', Admin\FilmController::class)->except('show');
    Route::resource('cinemas', Admin\CinemaController::class)->except('show');
    Route::resource('studios', Admin\StudioController::class)->except('show');
    Route::resource('showtimes', Admin\ShowtimeController::class)->except('show');
    Route::get('transaksi', [Admin\TransactionController::class, 'index'])->name('transactions.index');
    Route::get('tiket', [Admin\TicketValidationController::class, 'index'])->name('tickets.index');
    Route::post('tiket/{booking}/check-in', [Admin\TicketValidationController::class, 'checkIn'])->name('tickets.checkin');
});

require __DIR__.'/auth.php';
