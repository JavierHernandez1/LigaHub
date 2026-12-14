<?php

use App\Livewire\CompetitionManager;
use App\Livewire\PlayerManager;
use App\Livewire\TeamManager;
use App\Models\Season;
use App\Models\Team;
use App\Models\User;
use App\Services\Reports\ReportData;
use Illuminate\Support\Arr;
use Livewire\Livewire;

it('defaults to Spanish and switches both ways without losing navigation', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('manage.competitions'))
        ->assertOk()->assertSee('lang="es"', false)->assertSee('Nueva competición');
    $target = route('manage.competitions', ['search' => 'Copa']);
    $this->from($target)->post(route('locale.update'), ['locale' => 'en'])->assertRedirect($target)->assertSessionHas('locale', 'en');
    foreach (['manage.competitions' => 'New competition', 'manage.teams' => 'New team', 'manage.players' => 'New player', 'reports.index' => 'Prepare report'] as $route => $label) {
        $this->get(route($route))->assertOk()->assertSee('lang="en"', false)->assertSee($label);
    }
    $this->from(route('reports.index'))->post(route('locale.update'), ['locale' => 'es'])->assertSessionHas('locale', 'es');
    $this->get(route('reports.index'))->assertSee('Preparar informe')->assertSee('lang="es"', false);
});

it('rejects unsupported or malformed locales without overwriting the selection', function (mixed $locale) {
    $this->withSession(['locale' => 'en'])->postJson(route('locale.update'), ['locale' => $locale])
        ->assertUnprocessable()->assertJsonValidationErrors('locale')->assertSessionHas('locale', 'en');
})->with(['fr', 'de', '../../en', '', [['en']]]);

it('prevents external redirects and accepts guest language selection', function () {
    $this->from('https://outside.example/reports')->post(route('locale.update'), ['locale' => 'en'])->assertRedirect(route('home'));
    $this->get(route('login'))->assertSee('Sign in to LigaHub');
});

it('falls back from corrupted session data and restores request context', function () {
    $this->withSession(['locale' => ['en']])->get(route('login'))->assertOk()->assertSee('lang="es"', false);
    $previous = app()->getLocale();
    $this->withSession(['locale' => 'en'])->get(route('login'))->assertSee('Sign in to LigaHub');
    expect(app()->getLocale())->toBe($previous);
    $this->withSession(['locale' => 'es'])->get(route('login'))->assertSee('Entrar en LigaHub');
});

it('retains English across Livewire hydration validation and writes', function (string $class, array $fields, string $table) {
    app()->setLocale('en');
    $component = Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test($class)
        ->call('create')->call('save')->assertHasErrors()->assertSee('Check the highlighted fields.');
    app()->setLocale('es');
    foreach ($fields as $name => $value) {
        $component->set('data.'.$name, $value);
    }
    $component->call('save')->assertHasNoErrors()->assertSee('Record saved successfully.');
    $this->assertDatabaseCount($table, 1);
})->with([
    [CompetitionManager::class, ['name' => 'Copa sin traducir'], 'competitions'],
    [TeamManager::class, ['name' => 'Liga', 'city' => 'Madrid'], 'teams'],
    [PlayerManager::class, ['first_name' => 'Nombre', 'last_name' => 'Del Pozo'], 'players'],
]);

it('translates errors and confirmations without translating proper names', function () {
    $team = Team::factory()->create(['name' => 'Liga']);
    app()->setLocale('en');
    Livewire::actingAs(User::factory()->create(['role' => 'admin']))->test(TeamManager::class)
        ->assertSee('Liga')->assertDontSee('LeagueHub')->call('create')->call('save')->assertSee('Enter the team name.')
        ->call('closeEditor')->call('confirmRetirement', $team->id)->assertSee('Retire this record?');
});

it('localizes a genuine PDF of each type without changing source data', function (string $locale, string $report) {
    $this->seed();
    $season = Season::firstOrFail();
    $filters = ['competition' => $season->competition_id, 'season' => $season->id,
        ...($report === 'squad' ? ['team' => Team::firstOrFail()->id] : [])];
    $user = User::where('role', 'admin')->firstOrFail();
    $before = sprintFourDatabaseSnapshot();
    $response = $this->actingAs($user)->withSession(['locale' => $locale])->get(route('reports.download', ['report' => $report, ...$filters]))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF-')->toContain('%%EOF');
    app()->setLocale($locale);
    $data = app(ReportData::class)->build($user, $report, $filters);
    expect(view('reports.'.$report, $data)->render())->toContain('lang="'.$locale.'"', $locale === 'en' ? 'Generated' : 'Generado', $data['competition']->name)
        ->and($data['title'])->toBe(__(ReportData::TYPES[$report]))->and(sprintFourDatabaseSnapshot())->toBe($before);
})->with(['es', 'en'])->with(['calendar', 'squad', 'season']);

it('contains equivalent complete catalogs and resolves every translated key', function () {
    $es = json_decode(file_get_contents(lang_path('es.json')), true, flags: JSON_THROW_ON_ERROR);
    $en = json_decode(file_get_contents(lang_path('en.json')), true, flags: JSON_THROW_ON_ERROR);
    expect(array_keys($es))->toBe(array_keys($en));
    foreach (['es' => $es, 'en' => $en] as $locale => $catalog) {
        foreach ($catalog as $key => $value) {
            expect($value)->not->toBe('')->and(__($key, [], $locale))->toBe($value);
        }
    }
    foreach (['validation', 'auth', 'passwords', 'pagination'] as $file) {
        expect(array_keys(Arr::dot(require lang_path('es/'.$file.'.php'))))
            ->toBe(array_keys(Arr::dot(require lang_path('en/'.$file.'.php'))));
    }
});
