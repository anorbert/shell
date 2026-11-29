@extends('layouts.app')
@section('title','Trading operations')
@section('eyebrow','ADMINISTRATION / CONTROL ROOM')
@section('heading','Trading operations')

@section('content')
<style>
    .ops-intro{border:1px solid rgba(59,130,246,.24);border-left:4px solid #3b82f6;background:linear-gradient(110deg,rgba(37,99,235,.12),rgba(15,23,42,.2));}
    .ops-intro .notice-icon{background:rgba(59,130,246,.18);color:#60a5fa}
    .ops-metrics .metric-card{position:relative;overflow:hidden;border-top:3px solid var(--ops-accent);background:linear-gradient(145deg,var(--ops-tint),rgba(15,23,42,.18));}
    .ops-metrics .metric-card:after{content:"";position:absolute;width:76px;height:76px;border-radius:50%;right:-28px;top:-28px;background:var(--ops-tint)}
    .ops-metrics .metric-label{display:flex;align-items:center;gap:8px;color:var(--ops-accent)}
    .ops-metrics .metric-card strong{font-variant-numeric:tabular-nums}
    .ops-section{padding:0;overflow:hidden;border-top:1px solid var(--ops-border);border-left:3px solid var(--ops-accent)}
    .ops-section>summary{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:19px 22px;cursor:pointer;list-style:none;user-select:none;background:linear-gradient(100deg,var(--ops-tint),transparent 75%)}
    .ops-section>summary::-webkit-details-marker{display:none}
    .ops-section>summary:after{content:"";width:9px;height:9px;flex:0 0 9px;border-right:2px solid var(--ops-accent);border-bottom:2px solid var(--ops-accent);transform:rotate(45deg);transition:transform .18s ease;margin:0 5px 5px 0}
    .ops-section[open]>summary:after{transform:rotate(225deg);margin-top:9px}
    .ops-section>summary:hover{background:var(--ops-tint)}
    .ops-section .panel-head{margin:0;min-width:0;flex:1}
    .ops-section .panel-head h2{display:flex;align-items:center;gap:10px}
    .ops-heading-icon{width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;flex:0 0 34px;border-radius:10px;color:var(--ops-accent);background:var(--ops-tint);border:1px solid var(--ops-border)}
    .ops-heading-icon svg,.ops-metric-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .ops-section .table-wrap,.ops-section .pagination-wrap{margin:0 20px 16px}
    .ops-section .table-wrap{border-radius:10px}
    .ops-section .data-table thead th{color:var(--ops-accent)}
    .ops-section .table-status{font-weight:750;letter-spacing:.04em}
    .ops-section .table-status.verified{background:rgba(16,185,129,.13);color:#34d399;border:1px solid rgba(16,185,129,.25)}
    .ops-section .table-status.pending{background:rgba(245,158,11,.13);color:#fbbf24;border:1px solid rgba(245,158,11,.25)}
    .ops-section .table-status.failed,.ops-section .table-status.danger{background:rgba(239,68,68,.13);color:#f87171;border:1px solid rgba(239,68,68,.25)}
    .ops-section .table-status.neutral{background:rgba(148,163,184,.12);color:#cbd5e1;border:1px solid rgba(148,163,184,.2)}
    .ops-account-real{color:#60a5fa;font-weight:750}.ops-account-demo{color:#a78bfa;font-weight:750}
    .ops-health-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;padding:18px 20px 4px}
    .ops-health-tile{padding:15px;border:1px solid var(--ops-border);border-radius:13px;background:linear-gradient(145deg,var(--ops-tint),rgba(15,23,42,.16));min-width:0}
    .ops-health-tile span{display:block;color:var(--ops-muted,#94a3b8);font-size:10px;font-weight:800;letter-spacing:.09em;text-transform:uppercase}
    .ops-health-tile strong{display:block;margin-top:8px;font-size:24px;font-variant-numeric:tabular-nums}
    .ops-health-tile small{display:block;margin-top:5px;color:var(--ops-muted,#94a3b8);line-height:1.45}
    .ops-filter{display:grid;grid-template-columns:minmax(180px,1.5fr) minmax(140px,1fr) minmax(130px,.8fr) repeat(2,minmax(130px,.8fr)) auto;gap:9px;padding:18px 20px;align-items:end}
    .ops-filter label{display:block;color:var(--ops-muted,#94a3b8);font-size:10px;font-weight:800;letter-spacing:.07em;margin-bottom:6px}
    .ops-filter input,.ops-filter select{width:100%;min-width:0}
    .ops-filter-actions{display:flex;gap:7px}
    .ops-risk-ip{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-weight:700}
    .ops-empty{padding:24px;text-align:center;color:var(--ops-muted,#94a3b8)}
    .ops-disclaimer{margin:14px 20px 18px;padding:12px 14px;border:1px solid rgba(245,158,11,.2);border-radius:10px;background:rgba(245,158,11,.06);color:#fbbf24;font-size:12px;line-height:1.5}
    @media(max-width:900px){.ops-filter{grid-template-columns:repeat(2,minmax(0,1fr))}.ops-filter-actions{grid-column:1/-1}}
    @media(max-width:600px){.ops-health-grid{grid-template-columns:repeat(2,minmax(0,1fr));padding:12px}.ops-filter{grid-template-columns:1fr;padding:14px}.ops-filter-actions{grid-column:auto}.ops-filter-actions .button{flex:1}}
    .ops-direction-up{color:#34d399;font-weight:750}.ops-direction-down{color:#f87171;font-weight:750}
    .ops-outcome-won{color:#34d399;font-weight:750}.ops-outcome-lost{color:#f87171;font-weight:750}.ops-outcome-void{color:#fbbf24;font-weight:750}
    @media(max-width:700px){.ops-section>summary{padding:15px}.ops-section .table-wrap,.ops-section .pagination-wrap{margin-left:12px;margin-right:12px}.ops-section .panel-head .muted{display:none}}
</style>

<div class="notice-banner ops-intro">
    <span class="notice-icon"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v18M3 12h18"/><circle cx="12" cy="12" r="9"/></svg></span>
    <div><strong>Platform operations</strong><p>Monitor market-data freshness, trade settlement, conversion activity and security events. Financial records remain ledger-controlled to preserve a reliable audit trail.</p></div>
    <span class="mode-tag">MONITORING</span>
</div>

<div class="metric-grid ops-metrics">
    <article class="metric-card" style="--ops-accent:#f59e0b;--ops-tint:rgba(245,158,11,.10)"><span class="metric-label"><span class="ops-metric-icon"><svg viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v5m0 3h.01"/></svg></span>STALE QUOTES</span><strong>{{ $staleQuoteCount }}</strong><small>Configured markets without a fresh quote</small></article>
    <article class="metric-card" style="--ops-accent:#ef4444;--ops-tint:rgba(239,68,68,.10)"><span class="metric-label"><span class="ops-metric-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>OVERDUE POSITIONS</span><strong>{{ $overdueTradeCount }}</strong><small>Positions awaiting settlement</small></article>
    <article class="metric-card" style="--ops-accent:#3b82f6;--ops-tint:rgba(59,130,246,.10)"><span class="metric-label"><span class="ops-metric-icon"><svg viewBox="0 0 24 24"><path d="M3 12h18M12 3v18"/><circle cx="12" cy="12" r="9"/></svg></span>OPEN POSITIONS</span><strong>{{ $openTradeCount }}</strong><small>{{ $openDemoTradeCount }} demo · {{ $openRealTradeCount }} real</small></article>
    <article class="metric-card" style="--ops-accent:#a78bfa;--ops-tint:rgba(167,139,250,.10)"><span class="metric-label"><span class="ops-metric-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/></svg></span>LAST MARKET REFRESH</span><strong>{{ $marketLastSuccess ? $marketLastSuccess->diffForHumans() : 'Never' }}</strong><small>Last successful refresh</small></article>
</div>

<details class="panel ops-section" open style="--ops-accent:#10b981;--ops-tint:rgba(16,185,129,.09);--ops-border:rgba(16,185,129,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">FINANCIAL INTEGRITY</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><path d="M3 7h18M5 7v13m14-13v13M3 20h18M8 11h8m-8 4h8"/><path d="M12 3 3 7h18l-9-4Z"/></svg></span>Ledger reconciliation</h2></div><span class="table-status {{ $ledgerHealth['unbalanced']===0 && $ledgerHealth['negative_wallets']===0 ? 'verified':'failed' }}">{{ $ledgerHealth['unbalanced']===0 && $ledgerHealth['negative_wallets']===0 ? 'INTERNAL CHECKS CLEAR':'EXCEPTIONS FOUND' }}</span></div></summary>
    <div class="ops-health-grid">
        <article class="ops-health-tile"><span>Posted transactions</span><strong>{{ number_format($ledgerHealth['transactions']) }}</strong><small>Recorded double-entry postings</small></article>
        <article class="ops-health-tile"><span>Unbalanced transactions</span><strong>{{ number_format($ledgerHealth['unbalanced']) }}</strong><small>Debit/credit mismatch detected</small></article>
        <article class="ops-health-tile"><span>Negative client wallets</span><strong>{{ number_format($ledgerHealth['negative_wallets']) }}</strong><small>Demo and real wallet accounts below zero</small></article>
    </div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>CURRENCY</th><th>DEBIT TOTAL</th><th>CREDIT TOTAL</th><th>DIFFERENCE</th><th>CHECK</th></tr></thead><tbody>
    @forelse($ledgerHealth['by_currency'] as $currency)
        <tr><td><strong>{{ $currency->currency }}</strong></td><td>{{ $currency->debit_total }}</td><td>{{ $currency->credit_total }}</td><td>{{ $currency->difference }}</td><td><span class="table-status {{ trim((string)$currency->difference, '0.') === '' ? 'verified' : 'failed' }}">{{ trim((string)$currency->difference, '0.') === '' ? 'BALANCED' : 'MISMATCH' }}</span></td></tr>
    @empty<tr><td colspan="5" class="table-empty">No ledger postings recorded.</td></tr>@endforelse
    </tbody></table></div>
    <div class="ops-disclaimer"><strong>Important:</strong> This verifies SHELL's internal double-entry ledger only. It does not verify bank balances, blockchain custody, treasury segregation or available external cash. Those require independent treasury statements and on-chain reconciliation.</div>
</details>

<details class="panel ops-section" style="--ops-accent:#a78bfa;--ops-tint:rgba(167,139,250,.09);--ops-border:rgba(167,139,250,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">SCHEDULED TASKS</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14h3m-3 3h8"/></svg></span>Background job health</h2></div><span class="muted">Server scheduler must run every minute</span></div></summary>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>JOB</th><th>STATUS</th><th>LAST STARTED</th><th>LAST SUCCESS</th><th>DURATION</th><th>MESSAGE</th></tr></thead><tbody>
    @forelse($jobRuns as $job)<tr><td>{{ $job->job_key }}</td><td><span class="table-status {{ $job->status==='success'?'verified':($job->status==='failed'?'failed':'neutral') }}">{{ strtoupper($job->status) }}</span></td><td>{{ $job->last_started_at??'—' }}</td><td>{{ $job->last_success_at??'Never' }}</td><td>{{ $job->duration_ms===null?'—':$job->duration_ms.' ms' }}</td><td>{{ $job->message }}</td></tr>
    @empty<tr><td colspan="6" class="table-empty">No job heartbeat recorded yet.</td></tr>@endforelse
    </tbody></table></div>
</details>

<details class="panel ops-section" open style="--ops-accent:#38bdf8;--ops-tint:rgba(56,189,248,.09);--ops-border:rgba(56,189,248,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">INFRASTRUCTURE HEALTH</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="6" rx="1"/><rect x="3" y="15" width="18" height="6" rx="1"/><path d="M7 6h.01M7 18h.01M11 6h6m-6 12h6"/></svg></span>Queues and service signals</h2></div><span class="table-status {{ $failedQueueJobs===0 && $failedJobRuns===0 && $staleQuoteCount===0?'verified':'pending' }}">{{ $failedQueueJobs+$failedJobRuns+$staleQuoteCount===0?'NO RECORDED EXCEPTIONS':'CHECK REQUIRED' }}</span></div></summary>
    <div class="ops-health-grid">
        <article class="ops-health-tile"><span>Failed queued jobs</span><strong>{{ number_format($failedQueueJobs) }}</strong><small>Laravel failed_jobs table</small></article>
        <article class="ops-health-tile"><span>Queued jobs waiting</span><strong>{{ number_format($pendingQueueJobs) }}</strong><small>Pending jobs in database queue</small></article>
        <article class="ops-health-tile"><span>Failed scheduled tasks</span><strong>{{ number_format($failedJobRuns) }}</strong><small>Latest status per tracked job</small></article>
        <article class="ops-health-tile"><span>Market data providers</span><strong>{{ number_format($providerCount) }}</strong><small>Distinct provider labels in latest quote records</small></article>
        <article class="ops-health-tile"><span>Stale configured markets</span><strong>{{ number_format($staleQuoteCount) }}</strong><small>Quotes older than freshness threshold</small></article>
        <article class="ops-health-tile"><span>Last market refresh</span><strong>{{ $marketLastSuccess ? $marketLastSuccess->diffForHumans() : 'Never' }}</strong><small>{{ $marketLastSuccess?->toDateTimeString()??'No successful refresh recorded' }}</small></article>
    </div>
    <div class="ops-disclaimer">Provider count is based on stored provider labels, not proof of independent market-data sources. Your current Binance host fallbacks still share one upstream provider.</div>
</details>

<details class="panel ops-section" style="--ops-accent:#38bdf8;--ops-tint:rgba(56,189,248,.09);--ops-border:rgba(56,189,248,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">MARKET PROVIDER</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><path d="M3 17 9 11l4 4 8-9"/><path d="M15 6h6v6"/></svg></span>Quote freshness</h2></div><span class="muted">Freshness limit: {{ config('shell.market.max_age_seconds') }} seconds</span></div></summary>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>PAIR</th><th>LAST SERVER PRICE</th><th>PROVIDER</th><th>LAST CAPTURED (UTC)</th><th>HEALTH</th></tr></thead><tbody>
    @forelse($quotes as $quote)<tr>
        <td><strong>{{ $quote->symbol }}</strong></td>
        <td>{{ $quote->price !== null ? number_format((float) $quote->price, 8, '.', ',') : '—' }} {{ $quote->price !== null ? 'USDT' : '' }}</td>
        <td>{{ $quote->provider ?? 'No quote stored' }}</td>
        <td>{{ $quote->captured_at ?? 'Never captured' }}</td>
        <td><span class="table-status {{ $quote->is_fresh?'verified':($quote->health==='MISSING'?'failed':'pending') }}">{{ $quote->health }}</span></td>
    </tr>
    @empty<tr><td colspan="5" class="table-empty">No configured market pairs are available.</td></tr>@endforelse
    </tbody></table></div>
    <div class="ops-disclaimer">A missing row means the server has never stored a quote for that configured pair. A stale row means the last server-captured quote is older than the configured freshness limit. Chart/browser feeds are not authoritative for trade execution.</div>
</details>

<details class="panel ops-section" style="--ops-accent:#3b82f6;--ops-tint:rgba(59,130,246,.09);--ops-border:rgba(59,130,246,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">SETTLEMENT QUEUE</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><path d="M4 5h16v14H4z"/><path d="M8 9h8M8 13h5M8 17h3"/></svg></span>Open trading positions</h2></div></div></summary>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>CLIENT</th><th>ACCOUNT</th><th>PAIR</th><th>DIRECTION</th><th>STAKE</th><th>OPENED</th><th>EXPIRES</th></tr></thead><tbody>
    @forelse($openTrades as $trade)<tr><td><strong>{{ $trade->client_name }}</strong><small>{{ $trade->client_email }}</small></td><td><span class="{{ ($trade->account_type ?? 'demo')==='real'?'ops-account-real':'ops-account-demo' }}">{{ strtoupper($trade->account_type ?? 'demo') }}</span></td><td>{{ $trade->symbol }}</td><td><span class="{{ strtolower($trade->direction)==='up'?'ops-direction-up':'ops-direction-down' }}">{{ strtoupper($trade->direction) }}</span></td><td>@money($trade->stake) {{ $trade->wallet_currency ?? config('shell.paper.currency','USD') }}</td><td>{{ $trade->opened_at }}</td><td>{{ $trade->expires_at }}</td></tr>
    @empty<tr><td colspan="7" class="table-empty">There are no open positions.</td></tr>@endforelse
    </tbody></table></div><div class="pagination-wrap">{{ $openTrades->links() }}</div>
</details>

<details class="panel ops-section" style="--ops-accent:#10b981;--ops-tint:rgba(16,185,129,.09);--ops-border:rgba(16,185,129,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">SETTLEMENT RECORDS</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><path d="M4 4h16v16H4z"/><path d="m7 12 3 3 7-7"/></svg></span>Recent settlements</h2></div></div></summary>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>CLIENT</th><th>ACCOUNT</th><th>PAIR</th><th>OPEN</th><th>CLOSE</th><th>STAKE</th><th>OUTCOME</th><th>SETTLED AT</th></tr></thead><tbody>
    @forelse($recentSettlements as $trade)<tr><td>{{ $trade->client_name }}</td><td><span class="{{ ($trade->account_type ?? 'demo')==='real'?'ops-account-real':'ops-account-demo' }}">{{ strtoupper($trade->account_type ?? 'demo') }}</span></td><td>{{ $trade->symbol }}</td><td>@decimal($trade->opening_price)</td><td>@decimal($trade->closing_price)</td><td>@money($trade->stake) {{ $trade->wallet_currency ?? config('shell.paper.currency','USD') }}</td><td><span class="ops-outcome-{{ $trade->status }}">{{ strtoupper($trade->status) }}</span></td><td>{{ $trade->settled_at }}</td></tr>
    @empty<tr><td colspan="8" class="table-empty">No settlements recorded yet.</td></tr>@endforelse
    </tbody></table></div>
</details>

<details class="panel ops-section" style="--ops-accent:#f59e0b;--ops-tint:rgba(245,158,11,.09);--ops-border:rgba(245,158,11,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">PAPER CONVERSIONS</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><path d="M4 7h14l-3-3m5 13H6l3 3"/><path d="M18 7v5M6 12v5"/></svg></span>Recent simulated conversions</h2></div></div></summary>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>CLIENT</th><th>FROM</th><th>TO</th><th>RATE</th><th>DATE</th></tr></thead><tbody>
    @forelse($recentConversions as $conversion)<tr><td>{{ $conversion->client_name }}</td><td>@decimal($conversion->amount_in) {{ $conversion->from_currency }}</td><td>@decimal($conversion->amount_out) {{ $conversion->to_currency }}</td><td>@decimal($conversion->source_price) / @decimal($conversion->target_price)</td><td>{{ $conversion->created_at }}</td></tr>
    @empty<tr><td colspan="5" class="table-empty">No paper conversions recorded.</td></tr>@endforelse
    </tbody></table></div>
</details>

<details class="panel ops-section" open style="--ops-accent:#fb7185;--ops-tint:rgba(251,113,133,.09);--ops-border:rgba(251,113,133,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">SECURITY MONITORING · LAST 24 HOURS</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"/><path d="M12 8v4m0 4h.01"/></svg></span>Authentication risk signals</h2></div><span class="table-status {{ $failedLoginCount===0?'verified':'pending' }}">{{ number_format($failedLoginCount) }} FAILED / THROTTLED</span></div></summary>
    <div class="ops-health-grid">
        <article class="ops-health-tile"><span>Failed sign-in attempts</span><strong>{{ number_format($failedLoginCount) }}</strong><small>Known and unknown account identifiers are hashed</small></article>
        <article class="ops-health-tile"><span>Repeated source IPs</span><strong>{{ number_format($suspiciousIps->count()) }}</strong><small>Five or more failed/throttled attempts per IP</small></article>
        <article class="ops-health-tile"><span>Successful logins</span><strong>{{ number_format($recentLogins->count()) }}</strong><small>Latest 15 events from the 24-hour window</small></article>
    </div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>REPEATED SOURCE IP</th><th>ATTEMPTS</th><th>LAST ATTEMPT</th><th>FLAG</th></tr></thead><tbody>
    @forelse($suspiciousIps as $ip)<tr><td class="ops-risk-ip">{{ $ip->ip_address }}</td><td>{{ number_format($ip->attempts) }}</td><td>{{ $ip->latest_attempt }}</td><td><span class="table-status pending">REVIEW</span></td></tr>
    @empty<tr><td colspan="4" class="table-empty">No IP has reached the repeated-attempt review threshold.</td></tr>@endforelse
    </tbody></table></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>HIGH TRADING VELOCITY · 15 MIN</th><th>ACCOUNT</th><th>TRADES</th><th>REAL TRADES</th><th>LATEST</th></tr></thead><tbody>
    @forelse($highTradeVelocity as $activity)<tr><td><span class="table-status pending">REVIEW SIGNAL</span></td><td>{{ $activity->user_name }}<small>{{ $activity->user_email }}</small></td><td>{{ number_format($activity->trade_count) }}</td><td>{{ number_format($activity->real_trade_count) }}</td><td>{{ $activity->latest_trade_at }}</td></tr>
    @empty<tr><td colspan="5" class="table-empty">No account has opened 20 or more trades in the last 15 minutes.</td></tr>@endforelse
    </tbody></table></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>REPEATED DEPOSIT SUBMISSIONS · 1 HOUR</th><th>ACCOUNT</th><th>REQUESTS</th><th>LATEST</th></tr></thead><tbody>
    @forelse($rapidDepositRequests as $activity)<tr><td><span class="table-status pending">REVIEW SIGNAL</span></td><td>{{ $activity->user_name }}<small>{{ $activity->user_email }}</small></td><td>{{ number_format($activity->request_count) }}</td><td>{{ $activity->latest_request_at }}</td></tr>
    @empty<tr><td colspan="4" class="table-empty">No account has submitted five or more deposit requests in the last hour.</td></tr>@endforelse
    </tbody></table></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>EVENT</th><th>ACCOUNT</th><th>SOURCE IP</th><th>TIME</th></tr></thead><tbody>
    @forelse($securityEvents as $event)<tr><td><span class="table-status {{ $event->event_type==='login_throttled'?'failed':'pending' }}">{{ strtoupper(str_replace('_',' ',$event->event_type)) }}</span></td><td>{{ $event->user_name??'Unknown account' }}<small>{{ $event->user_email??'Identifier stored as keyed digest' }}</small></td><td class="ops-risk-ip">{{ $event->ip_address??'—' }}</td><td>{{ $event->created_at }}</td></tr>
    @empty<tr><td colspan="4" class="table-empty">No failed authentication events recorded yet.</td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination-wrap">{{ $securityEvents->links() }}</div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>RECENT SUCCESSFUL LOGIN</th><th>ACCOUNT</th><th>IP</th><th>TIME</th></tr></thead><tbody>
    @forelse($recentLogins as $login)<tr><td><span class="table-status verified">LOGIN</span></td><td>{{ $login->user_name }}<small>{{ $login->user_email }}</small></td><td class="ops-risk-ip">{{ $login->ip_address??'—' }}</td><td>{{ $login->created_at }}</td></tr>
    @empty<tr><td colspan="4" class="table-empty">No successful login events in the last 24 hours.</td></tr>@endforelse
    </tbody></table></div>
    <div class="ops-disclaimer">Risk flags are review signals, not proof of fraud. Velocity thresholds are review heuristics only; SHELL does not automatically block accounts, reject deposits or label users as fraudulent.</div>
</details>

<details class="panel ops-section" style="--ops-accent:#f87171;--ops-tint:rgba(248,113,113,.09);--ops-border:rgba(248,113,113,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">ADMIN AUDIT TRAIL</span><h2><span class="ops-heading-icon"><svg viewBox="0 0 24 24"><path d="M12 3 4 6v5c0 5 3.4 8.3 8 10 4.6-1.7 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg></span>Administrator activity</h2><p class="muted">Search by administrator, action, route, IP address or date.</p></div></div></summary>
    <form class="ops-filter" method="GET" action="{{ route('admin.operations') }}">
        <div><label for="audit_q">SEARCH</label><input id="audit_q" name="audit_q" value="{{ $auditFilters['q'] }}" placeholder="Name, email, route, IP..."></div>
        <div><label for="audit_action">ACTION CONTAINS</label><input id="audit_action" name="audit_action" value="{{ $auditFilters['action'] }}" placeholder="e.g. deposit"></div>
        <div><label for="audit_admin">ADMINISTRATOR</label><select id="audit_admin" name="audit_admin"><option value="">All administrators</option>@foreach($adminUsers as $adminUser)<option value="{{ $adminUser->id }}" @selected((string)$auditFilters['admin']===(string)$adminUser->id)>{{ $adminUser->name }}</option>@endforeach</select></div>
        <div><label for="audit_from">FROM DATE</label><input id="audit_from" type="date" name="audit_from" value="{{ $auditFilters['from'] }}"></div>
        <div><label for="audit_to">TO DATE</label><input id="audit_to" type="date" name="audit_to" value="{{ $auditFilters['to'] }}"></div>
        <div class="ops-filter-actions"><button class="button button-primary" type="submit">Filter</button><a class="button button-secondary" href="{{ route('admin.operations') }}">Reset</a></div>
    </form>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>ADMIN</th><th>ACTION</th><th>METHOD</th><th>PATH</th><th>IP</th><th>TIME</th></tr></thead><tbody>
    @forelse($auditLogs as $log)<tr><td>{{ $log->actor_name??'Deleted account' }}<small>{{ $log->actor_email }}</small></td><td>{{ $log->action }}</td><td>{{ $log->method }}</td><td>{{ $log->path }}</td><td>{{ $log->ip_address }}</td><td>{{ $log->created_at }}</td></tr>
    @empty<tr><td colspan="6" class="table-empty">No audit records yet.</td></tr>@endforelse
    </tbody></table></div><div class="pagination-wrap">{{ $auditLogs->links() }}</div>
</details>
@endsection
