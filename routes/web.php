<?php

use App\Http\Controllers\Admin\GameServerController;
use App\Http\Controllers\Admin\InviteController as AdminInviteController;
use App\Http\Controllers\Admin\LinkController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeployController;
use App\Http\Controllers\InviteRegistrationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::middleware('guest')->group(function () {
    Route::get('einladung/{token}', [InviteRegistrationController::class, 'create'])
        ->name('einladung.zeigen');

    Route::post('einladung/{token}', [InviteRegistrationController::class, 'store'])
        ->middleware('throttle:6,1')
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

        Route::get('server', [GameServerController::class, 'index'])->name('server.index');
        Route::post('server', [GameServerController::class, 'store'])->name('server.store');
        Route::patch('server/{gameServer}', [GameServerController::class, 'update'])->name('server.update');
        Route::delete('server/{gameServer}', [GameServerController::class, 'destroy'])->name('server.destroy');

        Route::get('verbindungen', [LinkController::class, 'index'])->name('verbindungen.index');
        Route::post('verbindungen', [LinkController::class, 'store'])->name('verbindungen.store');
        Route::patch('verbindungen/{link}', [LinkController::class, 'update'])->name('verbindungen.update');
        Route::delete('verbindungen/{link}', [LinkController::class, 'destroy'])->name('verbindungen.destroy');

        Route::get('mitglieder', [MemberController::class, 'index'])->name('mitglieder.index');
        Route::patch('mitglieder/{member}', [MemberController::class, 'update'])->name('mitglieder.update');
    });
});

if (config('fail4free.deploy_key')) {
    Route::get('__deploy/{key}', DeployController::class)
        ->middleware('throttle:5,1')
        ->name('deploy');
}

require __DIR__.'/auth.php';
