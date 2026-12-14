<?php

use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FixtureController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\Reports\DownloadReportController;
use App\Http\Controllers\SeasonOperationController;
use App\Http\Controllers\SquadMembershipController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::post('/locale', LocaleController::class)->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::view('/manage/competitions', 'manage.competitions')->middleware('can:viewAny,App\Models\Competition')->name('manage.competitions');
    Route::view('/manage/teams', 'manage.teams')->middleware('can:viewAny,App\Models\Team')->name('manage.teams');
    Route::view('/manage/players', 'manage.players')->middleware('can:viewAny,App\Models\Player')->name('manage.players');
    Route::view('/reports', 'reports.index')->name('reports.index');
    Route::get('/reports/{report}', DownloadReportController::class)
        ->where('report', 'calendar|squad|season')->name('reports.download');

    Route::resource('competitions', CompetitionController::class);
    Route::scopeBindings()->prefix('competitions/{competition}/seasons/{season}/operations')
        ->name('competitions.seasons.operations.')->controller(SeasonOperationController::class)->group(function (): void {
            Route::get('/', 'show')->name('show');
            Route::post('/activity', 'activity')->name('activity');
            Route::post('/review-matchday', 'review')->name('review');
        });
    Route::get('fixtures/{fixture}/squads', [FixtureController::class, 'squads'])->name('fixtures.squads');
    Route::patch('fixtures/{fixture}/result', [FixtureController::class, 'recordResult'])->name('fixtures.result');
    Route::resource('fixtures', FixtureController::class);
    Route::resource('teams', TeamController::class)->only(['index', 'show']);
    Route::scopeBindings()->prefix('teams/{team}/squad')->name('teams.squad.')->group(function (): void {
        Route::get('create', [SquadMembershipController::class, 'create'])->name('create');
        Route::post('/', [SquadMembershipController::class, 'store'])->name('store');
        Route::get('{squadMembership}/edit', [SquadMembershipController::class, 'edit'])->name('edit');
        Route::patch('{squadMembership}', [SquadMembershipController::class, 'update'])->name('update');
    });
    Route::post('teams/{team}/coaches', [TeamController::class, 'assignCoach'])->name('teams.coaches.store');
    Route::delete('teams/{team}/coaches/{coach}', [TeamController::class, 'removeCoach'])->name('teams.coaches.destroy');
    Route::get('players/{player}', [PlayerController::class, 'show'])->name('players.show');
    Route::patch('players/{player}/account', [PlayerController::class, 'assignAccount'])->name('players.account');
});

Route::view('/admin', 'admin.dashboard')->middleware(['auth', 'role:admin'])->name('admin.dashboard');
