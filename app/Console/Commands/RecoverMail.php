<?php

namespace App\Console\Commands;

use App\Services\MailOutbox;
use Illuminate\Console\Command;

class RecoverMail extends Command
{
    protected $signature = 'ligahub:recover-mail {--retry-failed : Reintentar también las entregas agotadas}';

    protected $description = 'Reencola correos pendientes antiguos sin repetir entregas completadas';

    public function handle(MailOutbox $outbox): int
    {
        $count = $outbox->recover((bool) $this->option('retry-failed'));
        $this->info('Entregas revisadas para reencolado: '.$count);

        return self::SUCCESS;
    }
}
