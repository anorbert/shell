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
        // Daily reconciliation: every payout whose scheduled date has arrived must
        // either be paid or remain explicitly visible as overdue with its blocker.
        $overdue = \\Illuminate\\Support\\Facades\\DB::table('investment_payouts')
            ->where('due_at', '<', now()->startOfDay())
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->orderBy('due_at')
            ->get(['id', 'investment_id', 'payout_type', 'due_at', 'status', 'failure_reason']);

        foreach ($overdue as $payout) {
            $exists = \\Illuminate\\Support\\Facades\\DB::table('investment_audit_logs')
                ->where('correlation_id', 'payout:'.$payout->id)
                ->where('event', 'payout_overdue_daily_check')
                ->whereDate('created_at', today())
                ->exists();

            if (!$exists) {
                \\Illuminate\\Support\\Facades\\DB::table('investment_audit_logs')->insert([
                    'investment_id' => $payout->investment_id,
                    'actor_id' => null,
                    'event' => 'payout_overdue_daily_check',
                    'correlation_id' => 'payout:'.$payout->id,
                    'details' => json_encode([
                        'payout_id' => $payout->id,
                        'payout_type' => $payout->payout_type,
                        'scheduled_due_at' => $payout->due_at,
                        'current_status' => $payout->status,
                        'blocker' => $payout->status === 'reserved'
                            ? 'Reserved payout was not settled; processor will retry on its next run.'
                            : 'Payout cannot be credited until its required funding reservation and production approvals are complete.',
                        'checked_at' => now()->toDateTimeString(),
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }
        }

        if ($overdue->isNotEmpty()) {
            $this->warn('Daily payout check found '.$overdue->count().' overdue payout(s). They are audited; eligible reserved payouts are retried by the normal processor.');
        }


        if (!$processed && !$gates->allEnabled()) {
            $this->comment('Settlement remains disabled because one or more production safety gates are not approved.');
        }

        return self::SUCCESS;
    }
}
