<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        Gate::authorize('viewAny', Fixture::class);

        $withTeams = Fixture::with(['homeTeam', 'awayTeam', 'venue']);

        return view('dashboard', [
            'upcoming' => (clone $withTeams)->withStatus('scheduled')
                ->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->orderBy('id')->limit(3)->get(),
            'results' => (clone $withTeams)->withStatus('completed')
                ->orderByDesc('scheduled_at')->orderByDesc('id')->limit(3)->get(),
        ]);
    }
}
