<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\InvestmentClientNotificationService;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

class InvestmentController extends Controller
{
    public function index(Request $request)
    {
        $applications = DB::table('investment_applications')
            ->join('users', 'users.id', '=', 'investment_applications.user_id')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->leftJoin('users as reviewers', 'reviewers.id', '=', 'investment_applications.reviewed_by')
            ->leftJoin('investments', 'investments.application_id', '=', 'investment_applications.id')
            ->leftJoin('investment_deposits as application_deposits', 'application_deposits.investment_application_id', '=', 'investment_applications.id')
            ->leftJoin('investment_treasury_reconciliations as application_principal_reconciliations', function ($join): void {
                $join->on('application_principal_reconciliations.deposit_id', '=', 'application_deposits.id')
                    ->where('application_principal_reconciliations.source_type', '=', 'investment_principal')
                    ->where('application_principal_reconciliations.status', '=', 'active')
                    ->whereColumn('application_principal_reconciliations.amount_usd', '=', 'application_deposits.verified_amount_usd');
            })
            ->select('investment_applications.*', 'users.name as client_name', 'users.email as client_email',
                'investment_packages.name as package_name', 'investment_packages.duration_days', 'investment_packages.profit_period_days',
                'investment_packages.roi_min_percent', 'investment_packages.roi_max_percent',
                'reviewers.name as reviewer_name', 'investments.id as investment_id',
                'application_deposits.id as linked_deposit_id', 'application_deposits.status as deposit_status',
                'application_deposits.verified_amount_usd as deposit_verified_amount',
                'application_deposits.asset as deposit_asset', 'application_deposits.network as deposit_network',
                'application_principal_reconciliations.id as principal_reconciliation_id')
            ->whereNull('investment_applications.investment_upgrade_id')
            ->orderByRaw("CASE WHEN investment_applications.status = 'pending' THEN 0 ELSE 1 END")
            ->latest('investment_applications.created_at')->paginate(25, ['*'], 'applications_page');

        $packages = DB::table('investment_packages')->orderBy('sort_order')->orderBy('id')->get();
        $investments = DB::table('investments')->join('users', 'users.id', '=', 'investments.user_id')
            ->join('investment_applications', 'investment_applications.id', '=', 'investments.application_id')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->select('investments.*', 'users.name as client_name', 'investment_packages.name as package_name')
            ->latest('investments.activated_at')->paginate(20, ['*'], 'investments_page');
        $payouts = DB::table('investment_payouts')->join('investments', 'investments.id', '=', 'investment_payouts.investment_id')
            ->join('users', 'users.id', '=', 'investments.user_id')
            ->leftJoin('investment_funding_reservations', 'investment_funding_reservations.payout_id', '=', 'investment_payouts.id')
            ->select('investment_payouts.*', 'users.name as client_name', 'investments.deposit_id as investment_deposit_id',
                'investment_funding_reservations.reconciliation_reference as funding_reference',
                'investment_funding_reservations.status as funding_status')
            ->orderBy('investment_payouts.due_at')->paginate(30, ['*'], 'payouts_page');
        $investmentStats = DB::table('investments')
            ->selectRaw("SUM(status IN ('active','settlement_pending')) as active_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN status <> 'settled' THEN principal_amount - principal_returned ELSE 0 END), 0) as principal_outstanding")
            ->selectRaw('COALESCE(SUM(total_profit_due - total_profit_paid), 0) as profit_outstanding')
            ->selectRaw('COALESCE(SUM(total_profit_paid), 0) as profit_paid')
            ->first();
        $deposits = DB::table('investment_deposits')
            ->join('users', 'users.id', '=', 'investment_deposits.user_id')
            ->join('investment_applications', 'investment_applications.id', '=', 'investment_deposits.investment_application_id')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->leftJoin('users as reviewers', 'reviewers.id', '=', 'investment_deposits.reviewed_by')
            ->leftJoin('investments as linked_investments', 'linked_investments.application_id', '=', 'investment_applications.id')
            ->leftJoin('investment_deposit_refunds', 'investment_deposit_refunds.deposit_id', '=', 'investment_deposits.id')
            ->leftJoin('investment_treasury_reconciliations as principal_reconciliations', function ($join): void {
                $join->on('principal_reconciliations.deposit_id', '=', 'investment_deposits.id')
                    ->whereIn('principal_reconciliations.source_type', ['investment_principal', 'investment_upgrade_external'])
                    ->where('principal_reconciliations.status', '=', 'active')
                    ->whereColumn('principal_reconciliations.amount_usd', '=', 'investment_deposits.verified_amount_usd');
            })
            ->select('investment_deposits.*', 'users.name as client_name', 'users.email as client_email',
                'investment_applications.amount_usd as requested_amount_usd', 'investment_applications.status as application_status',
                'investment_packages.name as package_name', 'linked_investments.id as linked_investment_id',
                'principal_reconciliations.id as principal_reconciliation_id',
                'investment_deposit_refunds.transaction_hash as refund_transaction_hash',
                'investment_deposit_refunds.refunded_at', 'investment_deposit_refunds.admin_note as refund_admin_note', 'reviewers.name as reviewer_name')
            ->orderByRaw("CASE WHEN investment_deposits.status = 'pending' THEN 0 ELSE 1 END")
            ->latest('investment_deposits.created_at')->paginate(25, ['*'], 'deposits_page');
        $stats = DB::table('investment_applications')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(status = 'pending') as pending")
            ->selectRaw("SUM(status = 'accepted') as accepted")
            ->selectRaw("SUM(status = 'rejected') as rejected")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'accepted' THEN amount_usd ELSE 0 END), 0) as accepted_requested_usd")
            ->first();

        $unreconciledDeposits = DB::table('investment_deposits')
            ->join('users', 'users.id', '=', 'investment_deposits.user_id')
            ->join('investment_applications', 'investment_applications.id', '=', 'investment_deposits.investment_application_id')
            ->leftJoin('investments as already_activated_investments', 'already_activated_investments.application_id', '=', 'investment_applications.id')
            ->leftJoin('investment_treasury_reconciliations as active_principal_reconciliations', function ($join): void {
                $join->on('active_principal_reconciliations.deposit_id', '=', 'investment_deposits.id')
                    ->where('active_principal_reconciliations.source_type', '=', 'investment_principal')
                    ->where('active_principal_reconciliations.status', '=', 'active')
                    ->whereColumn('active_principal_reconciliations.amount_usd', '=', 'investment_deposits.verified_amount_usd');
            })
            ->where('investment_deposits.status', 'confirmed')
            ->whereNull('investment_applications.investment_upgrade_id')
            ->whereNull('already_activated_investments.id')
            ->whereNull('active_principal_reconciliations.id')
            ->select('investment_deposits.*', 'users.name as client_name', 'investment_applications.amount_usd')
            ->latest('investment_deposits.reviewed_at')->get();

        $upgrades = DB::table('investment_upgrades')
            ->join('investments', 'investments.id', '=', 'investment_upgrades.investment_id')
            ->join('users', 'users.id', '=', 'investment_upgrades.user_id')
            ->join('investment_packages as old_packages', 'old_packages.id', '=', 'investment_upgrades.from_package_id')
            ->join('investment_packages as new_packages', 'new_packages.id', '=', 'investment_upgrades.to_package_id')
            ->leftJoin('investment_deposits', 'investment_deposits.investment_application_id', '=', 'investment_upgrades.application_id')
            ->select('investment_upgrades.*', 'users.name as client_name', 'users.email as client_email',
                'old_packages.name as old_package_name', 'new_packages.name as new_package_name',
                'investment_deposits.id as upgrade_deposit_id', 'investment_deposits.status as upgrade_deposit_status',
                'investment_deposits.verified_amount_usd as upgrade_verified_amount')
            ->latest('investment_upgrades.created_at')->limit(50)->get();

        $settlementGates = app(\App\Services\InvestmentSettlementGateService::class)->all();

        return view('admin.investments', compact(
            'applications', 'packages', 'stats', 'deposits', 'investments', 'payouts', 'investmentStats',
            'unreconciledDeposits', 'settlementGates', 'upgrades'
        ));
    }

    public function updateSettlementGate(Request $request, string $gate, \App\Services\InvestmentSettlementGateService $gates)
    {
        abort_unless(array_key_exists($gate, \App\Services\InvestmentSettlementGateService::FLAGS), 404);

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'confirm_change' => ['required', 'accepted'],
        ]);

        $enabled = (bool) $data['enabled'];
        $previous = $gates->enabled($gate);
        if ($previous === $enabled) {
            return back()->with('status', 'Settlement flag is already '.($enabled ? 'ON.' : 'OFF.'));
        }

        DB::transaction(function () use ($request, $gate, $enabled, $previous): void {
            DB::table('investment_deployment_flags')->updateOrInsert(
                ['flag_key' => $gate],
                ['enabled' => $enabled, 'updated_by' => $request->user()->id, 'updated_at' => now()]
            );

            DB::table('investment_audit_logs')->insert([
                'actor_id' => $request->user()->id,
                'event' => 'settlement_gate_'.($enabled ? 'enabled' : 'disabled'),
                'correlation_id' => 'settlement-gate:'.$gate,
                'details' => json_encode([
                    'flag_key' => $gate,
                    'previous_enabled' => $previous,
                    'enabled' => $enabled,
                    'admin_name' => $request->user()->name,
                    'admin_note' => 'Changed from the investment settlement readiness dashboard.',
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }, 3);

        return back()->with('status', 'Settlement flag '.($enabled ? 'enabled' : 'disabled').'. The payout processor still requires all four flags and valid payout funding reservations.');
    }

    public function storePackage(Request $request)
    {
        $data = $this->validatedPackage($request);
        $slug = $this->uniqueSlug($data['name']);
        DB::table('investment_packages')->insert($data + [
            'slug' => $slug, 'sort_order' => (int) DB::table('investment_packages')->max('sort_order') + 10,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Investment package created. It remains inactive until you explicitly enable it.');
    }

    public function updatePackage(Request $request, int $package)
    {
        abort_unless(DB::table('investment_packages')->where('id', $package)->exists(), 404);
        $data = $this->validatedPackage($request);
        DB::table('investment_packages')->where('id', $package)->update($data + ['updated_at' => now()]);

        return back()->with('status', 'Investment package updated.');
    }

    public function review(Request $request, int $application, InvestmentClientNotificationService $notifications)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
            'admin_note' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($request, $application, $data): void {
                $applicationRow = DB::table('investment_applications')->where('id', $application)->lockForUpdate()->first();
                if (!$applicationRow || $applicationRow->status !== 'pending') {
                    throw new RuntimeException('This application has already been reviewed. Refresh the queue.');
                }
                if (!empty($applicationRow->investment_upgrade_id)) {
                    throw new RuntimeException('Upgrade balance applications must be processed through the dedicated investment upgrade workflow.');
                }

                $deposit = DB::table('investment_deposits')
                    ->where('investment_application_id', $application)
                    ->lockForUpdate()->first();

                if ($data['status'] === 'accepted') {
                    $principalReconciliation = $deposit
                        ? DB::table('investment_treasury_reconciliations')->where('deposit_id', $deposit->id)
                            ->where('source_type', 'investment_principal')->where('status', 'active')->first()
                        : null;
                    if (!$deposit || $deposit->status !== 'confirmed' || !$principalReconciliation
                        || !$deposit->transaction_hash || !$deposit->verified_asset_amount
                        || Decimal::compare((string) $deposit->verified_amount_usd, (string) $applicationRow->amount_usd) !== 0
                        || Decimal::compare((string) $principalReconciliation->amount_usd, (string) $deposit->verified_amount_usd) !== 0) {
                        throw new RuntimeException('A blockchain-verified deposit with an active principal reconciliation matching the full application amount is required before acceptance.');
                    }
                }

                if ($data['status'] === 'rejected' && $deposit && !in_array($deposit->status, ['rejected', 'refunded'], true)) {
                    throw new RuntimeException('Reject the pending deposit or complete and record its external crypto refund before rejecting this application.');
                }

                DB::table('investment_applications')->where('id', $application)->update([
                    'status' => $data['status'], 'admin_note' => $data['admin_note'],
                    'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now(),
                ]);

                DB::table('investment_audit_logs')->insert([
                    'application_id' => $application,
                    'actor_id' => $request->user()->id,
                    'event' => 'application_'.$data['status'],
                    'correlation_id' => 'application:'.$application,
                    'details' => json_encode(['status' => $data['status'], 'admin_note' => $data['admin_note']], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }, 3);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['application' => $exception->getMessage()]);
        }

        $record = DB::table('investment_applications')->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->where('investment_applications.id', $application)->select('investment_applications.*', 'investment_packages.name as package_name')->first();
        if ($record && ($client = \App\Models\User::find($record->user_id))) {
            $decision = $data['status'];
            $notifications->notify($client, 'investment-application-decision:'.$application.':'.$decision, 'Investment application '.$decision,
                'Your investment application INV-APP-'.$application.' for '.$record->package_name.' ($'.$record->amount_usd.' USD) was '.$decision.'. Administrator note: '.$data['admin_note'],
                ['application_reference' => 'INV-APP-'.$application, 'package' => (string) $record->package_name, 'amount_usd' => (string) $record->amount_usd, 'decision' => $decision, 'reason' => (string) $data['admin_note']]
            );
        }

        return back()->with('status', 'Application marked '.$data['status'].'. No funds or investment returns were transferred.');
    }

    public function activate(
        Request $request,
        int $application,
        \App\Services\InvestmentLifecycleService $lifecycle,
        \App\Services\LedgerService $ledger,
        \App\Services\InvestmentFundingService $funding,
        InvestmentClientNotificationService $notifications
    ) {
        $data = $request->validate([
            'period_roi_percent' => ['required', 'string', 'regex:/^\\d+(?:\\.\\d{1,4})?$/'],
        ]);

        try {
            $investmentId = $lifecycle->activate(
                $application, $request->user(), (string) $data['period_roi_percent'],
                $ledger, $funding
            );
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['activation' => $exception->getMessage()]);
        }

        $record = DB::table('investments')->join('investment_applications', 'investment_applications.id', '=', 'investments.application_id')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->where('investments.id', $investmentId)->select('investments.*', 'investment_applications.user_id', 'investment_packages.name as package_name')->first();
        if ($record && ($client = \App\Models\User::find($record->user_id))) {
            $notifications->notify($client, 'investment-activated:'.$investmentId, 'Investment activated',
                'Investment INV-'.$investmentId.' is active with principal $'.$record->principal_amount.' USD, ROI '.$record->period_roi_percent.'% every '.$record->profit_period_days.' days, and maturity on '.$record->matures_at.'.',
                ['investment_reference' => 'INV-'.$investmentId, 'package' => (string) $record->package_name, 'principal_usd' => (string) $record->principal_amount, 'approved_roi_percent' => (string) $record->period_roi_percent, 'payout_frequency' => 'Every '.(int) $record->profit_period_days.' days', 'lock_period_days' => (int) $record->principal_lock_days, 'maturity_date' => (string) $record->matures_at]
            );
        }

        return back()->with('status', 'Investment #'.$investmentId.' activated. The investment schedule has been generated. Wallet credits remain subject to the production approval gates.');
    }


    public function activateUpgrade(Request $request, int $upgrade, \App\Services\InvestmentUpgradeService $upgrades, \App\Services\LedgerService $ledger, InvestmentClientNotificationService $notifications)
    {
        try {
            $investmentId = $upgrades->activate($upgrade, $request->user(), $ledger, $notifications);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['upgrade' => $exception->getMessage()]);
        }
        return back()->with('status', 'Upgrade #'.$upgrade.' activated on existing investment #'.$investmentId.'. Previous paid payouts were preserved; future terms and principal maturity were revised.');
    }

    public function rejectUpgrade(Request $request, int $upgrade, \App\Services\InvestmentUpgradeService $upgrades, \App\Services\LedgerService $ledger)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'min:10', 'max:2000']]);
        try {
            $row = DB::table('investment_upgrades')->where('id', $upgrade)->first();
            if (!$row) throw new RuntimeException('Upgrade request not found.');
            if (Decimal::units((string) $row->external_amount) > 0) {
                throw new RuntimeException('This upgrade includes a confirmed or pending external crypto contribution. Reject or refund that deposit through the deposit workflow first so the crypto refund and wallet release remain auditable.');
            }
            $upgrades->releaseWalletContribution($upgrade, $request->user(), $ledger, $data['admin_note']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['upgrade' => $exception->getMessage()]);
        }
        return back()->with('status', 'Upgrade rejected and its reserved REAL Wallet contribution returned.');
    }

    public function paymentProof(int $deposit)
    {
        $record = DB::table('investment_deposits')->where('id', $deposit)->first();
        abort_unless($record && $record->proof_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($record->proof_path), 404);

        return response()->file($disk->path($record->proof_path), [
            'Content-Type' => $disk->mimeType($record->proof_path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function refundDeposit(Request $request, int $deposit, \App\Services\InvestmentUpgradeService $upgrades, \App\Services\LedgerService $ledger, InvestmentClientNotificationService $notifications)
    {
        $data = $request->validate([
            'refund_amount_usd' => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/'],
            'refund_asset_amount' => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,8})?$/'],
            'transaction_hash' => ['required', 'string', 'regex:/^(?:0x)?[A-Fa-f0-9]{64}$/'],
            'reference' => ['nullable', 'string', 'max:120'],
            'admin_note' => ['required', 'string', 'min:10', 'max:2000'],
            'refund_sent' => ['required', 'accepted'],
        ]);

        try {
            DB::transaction(function () use ($request, $deposit, $data, $upgrades, $ledger): void {
                $depositRow = DB::table('investment_deposits')->where('id', $deposit)->lockForUpdate()->first();
                if (!$depositRow || $depositRow->status !== 'confirmed'
                    || DB::table('investment_deposit_refunds')->where('deposit_id', $deposit)->exists()) {
                    throw new RuntimeException('Only a confirmed, not-yet-refunded investment deposit can be refunded.');
                }

                $application = DB::table('investment_applications')
                    ->where('id', $depositRow->investment_application_id)->lockForUpdate()->first();
                if (!$application || !in_array($application->status, ['pending', 'accepted'], true)
                    || DB::table('investments')->where('application_id', $application->id)->exists()) {
                    throw new RuntimeException('This application has already been rejected or activated. Activated principal must follow its maturity terms.');
                }

                $principalReconciliation = DB::table('investment_treasury_reconciliations')
                    ->where('deposit_id', $deposit)->whereIn('source_type', ['investment_principal', 'investment_upgrade_external'])
                    ->where('status', 'active')->lockForUpdate()->first();
                $upgrade = !empty($application->investment_upgrade_id) ? DB::table('investment_upgrades')->where('id', $application->investment_upgrade_id)->lockForUpdate()->first() : null;
                if ($upgrade && $upgrade->status !== 'pending_admin_activation') throw new RuntimeException('This upgrade is not eligible for the external refund workflow.');
                if (!$principalReconciliation || !$depositRow->transaction_hash || !$depositRow->verified_asset_amount
                    || Decimal::compare((string) $principalReconciliation->amount_usd, (string) $depositRow->verified_amount_usd) !== 0) {
                    throw new RuntimeException('Verify and reconcile the original blockchain deposit before recording its refund.');
                }

                if (DB::table('investment_funding_reservations')
                    ->where('reconciliation_reference', $principalReconciliation->reference)
                    ->whereIn('status', ['reserved', 'consumed'])->exists()) {
                    throw new RuntimeException('This principal is already reserved for an activated investment and cannot use the pre-activation refund path.');
                }

                $refundUsd = $this->normalizeUsd($data['refund_amount_usd']);
                $refundAsset = Decimal::fromUnits(Decimal::units($data['refund_asset_amount']));
                $refundHash = strtolower($data['transaction_hash']);
                if (Decimal::compare($refundUsd, (string) $depositRow->verified_amount_usd) !== 0
                    || Decimal::compare($refundAsset, (string) $depositRow->verified_asset_amount) !== 0) {
                    throw new RuntimeException('The refund must return the full independently verified USD value and original crypto asset amount.');
                }
                if ($refundHash === strtolower((string) $depositRow->transaction_hash)
                    || DB::table('investment_deposits')->where('network', $depositRow->network)
                        ->where('transaction_hash', $refundHash)->exists()
                    || DB::table('investment_deposit_refunds')->where('network', $depositRow->network)
                        ->where('transaction_hash', $refundHash)->exists()) {
                    throw new RuntimeException('This refund transaction hash is already used by another deposit or refund.');
                }

                DB::table('investment_deposit_refunds')->insert([
                    'deposit_id' => $deposit,
                    'asset' => strtoupper($depositRow->asset),
                    'network' => $depositRow->network,
                    'refund_asset_amount' => $refundAsset,
                    'refund_amount_usd' => $refundUsd,
                    'transaction_hash' => $refundHash,
                    'reference' => filled($data['reference'] ?? null) ? trim((string) $data['reference']) : null,
                    'admin_note' => $data['admin_note'],
                    'refunded_by' => $request->user()->id,
                    'refunded_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('investment_deposits')->where('id', $deposit)->update([
                    'status' => 'refunded',
                    'updated_at' => now(),
                ]);
                DB::table('investment_treasury_reconciliations')->where('id', $principalReconciliation->id)->update([
                    'status' => 'revoked',
                    'updated_at' => now(),
                ]);
                DB::table('investment_applications')->where('id', $application->id)->update([
                    'status' => 'rejected',
                    'admin_note' => 'Refund completed before activation: '.$data['admin_note'],
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($upgrade) {
                    if (Decimal::units((string) $upgrade->wallet_amount) > 0) {
                        $upgrades->releaseWalletContribution((int) $upgrade->id, $request->user(), $ledger, 'The confirmed external upgrade deposit was refunded before activation.');
                    } else {
                        DB::table('investment_upgrades')->where('id', $upgrade->id)->update([
                            'status' => 'rejected', 'reviewed_by' => $request->user()->id,
                            'reviewed_at' => now(), 'admin_note' => 'External crypto deposit refunded before activation.',
                            'updated_at' => now(),
                        ]);
                    }
                }

                DB::table('investment_audit_logs')->insert([
                    'application_id' => $application->id,
                    'actor_id' => $request->user()->id,
                    'event' => $upgrade ? 'upgrade_deposit_refunded_and_upgrade_rejected' : 'deposit_refunded_and_application_rejected',
                    'correlation_id' => 'deposit:'.$deposit,
                    'details' => json_encode([
                        'deposit_id' => $deposit,
                        'refund_transaction_hash' => $refundHash,
                        'refund_asset_amount' => $refundAsset,
                        'refund_amount_usd' => $refundUsd,
                        'refund_reference' => $data['reference'] ?? null,
                        'principal_reconciliation_reference' => $principalReconciliation->reference,
                        'admin_note' => $data['admin_note'],
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }, 3);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['deposit' => $exception->getMessage()]);
        }

        $depositRecord = DB::table('investment_deposits')->where('id', $deposit)->first();
        $applicationRecord = $depositRecord ? DB::table('investment_applications')->where('id', $depositRecord->investment_application_id)->first() : null;
        if ($applicationRecord) {
            $client = \App\Models\User::find($applicationRecord->user_id);
            if ($client && !empty($applicationRecord->investment_upgrade_id)) {
                $upgradeRecord = DB::table('investment_upgrades')->where('id', $applicationRecord->investment_upgrade_id)->first();
                if ($upgradeRecord) {
                    $walletReleased = !empty($upgradeRecord->wallet_release_transaction_id);
                    $nextSteps = $walletReleased
                        ? 'The external crypto contribution was refunded and the reserved REAL Wallet contribution was returned. Submit a new upgrade request if you still wish to proceed.'
                        : 'The external crypto contribution was refunded. No crypto amount was credited to a trading wallet. Contact support for the next steps.';
                    $notifications->notify($client, 'investment-upgrade-deposit-review:'.$deposit.':refunded', 'Upgrade deposit rejected',
                        'The external deposit for upgrade UPG-'.$upgradeRecord->id.' was refunded before activation. '.$nextSteps,
                        ['upgrade_reference' => 'UPG-'.$upgradeRecord->id, 'verification_result' => 'rejected_refunded', 'refunded_amount_usd' => (string) $data['refund_amount_usd'], 'asset' => (string) $depositRecord->asset, 'network' => (string) $depositRecord->network, 'refund_transaction_hash' => strtolower($data['transaction_hash']), 'wallet_contribution_usd' => (string) $upgradeRecord->wallet_amount, 'wallet_contribution_released' => $walletReleased, 'next_steps' => $nextSteps]
                    );
                }
            } elseif ($client) {
                $reason = 'Refund completed before activation: '.$data['admin_note'];
                $notifications->notify($client, 'investment-application-decision:'.$applicationRecord->id.':rejected', 'Investment application rejected',
                    'Your investment application INV-APP-'.$applicationRecord->id.' was rejected because its deposit was refunded before activation. '.$reason,
                    ['application_reference' => 'INV-APP-'.$applicationRecord->id, 'decision' => 'rejected', 'reason' => $reason, 'refunded_amount_usd' => (string) $data['refund_amount_usd'], 'refund_transaction_hash' => strtolower($data['transaction_hash'])]
                );
            }
        }

        return back()->with('status', 'External crypto refund recorded and the unactivated request rejected. Any reserved REAL Wallet contribution for the upgrade has also been returned.');
    }

    public function reviewDeposit(Request $request, int $deposit, \App\Services\InvestmentUpgradeService $upgrades, \App\Services\LedgerService $ledger, InvestmentClientNotificationService $notifications)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'rejected'])],
            'transaction_hash' => ['required_if:status,confirmed', 'nullable', 'string', 'max:255'],
        ]);

        try {
            DB::transaction(function () use ($request, $deposit, $data, $upgrades, $ledger): void {
                $depositRow = DB::table('investment_deposits')->where('id', $deposit)->lockForUpdate()->first();
                if (!$depositRow || $depositRow->status !== 'pending') {
                    throw new RuntimeException('This investment deposit has already been reviewed. Refresh the queue.');
                }

                $application = DB::table('investment_applications')
                    ->where('id', $depositRow->investment_application_id)->lockForUpdate()->first();
                if (!$application || $application->status === 'rejected') {
                    throw new RuntimeException('The linked application is rejected or unavailable. Do not confirm this transfer as an investment.');
                }
                $upgrade = null;
                if (!empty($application->investment_upgrade_id)) {
                    $upgrade = DB::table('investment_upgrades')->where('id', $application->investment_upgrade_id)->lockForUpdate()->first();
                    if (!$upgrade || $upgrade->status !== 'pending_funding'
                        || Decimal::compare((string) $application->amount_usd, (string) $upgrade->external_amount) !== 0) {
                        throw new RuntimeException('The linked upgrade is unavailable or its crypto remainder does not match the requested upgrade.');
                    }
                }

                $verifiedAmount = null;
                $verifiedAssetAmount = null;
                $transactionHash = null;
                $adminNote = $data['status'] === 'confirmed'
                    ? 'Approved by administrator after reviewing the submitted payment details and screenshot.'
                    : 'Rejected by administrator.';

                if ($data['status'] === 'confirmed') {
                    // Amounts and destination details are already captured on the client deposit.
                    // The administrator reviews the client-submitted payment details and screenshot,
                    // then records a freeform verification reference or note.
                    $verifiedAmount = $this->normalizeUsd((string) $application->amount_usd);
                    $verifiedAssetAmount = Decimal::fromUnits(Decimal::units((string) $depositRow->asset_amount));
                    $transactionHash = trim((string) $data['transaction_hash']);

                    if (Decimal::compare($verifiedAssetAmount, '0') <= 0) {
                        throw new RuntimeException('The client-reported crypto amount is missing or invalid. Do not approve this deposit.');
                    }

                }

                DB::table('investment_deposits')->where('id', $deposit)->update([
                    'status' => $data['status'],
                    'verified_amount_usd' => $verifiedAmount,
                    'verified_asset_amount' => $verifiedAssetAmount,
                    'transaction_hash' => $transactionHash,
                    'admin_note' => $adminNote,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($data['status'] === 'confirmed') {
                    DB::table('investment_treasury_reconciliations')->insert([
                        'source_type' => $upgrade ? 'investment_upgrade_external' : 'investment_principal',
                        'deposit_id' => $deposit,
                        'investment_id' => $upgrade ? $upgrade->investment_id : null,
                        'reference' => $upgrade ? 'investment-upgrade-deposit:'.$deposit : 'investment-deposit:'.$deposit,
                        'amount_usd' => $verifiedAmount,
                        'currency' => 'USD',
                        'status' => 'active',
                        'admin_note' => $adminNote,
                        'verified_by' => $request->user()->id,
                        'verified_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    if ($upgrade) {
                        DB::table('investment_upgrades')->where('id', $upgrade->id)->update([
                            'status' => 'pending_admin_activation', 'updated_at' => now(),
                        ]);
                    }
                } else if ($upgrade) {
                    if (Decimal::units((string) $upgrade->wallet_amount) > 0) {
                        $upgrades->releaseWalletContribution((int) $upgrade->id, $request->user(), $ledger, 'The external crypto remainder was rejected by investment operations.');
                    } else {
                        DB::table('investment_upgrades')->where('id', $upgrade->id)->update([
                            'status' => 'rejected', 'reviewed_by' => $request->user()->id,
                            'reviewed_at' => now(), 'admin_note' => 'External crypto remainder rejected.',
                            'updated_at' => now(),
                        ]);
                    }
                }

                DB::table('investment_audit_logs')->insert([
                    'application_id' => (int) $application->id,
                    'actor_id' => $request->user()->id,
                    'event' => 'deposit_'.$data['status'],
                    'correlation_id' => 'deposit:'.$deposit,
                    'details' => json_encode([
                        'deposit_id' => $deposit,
                        'status' => $data['status'],
                        'verified_amount_usd' => $verifiedAmount,
                        'verified_asset_amount' => $verifiedAssetAmount,
                        'transaction_hash' => $transactionHash,
                        'principal_reconciliation_reference' => $data['status'] === 'confirmed' ? ($upgrade ? 'investment-upgrade-deposit:'.$deposit : 'investment-deposit:'.$deposit) : null,
                        'admin_note' => $adminNote,
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }, 3);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['deposit' => $exception->getMessage()]);
        }

        $depositRecord = DB::table('investment_deposits')->where('id', $deposit)->first();
        $applicationRecord = $depositRecord ? DB::table('investment_applications')->where('id', $depositRecord->investment_application_id)->first() : null;
        if ($applicationRecord && !empty($applicationRecord->investment_upgrade_id)) {
            $upgradeRecord = DB::table('investment_upgrades')->where('id', $applicationRecord->investment_upgrade_id)->first();
            $client = $depositRecord ? \App\Models\User::find($depositRecord->user_id) : null;
            if ($upgradeRecord && $client) {
                $confirmed = $data['status'] === 'confirmed';
                $walletReleased = !empty($upgradeRecord->wallet_release_transaction_id);
                $nextSteps = $confirmed
                    ? 'The external contribution is verified. Your upgrade is now awaiting administrator activation.'
                    : ($walletReleased ? 'The external contribution was rejected. Your reserved REAL Wallet contribution has been returned. Submit a new upgrade request if you still wish to proceed.' : 'The external contribution was rejected. No crypto amount was credited. Contact support for the next steps.');
                $notifications->notify($client, 'investment-upgrade-deposit-review:'.$deposit.':'.($confirmed ? 'confirmed' : 'rejected'),
                    $confirmed ? 'Upgrade deposit confirmed' : 'Upgrade deposit rejected',
                    'The external deposit for upgrade UPG-'.$upgradeRecord->id.' was '.($confirmed ? 'confirmed' : 'rejected').'. '.$nextSteps,
                    ['upgrade_reference' => 'UPG-'.$upgradeRecord->id, 'verification_result' => $confirmed ? 'confirmed' : 'rejected', 'verified_amount_usd' => $depositRecord->verified_amount_usd ? (string) $depositRecord->verified_amount_usd : null, 'asset' => (string) $depositRecord->asset, 'network' => (string) $depositRecord->network, 'transaction_hash' => $depositRecord->transaction_hash, 'wallet_contribution_usd' => (string) $upgradeRecord->wallet_amount, 'wallet_contribution_released' => $walletReleased, 'next_steps' => $nextSteps]
                );
            }
        }

        return back()->with('status', $data['status'] === 'confirmed'
            ? 'Investment deposit approved and funding reconciled. Upgrade requests are now awaiting activation; initial investments remain subject to their existing approval flow.'
            : 'Deposit rejected. Any reserved REAL Wallet contribution for the linked upgrade has been returned; the external crypto amount was not credited to a trading wallet.');
    }

    public function reconcileLegacyPrincipal(Request $request, int $deposit)
    {
        $data = $request->validate([
            'verified_amount_usd' => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/'],
            'verified_asset_amount' => ['required', 'string', 'regex:/^[0-9]{1,10}(?:\.[0-9]{1,8})?$/'],
            'transaction_hash' => ['required', 'string', 'regex:/^(?:0x)?[A-Fa-f0-9]{64}$/'],
            'admin_note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($request, $deposit, $data): void {
                $depositRow = DB::table('investment_deposits')->where('id', $deposit)->lockForUpdate()->first();
                if (!$depositRow || $depositRow->status !== 'confirmed') {
                    throw new RuntimeException('Only a confirmed legacy deposit can be reconciled.');
                }
                $existingReconciliation = DB::table('investment_treasury_reconciliations')
                    ->where('deposit_id', $deposit)->lockForUpdate()->first();
                if ($existingReconciliation && $existingReconciliation->source_type !== 'investment_principal') {
                    throw new RuntimeException('This deposit is already linked to a different treasury reconciliation type.');
                }

                $application = DB::table('investment_applications')->where('id', $depositRow->investment_application_id)->first();
                $usd = $this->normalizeUsd($data['verified_amount_usd']);
                $asset = Decimal::fromUnits(Decimal::units($data['verified_asset_amount']));
                $hash = strtolower($data['transaction_hash']);
                if (!$application || Decimal::compare($usd, (string) $application->amount_usd) !== 0
                    || Decimal::compare($usd, (string) $depositRow->verified_amount_usd) !== 0
                    || Decimal::compare($asset, (string) $depositRow->asset_amount) !== 0) {
                    throw new RuntimeException('The verified USD and on-chain asset amounts must match the original confirmed deposit.');
                }
                if (DB::table('investment_deposits')->where('network', $depositRow->network)
                    ->where('transaction_hash', $hash)->where('id', '<>', $deposit)->exists()
                    || DB::table('investment_deposit_refunds')->where('network', $depositRow->network)
                        ->where('transaction_hash', $hash)->exists()) {
                    throw new RuntimeException('This blockchain transaction hash has already been used for another deposit or refund.');
                }
                if ($depositRow->transaction_hash && strtolower($depositRow->transaction_hash) !== $hash) {
                    throw new RuntimeException('The verified transaction hash must match the existing deposit record.');
                }

                DB::table('investment_deposits')->where('id', $deposit)->update([
                    'transaction_hash' => $hash,
                    'verified_asset_amount' => $asset,
                    'admin_note' => $data['admin_note'],
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);
                $reconciliationReference = $existingReconciliation?->reference ?: 'investment-deposit:'.$deposit;
                if ($existingReconciliation) {
                    if ($existingReconciliation->status === 'active'
                        && Decimal::compare((string) $existingReconciliation->amount_usd, $usd) === 0) {
                        throw new RuntimeException('This deposit already has an active principal reconciliation matching the verified amount.');
                    }
                    DB::table('investment_treasury_reconciliations')->where('id', $existingReconciliation->id)->update([
                        'source_type' => 'investment_principal',
                        'investment_id' => null,
                        'reference' => $reconciliationReference,
                        'amount_usd' => $usd,
                        'currency' => 'USD',
                        'status' => 'active',
                        'admin_note' => $data['admin_note'],
                        'verified_by' => $request->user()->id,
                        'verified_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('investment_treasury_reconciliations')->insert([
                        'source_type' => 'investment_principal',
                        'deposit_id' => $deposit,
                        'investment_id' => null,
                        'reference' => $reconciliationReference,
                        'amount_usd' => $usd,
                        'currency' => 'USD',
                        'status' => 'active',
                        'admin_note' => $data['admin_note'],
                        'verified_by' => $request->user()->id,
                        'verified_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                DB::table('investment_audit_logs')->insert([
                    'application_id' => $application->id,
                    'actor_id' => $request->user()->id,
                    'event' => $existingReconciliation ? 'legacy_principal_reconciliation_reverified' : 'legacy_principal_reconciled',
                    'correlation_id' => 'deposit:'.$deposit,
                    'details' => json_encode([
                        'deposit_id' => $deposit, 'transaction_hash' => $hash,
                        'verified_asset_amount' => $asset, 'verified_amount_usd' => $usd,
                        'reference' => $reconciliationReference,
                        'previous_reconciliation_status' => $existingReconciliation->status ?? null,
                        'previous_reconciliation_amount' => $existingReconciliation->amount_usd ?? null,
                        'admin_note' => $data['admin_note'],
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }, 3);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['funding' => $exception->getMessage()]);
        }

        return back()->with('status', 'Legacy investment principal independently verified and reconciled.');
    }

    private function validatedPackage(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'min_amount_usd' => ['required', 'numeric', 'min:1', 'max:5000000'],
            'max_amount_usd' => ['required', 'numeric', 'gt:min_amount_usd', 'max:5000000'],
            'roi_min_percent' => ['required', 'numeric', 'min:0.0001', 'max:100'],
            'roi_max_percent' => ['required', 'numeric', 'gte:roi_min_percent', 'max:100'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'profit_period_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'is_active' => ['required', 'boolean'],
        ]);
        if (Decimal::compare((string) $data['min_amount_usd'], (string) $data['max_amount_usd']) >= 0
            || (int) $data['profit_period_days'] > (int) $data['duration_days']
            || (int) $data['duration_days'] % (int) $data['profit_period_days'] !== 0
            || intdiv((int) $data['duration_days'], (int) $data['profit_period_days']) > 365) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'profit_period_days' => 'The profit period must divide the principal lock duration exactly and produce no more than 365 scheduled payouts. The minimum amount must also be lower than the maximum amount.',
            ]);
        }
        return $data;
    }

    private function normalizeUsd(string $amount): string
    {
        $units = Decimal::units($amount);
        $cents = intdiv($units, 1000000);

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function uniqueSlug(string $name): string
    {
        $base = \Illuminate\Support\Str::slug($name) ?: 'package';
        $slug = $base;
        $suffix = 2;
        while (DB::table('investment_packages')->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }
        return $slug;
    }
}
