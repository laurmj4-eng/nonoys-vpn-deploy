<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class NonoyMasterKey extends Command
{
    protected $signature = 'nonoy:master-key';

    protected $description = 'Print a fresh ADMIN_KEY value for .env / Vercel';

    public function handle(): int
    {
        $this->line('ADMIN_KEY=nonoy-'.bin2hex(random_bytes(20)));

        return self::SUCCESS;
    }
}
