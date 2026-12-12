<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\ManualWalletService;
use App\Services\LedgerService;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\QueryException;
use RuntimeException;

class WalletRequestController extends Controller
{
    public function switchAccount(Request $request)
    {
        $data = $request->validate([
            'account' => ['required', 'in:demo,real'],
        ]);

        $request->session()->put('active_wallet', $data['account']);

        return back()->withHeaders(['Cache-Control' => 'no-store, private']);
    }

    public function index(Request $request, LedgerService $ledger)
    {
        $user = $request->user();
        $currency = config('shell.paper.currency', 'USD');
        $wallets = $ledger->provisionClientWallets($user, $currency);
        $selectedAccount = $request->session()->get('active_wallet', 'demo');
        $selectedBalance = Decimal::fromUnits($ledger->balanceUnits($wallets[$selectedAccount]));
        $demoBalance = Decimal::fromUnits($ledger->balanceUnits($wallets['demo']));
        $realBalance = Decimal::fromUnits($ledger->balanceUnits($wallets['real']));
        $methods = DB::table('crypto_payment_methods')->orderBy('asset')->orderBy('network')->get();
        $requests = DB::table('wallet_requests')->where('user_id', $user->id)->latest()->paginate(15);
        // Investment upgrade wallet holds/releases are real-wallet movements too.
        // They are not wallet_requests, so include their ledger postings in this history.
        $investmentWalletEntries = DB::table('ledger_entries')
            ->join('ledger_transactions', 'ledger_transactions.id', '=', 'ledger_entries.ledger_transaction_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')
            ->where('ledger_accounts.owner_key', 'USER:'.$user->id)
            ->where('ledger_accounts.code', 'REAL_WALLET')
            ->where(function ($query) {
                $query->where('ledger_transactions.idempotency_key', 'like', 'investment-upgrade:%:wallet-reserve')
                    ->orWhere('ledger_transactions.idempotency_key', 'like', 'investment-upgrade:%:wallet-release');
            })
            ->select('ledger_transactions.id as transaction_id', 'ledger_transactions.idempotency_key',
                'ledger_transactions.description', 'ledger_transactions.posted_at',
                'ledger_entries.side', 'ledger_entries.amount')
            ->orderByDesc('ledger_transactions.posted_at')->limit(50)->get();
        $withdrawalMethods = $methods->where('withdrawals_enabled', true)->values();
        $savedWithdrawalAddresses = DB::table('client_withdrawal_addresses')->where('user_id', $user->id)->get()->keyBy('method_id');
        $kycVerified = app(ManualWalletService::class)->hasApprovedKyc($user);
        $hasConfirmedDeposit = DB::table('wallet_requests')
            ->where('user_id', $user->id)
            ->where('type', 'deposit')
            ->where('status', 'confirmed')
            ->exists();
        return view('client.wallet-requests', compact('methods', 'requests', 'investmentWalletEntries', 'withdrawalMethods', 'savedWithdrawalAddresses', 'kycVerified', 'hasConfirmedDeposit', 'selectedAccount', 'selectedBalance', 'demoBalance', 'realBalance', 'currency'));
    }

    public function deposit(Request $request, ManualWalletService $wallets, \App\Services\PlatformControlService $controls)
    {
        if (!$controls->enabled('deposits')) {
            return back()->withErrors(['deposit' => 'Deposits are temporarily paused by platform operations.']);
        }

        $data = $request->validate([
            'method_id' => ['required', 'integer', 'exists:crypto_payment_methods,id'],
            'asset_amount' => ['required', 'numeric', 'gt:0', 'max:1000000000000000', 'regex:/^(?:[0-9]+)(?:\\.[0-9]{1,8})?$/'],
            'transaction_hash' => ['required', 'string', 'regex:/^(?:0x)?[a-fA-F0-9]{64}$/'],
        ], [
            'transaction_hash.required' => 'Enter the blockchain transaction hash after sending your deposit.',
            'transaction_hash.regex' => 'Enter a valid 64-character blockchain transaction hash.',
        ]);

        $method = DB::table('crypto_payment_methods')
            ->where('id', $data['method_id'])
            ->where('deposits_enabled', true)
            ->first();
        abort_unless($method && in_array(strtoupper($method->asset), ['USDT', 'USDC'], true), 404,
            'This deposit method is not an enabled USD stablecoin.');

        $transactionHash = strtolower(trim($data['transaction_hash']));
        $duplicate = DB::table('wallet_requests')
            ->where('network', $method->network)
            ->whereRaw('LOWER(transaction_hash) = ?', [$transactionHash])
            ->exists();
        if ($duplicate) {
            return back()->withErrors(['transaction_hash' => 'This transaction hash has already been submitted.'])->withInput();
        }

        $user = $request->user();
        // This is a client-reported amount only. Admin verification determines the credited amount.
        $usdAmount = $data['asset_amount'];
        try {
            $id = DB::table('wallet_requests')->insertGetId([
                'user_id' => $user->id, 'type' => 'deposit', 'status' => 'pending',
                'amount_usd' => $usdAmount, 'asset_amount' => $data['asset_amount'],
                'asset' => strtoupper($method->asset), 'network' => $method->network,
                'wallet_address' => $method->wallet_address, 'transaction_hash' => $transactionHash,
                'client_note' => null, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'wallet_req_tx_network_unique')) {
                return back()->withErrors(['transaction_hash' => 'This transaction hash has already been submitted.'])->withInput();
            }
            throw $exception;
        }

        $wallets->notifyAdmins('wallet-deposit:'.$id, 'Deposit requires blockchain review',
            $user->name.' ('.$user->email.') submitted '.$data['asset_amount'].' '.$method->asset.' on '.$method->network.'. Verify the transaction hash, destination address, token contract, amount and confirmations before crediting.',
            ['wallet_request_id' => $id, 'type' => 'deposit', 'transaction_hash' => $transactionHash]);
        return back()->with('status', 'Deposit submitted. Your transaction is being reviewed.');
    }

