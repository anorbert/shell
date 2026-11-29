<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class InvestmentController extends Controller
{
    public function index(Request $request)
    {
        $packages = DB::table('investment_packages')->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get();
        $applications = DB::table('investment_applications')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->leftJoin('investment_deposits', 'investment_deposits.investment_application_id', '=', 'investment_applications.id')
            ->where('investment_applications.user_id', $request->user()->id)
            ->select('investment_applications.*', 'investment_packages.name as package_name',
                'investment_packages.duration_days', 'investment_deposits.status as deposit_status',
                'investment_deposits.asset as deposit_asset', 'investment_deposits.network as deposit_network',
                'investment_deposits.asset_amount', 'investment_deposits.transaction_hash')
            ->latest('investment_applications.created_at')->paginate(15);

        $depositMethods = DB::table('crypto_payment_methods')->where('deposits_enabled', true)
            ->whereNotNull('wallet_address')->where('wallet_address', '<>', '')
            ->whereIn(DB::raw('UPPER(asset)'), ['USDT', 'USDC'])
            ->orderBy('asset')->orderBy('network')->get();

        return view('client.investments', compact('packages', 'applications', 'depositMethods'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:investment_packages,id'],
            'amount_usd' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'method_id' => ['required', 'integer', 'exists:crypto_payment_methods,id'],
            'asset_amount' => ['required', 'numeric', 'gt:0', 'max:1000000000000000', 'regex:/^(?:[0-9]+)(?:\\.[0-9]{1,8})?$/'],
            'transaction_hash' => ['required', 'string', 'regex:/^(?:0x)?[a-fA-F0-9]{64}$/'],
            'client_note' => ['nullable', 'string', 'max:2000'],
            'terms_accepted' => ['required', 'accepted'],
        ], [
            'transaction_hash.required' => 'Enter the blockchain transaction hash after sending your investment deposit.',
            'transaction_hash.regex' => 'Enter a valid 64-character blockchain transaction hash.',
        ]);

        $package = DB::table('investment_packages')->where('id', $data['package_id'])
            ->where('is_active', true)->first();
        if (!$package) {
            return back()->withErrors(['package_id' => 'This investment package is no longer available.'])->withInput();
        }
        if ((float) $data['amount_usd'] < (float) $package->min_amount_usd
            || (float) $data['amount_usd'] > (float) $package->max_amount_usd) {
            return back()->withErrors(['amount_usd' => 'The requested amount is outside this package range.'])->withInput();
        }

        $method = DB::table('crypto_payment_methods')->where('id', $data['method_id'])
            ->where('deposits_enabled', true)->first();
        abort_unless($method && in_array(strtoupper($method->asset), ['USDT', 'USDC'], true)
            && filled($method->wallet_address), 422, 'This crypto deposit method is not currently available.');

        $transactionHash = preg_replace('/^0x/i', '', strtolower(trim($data['transaction_hash'])));
        $duplicateInWallet = DB::table('wallet_requests')->where('network', $method->network)
            ->whereIn(DB::raw('LOWER(transaction_hash)'), [$transactionHash, '0x'.$transactionHash])->exists();
        $duplicateInInvestments = DB::table('investment_deposits')->where('network', $method->network)
            ->whereRaw('LOWER(transaction_hash) = ?', [$transactionHash])->exists();
        if ($duplicateInWallet || $duplicateInInvestments) {
            return back()->withErrors(['transaction_hash' => 'This transaction hash has already been submitted.'])->withInput();
        }

        try {
            DB::transaction(function () use ($request, $data, $package, $method, $transactionHash): void {
                $applicationId = DB::table('investment_applications')->insertGetId([
                    'user_id' => $request->user()->id,
                    'investment_package_id' => $package->id,
                    'amount_usd' => number_format((float) $data['amount_usd'], 2, '.', ''),
                    'status' => 'pending',
                    'client_note' => $data['client_note'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                DB::table('investment_deposits')->insert([
                    'user_id' => $request->user()->id,
                    'investment_application_id' => $applicationId,
                    'crypto_payment_method_id' => $method->id,
                    'asset' => strtoupper($method->asset),
                    'network' => $method->network,
                    'wallet_address' => $method->wallet_address,
                    'memo_label' => $method->memo_label,
                    'memo_value' => $method->memo_value,
                    'asset_amount' => number_format((float) $data['asset_amount'], 8, '.', ''),
                    'transaction_hash' => $transactionHash,
                    'status' => 'pending',
                    'client_note' => $data['client_note'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'investment_deposits_network_hash_unique')) {
                return back()->withErrors(['transaction_hash' => 'This transaction hash has already been submitted.'])->withInput();
            }
            throw $exception;
        }

        return redirect()->route('investments.index')
            ->with('status', 'Investment deposit submitted. It will remain pending until the blockchain transfer is verified by the operations team.');
    }
}
