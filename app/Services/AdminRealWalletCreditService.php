<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminRealWalletCreditService
{
    private const FUNDING_ACCOUNTS = [
        'external_payment' => 'REAL_WALLET_EXTERNAL_FUNDING',
        'bonus' => 'REAL_WALLET_PROMOTIONAL_EXPENSE',
        'compensation' => 'REAL_WALLET_COMPENSATION_EXPENSE',
        'other' => 'REAL_WALLET_ADMIN_ADJUSTMENT',
    ];

    public function __construct(private readonly LedgerService $ledger) {}

    public function credit(User $client, User $admin, array $data): string
    {
        if ($admin->role !== 'admin') {
            throw new RuntimeException('Only an administrator can credit a client Real Wallet.');
        }

        if ($client->role !== 'client') {
            throw new RuntimeException('Only client accounts can receive an administrator wallet credit.');
        }

        $category = $data['category'];
        if (!isset(self::FUNDING_ACCOUNTS[$category])) {
            throw new RuntimeException('Select a valid wallet credit category.');
        }

        $requestKey = strtolower($data['request_key']);
        if (!preg_match('/^[0-9a-f-]{36}$/', $requestKey)) {
            throw new RuntimeException('Invalid wallet credit request key.');
        }

        $ledgerKey = 'admin-real-wallet-credit:'.$client->id.':'.$requestKey;
        $description = 'Administrator credit to client Real Wallet';
        $metadata = [
            'type' => 'admin_real_wallet_credit',
            'admin_id' => $admin->id,
            'user_id' => $client->id,
            'amount' => $data['amount_usd'],
            'currency' => 'USD',
            'category' => $category,
            'external_reference' => $data['external_reference'] ?? null,
            'admin_note' => trim((string) ($data['admin_note'] ?? 'Administrator direct Real Wallet credit.')),
            'request_key' => $requestKey,
        ];

        DB::transaction(function () use ($client, $admin, $data, $category, $ledgerKey, $description, $metadata, $requestKey) {
            $lockedClient = User::query()->whereKey($client->id)->lockForUpdate()->firstOrFail();
            $existing = DB::table('ledger_transactions')->where('idempotency_key', $ledgerKey)->first();

            $wallet = $this->ledger->realWallet($lockedClient, 'USD');
            $funding = $this->ledger->system(self::FUNDING_ACCOUNTS[$category], 'USD', 'debit');

            // Record the administrator credit in the same completed-deposit history
            // used by the client wallet and admin operations screens. This is an
            // internal admin credit, not a blockchain transaction.
            $requestExists = DB::table('wallet_requests')->where('ledger_key', $ledgerKey)->exists();
            if (!$requestExists) {
                DB::table('wallet_requests')->insert([
                    'user_id' => $lockedClient->id,
                    'type' => 'deposit',
                    'status' => 'confirmed',
                    'amount_usd' => $data['amount_usd'],
                    'asset' => 'USD',
                    'network' => 'ADMIN',
                    'wallet_address' => null,
                    'transaction_hash' => null,
                    'client_reference' => 'ADMIN-CREDIT-'.$requestKey,
                    'client_note' => 'Administrator direct Real Wallet credit.',
                    'admin_note' => 'Completed by administrator. Internal ledger credit; no blockchain transaction was submitted.',
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'ledger_key' => $ledgerKey,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->ledger->post($ledgerKey, $description, [
                ['account_id' => $funding, 'side' => 'debit', 'amount' => $data['amount_usd']],
                ['account_id' => $wallet, 'side' => 'credit', 'amount' => $data['amount_usd']],
            ], $metadata);

            if (!$existing) {
                DB::table('admin_audit_logs')->insert([
                    'actor_user_id' => $admin->id,
                    'action' => 'client.real_wallet_credited',
                    'method' => 'POST',
                    'path' => request()->path(),
                    'ip_address' => request()->ip(),
                    'user_agent' => substr((string) request()->userAgent(), 0, 65535),
                    'created_at' => now(),
                ]);

                DB::table('user_notifications')->insertOrIgnore([
                    'user_id' => $lockedClient->id,
                    'event_key' => 'admin-real-wallet-credit:'.$requestKey,
                    'type' => 'wallet_request',
                    'title' => 'Real Wallet credited',
                    'body' => 'An administrator credited '.$data['amount_usd'].' USD to your Real Wallet. Category: '.str_replace('_', ' ', $category).'. Reference: '.$ledgerKey.'.',
                    'data' => json_encode([
                        'type' => 'admin_real_wallet_credit',
                        'amount' => $data['amount_usd'],
                        'currency' => 'USD',
                        'category' => $category,
                        'ledger_reference' => $ledgerKey,
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }, 3);

        return $ledgerKey;
    }
}