    public function saveWithdrawalAddress(Request $request)
    {
        $data = $request->validate([
            'method_id' => ['required', 'integer', 'exists:crypto_payment_methods,id'],
            'wallet_address' => ['required', 'string', 'min:12', 'max:255'],
            'current_password' => ['required', 'string'],
        ]);

        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'The account password is incorrect.'])->withInput($request->except('current_password'));
        }

        $method = DB::table('crypto_payment_methods')
            ->where('id', $data['method_id'])
            ->where('withdrawals_enabled', true)
            ->first();
        abort_unless($method, 422, 'This withdrawal network is not currently available.');

        $newAddress = trim($data['wallet_address']);
        DB::transaction(function () use ($user, $method, $newAddress) {
            $savedAddress = DB::table('client_withdrawal_addresses')
                ->where('user_id', $user->id)
                ->where('method_id', $method->id)
                ->lockForUpdate()
                ->first();

            if ($savedAddress && hash_equals($savedAddress->wallet_address, $newAddress)) {
                return;
            }

            DB::table('client_withdrawal_address_changes')->insert([
                'user_id' => $user->id,
                'method_id' => $method->id,
                'old_wallet_address' => $savedAddress->wallet_address ?? null,
                'new_wallet_address' => $newAddress,
                'created_at' => now(),
            ]);

            $values = [
                'wallet_address' => $newAddress,
                'wallet_memo' => null,
                'updated_at' => now(),
            ];

            if ($savedAddress) {
                DB::table('client_withdrawal_addresses')
                    ->where('id', $savedAddress->id)
                    ->update($values);
            } else {
                DB::table('client_withdrawal_addresses')->insert(array_merge($values, [
                    'user_id' => $user->id,
                    'method_id' => $method->id,
                    'created_at' => now(),
                ]));
            }
        });

        return back()->with('status', 'Your '.$method->asset.' '.$method->network.' withdrawal address has been securely saved.');
    }

    public function withdraw(Request $request, ManualWalletService $wallets)
    {
        $data = $request->validate([
            'amount_usd' => ['required', 'regex:/^(?:[1-9][0-9]{0,7})(?:\.[0-9]{1,8})?$/'],
            'method_id' => ['required', 'integer', 'exists:crypto_payment_methods,id'],
            'client_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $method = DB::table('crypto_payment_methods')->where('id', $data['method_id'])->where('withdrawals_enabled', true)->first();
        abort_unless($method, 422, 'Withdrawals are not enabled for this asset/network.');
        if (!$wallets->hasApprovedKyc($request->user())) {
            return back()->withErrors(['withdrawal' => 'An approved KYC profile is required before requesting a withdrawal.']);
        }

        $savedAddress = DB::table('client_withdrawal_addresses')
            ->where('user_id', $request->user()->id)
            ->where('method_id', $method->id)
            ->first();
        if (!$savedAddress) {
            return back()->withErrors(['withdrawal' => 'Save a receiving wallet address for this network before requesting a withdrawal.']);
        }

        try {
            $id = $wallets->requestWithdrawal($request->user(), [
                'amount_usd' => $data['amount_usd'], 'asset' => $method->asset,
                'network' => $method->network, 'wallet_address' => $savedAddress->wallet_address,
                'wallet_memo' => $savedAddress->wallet_memo, 'client_note' => $data['client_note'] ?? null,
            ]);
            return back()->with('status', 'Withdrawal request #'.$id.' submitted. Funds are reserved while admin reviews it.');
        } catch (RuntimeException $exception) {
            return back()->withErrors(['withdrawal' => $exception->getMessage()]);
        }
    }
}
