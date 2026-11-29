<?php

namespace App\Console\Commands;

use App\Services\InvestmentLifecycleService;
use Illuminate\Console\Command;

class ProcessInvestmentPayouts extends Command
{
    protected $signature = 'investments:process-payouts';
    protected $description = 'Inspect due investment payouts and enforce the live-payout safety gate';

    public function handle(InvestmentLifecycleService $investments): int
    {
        $blocked = $investments->blockDuePayouts();
        $this->info("Due investment payouts blocked by safety controls: {$blocked}");
        return self::SUCCESS;
    }
}
