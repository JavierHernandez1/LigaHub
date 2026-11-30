<?php

namespace App\Console\Commands;

use App\Services\SeasonReports;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class DisciplineSummary extends Command
{
    protected $signature = 'ligahub:discipline-summary {season : ID de temporada}';

    protected $description = 'Informa de tarjetas registradas en partidos finalizados; no impone sanciones';

    public function handle(SeasonReports $reports): int
    {
        try {
            $season = $reports->season($this->argument('season'));
            $result = $reports->discipline($season);
            $this->info('Disciplina de '.$season->name.' (actas registradas, sin sanciones automáticas)');
            $this->table(['Métrica', 'Total'], collect($result['totals'])->map(fn ($total, $label) => [$label, $total])->values()->all());
            $this->table(['ID', 'Jugador (hasta 20 con tarjetas)', 'Amarillas', 'Rojas'], $result['players']);

            return self::SUCCESS;
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }
    }
}
