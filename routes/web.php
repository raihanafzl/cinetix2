<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/film/{film}', [CatalogController::class, 'show'])->name('films.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('films', Admin\FilmController::class)->except('show');
    Route::resource('cinemas', Admin\CinemaController::class)->except('show');
    Route::resource('studios', Admin\StudioController::class)->except('show');
    Route::resource('showtimes', Admin\ShowtimeController::class)->except('show');
});

require __DIR__.'/auth.php';
