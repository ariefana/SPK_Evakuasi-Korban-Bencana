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
    Route::get('/victims', [EvakuasiController::class, 'victims'])->name('victims.index');
    Route::get('/spk/calculate', [EvakuasiController::class, 'calculate'])->name('spk.calculate');
    Route::get('/spk/rankings', [EvakuasiController::class, 'rankings'])->name('spk.rankings');
    
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
