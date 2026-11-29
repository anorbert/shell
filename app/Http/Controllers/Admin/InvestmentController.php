<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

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
            ->select('investment_applications.*', 'users.name as client_name', 'users.email as client_email',
                'investment_packages.name as package_name', 'investment_packages.duration_days', 'investment_packages.profit_period_days',
                'investment_packages.roi_min_percent', 'investment_packages.roi_max_percent',
                'reviewers.name as reviewer_name', 'investments.id as investment_id',
                'application_deposits.id as linked_deposit_id', 'application_deposits.status as deposit_status',
                'application_deposits.verified_amount_usd as deposit_verified_amount',
                'application_deposits.asset as deposit_asset', 'application_deposits.network as deposit_network')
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
            ->select('investment_payouts.*', 'users.name as client_name')
            ->orderBy('investment_payouts.due_at')->paginate(30, ['*'], 'payouts_page');
        $investmentStats = DB::table('investments')
            ->selectRaw("SUM(status = 'active') as active_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN status <> 'settled' THEN principal_amount - principal_returned ELSE 0 END), 0) as principal_outstanding")
            ->selectRaw('COALESCE(SUM(total_profit_due - total_profit_paid), 0) as profit_outstanding')
            ->selectRaw('COALESCE(SUM(total_profit_paid), 0) as profit_paid')
            ->first();
        $deposits = DB::table('investment_deposits')
            ->join('users', 'users.id', '=', 'investment_deposits.user_id')
            ->join('investment_applications', 'investment_applications.id', '=', 'investment_deposits.investment_application_id')
            ->join('investment_packages', 'investment_packages.id', '=', 'investment_applications.investment_package_id')
            ->leftJoin('users as reviewers', 'reviewers.id', '=', 'investment_deposits.reviewed_by')
            ->select('investment_deposits.*', 'users.name as client_name', 'users.email as client_email',
                'investment_applications.amount_usd as requested_amount_usd', 'investment_packages.name as package_name',
                'reviewers.name as reviewer_name')
            ->orderByRaw("CASE WHEN investment_deposits.status = 'pending' THEN 0 ELSE 1 END")
            ->latest('investment_deposits.created_at')->paginate(25, ['*'], 'deposits_page');
        $stats = DB::table('investment_applications')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(status = 'pending') as pending")
            ->selectRaw("SUM(status = 'accepted') as accepted")
            ->selectRaw("SUM(status = 'rejected') as rejected")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'accepted' THEN amount_usd ELSE 0 END), 0) as accepted_requested_usd")
            ->first();

        return view('admin.investments', compact('applications', 'packages', 'stats', 'deposits', 'investments', 'payouts', 'investmentStats'));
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

    public function review(Request $request, int $application)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
            'admin_note' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $hasConfirmedDeposit = DB::table('investment_deposits')
            ->where('investment_application_id', $application)->where('status', 'confirmed')->exists();

        if ($data['status'] === 'accepted' && !$hasConfirmedDeposit) {
            return back()->withErrors(['application' => 'A verified investment deposit is required before accepting this application.']);
        }
        if ($data['status'] === 'rejected') {
            $depositStatus = DB::table('investment_deposits')
                ->where('investment_application_id', $application)->value('status');
            if ($depositStatus && $depositStatus !== 'rejected') {
                return back()->withErrors(['application' => 'Review the deposit first. An application with a pending or confirmed payment cannot be rejected until the deposit is rejected or a documented refund is completed.']);
            }
        }

        $updated = DB::table('investment_applications')->where('id', $application)
            ->where('status', 'pending')
            ->update([
                'status' => $data['status'], 'admin_note' => $data['admin_note'],
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now(),
            ]);

        if (!$updated) {
            return back()->withErrors(['application' => 'This application has already been reviewed. Refresh the queue.']);
        }

        DB::table('investment_audit_logs')->insert([
            'application_id' => $application,
            'actor_id' => $request->user()->id,
            'event' => 'application_'.$data['status'],
            'correlation_id' => 'application:'.$application,
            'details' => json_encode(['status' => $data['status'], 'admin_note' => $data['admin_note']], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);

        return back()->with('status', 'Application marked '.$data['status'].'. No funds or investment returns were transferred.');
    }

    public function activate(Request $request, int $application, \App\Services\InvestmentLifecycleService $lifecycle, \App\Services\LedgerService $ledger)
    {
        $data = $request->validate([
            'period_roi_percent' => ['required', 'numeric', 'gt:0', 'max:100', 'regex:/^\d+(?:\.\d{1,4})?$/'],
        ]);

        try {
            $investmentId = $lifecycle->activate($application, $request->user(), (string) $data['period_roi_percent'], $ledger);
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['activation' => $exception->getMessage()]);
        }

        return back()->with('status', 'Investment #'.$investmentId.' activated. Profit periods and principal maturity are now scheduled. Live payouts remain protected by the production safety gate.');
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

    public function reviewDeposit(Request $request, int $deposit)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'rejected'])],
            'admin_note' => ['required', 'string', 'min:3', 'max:2000'],
            'verified_amount_usd' => ['required_if:status,confirmed', 'nullable', 'numeric', 'gt:0', 'max:999999999999'],
        ]);

        if ($data['status'] === 'confirmed') {
            $depositRow = DB::table('investment_deposits')
                ->join('investment_applications', 'investment_applications.id', '=', 'investment_deposits.investment_application_id')
                ->where('investment_deposits.id', $deposit)
                ->select('investment_applications.amount_usd', 'investment_applications.status as application_status')
                ->first();
            if (!$depositRow || $depositRow->application_status === 'rejected'
                || Decimal::compare((string) $data['verified_amount_usd'], (string) $depositRow->amount_usd) !== 0) {
                return back()->withErrors(['verified_amount_usd' => 'The independently verified USD value must match the requested investment amount. Do not confirm underpayments, overpayments or deposits for rejected applications.']);
            }
        }

        $updated = DB::table('investment_deposits')->where('id', $deposit)->where('status', 'pending')
            ->update([
                'status' => $data['status'],
                'verified_amount_usd' => $data['status'] === 'confirmed'
                    ? number_format((float) $data['verified_amount_usd'], 2, '.', '') : null,
                'admin_note' => $data['admin_note'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return back()->withErrors(['deposit' => 'This investment deposit has already been reviewed. Refresh the queue.']);
        }

        $applicationId = (int) DB::table('investment_deposits')->where('id', $deposit)->value('investment_application_id');
        DB::table('investment_audit_logs')->insert([
            'application_id' => $applicationId,
            'actor_id' => $request->user()->id,
            'event' => 'deposit_'.$data['status'],
            'correlation_id' => 'deposit:'.$deposit,
            'details' => json_encode([
                'deposit_id' => $deposit,
                'status' => $data['status'],
                'verified_amount_usd' => $data['status'] === 'confirmed' ? $data['verified_amount_usd'] : null,
                'admin_note' => $data['admin_note'],
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);

        return back()->with('status', $data['status'] === 'confirmed'
            ? 'Investment deposit marked as blockchain-verified. No trading wallet was credited.'
            : 'Investment deposit rejected. No trading wallet was changed.');
    }

    private function validatedPackage(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'min_amount_usd' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'max_amount_usd' => ['required', 'numeric', 'gt:min_amount_usd', 'max:5000000'],
            'roi_min_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'roi_max_percent' => ['required', 'numeric', 'gte:roi_min_percent', 'max:100'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'profit_period_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'is_active' => ['required', 'boolean'],
        ]);
        if ((int) $data['profit_period_days'] > (int) $data['duration_days']
            || (int) $data['duration_days'] % (int) $data['profit_period_days'] !== 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'profit_period_days' => 'Profit period must divide the principal lock duration exactly.',
            ]);
        }
        return $data;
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
