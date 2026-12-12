<?php

namespace App\Services;

use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvestmentUpgradeService
{
    public function create(
        User $user,
        int $investmentId,
        int $packageId,
        string $targetPrincipal,
        ?array $externalPayment,
        LedgerService $ledger,
        ?InvestmentClientNotificationService $notifications = null
    ): int {
        return DB::transaction(function () use ($user, $investmentId, $packageId, $targetPrincipal, $externalPayment, $ledger, $notifications): int {
            $investment = DB::table('investments')->where('id', $investmentId)->lockForUpdate()->first();
            if (!$investment || (int) $investment->user_id !== (int) $user->id || $investment->status !== 'active') {
                throw new RuntimeException('Only your active investment can be upgraded.');
            }
            if (DB::table('investment_upgrades')->where('investment_id', $investmentId)
                ->whereIn('status', ['pending_funding', 'pending_admin_activation'])->exists()) {
                throw new RuntimeException('This investment already has an upgrade awaiting completion.');
            }

            $package = DB::table('investment_packages')->where('id', $packageId)->where('is_active', true)->lockForUpdate()->first();
            if (!$package) throw new RuntimeException('The selected package is unavailable.');
            $currentPackage = DB::table('investment_applications')->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
                ->where('investment_applications.id', $investment->application_id)
                ->select('investment_packages.id', 'investment_packages.sort_order')->first();
            if (!$currentPackage || (int) $package->id === (int) $currentPackage->id
                || (int) $package->sort_order <= (int) $currentPackage->sort_order) {
                throw new RuntimeException('Choose a higher-tier package than the one currently attached to this investment.');
            }
            $targetUnits = Decimal::units($targetPrincipal);
            $currentUnits = Decimal::units((string) $investment->principal_amount);
            if ($targetUnits <= $currentUnits
                || Decimal::compare($targetPrincipal, (string) $package->min_amount_usd) < 0
                || Decimal::compare($targetPrincipal, (string) $package->max_amount_usd) > 0) {
                throw new RuntimeException('The target principal must be higher than your current principal and within the selected package range.');
            }

            $deltaUnits = $targetUnits - $currentUnits;
            $wallet = $ledger->realWallet($user, 'USD');
            $walletAvailable = max(0, $ledger->normalBalanceUnits($wallet));
            $walletUnits = min($deltaUnits, $walletAvailable);
            $externalUnits = $deltaUnits - $walletUnits;
            if ($externalUnits > 0 && !$externalPayment) {
                throw new RuntimeException('Your REAL Wallet covers only part of this upgrade. Submit crypto proof for the remaining balance.');
            }
            if ($externalUnits === 0 && $externalPayment) {
                throw new RuntimeException('No external crypto deposit is required for this upgrade.');
            }

            $upgradeId = DB::table('investment_upgrades')->insertGetId([
                'investment_id' => $investmentId,
                'user_id' => $user->id,
                'from_package_id' => DB::table('investment_applications')->where('id', $investment->application_id)->value('investment_package_id'),
                'to_package_id' => $package->id,
                'previous_principal' => $investment->principal_amount,
                'target_principal' => Decimal::fromUnits($targetUnits),
                'upgrade_amount' => Decimal::fromUnits($deltaUnits),
                'wallet_amount' => Decimal::fromUnits($walletUnits),
                'external_amount' => Decimal::fromUnits($externalUnits),
                'new_period_roi_percent' => $package->roi_max_percent,
                'new_lock_days' => $package->duration_days,
                'new_profit_period_days' => $package->profit_period_days,
                'terms_snapshot' => json_encode([
                    'package_id' => (int) $package->id,
                    'package_name' => (string) $package->name,
                    'package_min_amount_usd' => (string) $package->min_amount_usd,
                    'package_max_amount_usd' => (string) $package->max_amount_usd,
                    'principal_lock_days' => (int) $package->duration_days,
                    'profit_period_days' => (int) $package->profit_period_days,
                    'roi_min_percent' => (string) $package->roi_min_percent,
                    'roi_max_percent' => (string) $package->roi_max_percent,
                    'period_roi_percent' => (string) $package->roi_max_percent,
                    'roi_source' => 'package_maximum',
                ], JSON_THROW_ON_ERROR),
                'status' => $externalUnits > 0 ? 'pending_funding' : 'pending_admin_activation',
                'idempotency_key' => 'investment-upgrade:'.$investmentId.':'.hash('sha256', $investmentId.'|'.$packageId.'|'.$targetUnits.'|'.now()->timestamp),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            if ($walletUnits > 0) {
                $hold = $ledger->system('INVESTMENT_UPGRADE_WALLET_HOLD', 'USD', 'credit');
                $transactionId = $ledger->post('investment-upgrade:'.$upgradeId.':wallet-reserve',
                    'Reserve REAL Wallet contribution for investment upgrade #'.$upgradeId, [
                        ['account_id' => $wallet, 'side' => 'debit', 'amount' => Decimal::fromUnits($walletUnits)],
                        ['account_id' => $hold, 'side' => 'credit', 'amount' => Decimal::fromUnits($walletUnits)],
                    ], ['upgrade_id' => $upgradeId, 'investment_id' => $investmentId, 'user_id' => $user->id]);
                DB::table('investment_upgrades')->where('id', $upgradeId)->update([
                    'wallet_reservation_transaction_id' => $transactionId, 'updated_at' => now(),
                ]);
                DB::table('investment_upgrade_funding_allocations')->insert([
                    'upgrade_id' => $upgradeId, 'source_type' => 'real_wallet_hold',
                    'source_reference' => 'ledger:'.$transactionId,
                    'amount_usd' => Decimal::fromUnits($walletUnits), 'status' => 'reserved',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            if ($externalUnits > 0) {
                $applicationId = DB::table('investment_applications')->insertGetId([
                    'user_id' => $user->id,
                    'investment_upgrade_id' => $upgradeId,
                    'investment_package_id' => $package->id,
                    'amount_usd' => Decimal::fromUnits($externalUnits),
                    'terms_snapshot' => json_encode([
                        'package_id' => (int) $package->id,
                        'package_name' => (string) $package->name.' (upgrade balance)',
                        'principal_lock_days' => (int) $package->duration_days,
                        'profit_period_days' => (int) $package->profit_period_days,
                        'roi_min_percent' => (string) $package->roi_min_percent,
                        'roi_max_percent' => (string) $package->roi_max_percent,
                        'upgrade_id' => $upgradeId,
                    ], JSON_THROW_ON_ERROR),
                    'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
                ]);
                if (Decimal::units((string) $externalPayment['asset_amount']) <= 0 || empty($externalPayment['proof_path'])) {
                    throw new RuntimeException('The external crypto amount and payment proof are required for the remaining upgrade balance.');
                }
                $method = DB::table('crypto_payment_methods')->where('id', $externalPayment['method_id'])
                    ->where('deposits_enabled', true)->whereNotNull('wallet_address')->first();
                if (!$method || !in_array(strtoupper($method->asset), ['USDT', 'USDC'], true)) {
                    throw new RuntimeException('The selected crypto deposit method is unavailable.');
                }
                DB::table('investment_deposits')->insert([
                    'user_id' => $user->id, 'investment_application_id' => $applicationId,
                    'crypto_payment_method_id' => $method->id, 'asset' => strtoupper($method->asset),
                    'network' => $method->network, 'wallet_address' => $method->wallet_address,
                    'memo_label' => $method->memo_label, 'memo_value' => $method->memo_value,
                    'asset_amount' => $externalPayment['asset_amount'], 'transaction_hash' => null,
                    'proof_path' => $externalPayment['proof_path'], 'status' => 'pending',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('investment_upgrades')->where('id', $upgradeId)->update([
                    'application_id' => $applicationId, 'updated_at' => now(),
                ]);
            }

            DB::table('investment_audit_logs')->insert([
                'investment_id' => $investmentId, 'application_id' => $externalUnits > 0 ? $applicationId : null,
                'actor_id' => $user->id, 'event' => 'investment_upgrade_requested',
                'correlation_id' => 'investment-upgrade:'.$upgradeId,
                'details' => json_encode([
                    'upgrade_id' => $upgradeId, 'previous_principal' => $investment->principal_amount,
                    'target_principal' => Decimal::fromUnits($targetUnits), 'upgrade_amount' => Decimal::fromUnits($deltaUnits),
                    'wallet_amount' => Decimal::fromUnits($walletUnits), 'external_amount' => Decimal::fromUnits($externalUnits),
                    'new_period_roi_percent' => (string) $package->roi_max_percent,
                ], JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);

            $notifications?->notify($user, 'investment-upgrade-submitted:'.$upgradeId, 'Investment upgrade submitted',
                'Upgrade UPG-'.$upgradeId.' has been submitted. Additional principal: $'.Decimal::fromUnits($deltaUnits).' USD; REAL Wallet contribution: $'.Decimal::fromUnits($walletUnits).' USD; crypto remainder: $'.Decimal::fromUnits($externalUnits).' USD.',
                ['upgrade_reference' => 'UPG-'.$upgradeId, 'target_package' => (string) $package->name, 'upgrade_amount_usd' => Decimal::fromUnits($deltaUnits), 'wallet_contribution_usd' => Decimal::fromUnits($walletUnits), 'crypto_remainder_usd' => Decimal::fromUnits($externalUnits), 'status' => $externalUnits > 0 ? 'pending_funding' : 'pending_admin_activation']
            );
            return $upgradeId;
        }, 3);
    }


    public function activate(int $upgradeId, User $admin, LedgerService $ledger, ?InvestmentClientNotificationService $notifications = null): int
    {
        return DB::transaction(function () use ($upgradeId, $admin, $ledger, $notifications): int {
            $upgrade = DB::table('investment_upgrades')->where('id', $upgradeId)->lockForUpdate()->first();
            if (!$upgrade || $upgrade->status !== 'pending_admin_activation') {
                throw new RuntimeException('This upgrade is not fully funded and awaiting activation.');
            }
            $investment = DB::table('investments')->where('id', $upgrade->investment_id)->lockForUpdate()->first();
            if (!$investment || $investment->status !== 'active' || (int) $investment->user_id !== (int) $upgrade->user_id) {
                throw new RuntimeException('The linked investment is no longer eligible for an upgrade.');
            }
            $externalReconciliation = null;
            $deposit = null;
            if (Decimal::units((string) $upgrade->external_amount) > 0) {
                $application = DB::table('investment_applications')->where('id', $upgrade->application_id)->lockForUpdate()->first();
                $deposit = $application ? DB::table('investment_deposits')->where('investment_application_id', $application->id)->lockForUpdate()->first() : null;
                if (!$application || !$deposit || $deposit->status !== 'confirmed'
                    || Decimal::compare((string) $deposit->verified_amount_usd, (string) $upgrade->external_amount) !== 0) {
                    throw new RuntimeException('The external crypto balance has not been independently verified for the exact remaining upgrade amount.');
                }
                $externalReconciliation = DB::table('investment_treasury_reconciliations')
                    ->where('deposit_id', $deposit->id)->where('source_type', 'investment_upgrade_external')
                    ->where('status', 'active')->lockForUpdate()->first();
                if (!$externalReconciliation || Decimal::compare((string) $externalReconciliation->amount_usd, (string) $upgrade->external_amount) !== 0) {
                    throw new RuntimeException('The external upgrade contribution has no matching active treasury reconciliation.');
                }
            }
            $oldPrincipalReconciliation = $this->resolvePrincipalReconciliation($investment, $upgrade, $admin);


            $lockDays = (int) $upgrade->new_lock_days;
            $periodDays = (int) $upgrade->new_profit_period_days;
            if ($lockDays < 1 || $periodDays < 1 || $periodDays > $lockDays || $lockDays % $periodDays !== 0) {
                throw new RuntimeException('The selected package profit period must divide its lock period exactly.');
            }
            $periodCount = intdiv($lockDays, $periodDays);
            if ($periodCount > 365) throw new RuntimeException('The revised schedule exceeds the supported payout period limit.');
            $roi = (string) $upgrade->new_period_roi_percent;
            if (!preg_match('/^\\d+(?:\\.\\d{1,4})?$/', $roi)) throw new RuntimeException('The package maximum ROI is invalid.');
            [$whole, $fraction] = array_pad(explode('.', $roi, 2), 2, '');
            $roiNumerator = ((int) $whole * 10000) + (int) str_pad($fraction, 4, '0');
            $principalUnits = Decimal::units((string) $upgrade->target_principal);
            $periodProfitUnits = intdiv($principalUnits, 1000000) * $roiNumerator
                + intdiv(($principalUnits % 1000000) * $roiNumerator, 1000000);
            if ($periodProfitUnits <= 0 || $periodProfitUnits > intdiv(999999999999999999, $periodCount)) {
                throw new RuntimeException('The revised profit obligation exceeds supported ledger precision.');
            }
            $newProfitUnits = $periodProfitUnits * $periodCount;
            $paidProfitUnits = Decimal::units((string) $investment->total_profit_paid);
            if ($paidProfitUnits + $newProfitUnits > 999999999999999999) throw new RuntimeException('The combined profit obligation exceeds supported precision.');

            // Release all old, unpaid reservations before replacing only the future schedule.
            $oldPayouts = DB::table('investment_payouts')->where('investment_id', $investment->id)
                ->whereIn('status', ['scheduled', 'blocked', 'reserved'])->lockForUpdate()->get();
            foreach ($oldPayouts as $oldPayout) {
                if ($oldPayout->status === 'reserved') {
                    DB::table('investment_funding_reservations')->where('payout_id', $oldPayout->id)
                        ->where('status', 'reserved')->update(['status' => 'released', 'updated_at' => now()]);
                }
                DB::table('investment_payouts')->where('id', $oldPayout->id)->update([
                    'status' => 'cancelled', 'failure_reason' => 'Replaced by approved investment upgrade #'.$upgradeId,
                    'updated_at' => now(),
                ]);
            }

            $user = User::query()->findOrFail($investment->user_id);
            $entries = [];
            $cashHeld = $ledger->system('INVESTMENT_CASH_HELD', 'USD', 'debit');
            $principalLiability = $ledger->system('INVESTMENT_PRINCIPAL_LIABILITY', 'USD', 'credit');
            $walletHold = $ledger->system('INVESTMENT_UPGRADE_WALLET_HOLD', 'USD', 'credit');
            $externalUnits = Decimal::units((string) $upgrade->external_amount);
            $walletUnits = Decimal::units((string) $upgrade->wallet_amount);
            if ($externalUnits > 0) $entries[] = ['account_id' => $cashHeld, 'side' => 'debit', 'amount' => Decimal::fromUnits($externalUnits)];
            if ($walletUnits > 0) $entries[] = ['account_id' => $walletHold, 'side' => 'debit', 'amount' => Decimal::fromUnits($walletUnits)];
            $entries[] = ['account_id' => $principalLiability, 'side' => 'credit', 'amount' => (string) $upgrade->upgrade_amount];
            $activationTx = $ledger->post('investment-upgrade:'.$upgradeId.':activate',
                'Recognize funded investment upgrade #'.$upgradeId, $entries, [
                    'upgrade_id' => $upgradeId, 'investment_id' => $investment->id,
                    'user_id' => $user->id, 'wallet_contribution' => $upgrade->wallet_amount,
                    'external_contribution' => $upgrade->external_amount,
                ]);

            DB::table('investment_upgrade_funding_allocations')->insert([
                'upgrade_id' => $upgradeId, 'source_type' => 'existing_principal',
                'source_reference' => $oldPrincipalReconciliation->reference,
                'amount_usd' => $upgrade->previous_principal, 'status' => 'consumed',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($externalReconciliation) {
                DB::table('investment_upgrade_funding_allocations')->insert([
                    'upgrade_id' => $upgradeId, 'source_type' => 'verified_crypto',
                    'source_reference' => $externalReconciliation->reference,
                    'amount_usd' => $upgrade->external_amount, 'status' => 'consumed',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('investment_treasury_reconciliations')->where('id', $externalReconciliation->id)->update(['status' => 'revoked', 'updated_at' => now()]);
            }
            if ($walletUnits > 0) {
                DB::table('investment_upgrade_funding_allocations')->where('upgrade_id', $upgradeId)
                    ->where('source_type', 'real_wallet_hold')->update(['status' => 'consumed', 'updated_at' => now()]);
            }

            $principalReference = 'investment-upgrade-principal:'.$investment->id.':'.$upgradeId;
            DB::table('investment_treasury_reconciliations')->insert([
                'source_type' => 'investment_principal', 'deposit_id' => null, 'investment_id' => $investment->id,
                'reference' => $principalReference, 'amount_usd' => $upgrade->target_principal, 'currency' => 'USD',
                'status' => 'active', 'admin_note' => 'Aggregate principal reconciliation backed by original principal plus verified upgrade contributions. Upgrade #'.$upgradeId,
                'verified_by' => $admin->id, 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('investment_treasury_reconciliations')->where('id', $oldPrincipalReconciliation->id)->update(['status' => 'revoked', 'updated_at' => now()]);

            $application = DB::table('investment_applications')->where('id', $investment->application_id)->lockForUpdate()->first();
            $terms = json_decode((string) $upgrade->terms_snapshot, true) ?: [];
            DB::table('investment_applications')->where('id', $investment->application_id)->update([
                'investment_package_id' => $upgrade->to_package_id,
                'terms_snapshot' => json_encode($terms, JSON_THROW_ON_ERROR), 'updated_at' => now(),
            ]);
            $activatedAt = now();
            $maturesAt = $activatedAt->copy()->addDays($lockDays);
            $periodProfit = Decimal::fromUnits($periodProfitUnits);
            $totalProfitDue = Decimal::fromUnits($paidProfitUnits + $newProfitUnits);
            $investmentTerms = json_decode((string) $investment->terms_snapshot, true) ?: [];
            $investmentTerms['upgrade_history'] = array_merge($investmentTerms['upgrade_history'] ?? [], [[
                'upgrade_id' => $upgradeId, 'package_id' => (int) $upgrade->to_package_id,
                'package_name' => $terms['package_name'] ?? 'Updated package',
                'principal_before' => (string) $upgrade->previous_principal,
                'principal_after' => (string) $upgrade->target_principal,
                'upgrade_amount' => (string) $upgrade->upgrade_amount,
                'roi_per_period' => $roi, 'effective_at' => $activatedAt->toDateTimeString(),
            ]]);
            $investmentTerms['package_name'] = $terms['package_name'] ?? 'Updated package';
            $investmentTerms['roi_min_percent_at_application'] = (string) ($terms['roi_min_percent'] ?? '0');
            $investmentTerms['roi_max_percent_at_application'] = $roi;
            $investmentTerms['period_count'] = $periodCount;
            $investmentTerms['period_profit'] = $periodProfit;
            DB::table('investments')->where('id', $investment->id)->update([
                'principal_amount' => $upgrade->target_principal, 'principal_lock_days' => $lockDays,
                'profit_period_days' => $periodDays, 'period_roi_percent' => $roi,
                'activated_at' => $activatedAt, 'matures_at' => $maturesAt,
                'total_profit_due' => $totalProfitDue, 'terms_snapshot' => json_encode($investmentTerms, JSON_THROW_ON_ERROR),
                'status' => 'active', 'updated_at' => now(),
            ]);

            $principalPayout = DB::table('investment_payouts')->where('investment_id', $investment->id)
                ->where('payout_type', 'principal')->lockForUpdate()->first();
            if (!$principalPayout) throw new RuntimeException('The existing principal maturity payout is missing.');
            DB::table('investment_payouts')->where('id', $principalPayout->id)->update([
                'amount_due' => $upgrade->target_principal, 'amount_paid' => '0.00000000',
                'due_at' => $maturesAt, 'status' => 'scheduled', 'failure_reason' => null,
                'ledger_transaction_id' => null, 'paid_at' => null, 'updated_at' => now(),
            ]);
            $maxSequence = (int) DB::table('investment_payouts')->where('investment_id', $investment->id)->max('sequence_number');

            $profitExpense = $ledger->system('INVESTMENT_PROFIT_EXPENSE', 'USD', 'debit');
            $profitPayable = $ledger->system('INVESTMENT_PROFIT_PAYABLE', 'USD', 'credit');
            $oldProfitOutstandingUnits = max(0, Decimal::units((string) $investment->total_profit_due) - $paidProfitUnits);
            if ($oldProfitOutstandingUnits > 0) {
                $ledger->post('investment-upgrade:'.$upgradeId.':reverse-old-profit-obligation',
                    'Reverse unpaid future profit obligation replaced by upgrade #'.$upgradeId, [
                        ['account_id' => $profitPayable, 'side' => 'debit', 'amount' => Decimal::fromUnits($oldProfitOutstandingUnits)],
                        ['account_id' => $profitExpense, 'side' => 'credit', 'amount' => Decimal::fromUnits($oldProfitOutstandingUnits)],
                    ], ['upgrade_id' => $upgradeId, 'investment_id' => $investment->id, 'replaced_unpaid_profit' => Decimal::fromUnits($oldProfitOutstandingUnits)]);
            }
            $ledger->post('investment-upgrade:'.$upgradeId.':profit-obligation',
                'Recognize revised future profit obligation for upgrade #'.$upgradeId, [
                    ['account_id' => $profitExpense, 'side' => 'debit', 'amount' => Decimal::fromUnits($newProfitUnits)],
                    ['account_id' => $profitPayable, 'side' => 'credit', 'amount' => Decimal::fromUnits($newProfitUnits)],
                ], ['upgrade_id' => $upgradeId, 'investment_id' => $investment->id, 'period_count' => $periodCount, 'roi' => $roi]);
            for ($sequence = 1; $sequence <= $periodCount; $sequence++) {
                $payoutId = DB::table('investment_payouts')->insertGetId([
                    'investment_id' => $investment->id, 'sequence_number' => $maxSequence + $sequence,
                    'payout_type' => 'profit', 'is_final' => $sequence === $periodCount,
                    'due_at' => $activatedAt->copy()->addDays($periodDays * $sequence),
                    'amount_due' => $periodProfit, 'amount_paid' => '0.00000000',
                    'status' => 'scheduled',
                    'idempotency_key' => 'investment-upgrade:'.$upgradeId.':profit:'.$sequence,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('investment_upgrades')->where('id', $upgradeId)->update([
                'status' => 'activated', 'activation_transaction_id' => $activationTx,
                'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'activated_at' => now(),
                
                'updated_at' => now(),
            ]);
            DB::table('investment_audit_logs')->insert([
                'investment_id' => $investment->id, 'application_id' => $upgrade->application_id,
                'actor_id' => $admin->id, 'event' => 'investment_upgrade_activated',
                'correlation_id' => 'investment-upgrade:'.$upgradeId,
                'details' => json_encode([
                    'upgrade_id' => $upgradeId, 'new_principal' => $upgrade->target_principal,
                    'wallet_contribution' => $upgrade->wallet_amount, 'external_contribution' => $upgrade->external_amount,
                    'new_roi' => $roi, 'new_maturity' => $maturesAt->toDateTimeString(),
                    'principal_reconciliation' => $principalReference, 'activation_mode' => 'administrator_approved',
                ], JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
            $notifications?->notify($user, 'investment-upgrade-activated:'.$upgradeId, 'Investment upgrade activated',
                'Upgrade UPG-'.$upgradeId.' is active. New package: '.($terms['package_name'] ?? 'Upgraded package').'; principal: $'.$upgrade->target_principal.' USD; ROI: '.$roi.'% every '.$periodDays.' days; revised maturity: '.$maturesAt->toDateTimeString().'.',
                ['upgrade_reference' => 'UPG-'.$upgradeId, 'investment_reference' => 'INV-'.$investment->id, 'new_package' => (string) ($terms['package_name'] ?? 'Upgraded package'), 'new_principal_usd' => (string) $upgrade->target_principal, 'new_roi_percent' => $roi, 'payout_frequency' => 'Every '.$periodDays.' days', 'revised_maturity_date' => $maturesAt->toDateTimeString()]
            );
            return (int) $investment->id;
        }, 3);
    }

    /**
     * Resolve the current principal from its active treasury reconciliation.
     *
     * Older installations can have a missing/revoked aggregate reconciliation even
     * though the original deposit and every upgrade were already posted to the
     * double-entry ledger. In that case, rebuild the aggregate reconciliation only
     * after verifying the complete deposit + upgrade ledger chain against the current
     * investment principal. This is a repair of the audit pointer, never a credit.
     */
    private function resolvePrincipalReconciliation(object $investment, object $upgrade, User $admin): object
    {
        $originalDepositId = $investment->deposit_id ?: DB::table('investment_deposits')
            ->where('investment_application_id', $investment->application_id)
            ->where('status', 'confirmed')
            ->value('id');

        $existing = DB::table('investment_treasury_reconciliations')
            ->where('source_type', 'investment_principal')
            ->where('status', 'active')
            ->where('amount_usd', $upgrade->previous_principal)
            ->where(function ($query) use ($investment, $originalDepositId): void {
                $query->where('investment_id', $investment->id);
                if ($originalDepositId) {
                    $query->orWhere('deposit_id', $originalDepositId);
                }
            })
            ->orderByRaw('CASE WHEN investment_id = ? THEN 0 ELSE 1 END', [$investment->id])
            ->lockForUpdate()
            ->first();

        if ($existing) {
            return $existing;
        }

        $deposit = $originalDepositId
            ? DB::table('investment_deposits')->where('id', $originalDepositId)->lockForUpdate()->first()
            : null;
        if (!$deposit || $deposit->status !== 'confirmed'
            || Decimal::compare((string) $deposit->verified_amount_usd, '0') <= 0
            || DB::table('investment_deposit_refunds')->where('deposit_id', $deposit->id)->exists()) {
            throw new RuntimeException('The original confirmed deposit is missing, refunded, or has no verified USD value. The principal cannot be safely reconstructed.');
        }

        $postingAmounts = static function (int $transactionId): array {
            $totals = [];
            foreach (DB::table('ledger_entries')
                ->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')
                ->where('ledger_entries.ledger_transaction_id', $transactionId)
                ->get(['ledger_accounts.code', 'ledger_entries.side', 'ledger_entries.amount']) as $entry) {
                $key = $entry->code.':'.$entry->side;
                $totals[$key] = ($totals[$key] ?? 0) + Decimal::units((string) $entry->amount);
            }
            return $totals;
        };

        $initialPosting = DB::table('ledger_transactions')
            ->where('idempotency_key', 'investment:'.$investment->id.':principal-received')
            ->lockForUpdate()->first();
        $initialMetadata = $initialPosting ? (json_decode((string) $initialPosting->metadata, true) ?: []) : [];
        $initialPrincipalUnits = Decimal::units((string) $deposit->verified_amount_usd);
        $initialAmounts = $initialPosting ? $postingAmounts((int) $initialPosting->id) : [];
        $expectedInitialAmounts = [
            'INVESTMENT_CASH_HELD:debit' => $initialPrincipalUnits,
            'INVESTMENT_PRINCIPAL_LIABILITY:credit' => $initialPrincipalUnits,
        ];
        ksort($initialAmounts);
        ksort($expectedInitialAmounts);

        if (!$initialPosting
            || (int) ($initialMetadata['investment_id'] ?? 0) !== (int) $investment->id
            || (int) ($initialMetadata['deposit_id'] ?? 0) !== (int) $deposit->id
            || Decimal::compare((string) ($initialMetadata['verified_usd_amount'] ?? '0'), (string) $deposit->verified_amount_usd) !== 0
            || $initialAmounts !== $expectedInitialAmounts) {
            throw new RuntimeException('The original principal ledger posting does not match the confirmed deposit. The principal cannot be safely reconstructed.');
        }

        $runningPrincipalUnits = $initialPrincipalUnits;
        $chainReferences = [(string) $initialPosting->id];

        $activatedUpgrades = DB::table('investment_upgrades')
            ->where('investment_id', $investment->id)
            ->where('status', 'activated')
            ->orderBy('id')
            ->lockForUpdate()->get();

        foreach ($activatedUpgrades as $activatedUpgrade) {
            $previousUnits = Decimal::units((string) $activatedUpgrade->previous_principal);
            $upgradeUnits = Decimal::units((string) $activatedUpgrade->upgrade_amount);
            $targetUnits = Decimal::units((string) $activatedUpgrade->target_principal);
            $walletUnits = Decimal::units((string) $activatedUpgrade->wallet_amount);
            $externalUnits = Decimal::units((string) $activatedUpgrade->external_amount);
            $transaction = DB::table('ledger_transactions')
                ->where('idempotency_key', 'investment-upgrade:'.$activatedUpgrade->id.':activate')
                ->where('id', $activatedUpgrade->activation_transaction_id)
                ->lockForUpdate()->first();
            $metadata = $transaction ? (json_decode((string) $transaction->metadata, true) ?: []) : [];
            $amounts = $transaction ? $postingAmounts((int) $transaction->id) : [];
            $expectedAmounts = [
                'INVESTMENT_PRINCIPAL_LIABILITY:credit' => $upgradeUnits,
            ];
            if ($externalUnits > 0) {
                $expectedAmounts['INVESTMENT_CASH_HELD:debit'] = $externalUnits;
            }
            if ($walletUnits > 0) {
                $expectedAmounts['INVESTMENT_UPGRADE_WALLET_HOLD:debit'] = $walletUnits;
            }
            ksort($expectedAmounts);
            ksort($amounts);

            if (!$transaction || $previousUnits !== $runningPrincipalUnits
                || $upgradeUnits <= 0 || $targetUnits !== $previousUnits + $upgradeUnits
                || (int) ($metadata['investment_id'] ?? 0) !== (int) $investment->id
                || (int) ($metadata['upgrade_id'] ?? 0) !== (int) $activatedUpgrade->id
                || Decimal::compare((string) ($metadata['wallet_contribution'] ?? '0'), (string) $activatedUpgrade->wallet_amount) !== 0
                || Decimal::compare((string) ($metadata['external_contribution'] ?? '0'), (string) $activatedUpgrade->external_amount) !== 0
                || $amounts !== $expectedAmounts) {
                throw new RuntimeException('An earlier upgrade does not have a matching, balanced principal ledger posting. The principal cannot be safely reconstructed.');
            }

            if ($walletUnits > 0) {
                $walletPosting = DB::table('ledger_transactions')
                    ->where('idempotency_key', 'investment-upgrade:'.$activatedUpgrade->id.':wallet-reserve')
                    ->where('id', $activatedUpgrade->wallet_reservation_transaction_id)
                    ->first();
                $walletMetadata = $walletPosting ? (json_decode((string) $walletPosting->metadata, true) ?: []) : [];
                $walletAmounts = $walletPosting ? $postingAmounts((int) $walletPosting->id) : [];
                $expectedWalletAmounts = [
                    'REAL_WALLET:debit' => $walletUnits,
                    'INVESTMENT_UPGRADE_WALLET_HOLD:credit' => $walletUnits,
                ];
                ksort($walletAmounts);
                ksort($expectedWalletAmounts);
                if (!$walletPosting || (int) ($walletMetadata['investment_id'] ?? 0) !== (int) $investment->id
                    || (int) ($walletMetadata['upgrade_id'] ?? 0) !== (int) $activatedUpgrade->id
                    || $walletAmounts !== $expectedWalletAmounts) {
                    throw new RuntimeException('An earlier REAL Wallet contribution cannot be verified against its original ledger hold.');
                }
            }

            if ($externalUnits > 0) {
                $externalApplication = $activatedUpgrade->application_id
                    ? DB::table('investment_applications')->where('id', $activatedUpgrade->application_id)->first()
                    : null;
                $externalDeposit = $externalApplication
                    ? DB::table('investment_deposits')->where('investment_application_id', $externalApplication->id)->first()
                    : null;
                $externalReconciliation = $externalDeposit
                    ? DB::table('investment_treasury_reconciliations')
                        ->where('deposit_id', $externalDeposit->id)
                        ->where('source_type', 'investment_upgrade_external')
                        ->whereIn('status', ['active', 'revoked'])->first()
                    : null;
                if (!$externalDeposit || $externalDeposit->status !== 'confirmed'
                    || Decimal::compare((string) $externalDeposit->verified_amount_usd, (string) $activatedUpgrade->external_amount) !== 0
                    || !$externalReconciliation
                    || Decimal::compare((string) $externalReconciliation->amount_usd, (string) $activatedUpgrade->external_amount) !== 0) {
                    throw new RuntimeException('An earlier crypto upgrade contribution cannot be verified against its confirmed deposit and treasury record.');
                }
            }

            $runningPrincipalUnits = $targetUnits;
            $chainReferences[] = (string) $transaction->id;
        }

        if ($runningPrincipalUnits !== Decimal::units((string) $investment->principal_amount)
            || Decimal::compare((string) $upgrade->previous_principal, (string) $investment->principal_amount) !== 0) {
            throw new RuntimeException('The verified deposit and completed upgrade ledger chain do not equal the investment current principal.');
        }

        // Supersede stale active pointers only after the full ledger chain has passed.
        DB::table('investment_treasury_reconciliations')
            ->where('source_type', 'investment_principal')
            ->where('status', 'active')
            ->where(function ($query) use ($investment, $originalDepositId): void {
                $query->where('investment_id', $investment->id);
                if ($originalDepositId) {
                    $query->orWhere('deposit_id', $originalDepositId);
                }
            })->update(['status' => 'revoked', 'updated_at' => now()]);

        $chainHash = substr(hash('sha256', implode(':', $chainReferences).':'.$runningPrincipalUnits), 0, 24);
        $reference = 'investment-principal-ledger-recovery:'.$investment->id.':'.$chainHash;
        $reconciliationId = DB::table('investment_treasury_reconciliations')->insertGetId([
            'source_type' => 'investment_principal',
            'deposit_id' => null,
            'investment_id' => $investment->id,
            'reference' => $reference,
            'amount_usd' => Decimal::fromUnits($runningPrincipalUnits),
            'currency' => 'USD',
            'status' => 'active',
            'admin_note' => 'Aggregate principal reconciliation reconstructed from the confirmed original deposit and verified double-entry ledger chain during upgrade activation.',
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('investment_audit_logs')->insert([
            'investment_id' => $investment->id,
            'application_id' => $investment->application_id,
            'actor_id' => $admin->id,
            'event' => 'principal_reconciliation_recovered_from_ledger',
            'correlation_id' => 'investment:'.$investment->id.':principal-recovery',
            'details' => json_encode([
                'reconciliation_id' => $reconciliationId,
                'reference' => $reference,
                'verified_principal' => Decimal::fromUnits($runningPrincipalUnits),
                'ledger_transaction_ids' => $chainReferences,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);

        return DB::table('investment_treasury_reconciliations')->where('id', $reconciliationId)->lockForUpdate()->first();
    }

    public function releaseWalletContribution(int $upgradeId, User $admin, LedgerService $ledger, string $reason): void
    {
        DB::transaction(function () use ($upgradeId, $admin, $ledger, $reason): void {
            $upgrade = DB::table('investment_upgrades')->where('id', $upgradeId)->lockForUpdate()->first();
            if (!$upgrade || !in_array($upgrade->status, ['pending_funding', 'pending_admin_activation'], true)
                || Decimal::units((string) $upgrade->wallet_amount) <= 0 || $upgrade->wallet_release_transaction_id) {
                throw new RuntimeException('This upgrade has no releasable wallet contribution.');
            }
            $user = User::query()->findOrFail($upgrade->user_id);
            $hold = $ledger->system('INVESTMENT_UPGRADE_WALLET_HOLD', 'USD', 'credit');
            $wallet = $ledger->realWallet($user, 'USD');
            $tx = $ledger->post('investment-upgrade:'.$upgradeId.':wallet-release',
                'Release REAL Wallet contribution for rejected investment upgrade #'.$upgradeId, [
                    ['account_id' => $hold, 'side' => 'debit', 'amount' => (string) $upgrade->wallet_amount],
                    ['account_id' => $wallet, 'side' => 'credit', 'amount' => (string) $upgrade->wallet_amount],
                ], ['upgrade_id' => $upgradeId, 'admin_id' => $admin->id, 'reason' => $reason]);
            DB::table('investment_upgrades')->where('id', $upgradeId)->update([
                'status' => 'rejected', 'wallet_release_transaction_id' => $tx,
                'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'admin_note' => $reason, 'updated_at' => now(),
            ]);
            DB::table('investment_upgrade_funding_allocations')->where('upgrade_id', $upgradeId)
                ->where('source_type', 'real_wallet_hold')->update(['status' => 'released', 'updated_at' => now()]);
            DB::table('investment_audit_logs')->insert([
                'investment_id' => $upgrade->investment_id, 'actor_id' => $admin->id,
                'event' => 'investment_upgrade_rejected_wallet_released', 'correlation_id' => 'investment-upgrade:'.$upgradeId,
                'details' => json_encode(['upgrade_id' => $upgradeId, 'wallet_amount' => $upgrade->wallet_amount, 'reason' => $reason], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }, 3);
    }
}
