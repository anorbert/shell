<?php

namespace App\Console\Commands;

use App\Services\InvestmentFundingService;
use App\Services\InvestmentLifecycleService;
use App\Services\LedgerService;
use App\Services\ManualWalletService;
use Illuminate\Console\Command;

class ProcessInvestmentPayouts extends Command
{
    protected $signature = 'investments:process-payouts';
    protected $description = 'Settle due, funded investment payouts after all production safety gates pass';

    public function handle(
        InvestmentLifecycleService $investments,
        InvestmentFundingService $funding,
        LedgerService $ledger,
        ManualWalletService $notifications,
        \App\Services\InvestmentSettlementGateService $gates
    ): int {
        $processed = $investments->processDuePayouts($ledger, $funding, $notifications);
        $this->info("Investment payout rows settled: {$processed}");

        if (!$processed && !$gates->allEnabled()) {
            $this->comment('Settlement remains disabled because one or more production safety gates are not approved.');
        }

        return self::SUCCESS;
    }
}
