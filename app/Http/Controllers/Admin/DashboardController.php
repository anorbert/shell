<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(\\App\\Services\\PlatformControlService $controls)
    {
        $freshAfter = now()->subSeconds((int) config('shell.market.max_age_seconds', 90));
        $investmentExposure = DB::table('investments')
            ->selectRaw("COALESCE(SUM(CASE WHEN status <> 'settled' THEN principal_amount - principal_returned ELSE 0 END), 0) as principal_outstanding")
            ->selectRaw('COALESCE(SUM(total_profit_due - total_profit_paid), 0) as profit_outstanding')
            ->first();

        return view('admin.dashboard', [
            'clientCount' => User::where('role', 'client')->count(),
            'adminCount' => User::where('role', 'admin')->count(),
            'pendingWalletRequests' => DB::table('wallet_requests')->where('status', 'pending')->count(),
            'pendingKycCount' => DB::table('kyc_submissions')->where('status', 'pending')->count(),
            'verifiedCount' => User::where('role', 'client')->whereNotNull('email_verified_at')->count(),
            'demoWalletTotal' => DB::table('ledger_entries')->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')->where('ledger_accounts.code', 'PAPER_WALLET')->selectRaw("COALESCE(SUM(CASE WHEN ledger_entries.side = 'credit' THEN ledger_entries.amount ELSE -ledger_entries.amount END), 0) as total")->value('total'),
            'realWalletTotal' => DB::table('ledger_entries')->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')->where('ledger_accounts.code', 'REAL_WALLET')->selectRaw("COALESCE(SUM(CASE WHEN ledger_entries.side = 'credit' THEN ledger_entries.amount ELSE -ledger_entries.amount END), 0) as total")->value('total'),
            'freshQuoteCount' => DB::table('market_quotes')->where('captured_at', '>=', $freshAfter)->count(),
            'configuredMarketCount' => count(config('shell.market.symbols', [])),
            'openTradeCount' => DB::table('paper_trades')->where('status', 'open')->count(),
            'settledTradeCount' => DB::table('paper_trades')->whereIn('status', ['won', 'lost', 'void'])->count(),
            'pendingDeposits' => DB::table('wallet_requests')->where('type', 'deposit')->where('status', 'pending')->count(),
            'pendingWithdrawals' => DB::table('wallet_requests')->where('type', 'withdrawal')->where('status', 'pending')->count(),
            'activeInvestments' => DB::table('investments')->whereIn('status', ['active', 'settlement_pending'])->count(),
            'principalOutstanding' => $investmentExposure->principal_outstanding ?? '0',
            'profitOutstanding' => $investmentExposure->profit_outstanding ?? '0',
            'openSupportTickets' => DB::table('support_tickets')->whereIn('status', ['open', 'pending'])->count(),
            'failedJobs' => DB::table('system_job_runs')->where('status', 'failed')->count(),
            'controls' => $controls->states(),
            'latestTrades' => DB::table('paper_trades')
                ->join('users', 'users.id', '=', 'paper_trades.user_id')
                ->select('paper_trades.*', 'users.name as client_name', 'users.email as client_email')
                ->latest('paper_trades.created_at')
                ->limit(8)
                ->get(),
        ]);
    }
}
