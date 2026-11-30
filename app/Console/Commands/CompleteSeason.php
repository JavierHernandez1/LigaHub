<?php

namespace App\Console\Commands;

use App\Services\SeasonFinalization;
use App\Services\SeasonReports;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CompleteSeason extends Command
{
    protected $signature = 'ligahub:complete-season {season : ID de temporada que se finalizará}';

    protected $description = 'Finaliza una temporada vencida sin partidos pendientes y conserva todo su histórico';

    public function handle(SeasonReports $reports, SeasonFinalization $finalization): int
    {
        try {
            $changed = $finalization->complete($reports->season($this->argument('season')));
            $this->info($changed ? 'Temporada finalizada. Histórico conservado.' : 'La temporada ya estaba finalizada. Sin cambios.');

            return self::SUCCESS;
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }
    }
}
