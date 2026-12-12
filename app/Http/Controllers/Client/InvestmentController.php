<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\InvestmentClientNotificationService;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InvestmentController extends Controller
{
    public function index(Request $request)
    {
        $packages = DB::table('investment_packages')->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get();
        $applications = DB::table('investment_applications')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->leftJoin('investment_deposits', 'investment_deposits.investment_application_id', '=', 'investment_applications.id')
            ->leftJoin('investment_deposit_refunds', 'investment_deposit_refunds.deposit_id', '=', 'investment_deposits.id')
            ->whereNull('investment_applications.investment_upgrade_id')
            ->where('investment_applications.user_id', $request->user()->id)
            ->select('investment_applications.*', 'investment_packages.name as package_name',
                'investment_packages.duration_days', 'investment_deposits.status as deposit_status',
                'investment_deposits.asset as deposit_asset', 'investment_deposits.network as deposit_network',
                'investment_deposits.asset_amount', 'investment_deposits.verified_asset_amount', 'investment_deposits.verified_amount_usd',
                'investment_deposits.transaction_hash', 'investment_deposits.proof_path',
                'investment_deposit_refunds.transaction_hash as refund_transaction_hash',
                'investment_deposit_refunds.refunded_at')
            ->latest('investment_applications.created_at')->paginate(15);

        $depositMethods = DB::table('crypto_payment_methods')->where('deposits_enabled', true)
            ->whereNotNull('wallet_address')->where('wallet_address', '<>', '')
            ->whereIn(DB::raw('UPPER(asset)'), ['USDT', 'USDC'])
            ->orderBy('asset')->orderBy('network')->get();

        $investments = DB::table('investments')->join('investment_applications', 'investment_applications.id', '=', 'investments.application_id')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->where('investments.user_id', $request->user()->id)
            ->select('investments.*', 'investment_applications.investment_package_id as package_id', 'investment_packages.name as package_name', 'investment_packages.sort_order as package_sort_order')
            ->latest('investments.activated_at')->get();
        $upgradeRequests = DB::table('investment_upgrades')
            ->join('investment_packages as old_packages', 'old_packages.id', '=', 'investment_upgrades.from_package_id')
            ->join('investment_packages as new_packages', 'new_packages.id', '=', 'investment_upgrades.to_package_id')
            ->leftJoin('investment_applications', 'investment_applications.id', '=', 'investment_upgrades.application_id')
            ->leftJoin('investment_deposits', 'investment_deposits.investment_application_id', '=', 'investment_applications.id')
            ->where('investment_upgrades.user_id', $request->user()->id)
            ->select('investment_upgrades.*', 'old_packages.name as old_package_name', 'new_packages.name as new_package_name',
                'investment_deposits.status as deposit_status', 'investment_deposits.verified_amount_usd')
            ->latest('investment_upgrades.created_at')->limit(20)->get();

        $investmentPayouts = DB::table('investment_payouts')->join('investments', 'investments.id', '=', 'investment_payouts.investment_id')
            ->where('investments.user_id', $request->user()->id)
            ->select('investment_payouts.*')->orderBy('investment_payouts.due_at')->get();

        $realWalletBalance = '0.00000000';
        try {
            $realWalletBalance = \App\Support\Decimal::fromUnits(max(0, $ledger = app(\App\Services\LedgerService::class)->normalBalanceUnits(app(\App\Services\LedgerService::class)->realWallet($request->user(), 'USD'))));
        } catch (\Throwable $exception) { report($exception); }
        return view('client.investments', compact('packages', 'applications', 'depositMethods', 'investments', 'investmentPayouts', 'realWalletBalance', 'upgradeRequests'));
    }


    public function upgrade(Request $request, int $investment, \App\Services\InvestmentUpgradeService $upgrades, \App\Services\LedgerService $ledger, \App\Services\PlatformControlService $controls, InvestmentClientNotificationService $notifications)
    {
        if (!$controls->enabled('investment_applications')) {
            return back()->withErrors(['upgrade' => 'Investment upgrades are temporarily paused by platform operations.']);
        }
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:investment_packages,id'],
            'target_principal' => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,8})?$/'],
            'method_id' => ['nullable', 'integer', 'exists:crypto_payment_methods,id'],
            'asset_amount' => ['nullable', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,8})?$/'],
            'payment_screenshot' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'terms_accepted' => ['required', 'accepted'],
        ]);
        $proofPath = null;
        $externalPayment = null;
        if ($request->hasFile('payment_screenshot')) {
            if (!$controls->enabled('deposits')) return back()->withErrors(['upgrade' => 'Crypto deposit submissions are temporarily paused.'])->withInput();
            if (empty($data['method_id']) || empty($data['asset_amount'])) return back()->withErrors(['upgrade' => 'Select a crypto network and enter the amount transferred.'])->withInput();
            $proofPath = $request->file('payment_screenshot')->store('investment-proofs', 'local');
            if (!$proofPath) return back()->withErrors(['upgrade' => 'The payment screenshot could not be saved.'])->withInput();
            $externalPayment = ['method_id' => (int) $data['method_id'], 'asset_amount' => (string) $data['asset_amount'], 'proof_path' => $proofPath];
        }
        try {
            $upgradeId = $upgrades->create($request->user(), $investment, (int) $data['package_id'], (string) $data['target_principal'], $externalPayment, $ledger, $notifications);
        } catch (\RuntimeException $exception) {
            if ($proofPath) Storage::disk('local')->delete($proofPath);
            return back()->withErrors(['upgrade' => $exception->getMessage()])->withInput();
        } catch (\Throwable $exception) {
            if ($proofPath) Storage::disk('local')->delete($proofPath);
            throw $exception;
        }
        $upgradeStatus = DB::table('investment_upgrades')->where('id', $upgradeId)->value('status');
        $message = $upgradeStatus === 'activated'
            ? 'Upgrade #'.$upgradeId.' was automatically activated using your REAL Wallet. Your existing investment ID and paid profit history were preserved.'
            : 'Upgrade request #'.$upgradeId.' recorded. REAL Wallet funds have been reserved first; any remaining crypto balance must be verified before activation.';
        return redirect()->route('investments.index')->with('status', $message);
    }

    public function store(Request $request, \App\Services\PlatformControlService $controls, InvestmentClientNotificationService $notifications)
    {
        if (!$controls->enabled('investment_applications')) {
            return back()->withErrors(['investment' => 'New investment applications are temporarily paused by platform operations.']);
        }
        if (!$controls->enabled('deposits')) {
            return back()->withErrors(['investment' => 'Investment funding submissions are temporarily paused by platform operations.']);
        }

        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:investment_packages,id'],
            'amount_usd' => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/'],
            'method_id' => ['required', 'integer', 'exists:crypto_payment_methods,id'],
            'asset_amount' => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,8})?$/'],
            'payment_screenshot' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'terms_accepted' => ['required', 'accepted'],
        ], [
            'payment_screenshot.required' => 'Upload a screenshot showing your completed crypto transfer.',
            'payment_screenshot.image' => 'The payment proof must be a valid image.',
            'amount_usd.regex' => 'Enter a USD amount with no more than two decimal places.',
            'asset_amount.regex' => 'Enter a crypto amount with no more than eight decimal places.',
        ]);

        $package = DB::table('investment_packages')->where('id', $data['package_id'])
            ->where('is_active', true)->first();
        if (!$package) {
            return back()->withErrors(['package_id' => 'This investment package is no longer available.'])->withInput();
        }

        $amountUsd = $this->normalizeUsd($data['amount_usd']);
        if (Decimal::compare($amountUsd, (string) $package->min_amount_usd) < 0
            || Decimal::compare($amountUsd, (string) $package->max_amount_usd) > 0) {
            return back()->withErrors(['amount_usd' => 'The requested amount is outside this package range.'])->withInput();
        }

        $assetUnits = Decimal::units($data['asset_amount']);
        if ($assetUnits <= 0) {
            return back()->withErrors(['asset_amount' => 'The crypto transfer amount must be greater than zero.'])->withInput();
        }
        $assetAmount = Decimal::fromUnits($assetUnits);

        $method = DB::table('crypto_payment_methods')->where('id', $data['method_id'])
            ->where('deposits_enabled', true)->first();
        abort_unless($method && in_array(strtoupper($method->asset), ['USDT', 'USDC'], true)
            && filled($method->wallet_address), 422, 'This crypto deposit method is not currently available.');

        $proofPath = $request->file('payment_screenshot')->store('investment-proofs', 'local');
        if (!$proofPath) {
            return back()->withErrors(['payment_screenshot' => 'The payment screenshot could not be saved.'])->withInput();
        }

        try {
            $applicationId = DB::transaction(function () use ($request, $amountUsd, $assetAmount, $package, $method, $proofPath): int {
                $applicationId = DB::table('investment_applications')->insertGetId([
                    'user_id' => $request->user()->id,
                    'investment_package_id' => $package->id,
                    'amount_usd' => $amountUsd,
                    'terms_snapshot' => json_encode([
                        'package_id' => (int) $package->id,
                        'package_name' => (string) $package->name,
                        'package_min_amount_usd' => (string) $package->min_amount_usd,
                        'package_max_amount_usd' => (string) $package->max_amount_usd,
                        'principal_lock_days' => (int) $package->duration_days,
                        'profit_period_days' => (int) $package->profit_period_days,
                        'roi_min_percent' => (string) $package->roi_min_percent,
                        'roi_max_percent' => (string) $package->roi_max_percent,
                        'calculation_method' => 'simple',
                        'payout_frequency_control' => 'admin',
                        'loss_allocation' => 'shell',
                    ], JSON_THROW_ON_ERROR),
                    'status' => 'pending',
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
                    'asset_amount' => $assetAmount,
                    'transaction_hash' => null,
                    'proof_path' => $proofPath,
                    'status' => 'pending',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                return $applicationId;
            }, 3);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($proofPath);
            throw $exception;
        }

        $notifications->notify($request->user(), 'investment-application-submitted:'.$applicationId, 'Investment application submitted',
            'Your investment application INV-APP-'.$applicationId.' for '.$package->name.' ($'.$amountUsd.' USD) has been submitted and is pending review.',
            ['application_reference' => 'INV-APP-'.$applicationId, 'package' => (string) $package->name, 'amount_usd' => $amountUsd, 'status' => 'pending']
        );

        return redirect()->route('investments.index')
            ->with('status', 'Investment deposit submitted. It will remain pending until the blockchain transfer is verified by the operations team.');
    }

    private function normalizeUsd(string $amount): string
    {
        $units = Decimal::units($amount);
        $cents = intdiv($units, 1000000);

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
