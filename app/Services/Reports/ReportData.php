<?php

namespace App\Services\Reports;

use App\Http\Requests\Reports\DownloadReportRequest;
use App\Models\Fixture;
use App\Models\PlayerTeam;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use App\Services\FixtureQueries;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReportData
{
    public const MAX_ROWS = 500;

    public const TYPES = ['calendar' => 'Calendario de partidos', 'squad' => 'Plantilla de equipo'];

    public function context(User $user, string $report, array $filters): array
    {
        abort_unless(array_key_exists($report, self::TYPES), 404);
        $valid = Validator::make($filters, DownloadReportRequest::rulesFor($report, $user, filled($filters['from'] ?? null)),
            (new DownloadReportRequest)->messages())->validate();
        $season = Season::with('competition')->where('competition_id', $valid['competition'])->findOrFail($valid['season']);
        $team = filled($valid['team'] ?? null) ? Team::withTrashed()->findOrFail($valid['team']) : null;
        if ($report === 'squad') {
            Gate::forUser($user)->authorize('view', $team);
        } else {
            Gate::forUser($user)->authorize('viewAny', Fixture::class);
        }
        if ($team && ! Team::withTrashed()->withSeasonActivity($season->id)->whereKey($team->id)->exists()) {
            throw ValidationException::withMessages(['team' => 'El equipo no participa en la temporada seleccionada.']);
        }

        return ['filters' => $valid, 'season' => $season, 'competition' => $season->competition,
            'team' => $team, 'generatedAt' => now(), 'title' => self::TYPES[$report]];
    }

    public function build(User $user, string $report, array $filters): array
    {
        $context = $this->context($user, $report, $filters);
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
            throw ValidationException::withMessages(['report' => 'El informe supera 500 filas. Reduce el ámbito o los filtros.']);
        }
    }
}
