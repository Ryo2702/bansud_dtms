<?php

namespace App\Console\Commands;

use App\Services\GracePeriodService;
use Illuminate\Console\Command;

class ProcessGracePeriods extends Command
{
    protected $signature = 'grace-period:process';
    protected $description = 'Process expired grace periods and auto-receive transactions';

    public function handle()
    {
        $this->info('Processing expired grace periods...');

        $count = GracePeriodService::processExpiredGracePeriods();

        $this->info("Auto-received {$count} transaction(s)");

        return 0;
    }
}
