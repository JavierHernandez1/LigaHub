<?php

namespace App\Livewire;

use App\Http\Requests\Reports\DownloadReportRequest;
use App\Models\Competition;
use App\Models\Fixture;
use App\Models\Season;
use App\Models\Team;
use App\Services\FixtureQueries;
use App\Services\Reports\ReportData;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ReportCenter extends Component
{
    use WithPagination;

    public string $report = 'calendar';

    public string $competition = '';

    public string $season = '';

    public string $team = '';

    public string $matchday = '';

    public string $from = '';

    public string $until = '';

    public string $status = '';

    #[Locked]
    public ?string $downloadUrl = null;

    #[Locked]
    public array $preparedFilters = [];

    public function updated(string $name): void
    {
        if (! in_array($name, ['report', 'competition', 'season', 'team', 'matchday', 'from', 'until', 'status'], true)) {
            return;
        }
        $this->downloadUrl = null;
        $this->preparedFilters = [];
        $this->resetPage();
        if ($name === 'competition') {
            $this->reset('season', 'team');
        }
        if ($name === 'season') {
            $this->reset('team');
        }
        if ($name === 'report') {
            $this->reset('team', 'matchday', 'from', 'until', 'status');
        }
        if (in_array($name, ['team', 'from', 'until', 'matchday', 'status'], true)) {
            $rules = DownloadReportRequest::rulesFor($this->report, auth()->user(), $this->from !== '');
            unset($rules['mine']);
            $this->validateOnly($name, $rules, (new DownloadReportRequest)->messages());
        }
    }

    public function generate(): void
    {
        $this->resetValidation();
        $this->downloadUrl = null;
        $this->preparedFilters = [];
        $context = app(ReportData::class)->context(auth()->user(), $this->report,
            $this->only(['competition', 'season', 'team', 'matchday', 'from', 'until', 'status']));
        $this->preparedFilters = $context['filters'];
        $this->downloadUrl = route('reports.download', ['report' => $this->report, ...$this->preparedFilters]);
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Fixture::class);
        $user = auth()->user();
        $types = ReportData::TYPES;
        if ($user->cannot('viewAny', Team::class)) {
            unset($types['squad']);
        }
        if ($user->cannot('create', Competition::class)) {
            unset($types['season']);
        }
        $seasons = Season::where('competition_id', $this->competition)->orderByDesc('starts_on')->pluck('name', 'id')->all();
        $teams = Team::withTrashed()->withSeasonActivity((int) $this->season)
            ->when($this->report === 'squad' && $user->hasRole('coach'), fn ($query) => $query->managedBy($user))
            ->orderBy('name')->pluck('name', 'id')->all();
        $preview = null;
        if ($this->preparedFilters) {
            app(ReportData::class)->context($user, $this->report, $this->preparedFilters);
            if ($this->report === 'calendar') {
                $preview = app(FixtureQueries::class)->filtered($this->preparedFilters, $user)->orderBy('scheduled_at')->paginate(10);
            }
        }

        return view('livewire.report-center', [
            'types' => $types, 'seasons' => $seasons, 'teams' => $teams, 'preview' => $preview,
            'competitions' => Competition::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
