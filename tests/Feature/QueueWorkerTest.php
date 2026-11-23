<?php

namespace Tests\Feature;

use App\Events\UserJoined;
use App\Mail\WelcomeMail;
use App\Models\MailDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class QueueWorkerTest extends TestCase
{
    use DatabaseMigrations;

    public function test_database_worker_waits_for_commit_and_processes_only_one_duplicate_event(): void
    {
        config(['queue.default' => 'database', 'cache.default' => 'array']);
        Mail::fake();
        $user = User::factory()->create();
        $event = new UserJoined($user->id);
        DB::beginTransaction();
        event($event);
        event($event);
        $this->assertDatabaseCount('mail_deliveries', 1);
        $this->assertDatabaseCount('jobs', 0);
        DB::commit();
        $this->assertDatabaseCount('jobs', 1);
        Mail::assertNothingSent();
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'mail',
            '--stop-when-empty' => true, '--sleep' => 0])->assertSuccessful();
        Mail::assertSent(WelcomeMail::class, 1);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertNotNull(MailDelivery::firstOrFail()->sent_at);
    }

    public function test_rollback_leaves_no_delivery_and_does_not_block_the_next_valid_registration(): void
    {
        config(['queue.default' => 'database', 'cache.default' => 'array']);
        $user = User::factory()->create();
        DB::beginTransaction();
        event(new UserJoined($user->id));
        DB::rollBack();
        $this->assertDatabaseCount('mail_deliveries', 0);
        $this->assertDatabaseCount('jobs', 0);
        DB::transaction(fn () => event(new UserJoined($user->id)));
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_failed_transport_retries_then_records_failure_and_can_be_retried(): void
    {
        config(['queue.default' => 'database', 'cache.default' => 'array']);
        $manager = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->times(3)->andThrow(new \RuntimeException('Transport unavailable'));
        $user = User::factory()->create();
        event(new UserJoined($user->id));

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'mail',
                '--once' => true, '--sleep' => 0])->assertSuccessful();
            $this->travel(200)->seconds();
        }
        $this->assertDatabaseCount('failed_jobs', 1);
        $this->assertDatabaseCount('jobs', 0);
        $delivery = MailDelivery::firstOrFail();
        $this->assertNotNull($delivery->failed_at);
        $this->assertNull($delivery->sent_at);

        Mail::swap($manager);
        Mail::fake();
        $this->artisan('queue:retry', ['id' => [DB::table('failed_jobs')->value('uuid')]])->assertSuccessful();
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'mail',
            '--stop-when-empty' => true, '--sleep' => 0])->assertSuccessful();
        Mail::assertSent(WelcomeMail::class, 1);
        $this->assertNotNull($delivery->fresh()->sent_at);
        $this->assertNull($delivery->fresh()->failed_at);
    }
}
