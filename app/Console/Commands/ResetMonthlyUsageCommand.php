<?php

namespace App\Console\Commands;

use App\Models\UsageRecord;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ResetMonthlyUsageCommand extends Command
{
    protected $signature = 'usage:reset-monthly';
    protected $description = 'تصفير سجلات الاستهلاك المترتبة على الاشتراكات الشهريـة';

    public function handle()
    {
        $this->info('بدء عملية تفقد وتصفير الاستهلاك الدوري...');

        $count = UsageRecord::query()->update([
            'used_quantity' => 0,
            'updated_at' => now(),
        ]);

        Log::info("تم تصفير الاستهلاك لـ {$count} سجل بنجاح.");
        
        $this->info("تم تصفير {$count} سجل استهلاك بنجاح! 🚀");

        return Command::SUCCESS;
    }
}