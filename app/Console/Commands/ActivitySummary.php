<?php

namespace App\Console\Commands;

use App\Services\SeasonReports;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ActivitySummary extends Command
{
    protected $signature = 'ligahub:activity-summary {season : ID de temporada}';

    protected $description = 'Resume equipos, afiliaciones y partidos de una temporada sin modificar datos';

    public function handle(SeasonReports $reports): int
    {
        try {
            $season = $reports->season($this->argument('season'));
            $result = $reports->activity($season);
            $this->info('Actividad de '.$season->name);
            $this->table(['Métrica', 'Total'], collect($result)->map(fn ($total, $label) => [$label, $total])->values()->all());

            return self::SUCCESS;
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }
    }
}
