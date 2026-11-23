<?php

namespace App\Services;

use App\Events\BusinessEvent;
use App\Jobs\SendFixtureChangedMail;
use App\Jobs\SendFixtureScheduledMail;
use App\Jobs\SendResultMail;
use App\Jobs\SendSquadMail;
use App\Jobs\SendWelcomeMail;
use App\Models\Fixture;
use App\Models\MailDelivery;
use App\Models\PlayerTeam;
use App\Models\Team;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class MailOutbox
{
    public function record(string $kind, BusinessEvent $event): void
    {
        $subject = match ($kind) {
            'welcome' => User::find($event->id),
            'squad' => PlayerTeam::with(['player', 'team', 'season'])->find($event->id),
            default => Fixture::with(['homeTeam', 'awayTeam'])->find($event->id),
        };
        if (! $subject) {
            return;
        }

        $payload = match ($kind) {
            'welcome' => [],
            'squad' => [
                'team' => $subject->team->name, 'player' => $subject->player->first_name.' '.$subject->player->last_name,
                'season' => $subject->season->name, 'number' => $subject->squad_number,
                'position' => PlayerTeam::POSITIONS[$subject->position],
                'left_on' => $subject->left_on?->toDateString(),
            ],
            default => [
                'home' => $subject->homeTeam->name, 'away' => $subject->awayTeam->name,
                'date' => $subject->scheduled_at->format('d/m/Y H:i'), 'matchday' => $subject->matchday,
                'home_score' => $subject->home_score, 'away_score' => $subject->away_score,
                'status' => $subject->status,
            ],
        };

        $users = $kind === 'welcome'
            ? User::whereKey($event->id)->get()
            : User::whereIn('role', $kind === 'squad'
                ? ['admin', 'coach', 'player'] : ['admin', 'organizer', 'coach', 'referee'])->get();

        foreach ($users as $user) {
            $delivery = new MailDelivery(['kind' => $kind, 'subject_id' => $event->id]);
            if (! $this->eligible($delivery, $user)) {
                continue;
            }

            $delivery = MailDelivery::firstOrCreate([
                'deduplication_key' => $event->eventId.':'.$kind.':'.$user->id,
            ], ['user_id' => $user->id, 'kind' => $kind, 'subject_id' => $event->id, 'payload' => $payload]);

            if ($delivery->wasRecentlyCreated) {
                $this->dispatch($delivery);
            }
        }
    }

    public function deliver(int $id, string $kind, Closure $message): void
    {
        DB::transaction(function () use ($id, $kind, $message): void {
            $delivery = MailDelivery::lockForUpdate()->find($id);
            if (! $delivery || $delivery->sent_at || $delivery->cancelled_at) {
                return;
            }
            if ($delivery->kind !== $kind) {
                throw new \LogicException('El job no corresponde al tipo de entrega.');
            }

            // The write serializes competing SQLite workers before any mail side effect.
            $delivery->touch();
            $user = $delivery->user;
            if (! $user || ! $this->eligible($delivery, $user)) {
                $delivery->update(['cancelled_at' => now()]);

                return;
            }

            Mail::to($user)->send($message([
                ...$delivery->payload, 'user_name' => $user->name,
                'subject_id' => $delivery->subject_id,
            ]));
            $delivery->update(['sent_at' => now(), 'failed_at' => null, 'last_error' => null]);
        });
    }

    public function recover(bool $retryFailed = false): int
    {
        $count = 0;
        MailDelivery::whereNull('sent_at')->whereNull('cancelled_at')
            ->when(! $retryFailed, fn ($query) => $query->whereNull('failed_at'))
            ->where('created_at', '<=', now()->subMinutes(5))->chunkById(100, function ($deliveries) use (&$count): void {
                foreach ($deliveries as $delivery) {
                    $this->dispatch($delivery);
                    $count++;
                }
            });

        return $count;
    }

    private function dispatch(MailDelivery $delivery): void
    {
        $job = match ($delivery->kind) {
            'welcome' => SendWelcomeMail::class,
            'scheduled' => SendFixtureScheduledMail::class,
            'changed' => SendFixtureChangedMail::class,
            'result' => SendResultMail::class,
            'squad' => SendSquadMail::class,
        };
        $job::dispatch($delivery->id, $delivery->deduplication_key);
    }

    private function eligible(MailDelivery $delivery, User $user): bool
    {
        if ($delivery->kind === 'welcome') {
            return $user->id === (int) $delivery->subject_id;
        }
        if ($delivery->kind === 'squad') {
            $membership = PlayerTeam::with('player')->find($delivery->subject_id);

            return $membership && Team::whereKey($membership->team_id)->exists() && (
                $user->hasRole('admin')
                || ($user->hasRole('coach') && Team::managedBy($user)->whereKey($membership->team_id)->exists())
                || ($user->hasRole('player') && $membership->player->user_id === $user->id)
            );
        }
        $fixture = Fixture::find($delivery->subject_id);

        return $fixture && (
            $user->hasRole(['admin', 'organizer'])
            || ($user->hasRole('referee') && $fixture->referee_id === $user->id)
            || ($user->hasRole('coach') && Team::managedBy($user)
                ->whereKey([$fixture->home_team_id, $fixture->away_team_id])->exists())
        );
    }
}
