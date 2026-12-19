<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    /**
     * Backfill history rows for administrator Real Wallet credits already posted
     * to the ledger. This migration never posts ledger entries or changes balances.
     */
    public function up(): void
    {
        DB::table('ledger_transactions')
            ->where('idempotency_key', 'like', 'admin-real-wallet-credit:%')
            ->orderBy('id')
            ->chunk(100, function ($transactions): void {
                foreach ($transactions as $transaction) {
                    $metadata = json_decode((string) $transaction->metadata, true);

                    if (!is_array($metadata)
                        || ($metadata['type'] ?? null) !== 'admin_real_wallet_credit') {
                        continue;
                    }

                    $userId = (int) ($metadata['user_id'] ?? 0);
                    $adminId = (int) ($metadata['admin_id'] ?? 0);
                    $amount = (string) ($metadata['amount'] ?? '');
                    $currency = strtoupper((string) ($metadata['currency'] ?? 'USD'));

                    if ($userId <= 0 || !is_numeric($amount) || (float) $amount <= 0 || $currency !== 'USD') {
                        continue;
                    }

                    // Only import a credit when the posted transaction contains the
                    // matching credit to this client's actual USD Real Wallet.
                    $walletAccount = DB::table('ledger_accounts')
                        ->where('owner_key', 'USER:'.$userId)
                        ->where('code', 'REAL_WALLET')
                        ->where('currency', 'USD')
                        ->first();

                    if (!$walletAccount || !DB::table('ledger_entries')
                        ->where('ledger_transaction_id', $transaction->id)
                        ->where('ledger_account_id', $walletAccount->id)
                        ->where('side', 'credit')
                        ->where('amount', $amount)
                        ->exists()) {
                        continue;
                    }

                    $postedAt = $transaction->posted_at ?: $transaction->created_at ?: now();
                    $adminExists = $adminId > 0 && DB::table('users')->where('id', $adminId)->exists();

                    DB::table('wallet_requests')->insertOrIgnore([
                        'user_id' => $userId,
                        'type' => 'deposit',
                        'status' => 'confirmed',
                        'amount_usd' => $amount,
                        'asset' => 'USD',
                        'network' => 'ADMIN',
                        'wallet_address' => null,
                        'transaction_hash' => null,
                        'client_reference' => 'ADMIN-CREDIT-'.substr(hash('sha256', $transaction->idempotency_key), 0, 32),
                        'client_note' => 'Administrator direct Real Wallet credit.',
                        'admin_note' => 'Completed by administrator. Historical ledger credit imported into wallet history; no blockchain transaction was submitted.',
                        'reviewed_by' => $adminExists ? $adminId : null,
                        'reviewed_at' => $postedAt,
                        'ledger_key' => $transaction->idempotency_key,
                        'created_at' => $postedAt,
                        'updated_at' => $postedAt,
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('wallet_requests')
            ->where('ledger_key', 'like', 'admin-real-wallet-credit:%')
            ->where('admin_note', 'Completed by administrator. Historical ledger credit imported into wallet history; no blockchain transaction was submitted.')
            ->delete();
    }
};
