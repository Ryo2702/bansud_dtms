<?php

namespace App\Console\Commands;

use App\Models\DashboardMetricsCache;
use Illuminate\Console\Command;

class CleanupDashboardMetrics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dashboard:cleanup-metrics';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired dashboard metrics from cache';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Cleaning up expired dashboard metrics...');

        $deleted = DashboardMetricsCache::cleanupExpired();

        $this->info("Deleted {$deleted} expired metric(s).");

        return Command::SUCCESS;
    }
}
