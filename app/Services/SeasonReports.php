<?php

namespace App\Services;

use App\Models\MatchEvent;
use App\Models\Player;
use App\Models\Season;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SeasonReports
{
    public function season(mixed $id): Season
    {
        Validator::make(['season' => $id], ['season' => ['required', 'integer', 'min:1']], [
            'season.*' => 'Indica un identificador de temporada entero y positivo.',
        ])->validate();

        return Season::whereHas('competition')->find($id)
            ?? throw ValidationException::withMessages(['season' => 'La temporada no existe o su competición está retirada.']);
    }

    /** @return array<string, int> */
    public function activity(Season $season): array
    {
        $teams = Team::withTrashed()->withSeasonActivity($season->id);
        $totals = DB::query()->fromSub($teams->toBase(), 'activity')->selectRaw(
            'COUNT(*) AS teams, COALESCE(SUM(affiliated_players), 0) AS players'
        )->first();

        return [
            'Equipos participantes' => (int) $totals->teams,
            'Jugadores afiliados' => (int) $totals->players,
            'Partidos' => $season->fixtures()->count(),
            'Finalizados' => $season->fixtures()->withStatus('completed')->count(),
            'Pendientes' => $season->fixtures()->whereIn('status', ['scheduled', 'postponed'])->count(),
            'Cancelados' => $season->fixtures()->withStatus('cancelled')->count(),
            'Árbitros distintos asignados' => $season->fixtures()->distinct()->count('referee_id'),
        ];
    }

    /** @return array<string, int> */
    public function matchday(Season $season, mixed $matchday): array
    {
        Validator::make(['matchday' => $matchday], ['matchday' => ['required', 'integer', 'between:1,65535']], [
            'matchday.*' => 'Indica una jornada entera entre 1 y 65535.',
        ])->validate();
        $fixtures = $season->fixtures()->where('matchday', $matchday);
        $total = (clone $fixtures)->count();
        if ($total === 0) {
            throw ValidationException::withMessages(['matchday' => 'La jornada no tiene partidos en esta temporada.']);
        }

        $completed = (clone $fixtures)->withStatus('completed')->whereNotNull('home_score')->whereNotNull('away_score')->count();
        $cancelled = (clone $fixtures)->withStatus('cancelled')->count();
        if ($total !== $completed + $cancelled) {
            throw ValidationException::withMessages(['matchday' => 'La jornada tiene partidos pendientes o marcadores incompletos.']);
        }

        return ['Partidos' => $total, 'Finalizados con marcador' => $completed, 'Cancelados' => $cancelled];
    }

    public function discipline(Season $season): array
    {
        $players = Player::withTrashed()->withSeasonDiscipline($season->id);
        $totals = DB::query()->fromSub($players->toBase(), 'discipline')->selectRaw(
            'COALESCE(SUM(yellow_cards), 0) AS yellow_cards, COALESCE(SUM(red_cards), 0) AS red_cards'
        )->first();
        $anonymous = MatchEvent::whereNull('player_id')->whereIn('type', ['yellow_card', 'red_card'])
            ->whereHas('fixture', fn (Builder $matches) => $matches->where('season_id', $season->id)->withStatus('completed'))->count();

        return [
            'totals' => ['Amarillas con jugador' => (int) $totals->yellow_cards,
                'Rojas con jugador' => (int) $totals->red_cards, 'Tarjetas sin jugador identificado' => $anonymous],
            'players' => $players->orderByDesc('red_cards')->orderByDesc('yellow_cards')->orderBy('id')
                ->limit(20)->get()->filter(fn (Player $player) => $player->yellow_cards + $player->red_cards > 0)
                ->map(fn (Player $player) => [$player->id, $player->first_name.' '.$player->last_name, $player->yellow_cards, $player->red_cards])->all(),
        ];
    }
}
