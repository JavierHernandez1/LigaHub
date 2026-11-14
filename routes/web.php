<?php

use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FixtureController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('competitions', CompetitionController::class);
    Route::get('fixtures/{fixture}/squads', [FixtureController::class, 'squads'])->name('fixtures.squads');
    Route::resource('fixtures', FixtureController::class);
});

Route::view('/admin', 'admin.dashboard')->middleware(['auth', 'role:admin'])->name('admin.dashboard');
