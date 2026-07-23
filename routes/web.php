<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\EvakuasiController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/login');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [EvakuasiController::class, 'dashboard'])->name('dashboard');
    Route::get('/disasters', [EvakuasiController::class, 'disasters'])->name('disasters.index');
    Route::post('/disasters', [EvakuasiController::class, 'storeDisaster'])->name('disasters.store');
    Route::put('/disasters/{id}', [EvakuasiController::class, 'updateDisaster'])->name('disasters.update');
    Route::delete('/disasters/{id}', [EvakuasiController::class, 'destroyDisaster'])->name('disasters.destroy');

    Route::get('/victims', [EvakuasiController::class, 'victims'])->name('victims.index');
    Route::post('/victims', [EvakuasiController::class, 'storeVictim'])->name('victims.store');
    Route::put('/victims/{id}', [EvakuasiController::class, 'updateVictim'])->name('victims.update');
    Route::delete('/victims/{id}', [EvakuasiController::class, 'destroyVictim'])->name('victims.destroy');

    Route::get('/spk/calculate', [EvakuasiController::class, 'calculate'])->name('spk.calculate');
    Route::post('/spk/ahp-weights', [EvakuasiController::class, 'saveAhpWeights'])->name('spk.ahp-weights');
    Route::get('/spk/rankings', [EvakuasiController::class, 'rankings'])->name('spk.rankings');
    
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
