<?php

namespace App\Services;

use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvestmentFundingService
{
    public function createCompanyProfitReserve(User $admin, string $amountUsd, string $reference, string $note): int
    {
        $amount = Decimal::fromUnits(Decimal::units($amountUsd));
        if (Decimal::units($amount) <= 0) {
            throw new RuntimeException('The reconciled reserve amount must be greater than zero.');
        }

        return DB::transaction(function () use ($admin, $amount, $reference, $note): int {
            if (DB::table('investment_treasury_reconciliations')->where('reference', $reference)->exists()) {
                throw new RuntimeException('That treasury reconciliation reference has already been recorded.');
            }

            $id = DB::table('investment_treasury_reconciliations')->insertGetId([
                'source_type' => 'company_profit_reserve',
                'deposit_id' => null,
                'reference' => $reference,
                'amount_usd' => $amount,
                'currency' => 'USD',
                'status' => 'active',
                'admin_note' => $note,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('investment_audit_logs')->insert([
                'actor_id' => $admin->id,
                'event' => 'company_profit_reserve_reconciled',
                'correlation_id' => 'treasury-reconciliation:'.$id,
                'details' => json_encode([
                    'reconciliation_id' => $id,
                    'reference' => $reference,
                    'amount_usd' => $amount,
                    'note' => $note,
                    'verification_scope' => 'manual_off_platform_treasury_attestation',
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $id;
        }, 3);
    }

    public function revokeCompanyProfitReserve(int $reconciliationId, User $admin, string $note): void
    {
        DB::transaction(function () use ($reconciliationId, $admin, $note): void {
            $reconciliation = DB::table('investment_treasury_reconciliations')
                ->where('id', $reconciliationId)->lockForUpdate()->first();
            if (!$reconciliation || $reconciliation->source_type !== 'company_profit_reserve'
                || $reconciliation->status !== 'active') {
                throw new RuntimeException('Only an active company profit reserve can be revoked.');
            }

            if (DB::table('investment_funding_reservations')
                ->where('reconciliation_reference', $reconciliation->reference)
                ->whereIn('status', ['reserved', 'consumed'])->exists()) {
                throw new RuntimeException('Release all unpaid reservations first. A reserve backing a paid or reserved payout cannot be revoked.');
            }

            DB::table('investment_treasury_reconciliations')->where('id', $reconciliationId)->update([
                'status' => 'revoked',
                'updated_at' => now(),
            ]);
            DB::table('investment_audit_logs')->insert([
                'actor_id' => $admin->id,
                'event' => 'company_profit_reserve_revoked',
                'correlation_id' => 'treasury-reconciliation:'.$reconciliationId,
                'details' => json_encode([
                    'reconciliation_id' => $reconciliationId,
                    'reference' => $reconciliation->reference,
                    'amount_usd' => (string) $reconciliation->amount_usd,
                    'admin_note' => $note,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }, 3);
    }

    public function reservePayout(int $payoutId, User $admin, int $reconciliationId): int
    {
        return DB::transaction(function () use ($payoutId, $admin, $reconciliationId): int {
            $payoutSnapshot = DB::table('investment_payouts')->where('id', $payoutId)->first();
            if (!$payoutSnapshot) {
                throw new RuntimeException('This payout is unavailable.');
            }
            $investment = DB::table('investments')->where('id', $payoutSnapshot->investment_id)->lockForUpdate()->first();
            $payout = DB::table('investment_payouts')->where('id', $payoutId)->lockForUpdate()->first();
            if (!$investment || !$payout || !in_array($payout->status, ['scheduled', 'blocked'], true)
                || !in_array($investment->status, ['active', 'settlement_pending'], true)) {
                throw new RuntimeException('This payout is already reserved, paid or unavailable.');
            }

            $reconciliation = DB::table('investment_treasury_reconciliations')
                ->where('id', $reconciliationId)->lockForUpdate()->first();
            if (!$reconciliation || $reconciliation->status !== 'active' || $reconciliation->currency !== 'USD') {
                throw new RuntimeException('Select an active treasury reconciliation.');
            }

            $expectedSource = $payout->payout_type === 'principal' ? 'investment_principal' : 'company_profit_reserve';
            if ($reconciliation->source_type !== $expectedSource) {
                throw new RuntimeException($payout->payout_type === 'principal'
                    ? 'Principal must be reserved against verified investment principal funding.'
                    : 'Profit must be reserved against a reconciled SHELL profit reserve.');
            }

            if ($payout->payout_type === 'principal') {
                $matchesOriginalDeposit = $reconciliation->investment_id === null
                    && (int) $reconciliation->deposit_id === (int) $investment->deposit_id;
                $matchesUpgradeAggregate = $reconciliation->investment_id !== null
                    && (int) $reconciliation->investment_id === (int) $investment->id
                    && $reconciliation->deposit_id === null;
                if (!$matchesOriginalDeposit && !$matchesUpgradeAggregate) {
                    throw new RuntimeException('This principal reconciliation does not belong to the investment or its verified upgrade funding aggregate.');
                }
            }

            $existing = DB::table('investment_funding_reservations')
                ->where('payout_id', $payoutId)->lockForUpdate()->first();
            if ($existing && in_array($existing->status, ['reserved', 'consumed'], true)) {
                throw new RuntimeException('Funding is already reserved or consumed for this payout.');
            }

            $allocatedUnits = 0;
            $allocations = DB::table('investment_funding_reservations')
                ->where('reconciliation_reference', $reconciliation->reference)
                ->whereIn('status', ['reserved', 'consumed'])
                ->get(['reserved_amount']);
            foreach ($allocations as $allocation) {
                $allocatedUnits += Decimal::units((string) $allocation->reserved_amount);
            }

            $availableUnits = Decimal::units((string) $reconciliation->amount_usd) - $allocatedUnits;
            $payoutUnits = Decimal::units((string) $payout->amount_due);
            if ($payoutUnits <= 0 || $availableUnits < $payoutUnits) {
                throw new RuntimeException('This reconciliation does not have enough unallocated funding for the payout.');
            }

            $reservationValues = [
                'reconciliation_reference' => $reconciliation->reference,
                'reserved_amount' => (string) $payout->amount_due,
                'status' => 'reserved',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'consumed_at' => null,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('investment_funding_reservations')->where('id', $existing->id)->update($reservationValues);
                $reservationId = (int) $existing->id;
            } else {
                $reservationId = DB::table('investment_funding_reservations')->insertGetId($reservationValues + [
                    'payout_id' => $payoutId,
                    'created_at' => now(),
                ]);
            }

            DB::table('investment_payouts')->where('id', $payoutId)->update([
                'status' => 'reserved',
                'failure_reason' => null,
                'updated_at' => now(),
            ]);

            DB::table('investment_audit_logs')->insert([
                'investment_id' => $investment->id,
                'application_id' => $investment->application_id,
                'actor_id' => $admin->id,
                'event' => 'payout_funding_reserved',
                'correlation_id' => 'payout:'.$payoutId,
                'details' => json_encode([
                    'payout_id' => $payoutId,
                    'reservation_id' => $reservationId,
                    'reconciliation_id' => $reconciliation->id,
                    'reference' => $reconciliation->reference,
                    'amount_usd' => (string) $payout->amount_due,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $reservationId;
        }, 3);
    }

    public function releasePayoutReservation(int $payoutId, User $admin, string $note): void
    {
        DB::transaction(function () use ($payoutId, $admin, $note): void {
            $payoutSnapshot = DB::table('investment_payouts')->where('id', $payoutId)->first();
            if (!$payoutSnapshot) {
                throw new RuntimeException('This payout is unavailable.');
            }
            DB::table('investments')->where('id', $payoutSnapshot->investment_id)->lockForUpdate()->first();
            $payout = DB::table('investment_payouts')->where('id', $payoutId)->lockForUpdate()->first();
            if (!$payout || $payout->status !== 'reserved') {
                throw new RuntimeException('Only a funded but unpaid payout can have its reservation released.');
            }

            $reservation = DB::table('investment_funding_reservations')
                ->where('payout_id', $payoutId)->lockForUpdate()->first();
            if (!$reservation || $reservation->status !== 'reserved') {
                throw new RuntimeException('No active funding reservation exists for this payout.');
            }

            DB::table('investment_funding_reservations')->where('id', $reservation->id)->update([
                'status' => 'released',
                'consumed_at' => null,
                'updated_at' => now(),
            ]);
            DB::table('investment_payouts')->where('id', $payoutId)->update([
                'status' => 'scheduled',
                'failure_reason' => null,
                'updated_at' => now(),
            ]);

            DB::table('investment_audit_logs')->insert([
                'investment_id' => $payout->investment_id,
                'actor_id' => $admin->id,
                'event' => 'payout_funding_released',
                'correlation_id' => 'payout:'.$payoutId,
                'details' => json_encode([
                    'payout_id' => $payoutId,
                    'reservation_id' => $reservation->id,
                    'reconciliation_reference' => $reservation->reconciliation_reference,
                    'released_amount_usd' => (string) $reservation->reserved_amount,
                    'admin_note' => $note,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }, 3);
    }

    public function reserveForActivation(
        int $investmentId,
        int $depositReconciliationId,
        int $profitReconciliationId,
        User $admin
    ): void {
        $payouts = DB::table('investment_payouts')->where('investment_id', $investmentId)->orderBy('id')->get();
        foreach ($payouts as $payout) {
            $reconciliationId = $payout->payout_type === 'principal'
                ? $depositReconciliationId
                : $profitReconciliationId;
            $this->reservePayout((int) $payout->id, $admin, $reconciliationId);
        }
    }

    public function processDuePayouts(LedgerService $ledger, ManualWalletService $notifications): int
    {
        $this->markMaturedInvestmentsPending();

        if (!config('shell.investments.payouts_enabled')
            || !config('shell.investments.legal_approval')
            || !config('shell.investments.funding_reconciled')
            || !config('shell.investments.ledger_signoff')) {
            return 0;
        }

        $duePayouts = DB::table('investment_payouts')
            ->where('payout_type', 'profit')
            ->where('status', 'reserved')
            ->where('due_at', '<=', now())
            ->orderBy('due_at')
            ->orderBy('investment_id')
            ->get(['id', 'investment_id', 'is_final']);

        $processed = 0;
        $handledMaturities = [];
        foreach ($duePayouts as $payout) {
            if ($payout->is_final) {
                if (isset($handledMaturities[$payout->investment_id])) {
                    continue;
                }
                $handledMaturities[$payout->investment_id] = true;
                $processed += $this->settleMaturity((int) $payout->investment_id, $ledger, $notifications);
            } else {
                $processed += $this->settleProfit((int) $payout->id, $ledger, $notifications) ? 1 : 0;
            }
        }

        return $processed;
    }

    private function markMaturedInvestmentsPending(): void
    {
        $investmentIds = DB::table('investments')
            ->where('status', 'active')
            ->where('matures_at', '<=', now())
            ->pluck('id');

        foreach ($investmentIds as $investmentId) {
            DB::transaction(function () use ($investmentId): void {
                $investment = DB::table('investments')->where('id', $investmentId)->lockForUpdate()->first();
                if (!$investment || $investment->status !== 'active'
                    || Carbon::parse((string) $investment->matures_at)->isFuture()) {
                    return;
                }

                DB::table('investments')->where('id', $investmentId)->update([
                    'status' => 'settlement_pending',
                    'updated_at' => now(),
                ]);
                DB::table('investment_audit_logs')->insert([
                    'investment_id' => $investmentId,
                    'actor_id' => null,
                    'event' => 'maturity_reached_waiting_for_settlement',
                    'correlation_id' => 'investment:'.$investmentId,
                    'details' => json_encode([
                        'matures_at' => $investment->matures_at,
                        'reason' => 'Maturity reached; payout settlement is waiting for approved production gates and complete funding reservations.',
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }, 3);
        }
    }

    private function settleProfit(int $payoutId, LedgerService $ledger, ManualWalletService $notifications): bool
    {
        return DB::transaction(function () use ($payoutId, $ledger, $notifications): bool {
            $payoutSnapshot = DB::table('investment_payouts')->where('id', $payoutId)->first();
            if (!$payoutSnapshot) {
                return false;
            }
            $investment = DB::table('investments')->where('id', $payoutSnapshot->investment_id)->lockForUpdate()->first();
            $payout = DB::table('investment_payouts')->where('id', $payoutId)->lockForUpdate()->first();
            if (!$investment || !$payout || $payout->payout_type !== 'profit' || $payout->is_final
                || $payout->status !== 'reserved' || Carbon::parse((string) $payout->due_at)->isFuture()
                || !in_array($investment->status, ['active', 'settlement_pending'], true)) {
                return false;
            }

            $reservation = $this->validReservation($payout, 'company_profit_reserve');
            if (!$reservation) {
                return false;
            }

            $user = User::query()->findOrFail($investment->user_id);
            $profitPayable = $ledger->system('INVESTMENT_PROFIT_PAYABLE', 'USD', 'credit');
            $wallet = $ledger->realWallet($user, 'USD');
            $amount = (string) $payout->amount_due;
            $transactionId = $ledger->post(
                (string) $payout->idempotency_key,
                'Investment profit payout #'.$payout->id,
                [
                    ['account_id' => $profitPayable, 'side' => 'debit', 'amount' => $amount],
                    ['account_id' => $wallet, 'side' => 'credit', 'amount' => $amount],
                ],
                [
                    'investment_id' => $investment->id,
                    'payout_id' => $payout->id,
                    'user_id' => $user->id,
                    'reconciliation_reference' => $reservation->reconciliation_reference,
                    'type' => 'investment_profit_payout',
                ]
            );

            DB::table('investment_payouts')->where('id', $payout->id)->update([
                'status' => 'paid', 'amount_paid' => $amount, 'ledger_transaction_id' => $transactionId,
                'paid_at' => now(), 'failure_reason' => null, 'updated_at' => now(),
            ]);
            DB::table('investment_funding_reservations')->where('id', $reservation->id)->update([
                'status' => 'consumed', 'consumed_at' => now(), 'updated_at' => now(),
            ]);

            $profitPaidUnits = Decimal::units((string) $investment->total_profit_paid) + Decimal::units($amount);
            DB::table('investments')->where('id', $investment->id)->update([
                'total_profit_paid' => Decimal::fromUnits($profitPaidUnits),
                'updated_at' => now(),
            ]);

            DB::table('investment_audit_logs')->insert([
                'investment_id' => $investment->id,
                'actor_id' => null,
                'event' => 'profit_payout_settled',
                'correlation_id' => 'payout:'.$payout->id,
                'details' => json_encode([
                    'payout_id' => $payout->id,
                    'ledger_transaction_id' => $transactionId,
                    'amount_usd' => $amount,
                    'reconciliation_reference' => $reservation->reconciliation_reference,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            $notifications->notifyUser($user, 'investment-payout:'.$payout->id,
                'Investment profit credited',
                'A completed investment profit period of $'.$amount.' USD has been credited to your REAL wallet.',
                ['investment_id' => $investment->id, 'payout_id' => $payout->id, 'amount_usd' => $amount]);

            return true;
        }, 3);
    }

    private function settleMaturity(int $investmentId, LedgerService $ledger, ManualWalletService $notifications): int
    {
        return DB::transaction(function () use ($investmentId, $ledger, $notifications): int {
            $investment = DB::table('investments')->where('id', $investmentId)->lockForUpdate()->first();
            if (!$investment || !in_array($investment->status, ['active', 'settlement_pending'], true)
                || Carbon::parse((string) $investment->matures_at)->isFuture()) {
                return 0;
            }

            $principal = DB::table('investment_payouts')
                ->where('investment_id', $investmentId)->where('payout_type', 'principal')
                ->where('is_final', true)->lockForUpdate()->first();
            if (!$principal || $principal->status !== 'reserved' || Carbon::parse((string) $principal->due_at)->isFuture()) {
                return 0;
            }

            $profits = DB::table('investment_payouts')
                ->where('investment_id', $investmentId)->where('payout_type', 'profit')
                ->whereNotIn('status', ['paid', 'cancelled'])->where('due_at', '<=', now())
                ->orderBy('sequence_number')->lockForUpdate()->get();
            if ($profits->isEmpty()) {
                return 0;
            }

            $profitUnits = 0;
            $profitReservations = [];
            foreach ($profits as $profit) {
                if ($profit->status !== 'reserved' || Carbon::parse((string) $profit->due_at)->isFuture()) {
                    return 0;
                }
                $reservation = $this->validReservation($profit, 'company_profit_reserve');
                if (!$reservation) {
                    return 0;
                }
                $profitUnits += Decimal::units((string) $profit->amount_due);
                $profitReservations[$profit->id] = $reservation;
            }

            $principalReservation = $this->validReservation($principal, 'investment_principal');
            if (!$principalReservation) {
                return 0;
            }

            $principalUnits = Decimal::units((string) $principal->amount_due);
            $totalUnits = $profitUnits + $principalUnits;
            if ($totalUnits <= 0 || $totalUnits > 999999999999999999) {
                throw new RuntimeException('Maturity settlement exceeds supported ledger precision.');
            }

            $user = User::query()->findOrFail($investment->user_id);
            $profitPayable = $ledger->system('INVESTMENT_PROFIT_PAYABLE', 'USD', 'credit');
            $principalLiability = $ledger->system('INVESTMENT_PRINCIPAL_LIABILITY', 'USD', 'credit');
            $wallet = $ledger->realWallet($user, 'USD');
            $entries = [];
            if ($profitUnits > 0) {
                $entries[] = ['account_id' => $profitPayable, 'side' => 'debit', 'amount' => Decimal::fromUnits($profitUnits)];
            }
            $entries[] = ['account_id' => $principalLiability, 'side' => 'debit', 'amount' => Decimal::fromUnits($principalUnits)];
            $entries[] = ['account_id' => $wallet, 'side' => 'credit', 'amount' => Decimal::fromUnits($totalUnits)];

            $reconciliationReferences = [$principalReservation->reconciliation_reference];
            foreach ($profitReservations as $reservation) {
                $reconciliationReferences[] = $reservation->reconciliation_reference;
            }
            $transactionId = $ledger->post(
                'investment:'.$investmentId.':maturity:combined',
                'Combined investment principal and profit maturity settlement #'.$investmentId,
                $entries,
                [
                    'investment_id' => $investmentId,
                    'user_id' => $user->id,
                    'payout_ids' => array_merge($profits->pluck('id')->map(fn ($id) => (int) $id)->all(), [(int) $principal->id]),
                    'reconciliation_references' => array_values(array_unique($reconciliationReferences)),
                    'type' => 'investment_maturity_settlement',
                ]
            );

            foreach ($profits as $profit) {
                DB::table('investment_payouts')->where('id', $profit->id)->update([
                    'status' => 'paid', 'amount_paid' => $profit->amount_due,
                    'ledger_transaction_id' => $transactionId, 'paid_at' => now(),
                    'failure_reason' => null, 'updated_at' => now(),
                ]);
                DB::table('investment_funding_reservations')->where('id', $profitReservations[$profit->id]->id)->update([
                    'status' => 'consumed', 'consumed_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('investment_payouts')->where('id', $principal->id)->update([
                'status' => 'paid', 'amount_paid' => $principal->amount_due,
                'ledger_transaction_id' => $transactionId, 'paid_at' => now(),
                'failure_reason' => null, 'updated_at' => now(),
            ]);
            DB::table('investment_funding_reservations')->where('id', $principalReservation->id)->update([
                'status' => 'consumed', 'consumed_at' => now(), 'updated_at' => now(),
            ]);

            $profitPaidUnits = Decimal::units((string) $investment->total_profit_paid) + $profitUnits;
            $principalReturnedUnits = Decimal::units((string) $investment->principal_returned) + $principalUnits;
            $settled = $principalReturnedUnits === Decimal::units((string) $investment->principal_amount)
                && $profitPaidUnits === Decimal::units((string) $investment->total_profit_due);

            DB::table('investments')->where('id', $investmentId)->update([
                'total_profit_paid' => Decimal::fromUnits($profitPaidUnits),
                'principal_returned' => Decimal::fromUnits($principalReturnedUnits),
                'status' => $settled ? 'settled' : 'settlement_pending',
                'updated_at' => now(),
            ]);

            DB::table('investment_audit_logs')->insert([
                'investment_id' => $investmentId,
                'actor_id' => null,
                'event' => 'investment_maturity_settled',
                'correlation_id' => 'investment:'.$investmentId,
                'details' => json_encode([
                    'ledger_transaction_id' => $transactionId,
                    'profit_paid_usd' => Decimal::fromUnits($profitUnits),
                    'principal_returned_usd' => Decimal::fromUnits($principalUnits),
                    'total_wallet_credit_usd' => Decimal::fromUnits($totalUnits),
                    'payout_ids' => array_merge($profits->pluck('id')->map(fn ($id) => (int) $id)->all(), [(int) $principal->id]),
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            $notifications->notifyUser($user, 'investment-maturity:'.$investmentId,
                'Investment matured and settled',
                'Your investment principal and all due profit periods totalling $'.Decimal::fromUnits($totalUnits).' USD have been credited together to your REAL wallet.',
                ['investment_id' => $investmentId, 'ledger_transaction_id' => $transactionId, 'amount_usd' => Decimal::fromUnits($totalUnits)]);

            return $profits->count() + 1;
        }, 3);
    }

    private function validReservation(object $payout, string $expectedSource): ?object
    {
        $reservation = DB::table('investment_funding_reservations')
            ->join('investment_treasury_reconciliations', 'investment_treasury_reconciliations.reference', '=', 'investment_funding_reservations.reconciliation_reference')
            ->where('investment_funding_reservations.payout_id', $payout->id)
            ->where('investment_funding_reservations.status', 'reserved')
            ->where('investment_treasury_reconciliations.source_type', $expectedSource)
            ->when($expectedSource === 'investment_principal', function ($query) use ($payout): void {
                $query->where(function ($match) use ($payout): void {
                    $match->whereNull('investment_treasury_reconciliations.investment_id')
                        ->orWhere('investment_treasury_reconciliations.investment_id', $payout->investment_id);
                });
            })
            ->where('investment_treasury_reconciliations.status', 'active')
            ->where('investment_treasury_reconciliations.currency', 'USD')
            ->select('investment_funding_reservations.*')
            ->first();
        if (!$reservation || Decimal::compare((string) $reservation->reserved_amount, (string) $payout->amount_due) !== 0) {
            return null;
        }

        return $reservation;
    }
}
