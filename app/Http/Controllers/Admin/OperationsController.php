<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OperationsController extends Controller
{
    public function __invoke(Request $request)
    {
        $freshAfter = now('UTC')->subSeconds((int) config('shell.market.max_age_seconds', 90));
        $configuredSymbols = config('shell.market.symbols', []);
        $storedQuotes = DB::table('market_quotes')
            ->whereIn('symbol', $configuredSymbols)
            ->get()
            ->keyBy('symbol');
        $quotes = collect($configuredSymbols)->map(function ($symbol) use ($storedQuotes, $freshAfter) {
            $quote = $storedQuotes->get($symbol);

            if (!$quote) {
                return (object) [
                    'symbol' => $symbol,
                    'price' => null,
                    'provider' => null,
                    'captured_at' => null,
                    'is_fresh' => false,
                    'health' => 'MISSING',
                ];
            }

            $capturedAt = $quote->captured_at
                ? \Illuminate\Support\Carbon::parse($quote->captured_at, 'UTC')
                : null;
            $quote->is_fresh = $capturedAt
                && $capturedAt->lessThanOrEqualTo(now('UTC'))
                && $capturedAt->greaterThanOrEqualTo($freshAfter);
            $quote->health = $quote->is_fresh ? 'FRESH' : 'STALE';

            return $quote;
        })->values();
        $staleQuoteCount = $quotes->where('is_fresh', false)->count();
        $jobRuns = DB::table('system_job_runs')->orderBy('job_key')->get();
        $marketJob = $jobRuns->firstWhere('job_key', 'market_quotes_refresh');

        $unbalancedLedgerTransactions = DB::table(DB::raw(
            "(SELECT ledger_transaction_id, SUM(CASE WHEN side = 'debit' THEN amount ELSE -amount END) AS imbalance
              FROM ledger_entries GROUP BY ledger_transaction_id
              HAVING ABS(imbalance) > 0.00000001) as ledger_checks"
        ))->count();

        $negativeWalletAccounts = DB::table('ledger_entries')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')
            ->whereIn('ledger_accounts.code', ['PAPER_WALLET', 'REAL_WALLET'])
            ->select('ledger_accounts.id')
            ->selectRaw("SUM(CASE WHEN ledger_entries.side = 'credit' THEN ledger_entries.amount ELSE -ledger_entries.amount END) as wallet_balance")
            ->groupBy('ledger_accounts.id')
            ->havingRaw('wallet_balance < -0.00000001');
        $negativeWalletCount = DB::query()->fromSub($negativeWalletAccounts, 'negative_wallet_accounts')->count();

        $ledgerByCurrency = DB::table('ledger_entries')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')
            ->select('ledger_accounts.currency')
            ->selectRaw("COALESCE(SUM(CASE WHEN ledger_entries.side = 'debit' THEN ledger_entries.amount ELSE 0 END), 0) as debit_total")
            ->selectRaw("COALESCE(SUM(CASE WHEN ledger_entries.side = 'credit' THEN ledger_entries.amount ELSE 0 END), 0) as credit_total")
            ->selectRaw("CAST(COALESCE(SUM(CASE WHEN ledger_entries.side = 'debit' THEN ledger_entries.amount ELSE -ledger_entries.amount END), 0) AS DECIMAL(30,8)) as difference")
            ->groupBy('ledger_accounts.currency')->orderBy('ledger_accounts.currency')->get();

        $ledgerTotals = DB::table('ledger_entries')
            ->selectRaw("COALESCE(SUM(CASE WHEN side = 'debit' THEN amount ELSE 0 END), 0) as debit_total")
            ->selectRaw("COALESCE(SUM(CASE WHEN side = 'credit' THEN amount ELSE 0 END), 0) as credit_total")
            ->first();

        $ledgerTransactionCount = DB::table('ledger_transactions')->count();
        $failedQueueJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $pendingQueueJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobRuns = $jobRuns->where('status', 'failed')->count();
        $providerCount = DB::table('market_quotes')->distinct('provider')->count('provider');

        $adminUsers = DB::table('users')->where('role', 'admin')->orderBy('name')->get(['id', 'name']);

        $auditQuery = DB::table('admin_audit_logs')
            ->leftJoin('users', 'users.id', '=', 'admin_audit_logs.actor_user_id')
            ->select('admin_audit_logs.*', 'users.name as actor_name', 'users.email as actor_email');

        $auditInput = $request->validate([
            'audit_q' => ['nullable', 'string', 'max:120'],
            'audit_action' => ['nullable', 'string', 'max:80'],
            'audit_admin' => ['nullable', 'integer', 'min:1'],
            'audit_from' => ['nullable', 'date_format:Y-m-d'],
            'audit_to' => array_values(array_filter(['nullable', 'date_format:Y-m-d', $request->filled('audit_from') ? 'after_or_equal:audit_from' : null])),
        ]);
        $auditSearch = trim((string) ($auditInput['audit_q'] ?? ''));
        $auditAction = trim((string) ($auditInput['audit_action'] ?? ''));
        $auditAdmin = $auditInput['audit_admin'] ?? null;
        $auditFrom = $auditInput['audit_from'] ?? null;
        $auditTo = $auditInput['audit_to'] ?? null;

        if ($auditSearch !== '') {
            $auditQuery->where(function ($query) use ($auditSearch) {
                $query->where('admin_audit_logs.action', 'like', '%'.$auditSearch.'%')
                    ->orWhere('admin_audit_logs.path', 'like', '%'.$auditSearch.'%')
                    ->orWhere('admin_audit_logs.ip_address', 'like', '%'.$auditSearch.'%')
                    ->orWhere('users.name', 'like', '%'.$auditSearch.'%')
                    ->orWhere('users.email', 'like', '%'.$auditSearch.'%');
            });
        }
        if ($auditAction !== '') $auditQuery->where('admin_audit_logs.action', 'like', '%'.$auditAction.'%');
        if (is_numeric($auditAdmin)) $auditQuery->where('admin_audit_logs.actor_user_id', (int) $auditAdmin);
        if ($auditFrom) $auditQuery->whereDate('admin_audit_logs.created_at', '>=', $auditFrom);
        if ($auditTo) $auditQuery->whereDate('admin_audit_logs.created_at', '<=', $auditTo);

        $auditLogs = $auditQuery->latest('admin_audit_logs.created_at')
            ->paginate(20, ['*'], 'audit_page')->withQueryString();

        $securityWindow = now()->subHours(24);
        $failedLoginCount = DB::table('security_events')
            ->whereIn('event_type', ['login_failed', 'login_throttled'])
            ->where('created_at', '>=', $securityWindow)->count();

        $suspiciousIps = DB::table('security_events')
            ->select('ip_address')
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('MAX(created_at) as latest_attempt')
            ->whereIn('event_type', ['login_failed', 'login_throttled'])
            ->whereNotNull('ip_address')
            ->where('created_at', '>=', $securityWindow)
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) >= 5')
            ->orderByDesc('attempts')
            ->limit(10)->get();

        $securityEvents = DB::table('security_events')
            ->leftJoin('users', 'users.id', '=', 'security_events.user_id')
            ->select('security_events.*', 'users.name as user_name', 'users.email as user_email')
            ->latest('security_events.created_at')
            ->paginate(20, ['*'], 'security_page')->withQueryString();

        $recentLogins = DB::table('user_login_events')
            ->join('users', 'users.id', '=', 'user_login_events.user_id')
            ->where('user_login_events.created_at', '>=', $securityWindow)
            ->select('user_login_events.*', 'users.name as user_name', 'users.email as user_email')
            ->latest('user_login_events.created_at')->limit(15)->get();

        $highTradeVelocity = DB::table('paper_trades')
            ->join('users', 'users.id', '=', 'paper_trades.user_id')
            ->where('paper_trades.created_at', '>=', now()->subMinutes(15))
            ->select('paper_trades.user_id', 'users.name as user_name', 'users.email as user_email')
            ->selectRaw('COUNT(*) as trade_count')
            ->selectRaw("SUM(CASE WHEN paper_trades.account_type = 'real' THEN 1 ELSE 0 END) as real_trade_count")
            ->selectRaw('MAX(paper_trades.created_at) as latest_trade_at')
            ->groupBy('paper_trades.user_id', 'users.name', 'users.email')
            ->havingRaw('COUNT(*) >= 20')
            ->orderByDesc('trade_count')->limit(10)->get();

        $rapidDepositRequests = DB::table('wallet_requests')
            ->join('users', 'users.id', '=', 'wallet_requests.user_id')
            ->where('wallet_requests.type', 'deposit')
            ->where('wallet_requests.created_at', '>=', now()->subHour())
            ->select('wallet_requests.user_id', 'users.name as user_name', 'users.email as user_email')
            ->selectRaw('COUNT(*) as request_count')
            ->selectRaw('MAX(wallet_requests.created_at) as latest_request_at')
            ->groupBy('wallet_requests.user_id', 'users.name', 'users.email')
            ->havingRaw('COUNT(*) >= 5')
            ->orderByDesc('request_count')->limit(10)->get();

        return view('admin.operations', [
            'quotes' => $quotes,
            'payoutRules' => DB::table('trading_payout_rules')->orderBy('sort_order')->orderBy('duration_seconds')->get(),
            'staleQuoteCount' => $staleQuoteCount,
            'overdueTradeCount' => DB::table('paper_trades')->where('status', 'open')->where('expires_at', '<=', now())->count(),
            'openTradeCount' => DB::table('paper_trades')->where('status', 'open')->count(),
            'openDemoTradeCount' => DB::table('paper_trades')->where('account_type', 'demo')->where('status', 'open')->count(),
            'openRealTradeCount' => DB::table('paper_trades')->where('account_type', 'real')->where('status', 'open')->count(),
            'marketLastSuccess' => $marketJob?->last_success_at ? \Illuminate\Support\Carbon::parse($marketJob->last_success_at) : null,
            'openTrades' => DB::table('paper_trades')
                ->join('users', 'users.id', '=', 'paper_trades.user_id')
                ->where('paper_trades.status', 'open')
                ->select('paper_trades.*', 'users.name as client_name', 'users.email as client_email')
                ->orderBy('paper_trades.expires_at')
                ->paginate(25, ['*'], 'open_page'),
            'recentSettlements' => DB::table('paper_trades')
                ->join('users', 'users.id', '=', 'paper_trades.user_id')
                ->whereIn('paper_trades.status', ['won', 'lost', 'void'])
                ->select('paper_trades.*', 'users.name as client_name', 'users.email as client_email')
                ->latest('paper_trades.settled_at')->limit(30)->get(),
            'jobRuns' => $jobRuns,
            'recentConversions' => DB::table('paper_conversions')
                ->join('users', 'users.id', '=', 'paper_conversions.user_id')
                ->select('paper_conversions.*', 'users.name as client_name')
                ->latest('paper_conversions.created_at')->limit(30)->get(),
            'auditLogs' => $auditLogs,
            'adminUsers' => $adminUsers,
            'auditFilters' => [
                'q' => $auditSearch, 'action' => $auditAction, 'admin' => $auditAdmin,
                'from' => $auditFrom, 'to' => $auditTo,
            ],
            'ledgerHealth' => [
                'transactions' => $ledgerTransactionCount,
                'unbalanced' => $unbalancedLedgerTransactions,
                'negative_wallets' => $negativeWalletCount,
                'debits' => $ledgerTotals->debit_total ?? '0',
                'credits' => $ledgerTotals->credit_total ?? '0',
                'by_currency' => $ledgerByCurrency,
            ],
            'failedQueueJobs' => $failedQueueJobs,
            'pendingQueueJobs' => $pendingQueueJobs,
            'failedJobRuns' => $failedJobRuns,
            'providerCount' => $providerCount,
            'failedLoginCount' => $failedLoginCount,
            'suspiciousIps' => $suspiciousIps,
            'securityEvents' => $securityEvents,
            'recentLogins' => $recentLogins,
            'highTradeVelocity' => $highTradeVelocity,
            'rapidDepositRequests' => $rapidDepositRequests,
        ]);
    }
}
