<?php

namespace App\Console\Commands;

use App\Models\UsageRecord;
use Illuminate\Console\Command;

class ResetSubscriptionUsage extends Command
{
    protected $signature = 'subscription:reset-usage';

    protected $description = 'Check usage records integrity without resetting usage';

    public function handle(): int
    {
        $invalidRecords = UsageRecord::query()
            ->where(function ($query) {
                $query->whereNull('period_start')
                    ->orWhereNull('period_end')
                    ->orWhereColumn('period_end', '<=', 'period_start');
            });

        $invalidCount = $invalidRecords->count();
        $billingCount = UsageRecord::billing()->count();
        $graceCount = UsageRecord::grace()->count();

        $this->info('Usage records inspection completed.');
        $this->line("Billing records: {$billingCount}");
        $this->line("Grace records: {$graceCount}");
        $this->line("Invalid records: {$invalidCount}");

        if ($invalidCount > 0) {
            $this->warn('Some records need review.');
        } else {
            $this->info('All usage records are valid.');
        }

        return Command::SUCCESS;
    }
}
