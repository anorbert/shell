@extends('layouts.app')
@section('title', 'Administration')
@section('eyebrow', 'ADMINISTRATION')
@section('heading', 'Platform overview')
@section('content')
<div class="notice-banner"><span class="notice-icon">!</span><div><strong>Operations control center</strong><p>Monitor demo trading, client accounts, identity reviews and real-wallet requests from one workspace. Verify incoming transfers before crediting deposits and record payout details after funds are sent. Demo trading and real-wallet operations remain separately accounted for.</p></div><span class="mode-tag">MANUAL FUNDING · PAPER TRADING</span></div>
<div class="metric-grid">
    <article class="metric-card"><span class="metric-label">CLIENT ACCOUNTS</span><strong>{{ number_format($clientCount) }}</strong><small>Registered clients</small></article>
    <article class="metric-card"><span class="metric-label">ADMIN ACCOUNTS</span><strong>{{ number_format($adminCount) }}</strong><small>Privileged operators</small></article>
    <article class="metric-card"><span class="metric-label">FRESH MARKET PAIRS</span><strong>{{ number_format($freshQuoteCount) }}/{{ number_format($configuredMarketCount) }}</strong><small>Quotes within freshness limit</small></article>
    <article class="metric-card"><span class="metric-label">OPEN PAPER TRADES</span><strong>{{ number_format($openTradeCount) }}</strong><small>{{ number_format($settledTradeCount) }} settled overall</small></article>
    <article class="metric-card"><span class="metric-label">CLIENT DEMO WALLET BALANCES</span><strong>@money($demoWalletTotal ?? 0) USD</strong><small>Non-cash simulation credits</small></article>
    <article class="metric-card"><span class="metric-label">CLIENT REAL WALLET BALANCES</span><strong>@money($realWalletTotal ?? 0) USD</strong><small>Confirmed client real-wallet ledger balances</small></article>
    <article class="metric-card"><span class="metric-label">VERIFIED CLIENTS</span><strong>{{ number_format($verifiedCount) }}</strong><small>Email-verified client accounts</small></article>
    <article class="metric-card"><span class="metric-label">PENDING WALLET REQUESTS</span><strong>{{ number_format($pendingWalletRequests) }}</strong><small>Deposits and withdrawals awaiting action</small></article>
    <article class="metric-card"><span class="metric-label">PENDING KYC REVIEWS</span><strong>{{ number_format($pendingKycCount) }}</strong><small>Identity submissions awaiting verification</small></article>
</div>
<section class="panel">
    <div class="panel-head"><div><span class="eyebrow">OPERATIONAL EXPOSURE</span><h2>Items requiring attention</h2></div><a class="button button-secondary" href="{{ route('admin.operations') }}">Open operations room</a></div>
    <div class="metric-grid">
        <article class="metric-card"><span class="metric-label">PENDING DEPOSITS</span><strong>{{ number_format($pendingDeposits) }}</strong><small>Awaiting verification</small></article>
        <article class="metric-card"><span class="metric-label">PENDING WITHDRAWALS</span><strong>{{ number_format($pendingWithdrawals) }}</strong><small>Funds reserved for review</small></article>
        <article class="metric-card"><span class="metric-label">ACTIVE INVESTMENTS</span><strong>{{ number_format($activeInvestments) }}</strong><small>@money($principalOutstanding) USD principal outstanding</small></article>
        <article class="metric-card"><span class="metric-label">UNPAID INVESTMENT PROFIT</span><strong>@money($profitOutstanding) USD</strong><small>Scheduled obligation, not available cash</small></article>
        <article class="metric-card"><span class="metric-label">OPEN SUPPORT TICKETS</span><strong>{{ number_format($openSupportTickets) }}</strong><small>Open or pending customer requests</small></article>
        <article class="metric-card"><span class="metric-label">FAILED BACKGROUND JOBS</span><strong>{{ number_format($failedJobs) }}</strong><small>Latest recorded job state</small></article>
    </div>
</section>
<section class="panel">
    <div class="panel-head"><div><span class="eyebrow">EMERGENCY CONTROLS</span><h2>Platform availability</h2><p class="muted">Controls are enforced server-side. Deployment-level disabled capabilities cannot be enabled here.</p></div></div>
    @if($errors->has('platform_control'))<div class="form-error">{{ $errors->first('platform_control') }}</div>@endif
    <div class="table-wrap"><table class="data-table"><thead><tr><th>CAPABILITY</th><th>STATUS</th><th>DEPLOYMENT GATE</th><th>CONTROL</th></tr></thead><tbody>
    @foreach($controls as $key => $control)
        <tr><td><strong>{{ $control['label'] }}</strong>@if($control['reason'])<small>{{ $control['reason'] }}</small>@endif</td>
            <td><span class="table-status {{ $control['enabled'] ? 'verified' : 'failed' }}">{{ $control['enabled'] ? 'ENABLED' : 'PAUSED' }}</span></td>
            <td>{{ $control['baseline_enabled'] ? 'Permitted by environment' : 'Disabled by environment' }}</td>
            <td>@if($control['baseline_enabled'])
                <form method="POST" action="{{ route('admin.controls.update', $key) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">@csrf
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
@endsection
