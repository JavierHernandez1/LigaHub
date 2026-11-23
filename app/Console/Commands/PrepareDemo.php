<?php

namespace App\Console\Commands;

use Database\Seeders\DemoAssignmentSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PrepareDemo extends Command
{
    protected $signature = 'ligahub:prepare-demo';

    protected $description = 'Prepara cuentas y asignaciones demo sin reconstruir la base local';

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('Solo disponible en local/testing.');

            return self::FAILURE;
        }

        DB::transaction(function (): void {
            app(DemoUserSeeder::class)->run();
            app(DemoAssignmentSeeder::class)->run();
        });
        $this->info('Cuentas preparadas. Se han conservado contraseñas y asignaciones existentes.');

        return self::SUCCESS;
    }
}
