<?php

use App\Http\Controllers\Admin\InviteController as AdminInviteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InviteRegistrationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('einladung/{token}', [InviteRegistrationController::class, 'create'])
        ->name('einladung.zeigen');

    Route::post('einladung/{token}', [InviteRegistrationController::class, 'store'])
        ->name('einladung.registrieren');
});

Route::middleware('auth')->group(function () {
    Route::get('/start', [DashboardController::class, 'index'])->name('start');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('einladungen', [AdminInviteController::class, 'index'])->name('einladungen.index');
        Route::post('einladungen', [AdminInviteController::class, 'store'])->name('einladungen.store');
        Route::post('einladungen/{invite}/erneut-senden', [AdminInviteController::class, 'resend'])->name('einladungen.resend');
        Route::delete('einladungen/{invite}', [AdminInviteController::class, 'destroy'])->name('einladungen.destroy');
    });
});

require __DIR__.'/auth.php';
