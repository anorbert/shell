<?php

namespace App\\Services;

use App\\Models\\User;
use App\\Support\\Decimal;
use Illuminate\\Support\\Facades\\DB;
use RuntimeException;

class InvestmentUpgradeService
{
    public function create(
        User $user,
        int $investmentId,
        int $packageId,
        string $targetPrincipal,
        ?array $externalPayment,
        LedgerService $ledger
    ): int {
        return DB::transaction(function () use ($user, $investmentId, $packageId, $targetPrincipal, $externalPayment, $ledger): int {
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

            return $upgradeId;
        }, 3);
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
