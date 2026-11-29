<?php

namespace App\Services;

use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvestmentLifecycleService
{
    public function activate(int $applicationId, User $admin, string $approvedPeriodRoi, LedgerService $ledger): int
    {
        return DB::transaction(function () use ($applicationId, $admin, $approvedPeriodRoi, $ledger): int {
            $application = DB::table('investment_applications')->where('id', $applicationId)->lockForUpdate()->first();
            if (!$application || $application->status !== 'accepted') {
                throw new RuntimeException('Only an accepted application can be activated.');
            }
            $deposit = DB::table('investment_deposits')->where('investment_application_id', $applicationId)->lockForUpdate()->first();
            if (!$deposit || $deposit->status !== 'confirmed' || Decimal::compare((string) $deposit->verified_amount_usd, (string) $application->amount_usd) !== 0) {
                throw new RuntimeException('A confirmed deposit matching the full application amount is required.');
            }
            if (DB::table('investments')->where('application_id', $applicationId)->exists()) {
                throw new RuntimeException('This application has already been activated.');
            }

            $package = DB::table('investment_packages')->where('id', $application->investment_package_id)->lockForUpdate()->first();
            $applicationTerms = $application->terms_snapshot
                ? (json_decode((string) $application->terms_snapshot, true) ?: [])
                : [];
            $lockDays = (int) ($applicationTerms['principal_lock_days'] ?? $package->duration_days ?? 0);
            $periodDays = (int) ($applicationTerms['profit_period_days'] ?? $package->profit_period_days ?? 0);
            $minimumRoi = (string) ($applicationTerms['roi_min_percent'] ?? $package->roi_min_percent);
            $maximumRoi = (string) ($applicationTerms['roi_max_percent'] ?? $package->roi_max_percent);
            $packageName = (string) ($applicationTerms['package_name'] ?? $package->name);
            if ($lockDays < 1 || $periodDays < 1 || $periodDays > $lockDays || $lockDays % $periodDays !== 0) {
                throw new RuntimeException('The profit period must divide the principal lock period exactly. Review the terms captured when the client applied.');
            }
            if (Decimal::compare($approvedPeriodRoi, $minimumRoi) < 0
                || Decimal::compare($approvedPeriodRoi, $maximumRoi) > 0) {
                throw new RuntimeException('The approved ROI per period must remain within the ROI range shown when the client applied.');
            }

            $roiNumerator = $this->roiNumerator($approvedPeriodRoi);
            $periodCount = intdiv($lockDays, $periodDays);
            $periodProfit = $this->multiplyRatioSafely((string) $application->amount_usd, $roiNumerator, 1000000);
            $totalProfitUnits = Decimal::units($periodProfit) * $periodCount;
            // LedgerService fixed-point arithmetic supports up to 10 whole USD digits.
            if ($totalProfitUnits > 999999999999999999) {
                throw new RuntimeException('The total scheduled profit exceeds supported ledger precision. Reduce the principal, ROI or number of periods.');
            }
            $totalProfit = Decimal::fromUnits($totalProfitUnits);
            $activatedAt = now();
            $maturesAt = $activatedAt->copy()->addDays($lockDays);

            $investmentId = DB::table('investments')->insertGetId([
                'application_id' => $applicationId,
                'deposit_id' => $deposit->id,
                'user_id' => $application->user_id,
                'principal_amount' => $application->amount_usd,
                'currency' => 'USD',
                'principal_lock_days' => $lockDays,
                'profit_period_days' => $periodDays,
                'period_roi_percent' => $approvedPeriodRoi,
                'calculation_method' => 'simple',
                'activated_at' => $activatedAt,
                'matures_at' => $maturesAt,
                'total_profit_due' => $totalProfit,
                'total_profit_paid' => '0.00000000',
                'principal_returned' => '0.00000000',
                'status' => 'active',
                'terms_snapshot' => json_encode([
                    'package_id' => (int) $package->id,
                    'package_name' => $packageName,
                    'principal_amount' => (string) $application->amount_usd,
                    'currency' => 'USD',
                    'principal_lock_days' => $lockDays,
                    'profit_period_days' => $periodDays,
                    'period_roi_percent' => $approvedPeriodRoi,
                    'roi_min_percent_at_application' => $minimumRoi,
                    'roi_max_percent_at_application' => $maximumRoi,
                    'application_terms_snapshot' => $applicationTerms,
                    'calculation_method' => 'simple',
                    'period_count' => $periodCount,
                    'period_profit' => $periodProfit,
                    'total_profit_due' => $totalProfit,
                    'activation_rule' => 'periods_start_at_activation',
                    'payout_frequency_control' => 'admin',
                    'payout_rule' => 'profit_due_at_each_completed_period; final_profit_combined_with_principal_at_maturity',
                    'loss_allocation' => 'shell',
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            // Record the verified investment principal and the fixed profit obligation
            // in the existing double-entry ledger. Neither entry touches a client trading wallet.
            $cashHeld = $ledger->system('INVESTMENT_CASH_HELD', 'USD', 'debit');
            $principalLiability = $ledger->system('INVESTMENT_PRINCIPAL_LIABILITY', 'USD', 'credit');
            $profitExpense = $ledger->system('INVESTMENT_PROFIT_EXPENSE', 'USD', 'debit');
            $profitPayable = $ledger->system('INVESTMENT_PROFIT_PAYABLE', 'USD', 'credit');
            $ledgerMetadata = [
                'investment_id' => $investmentId,
                'application_id' => $applicationId,
                'deposit_id' => (int) $deposit->id,
                'user_id' => (int) $application->user_id,
                'verified_asset' => strtoupper((string) $deposit->asset),
                'verified_network' => (string) $deposit->network,
                'verified_asset_amount' => (string) $deposit->asset_amount,
                'verified_usd_amount' => (string) $deposit->verified_amount_usd,
                'admin_id' => $admin->id,
            ];
            $ledger->post('investment:'.$investmentId.':principal-received',
                'Record verified investment principal #'.$investmentId, [
                    ['account_id' => $cashHeld, 'side' => 'debit', 'amount' => (string) $application->amount_usd],
                    ['account_id' => $principalLiability, 'side' => 'credit', 'amount' => (string) $application->amount_usd],
                ], $ledgerMetadata);
            $ledger->post('investment:'.$investmentId.':profit-obligation',
                'Recognize scheduled investment profit obligation #'.$investmentId, [
                    ['account_id' => $profitExpense, 'side' => 'debit', 'amount' => $totalProfit],
                    ['account_id' => $profitPayable, 'side' => 'credit', 'amount' => $totalProfit],
                ], $ledgerMetadata + ['period_roi_percent' => $approvedPeriodRoi, 'period_count' => $periodCount]);

            for ($sequence = 1; $sequence <= $periodCount; $sequence++) {
                $dueAt = $activatedAt->copy()->addDays($periodDays * $sequence);
                DB::table('investment_payouts')->insert([
                    'investment_id' => $investmentId,
                    'sequence_number' => $sequence,
                    'payout_type' => 'profit',
                    'is_final' => $sequence === $periodCount,
                    'due_at' => $dueAt,
                    'amount_due' => $periodProfit,
                    'amount_paid' => '0.00000000',
                    'status' => 'scheduled',
                    'idempotency_key' => 'investment:'.$investmentId.':profit:'.$sequence,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('investment_payouts')->insert([
                'investment_id' => $investmentId,
                'sequence_number' => 1,
                'payout_type' => 'principal',
                'is_final' => true,
                'due_at' => $maturesAt,
                'amount_due' => $application->amount_usd,
                'amount_paid' => '0.00000000',
                'status' => 'scheduled',
                'idempotency_key' => 'investment:'.$investmentId.':principal:1',
                'created_at' => now(), 'updated_at' => now(),
            ]);

            DB::table('investment_audit_logs')->insert([
                'investment_id' => $investmentId,
                'application_id' => $applicationId,
                'actor_id' => $admin->id,
                'event' => 'investment_activated',
                'correlation_id' => 'investment:'.$investmentId,
                'details' => json_encode(['deposit_id' => $deposit->id, 'period_count' => $periodCount, 'terms_snapshot' => json_decode(DB::table('investments')->where('id', $investmentId)->value('terms_snapshot'), true)], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $investmentId;
        }, 3);
    }

    public function blockDuePayouts(): int
    {
        return DB::transaction(function (): int {
            $due = DB::table('investment_payouts')
                ->where('status', 'scheduled')
                ->where('due_at', '<=', now())
                ->lockForUpdate()
                ->get(['id', 'investment_id', 'payout_type', 'is_final']);

            $count = 0;
            foreach ($due as $payout) {
                $approvalsReady = config('shell.investments.payouts_enabled')
                    && config('shell.investments.legal_approval')
                    && config('shell.investments.funding_reconciled')
                    && config('shell.investments.ledger_signoff');
                $reason = $approvalsReady
                    ? 'Payout held: production settlement execution is not enabled in this release.'
                    : 'Payout held: legal approval, reconciled funding, ledger sign-off and the payout enable switch are all required.';

                DB::table('investment_payouts')->where('id', $payout->id)->update([
                    'status' => 'blocked',
                    'failure_reason' => $reason,
                    'updated_at' => now(),
                ]);
                if ($payout->is_final) {
                    $maturityUpdated = DB::table('investments')
                        ->where('id', $payout->investment_id)
                        ->where('status', 'active')
                        ->update(['status' => 'settlement_pending', 'updated_at' => now()]);
                    if ($maturityUpdated) {
                        DB::table('investment_audit_logs')->insert([
                            'investment_id' => $payout->investment_id,
                            'event' => 'maturity_reached_waiting_for_settlement',
                            'correlation_id' => 'investment:'.$payout->investment_id,
                            'details' => json_encode(['reason' => 'Principal and final profit are due together; settlement is held by the payout safety gate.'], JSON_THROW_ON_ERROR),
                            'created_at' => now(),
                        ]);
                    }
                }
                DB::table('investment_audit_logs')->insert([
                    'investment_id' => $payout->investment_id,
                    'event' => 'payout_blocked_by_safety_gate',
                    'correlation_id' => 'payout:'.$payout->id,
                    'details' => json_encode([
                        'payout_id' => $payout->id,
                        'payout_type' => $payout->payout_type,
                        'reason' => $reason,
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
                $count++;
            }

            return $count;
        }, 3);
    }

    private function multiplyRatioSafely(string $amount, int $numerator, int $denominator): string
    {
        $units = Decimal::units($amount);
        // Split before multiplying so a valid large principal cannot overflow PHP's integer range.
        $whole = intdiv($units, $denominator) * $numerator;
        $remainder = intdiv(($units % $denominator) * $numerator, $denominator);
        return Decimal::fromUnits($whole + $remainder);
    }

    private function roiNumerator(string $roi): int
    {
        $roi = trim($roi);
        if (!preg_match('/^\d+(?:\.\d{1,4})?$/', $roi)) {
            throw new RuntimeException('ROI must be a positive percentage with up to four decimal places.');
        }
        [$whole, $fraction] = array_pad(explode('.', $roi, 2), 2, '');
        return ((int) $whole * 10000) + (int) str_pad($fraction, 4, '0');
    }
}
