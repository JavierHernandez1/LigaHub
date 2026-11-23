<?php

namespace Tests\Feature;

use App\Models\Fixture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoPreparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_preparation_repairs_demo_access_without_changing_personal_accounts_or_passwords(): void
    {
        $this->seed();
        $admin = User::withRole('admin')->firstOrFail();
        $hash = $admin->password;
        $admin->forceFill(['role' => 'fan'])->save();
        $personal = User::factory()->create(['role' => 'fan']);
        $personalData = $personal->fresh()->getAttributes();
        DB::table('team_coach')->delete();
        DB::table('fixtures')->update(['referee_id' => null]);
        DB::table('players')->update(['user_id' => null]);

        $this->artisan('ligahub:prepare-demo')->assertSuccessful();
        $this->artisan('ligahub:prepare-demo')->assertSuccessful();

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame($hash, $admin->fresh()->password);
        $this->assertSame($personalData, $personal->fresh()->getAttributes());
        $this->assertDatabaseCount('team_coach', 1);
        $this->assertSame(1, Fixture::whereNotNull('referee_id')->count());
        $this->assertNotNull(User::withRole('player')->firstOrFail()->player);
        $this->assertDatabaseCount('players', 24);
        $this->assertDatabaseCount('users', 7);
    }

    public function test_preparation_never_runs_in_production_or_creates_unrelated_domain_data(): void
    {
        $this->artisan('ligahub:prepare-demo')->assertSuccessful();
        $this->assertDatabaseCount('teams', 0);
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('ligahub:prepare-demo')->assertFailed();
    }
}
