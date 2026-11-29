<?php

namespace App\Services;

use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvestmentLifecycleService
{
    public function activate(int $applicationId, User $admin, string $approvedPeriodRoi): int
    {
        return DB::transaction(function () use ($applicationId, $admin, $approvedPeriodRoi): int {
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
            $lockDays = (int) ($package->duration_days ?? 0);
            $periodDays = (int) ($package->profit_period_days ?? 0);
            if ($lockDays < 1 || $periodDays < 1 || $periodDays > $lockDays || $lockDays % $periodDays !== 0) {
                throw new RuntimeException('The profit period must divide the principal lock period exactly. Update the package terms first.');
            }
            if (Decimal::compare($approvedPeriodRoi, (string) $package->roi_min_percent) < 0
                || Decimal::compare($approvedPeriodRoi, (string) $package->roi_max_percent) > 0) {
                throw new RuntimeException('The approved ROI per period must remain within the package ROI range.');
            }

            $roiNumerator = $this->roiNumerator($approvedPeriodRoi);
            $periodCount = intdiv($lockDays, $periodDays);
            $periodProfit = Decimal::multiplyRatio((string) $application->amount_usd, $roiNumerator, 1000000);
            $totalProfitUnits = Decimal::units($periodProfit) * $periodCount;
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
                    'package_name' => $package->name,
                    'principal_amount' => (string) $application->amount_usd,
                    'currency' => 'USD',
                    'principal_lock_days' => $lockDays,
                    'profit_period_days' => $periodDays,
                    'period_roi_percent' => $approvedPeriodRoi,
                    'calculation_method' => 'simple',
                    'period_count' => $periodCount,
                    'period_profit' => $periodProfit,
                    'total_profit_due' => $totalProfit,
                    'activation_rule' => 'periods_start_at_activation',
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);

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
                ->whereIn('status', ['scheduled', 'blocked', 'failed'])
                ->where('due_at', '<=', now())
                ->lockForUpdate()
                ->get(['id', 'investment_id', 'payout_type', 'is_final']);

            $count = 0;
            foreach ($due as $payout) {
                                $allApprovalsPresent = config('shell.investments.payouts_enabled')
                    && config('shell.investments.legal_approval')
                    && config('shell.investments.funding_reconciled')
                    && config('shell.investments.ledger_signoff');
                $reason = $allApprovalsPresent
                    ? 'Payout execution remains disabled in this release; production funding reservation and atomic ledger settlement must be enabled after sign-off.'
                    : 'Automatic payouts are held: legal approval, reconciled funding, ledger sign-off and the payout enable switch are all required.';
                DB::table('investment_payouts')->where('id', $payout->id)->update([
                    'status' => 'blocked',
                    'failure_reason' => $reason,
                    'updated_at' => now(),
                ]);
                DB::table('investment_audit_logs')->insert([
                    'investment_id' => $payout->investment_id,
                    'event' => 'payout_blocked_by_safety_gate',
                    'correlation_id' => 'payout:'.$payout->id,
                    'details' => json_encode(['payout_id' => $payout->id, 'payout_type' => $payout->payout_type, 'reason' => $reason], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
                $count++;
            }

            return $count;
        }, 3);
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
