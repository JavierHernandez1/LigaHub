<?php

namespace Tests\Feature;

use App\Events\FixtureChanged;
use App\Events\FixtureScheduled;
use App\Events\ResultRecorded;
use App\Events\SquadMembershipChanged;
use App\Events\UserJoined;
use App\Jobs\SendResultMail;
use App\Jobs\SendWelcomeMail;
use App\Mail\FixtureChangedMail;
use App\Mail\FixtureScheduledMail;
use App\Mail\ResultMail;
use App\Mail\SquadMail;
use App\Mail\WelcomeMail;
use App\Models\Fixture;
use App\Models\MailDelivery;
use App\Models\PlayerTeam;
use App\Models\User;
use App\Services\FixtureScheduling;
use App\Services\MailOutbox;
use App\Services\SquadManagement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_a_real_welcome_and_same_event_does_not_send_twice(): void
    {
        Mail::fake();
        $this->post(route('register.store'), [
            'name' => 'Nueva Fan', 'email' => 'nueva@ligahub.test',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard'));
        Mail::assertSent(WelcomeMail::class, fn ($mail) => $mail->hasTo('nueva@ligahub.test'));
        $user = User::where('email', 'nueva@ligahub.test')->firstOrFail();
        $event = new UserJoined($user->id);
        event($event);
        event($event);
        Mail::assertSentCount(2);
        $delivery = MailDelivery::latest('id')->firstOrFail();
        (new SendWelcomeMail($delivery->id, $delivery->deduplication_key))->handle(app(MailOutbox::class));
        Mail::assertSentCount(2);
    }

    public function test_scheduling_changes_results_and_squad_actions_generate_their_distinct_mail(): void
    {
        $this->seed();
        Mail::fake();
        $fixture = Fixture::whereNotNull('referee_id')->firstOrFail();
        $admin = User::withRole('admin')->firstOrFail();
        $data = $fixture->only($fixture->getFillable());
        $data['scheduled_at'] = $fixture->scheduled_at->format('Y-m-d H:i');
        $data['matchday'] = 11;
        $created = app(FixtureScheduling::class)->save($data);
        Mail::assertSent(FixtureScheduledMail::class);
        $count = MailDelivery::count();
        app(FixtureScheduling::class)->save($data, $created);
        $this->assertSame($count, MailDelivery::count());
        $data['matchday'] = 12;
        app(FixtureScheduling::class)->save($data, $created);
        Mail::assertSent(FixtureChangedMail::class);
        app(FixtureScheduling::class)->recordResult($admin, $created, ['home_score' => 3, 'away_score' => 2]);
        Mail::assertSent(ResultMail::class);
        $count = MailDelivery::count();
        app(FixtureScheduling::class)->recordResult($admin, $created, ['home_score' => 3, 'away_score' => 2]);
        $this->assertSame($count, MailDelivery::count());

        $membership = app(SquadManagement::class)->enroll($admin, $fixture->homeTeam, [
            'first_name' => 'Nueva', 'last_name' => 'Jugadora', 'season_id' => $fixture->season_id,
            'squad_number' => 21, 'position' => 'defender', 'joined_on' => '2026-11-23', 'is_captain' => false,
        ]);
        Mail::assertSent(SquadMail::class);
        $change = ['squad_number' => 22, 'position' => 'forward', 'left_on' => null];
        app(SquadManagement::class)->update($admin, $membership, $change);
        $count = MailDelivery::count();
        app(SquadManagement::class)->update($admin, $membership, $change);
        $this->assertSame($count, MailDelivery::count());
        $this->assertSame(4, MailDelivery::distinct()->count('kind'));
        $this->assertSame(0, MailDelivery::whereNull('sent_at')->count());
    }

    public function test_recipient_permissions_are_rechecked_and_failed_delivery_can_be_recovered(): void
    {
        $this->seed();
        Mail::fake();
        Queue::fake();
        $fixture = Fixture::whereNotNull('referee_id')->firstOrFail();
        $referee = $fixture->referee;
        $event = new ResultRecorded($fixture->id);
        event($event);
        $delivery = MailDelivery::where('user_id', $referee->id)->firstOrFail();
        $fixture->update(['referee_id' => null]);
        app(MailOutbox::class)->deliver($delivery->id, 'result', fn ($data) => new ResultMail($data));
        $this->assertNotNull($delivery->fresh()->cancelled_at);
        Mail::assertNothingSent();
        $pending = MailDelivery::whereNull('cancelled_at')->firstOrFail();
        $job = new SendResultMail($pending->id, $pending->deduplication_key);
        $job->failed(new \RuntimeException('transport failure'));
        $this->assertSame('RuntimeException', $pending->fresh()->last_error);
        $this->assertSame([10, 60, 180], $job->backoff());
        $this->assertCount(1, $job->middleware());
        $this->assertSame(3, $job->tries);
        $this->travel(6)->minutes();
        $this->artisan('ligahub:recover-mail')->assertSuccessful();
        $this->artisan('ligahub:recover-mail', ['--retry-failed' => true])->assertSuccessful();
        $job->handle(app(MailOutbox::class));
        $this->assertNotNull($pending->fresh()->sent_at);
        $this->assertNull($pending->fresh()->failed_at);
        $this->assertNull($pending->fresh()->last_error);
    }

    public function test_outbox_skips_missing_subjects_deleted_messages_and_unauthorized_people(): void
    {
        Mail::fake();
        Queue::fake();
        $this->seed();
        event(new UserJoined(999999));
        event(new SquadMembershipChanged(999999));
        event(new FixtureScheduled(999999));
        $this->assertDatabaseCount('mail_deliveries', 0);
        $fixture = Fixture::firstOrFail();
        $fan = User::withRole('fan')->firstOrFail();
        event(new FixtureChanged($fixture->id));
        $this->assertFalse(MailDelivery::where('user_id', $fan->id)->exists());
        app(MailOutbox::class)->deliver(999999, 'welcome', fn ($data) => new WelcomeMail($data));
        $delivery = MailDelivery::firstOrFail();
        $fixture->delete();
        app(MailOutbox::class)->deliver($delivery->id, $delivery->kind, fn ($data) => new FixtureChangedMail($data));
        $this->assertNotNull($delivery->fresh()->cancelled_at);
    }

    public function test_squad_notifications_go_only_to_its_coaches_admin_and_linked_player(): void
    {
        $this->seed();
        Mail::fake();
        $member = PlayerTeam::whereHas('player', fn ($query) => $query->whereNotNull('user_id'))->firstOrFail();
        event(new SquadMembershipChanged($member->id));
        $this->assertEqualsCanonicalizing(
            User::whereIn('role', ['admin', 'coach', 'player'])->pluck('id')->all(),
            MailDelivery::pluck('user_id')->all(),
        );
        Mail::assertSent(SquadMail::class, 3);
    }

    public function test_mail_templates_render_dynamic_escaped_data_and_have_distinct_subjects(): void
    {
        $data = ['user_name' => '<script>persona</script>', 'subject_id' => 1,
            'home' => 'Equipo local', 'away' => 'Equipo visitante', 'date' => '23/11/2026 18:00',
            'matchday' => 1, 'home_score' => 2, 'away_score' => 0,
            'team' => 'Equipo local', 'player' => 'Alex Demo', 'season' => '2026/2027',
            'number' => 10, 'position' => 'Delantera', 'left_on' => '2027-01-01'];
        $classes = [WelcomeMail::class, FixtureScheduledMail::class, FixtureChangedMail::class, ResultMail::class, SquadMail::class];
        $subjects = [];
        foreach ($classes as $class) {
            $mail = new $class($data);
            $html = $mail->render();
            $this->assertStringContainsString('&lt;script&gt;persona&lt;/script&gt;', $html);
            $this->assertStringNotContainsString('<script>persona', $html);
            $subjects[] = $mail->envelope()->subject;
        }
        $this->assertCount(5, array_unique($subjects));
    }
}
