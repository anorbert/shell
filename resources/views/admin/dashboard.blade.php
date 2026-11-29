@extends('layouts.app')
@section('title', 'Administration')
@section('eyebrow', 'ADMINISTRATION')
@section('heading', 'Platform overview')
@section('content')
<style>
.admin-dashboard{display:grid;gap:20px}
.admin-dashboard>.notice-banner{border:1px solid rgba(212,168,67,.22);background:linear-gradient(115deg,rgba(212,168,67,.09),rgba(15,23,42,.22))}
.admin-dashboard>.metric-grid{gap:13px}
.admin-dashboard>.metric-grid .metric-card{min-height:116px;border:1px solid rgba(148,163,184,.12);background:linear-gradient(145deg,rgba(30,41,59,.78),rgba(15,23,42,.62));transition:transform .18s ease,border-color .18s ease}
.admin-dashboard>.metric-grid .metric-card:hover{transform:translateY(-2px);border-color:rgba(212,168,67,.3)}
.admin-dashboard .panel{border:1px solid rgba(148,163,184,.13);background:linear-gradient(145deg,rgba(15,23,42,.92),rgba(10,18,34,.88));overflow:hidden}
.admin-dashboard .panel-head{align-items:center;gap:12px;flex-wrap:wrap}
.admin-dashboard .panel-head h2{letter-spacing:-.02em}
.admin-dashboard .metric-card strong{font-variant-numeric:tabular-nums}
.admin-dashboard .quick-links{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:0 20px 20px}
.admin-dashboard .quick-links>a{border:1px solid rgba(148,163,184,.13);border-radius:12px;background:rgba(30,41,59,.35);padding:14px;transition:border-color .18s ease,background .18s ease,transform .18s ease}
.admin-dashboard .quick-links>a:hover{border-color:rgba(212,168,67,.36);background:rgba(212,168,67,.06);transform:translateY(-1px)}
.admin-dashboard .quick-links .quick-icon{width:38px;height:38px;border-radius:11px;background:rgba(212,168,67,.1);color:#d4a843;display:grid;place-items:center;font-size:18px}
.admin-dashboard .table-wrap{margin:0 20px 18px;border-radius:12px}
.admin-dashboard .data-table th,.admin-dashboard .table-status{white-space:nowrap}
.admin-dashboard .control-reason{display:block;margin-top:4px;color:#94a3b8;font-size:11px;max-width:260px;white-space:normal}
.admin-dashboard .control-form{min-width:260px}
.admin-dashboard .control-form input[type=text]{min-width:150px;max-width:190px}
.admin-dashboard .panel .muted{max-width:620px;line-height:1.5}
@media(max-width:760px){.admin-dashboard{gap:14px}.admin-dashboard .quick-links{grid-template-columns:1fr;padding:0 12px 14px}.admin-dashboard .table-wrap{margin:0 12px 14px}.admin-dashboard .panel-head{padding-left:12px;padding-right:12px}.admin-dashboard>.metric-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<div class="admin-dashboard">
<div class="notice-banner"><span class="notice-icon">!</span><div><strong>Operations control center</strong><p>Monitor market integrity, client liabilities, identity reviews and platform controls. Wallet totals are ledger balances, not proof of company cash or external reserves. Investment principal and unpaid returns are obligations that must be funded independently.</p><small style="display:block;margin-top:6px;color:#d4a843;font-weight:800;letter-spacing:.08em">IWAWE TECHNOLOGY LTD</small></div><span class="mode-tag">CONTROLLED OPERATIONS</span></div>
<div class="metric-grid">
    <article class="metric-card"><span class="metric-label">CLIENT ACCOUNTS</span><strong>{{ number_format($clientCount) }}</strong><small>Registered clients</small></article>
    <article class="metric-card"><span class="metric-label">ADMIN ACCOUNTS</span><strong>{{ number_format($adminCount) }}</strong><small>Privileged operators</small></article>
    <article class="metric-card"><span class="metric-label">FRESH MARKET PAIRS</span><strong>{{ number_format($freshQuoteCount) }}/{{ number_format($configuredMarketCount) }}</strong><small>{{ $staleMarketSymbols->count() }} stale or missing</small><a href="{{ route('admin.operations') }}" class="control-reason">Inspect affected pairs →</a></article>
    <article class="metric-card"><span class="metric-label">OPEN PAPER TRADES</span><strong>{{ number_format($openTradeCount) }}</strong><small>{{ number_format($settledTradeCount) }} settled overall</small></article>
    <article class="metric-card"><span class="metric-label">DEMO WALLET LIABILITY · SIMULATION</span>
        @forelse($walletLiabilities->where('code', 'PAPER_WALLET') as $wallet)<strong>@money($wallet->balance) {{ $wallet->currency }}</strong>@empty<strong>—</strong>@endforelse
        <small>Virtual client balances only; not cash</small></article>
    <article class="metric-card"><span class="metric-label">CLIENT REAL-WALLET LIABILITY</span>
        @forelse($walletLiabilities->where('code', 'REAL_WALLET') as $wallet)<strong>@money($wallet->balance) {{ $wallet->currency }}</strong>@empty<strong>—</strong>@endforelse
        <small>Ledger-recorded client balances owed; not company reserves</small></article>
    <article class="metric-card"><span class="metric-label">VERIFIED CLIENTS</span><strong>{{ number_format($verifiedCount) }}</strong><small>Email-verified client accounts</small></article>
    <article class="metric-card"><span class="metric-label">PENDING WALLET REQUESTS</span><strong>{{ number_format($pendingWalletRequests) }}</strong><small>Deposits and withdrawals awaiting action</small></article>
    <article class="metric-card"><span class="metric-label">PENDING KYC REVIEWS</span><strong>{{ number_format($pendingKycCount) }}</strong><small>Identity submissions awaiting verification</small></article>
</div>
<section class="panel admin-attention-panel">
    <div class="panel-head"><div><span class="eyebrow">OPERATIONAL EXPOSURE</span><h2>Items requiring attention</h2></div><a class="button button-secondary" href="{{ route('admin.operations') }}">Open operations room</a></div>
    <div class="metric-grid">
        <article class="metric-card"><span class="metric-label">PENDING DEPOSITS</span><strong>{{ number_format($pendingDeposits) }}</strong><small>Awaiting verification</small></article>
        <article class="metric-card"><span class="metric-label">PENDING WITHDRAWALS</span><strong>{{ number_format($pendingWithdrawals) }}</strong><small>Funds reserved for review</small></article>
        <article class="metric-card"><span class="metric-label">ACTIVE INVESTMENTS</span><strong>{{ number_format($activeInvestments) }}</strong><small>@money($principalOutstanding) USD principal outstanding</small></article>
        <article class="metric-card"><span class="metric-label">UNPAID INVESTMENT PROFIT LIABILITY</span><strong>@money($profitOutstanding) USD</strong><small>Scheduled obligation; not available cash or verified funding</small></article>
        <article class="metric-card"><span class="metric-label">EXTERNAL RESERVES</span><strong>NOT VERIFIED</strong><small>No connected bank, custodian or blockchain reserve reconciliation is displayed here</small></article>
        <article class="metric-card"><span class="metric-label">OPEN SUPPORT TICKETS</span><strong>{{ number_format($openSupportTickets) }}</strong><small>Open or pending customer requests</small></article>
        <article class="metric-card"><span class="metric-label">FAILED BACKGROUND JOBS</span><strong>{{ number_format($failedJobs) }}</strong><small>Latest recorded job state</small></article>
    </div>
</section>
<section class="panel admin-control-panel">
    <div class="panel-head"><div><span class="eyebrow">EMERGENCY CONTROLS</span><h2>Platform availability</h2><p class="muted">Controls are enforced server-side. Deployment-level disabled capabilities cannot be enabled here.</p></div></div>
    @if($errors->has('platform_control'))<div class="form-error">{{ $errors->first('platform_control') }}</div>@endif
    <div class="table-wrap"><table class="data-table"><thead><tr><th>CAPABILITY</th><th>STATUS</th><th>DEPLOYMENT GATE</th><th>CONTROL</th></tr></thead><tbody>
    @foreach($controls as $key => $control)
        <tr><td><strong>{{ $control['label'] }}</strong>
                @if($control['reason'])<small class="control-reason">{{ $control['reason'] }}</small>@endif
                @if($control['updated_at'])<small class="control-reason">Changed by {{ $control['updated_by_name'] ?? 'Former administrator' }} · {{ $control['updated_at'] }}</small>@endif
            </td>
            <td><span class="table-status {{ $control['enabled'] ? 'verified' : 'failed' }}">{{ $control['enabled'] ? 'ENABLED' : 'PAUSED' }}</span></td>
            <td>{{ $control['baseline_enabled'] ? 'Permitted by environment' : 'Disabled by environment' }}</td>
            <td>@if($control['baseline_enabled'])
                <form class="control-form" method="POST" action="{{ route('admin.controls.update', $key) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">@csrf
                    <input type="hidden" name="enabled" value="{{ $control['enabled'] ? '0' : '1' }}">
                    <input type="text" name="reason" required minlength="5" maxlength="500" placeholder="Reason for change" style="max-width:190px">
                    <button class="button {{ $control['enabled'] ? 'button-danger' : 'button-primary' }}" type="submit" onclick="return confirm('Confirm {{ $control['enabled'] ? 'pausing' : 'enabling' }} {{ strtolower($control['label']) }}?')">{{ $control['enabled'] ? 'Pause' : 'Enable' }}</button>
                </form>
            @else<span class="muted">Requires deployment configuration</span>@endif</td></tr>
    @endforeach
    </tbody></table></div>
</section>
<section class="panel"><div class="panel-head"><div><span class="eyebrow">OPERATIONS</span><h2>Administration tools</h2></div></div><div class="quick-links">
<a href="{{ route('admin.visitors.index') }}"><span class="quick-icon">◉</span><span><strong>Visitor analytics</strong><small>Review anonymous and registered visitor activity</small></span><b>→</b></a>
<a href="{{ route('admin.investments.index') }}"><span class="quick-icon">◇</span><span><strong>Investment management</strong><small>Review funding, applications and maturity obligations</small></span><b>→</b></a>
<a href="{{ route('admin.referrals.index') }}"><span class="quick-icon">✦</span><span><strong>Referral program</strong><small>Manage program settings and commission approvals</small></span><b>→</b></a>
<a href="{{ route('admin.clients') }}"><span class="quick-icon">◎</span><span><strong>Client accounts</strong><small>Review account status and access</small></span><b>→</b></a>
<a href="{{ route('admin.operations') }}"><span class="quick-icon">⌁</span><span><strong>Trading operations</strong><small>Inspect quote freshness, open positions and settlements</small></span><b>→</b></a>
<a href="{{ route('admin.kyc.index') }}"><span class="quick-icon">✓</span><span><strong>KYC review queue</strong><small>{{ $pendingKycCount }} submissions awaiting identity review</small></span><b>→</b></a>
<a href="{{ route('admin.wallet-operations.index') }}"><span class="quick-icon">₿</span><span><strong>Wallet operations</strong><small>{{ $pendingWalletRequests }} deposits and withdrawals awaiting action</small></span><b>→</b></a>
<a href="{{ route('admin.support.index') }}"><span class="quick-icon">✉</span><span><strong>Support inbox</strong><small>Investigate and respond to client requests</small></span><b>→</b></a>
</div></section>
<section class="panel"><div class="panel-head"><div><span class="eyebrow">LATEST ACTIVITY</span><h2>Recent paper trades</h2></div></div><div class="table-wrap"><table class="data-table"><thead><tr><th>CLIENT</th><th>PAIR</th><th>DIRECTION</th><th>STAKE</th><th>OPENED</th><th>STATUS</th></tr></thead><tbody>
@forelse($latestTrades as $trade)<tr><td><strong>{{ $trade->client_name }}</strong><small>{{ $trade->client_email }}</small></td><td>{{ $trade->symbol }}</td><td>{{ $trade->direction }}</td><td>@money($trade->stake) {{ $trade->wallet_currency ?? config('shell.paper.currency','USD') }}</td><td>{{ $trade->opened_at }}</td><td><span class="table-status {{ $trade->status === 'open' ? 'pending' : 'verified' }}">{{ strtoupper($trade->status) }}</span></td></tr>
@empty<tr><td colspan="6" class="table-empty">No paper trades have been opened.</td></tr>@endforelse
</tbody></table></div></section>
</div>
@endsection
