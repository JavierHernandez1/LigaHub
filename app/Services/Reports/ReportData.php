<?php

namespace App\Services\Reports;

use App\Http\Requests\Reports\DownloadReportRequest;
use App\Models\Fixture;
use App\Models\PlayerTeam;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use App\Services\FixtureQueries;
use App\Services\SeasonReports;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReportData
{
    public const MAX_ROWS = 500;

    public const TYPES = ['calendar' => 'Calendario de partidos', 'squad' => 'Plantilla de equipo', 'season' => 'Informe general de temporada'];

    public function context(User $user, string $report, array $filters): array
    {
        abort_unless(array_key_exists($report, self::TYPES), 404);
        $valid = Validator::make($filters, DownloadReportRequest::rulesFor($report, $user, filled($filters['from'] ?? null)),
            (new DownloadReportRequest)->messages())->validate();
        $season = Season::with('competition')->where('competition_id', $valid['competition'])->findOrFail($valid['season']);
        $team = filled($valid['team'] ?? null) ? Team::withTrashed()->findOrFail($valid['team']) : null;
        if ($report === 'squad') {
            Gate::forUser($user)->authorize('view', $team);
        } elseif ($report === 'season') {
            Gate::forUser($user)->authorize('update', $season->competition);
        } else {
            Gate::forUser($user)->authorize('viewAny', Fixture::class);
        }
        if ($team && ! Team::withTrashed()->withSeasonActivity($season->id)->whereKey($team->id)->exists()) {
            throw ValidationException::withMessages(['team' => __('El equipo no participa en la temporada seleccionada.')]);
        }

        return ['filters' => $valid, 'season' => $season, 'competition' => $season->competition,
            'team' => $team, 'generatedAt' => now(), 'title' => __(self::TYPES[$report])];
    }

    public function build(User $user, string $report, array $filters): array
    {
        $context = $this->context($user, $report, $filters);
        if ($report === 'season') {
            return $this->overview($user, $context);
        }
        if ($report === 'calendar') {
            $fixtures = app(FixtureQueries::class)->filtered($context['filters'], $user)
                ->orderBy('scheduled_at')->orderBy('id')->limit(self::MAX_ROWS + 1)->get();
            $this->limit($fixtures);

            return [...$context, 'fixtures' => $fixtures];
        }
        $members = PlayerTeam::where('season_id', $context['season']->id)->where('team_id', $context['team']->id)
            ->with('player')->orderBy('squad_number')->limit(self::MAX_ROWS + 1)->get();
        $this->limit($members);

        return [...$context, 'members' => $members,
            'coaches' => $context['team']->coaches()->withRole('coach')->orderBy('name')->get(['users.id', 'users.name'])];
    }

    public function limit(Collection $rows): void
    {
        if ($rows->count() > self::MAX_ROWS) {
            throw ValidationException::withMessages(['report' => __('El informe supera 500 filas. Reduce el ámbito o los filtros.')]);
        }
    }

    private function overview(User $user, array $context): array
    {
        $season = $context['season'];
        $inSeason = fn ($query) => $query->where('season_id', $season->id);
        $scored = fn ($query) => $inSeason($query)->withStatus('completed')->whereNotNull('home_score')->whereNotNull('away_score');
        $teams = Team::withTrashed()->withSeasonActivity($season->id)
            ->withCount(['homeFixtures as home_total' => $inSeason, 'awayFixtures as away_total' => $inSeason])
            ->withSum(['homeFixtures as home_goals_for' => $scored], 'home_score')
            ->withSum(['awayFixtures as away_goals_for' => $scored], 'away_score')
            ->withSum(['homeFixtures as home_goals_against' => $scored], 'away_score')
            ->withSum(['awayFixtures as away_goals_against' => $scored], 'home_score')
            ->orderBy('name')->limit(self::MAX_ROWS + 1)->get();
        $this->limit($teams);
        $fixtures = app(FixtureQueries::class)->filtered(['season' => $season->id, 'status' => 'completed'], $user)
            ->orderBy('scheduled_at')->limit(self::MAX_ROWS + 1)->get();
        $this->limit($fixtures);
        $reports = app(SeasonReports::class);
        $summary = [...$reports->activity($season),
            'Programados' => $season->fixtures()->withStatus('scheduled')->count(),
            'Aplazados' => $season->fixtures()->withStatus('postponed')->count(),
            'Finalizados con marcador incompleto' => $season->fixtures()->withStatus('completed')
                ->where(fn ($query) => $query->whereNull('home_score')->orWhereNull('away_score'))->count()];

        return [...$context, 'summary' => $summary, 'fixtures' => $fixtures, 'discipline' => $reports->discipline($season),
            'activity' => $teams->map(fn (Team $team) => [
                'id' => $team->id, 'name' => $team->name, 'affiliations' => $team->affiliated_players,
                'home' => $team->home_total, 'away' => $team->away_total,
                'completed' => $team->home_completed + $team->away_completed,
                'goals_for' => (int) ($team->home_goals_for + $team->away_goals_for),
                'goals_against' => (int) ($team->home_goals_against + $team->away_goals_against),
            ])];
    }
}
