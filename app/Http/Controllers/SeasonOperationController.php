<?php

namespace App\Http\Controllers;

use App\Http\Requests\SeasonOperationRequest;
use App\Models\Competition;
use App\Models\Season;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

class SeasonOperationController extends Controller
{
    public function show(Competition $competition, Season $season): View
    {
        Gate::authorize('update', $competition);

        return view('seasons.operations', compact('competition', 'season'));
    }

    public function activity(SeasonOperationRequest $request, Competition $competition, Season $season): Response
    {
        return $this->run($competition, $season, 'ligahub:activity-summary', ['season' => $season->id]);
    }

    public function review(SeasonOperationRequest $request, Competition $competition, Season $season): Response
    {
        return $this->run($competition, $season, 'ligahub:review-matchday', [
            'season' => $season->id, 'matchday' => (int) $request->validated('matchday'),
        ]);
    }

    private function run(Competition $competition, Season $season, string $command, array $parameters): Response
    {
        $output = new BufferedOutput;
        try {
            $exitCode = Artisan::call($command, $parameters, $output);
        } catch (Throwable $exception) {
            report($exception);
            $exitCode = 1;
        }
        $failed = $exitCode !== 0;

        return response()->view('seasons.operations', [
            'competition' => $competition, 'season' => $season,
            'matchday' => $parameters['matchday'] ?? null,
            'result' => $failed ? null : $output->fetch(),
            'operationError' => $failed ? 'La operación no se ha completado. Revisa la jornada y sus resultados antes de reintentarlo.' : null,
        ], $failed ? 422 : 200);
    }
}
