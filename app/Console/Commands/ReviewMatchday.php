<?php

namespace App\Console\Commands;

use App\Services\SeasonReports;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ReviewMatchday extends Command
{
    protected $signature = 'ligahub:review-matchday {season : ID de temporada} {matchday : Jornada a revisar}';

    protected $description = 'Comprueba si una jornada puede cerrarse, sin modificar partidos ni crear cierres';

    public function handle(SeasonReports $reports): int
    {
        try {
            $season = $reports->season($this->argument('season'));
            $result = $reports->matchday($season, $this->argument('matchday'));
            $this->table(['Revisión', 'Total'], collect($result)->map(fn ($total, $label) => [$label, $total])->values()->all());
            $this->info('Jornada apta para cierre. Revisión sin cambios.');

            return self::SUCCESS;
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }
    }
}
