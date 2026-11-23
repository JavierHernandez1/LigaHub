<?php

namespace App\Jobs;

use App\Models\MailDelivery;
use App\Services\MailOutbox;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

abstract class SendBusinessMail implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public int $uniqueFor = 300;

    public function __construct(public int $deliveryId, public string $deduplicationKey)
    {
        $this->onQueue('mail')->afterCommit();
    }

    public function uniqueId(): string
    {
        return $this->deduplicationKey;
    }

    public function backoff(): array
    {
        return [10, 60, 180];
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('delivery-'.$this->deliveryId))->shared()->releaseAfter(15)->expireAfter(120)];
    }

    public function handle(MailOutbox $outbox): void
    {
        $outbox->deliver($this->deliveryId, static::KIND, fn (array $data): Mailable => $this->message($data));
    }

    public function failed(?Throwable $exception): void
    {
        MailDelivery::whereKey($this->deliveryId)->whereNull('sent_at')->update([
            'failed_at' => now(), 'last_error' => $exception ? class_basename($exception) : 'Error de entrega',
        ]);
    }

    abstract protected function message(array $data): Mailable;
}
