@extends('layouts.app')
@section('title', 'Dashboard')
@section('eyebrow', 'TRADING OVERVIEW')
@section('heading', 'Welcome back, ' . explode(' ', $user->name)[0])

@push('styles')
<style>
    .dash-hero{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:22px;padding:22px 24px;border:1px solid var(--line,#263247);border-radius:18px;background:linear-gradient(115deg,rgba(32,111,164,.17),rgba(12,21,37,.92) 62%);}.dash-hero-copy{min-width:0}.dash-hero h2{margin:0 0 6px;font-size:clamp(19px,2.5vw,25px);letter-spacing:-.04em}.dash-hero p{margin:0;color:var(--muted,#91a0b5);font-size:13px;line-height:1.6}.dash-actions{display:flex;flex-wrap:wrap;gap:9px;flex-shrink:0}.dash-actions .button{white-space:nowrap}.dash-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:14px}.dash-metric{min-width:0;padding:17px;border:1px solid var(--line,#263247);border-radius:15px;background:var(--panel,#101a2b)}.dash-metric-top{display:flex;align-items:center;justify-content:space-between;gap:8px;color:var(--muted,#91a0b5);font-size:10px;font-weight:800;letter-spacing:.09em;text-transform:uppercase}.dash-metric-icon{display:grid;place-items:center;width:32px;height:32px;border-radius:10px;background:rgba(56,137,190,.13);color:#72b9e6}.dash-metric-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.dash-metric strong{display:block;margin-top:12px;font-family:Manrope,sans-serif;font-size:clamp(21px,2.3vw,28px);font-weight:800;letter-spacing:-.045em;overflow-wrap:anywhere}.dash-metric small{display:block;margin-top:5px;color:var(--muted,#91a0b5);font-size:11px;line-height:1.45}.dash-metric .dash-positive{color:#56c99a}.dash-metric .dash-neutral{color:#d4b36a}.dash-secondary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:20px}.dash-secondary-item{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:13px 15px;border:1px solid var(--line,#263247);border-radius:13px;background:rgba(16,26,43,.72)}.dash-secondary-item span{color:var(--muted,#91a0b5);font-size:12px}.dash-secondary-item strong{font-size:17px}.dash-layout{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(280px,.85fr);gap:16px;align-items:start}.dash-panel{min-width:0;margin-bottom:16px}.dash-panel .panel-head{gap:12px}.dash-panel .panel-head h2{margin:3px 0 0}.dash-chart{display:flex;align-items:stretch;gap:10px;height:160px;padding:18px 4px 0}.dash-chart-day{display:flex;flex:1;min-width:0;flex-direction:column;align-items:center;justify-content:flex-end;gap:8px}.dash-chart-track{display:flex;align-items:flex-end;justify-content:center;width:min(100%,34px);height:116px;border-radius:7px 7px 3px 3px;background:rgba(255,255,255,.035);overflow:hidden}.dash-chart-bar{display:block;width:100%;min-height:3px;border-radius:7px 7px 2px 2px;background:linear-gradient(180deg,#5eb8e8,#246b9d)}.dash-chart-day small{color:var(--muted,#91a0b5);font-size:10px}.dash-chart-legend{display:flex;align-items:center;gap:7px;margin-top:12px;color:var(--muted,#91a0b5);font-size:11px}.dash-chart-legend i{width:8px;height:8px;border-radius:3px;background:#3989bb}.dash-quick-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.dash-quick-link{display:flex;align-items:center;gap:11px;padding:13px;border:1px solid var(--line,#263247);border-radius:12px;color:inherit;text-decoration:none;transition:border-color .18s,transform .18s}.dash-quick-link:hover{border-color:#3989bb;transform:translateY(-1px)}.dash-quick-icon{display:grid;place-items:center;flex:0 0 34px;height:34px;border-radius:10px;background:rgba(56,137,190,.13);color:#72b9e6}.dash-quick-icon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.dash-quick-link strong{display:block;font-size:12px}.dash-quick-link small{display:block;margin-top:3px;color:var(--muted,#91a0b5);font-size:10px;line-height:1.4}.dash-quick-arrow{margin-left:auto;color:#80bfe4}.dash-status{display:inline-flex;align-items:center;gap:6px;padding:5px 8px;border-radius:20px;background:rgba(140,153,174,.1);color:#b5c0cf;font-size:9px;font-weight:800;letter-spacing:.05em;white-space:nowrap}.dash-status:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}.dash-status.won{background:rgba(57,178,127,.12);color:#65d2a3}.dash-status.lost{background:rgba(219,91,103,.12);color:#f08b96}.dash-status.open{background:rgba(212,179,106,.12);color:#d9bd7e}.dash-empty{padding:24px 14px;text-align:center;color:var(--muted,#91a0b5);font-size:12px}.dash-pending-list{display:grid;gap:9px}.dash-pending-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 12px;border:1px solid var(--line,#263247);border-radius:11px}.dash-pending-row strong{display:block;font-size:12px}.dash-pending-row small{display:block;margin-top:3px;color:var(--muted,#91a0b5);font-size:10px}.dash-market-note{margin-top:10px;color:var(--muted,#91a0b5);font-size:10px;line-height:1.5}.dash-table .data-table{min-width:640px}.dash-table .data-table td,.dash-table .data-table th{white-space:nowrap}.dash-table .data-table td:first-child strong{font-size:12px}.dash-link{color:#80bfe4;font-size:11px;font-weight:700;text-decoration:none}.dash-link:hover{text-decoration:underline}
    @media(max-width:1050px){.dash-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.dash-layout{grid-template-columns:1fr}}
    @media(max-width:650px){.dash-hero{align-items:flex-start;flex-direction:column;padding:18px}.dash-actions{width:100%}.dash-actions .button{flex:1;justify-content:center}.dash-secondary{grid-template-columns:1fr}.dash-quick-grid{grid-template-columns:1fr}.dash-metric{padding:14px}.dash-metric strong{font-size:23px}}

    .dash-market-subtitle{margin:5px 0 0;color:var(--muted,#91a0b5);font-size:11px;line-height:1.5}.dash-market-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px;padding:0 16px 14px}.dash-market-card{min-width:0;padding:13px;border:1px solid var(--line,#263247);border-radius:13px;background:rgba(8,17,31,.55)}.dash-market-card-top,.dash-market-card-bottom{display:flex;align-items:center;justify-content:space-between;gap:7px}.dash-market-card-top strong{font-size:12px}.dash-trend-badge{padding:4px 7px;border-radius:20px;font-size:8px;font-weight:900;letter-spacing:.06em;white-space:nowrap}.dash-trend-badge.up{color:#62d6a6;background:rgba(52,190,132,.13)}.dash-trend-badge.down{color:#ff8d99;background:rgba(225,82,99,.13)}.dash-trend-badge.hot{color:#ffd27a;background:rgba(238,166,57,.16)}.dash-trend-badge.neutral{color:#aab7c8;background:rgba(150,165,185,.1)}.dash-market-card-price{margin-top:12px;font-size:clamp(16px,1.7vw,21px);font-weight:850;font-variant-numeric:tabular-nums;letter-spacing:-.04em;overflow-wrap:anywhere}.dash-market-card-change{margin-top:3px;font-size:10px;font-weight:750;font-variant-numeric:tabular-nums}.dash-market-card-change.up{color:#62d6a6}.dash-market-card-change.down{color:#ff8d99}.dash-market-card-change.neutral{color:var(--muted,#91a0b5)}.dash-sparkline{display:block;width:100%;height:62px;margin:7px 0 4px}.dash-market-card-bottom{font-size:9px;color:var(--muted,#91a0b5)}.dash-trade-link{color:#80bfe4;text-decoration:none;font-size:10px;font-weight:800;white-space:nowrap}.dash-trade-link:hover{text-decoration:underline}.dash-market-error{margin:7px 0 0;color:#ff9aa5;font-size:10px}@media(max-width:900px){.dash-market-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:420px){.dash-market-grid{grid-template-columns:1fr}}

    /* Dashboard layout safeguards for narrow screens and touch devices. */
    .dash-hero,.dash-metrics,.dash-secondary,.dash-layout,.dash-panel,.dash-market-grid,.dash-market-card,.dash-table{min-width:0}
    .dash-layout>div{min-width:0}
    .dash-panel{overflow:hidden}
    .dash-panel .panel-head>div{min-width:0}
    .dash-panel .panel-head h2{overflow-wrap:anywhere}
    .dash-market-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
    .dash-sparkline{max-width:100%}
    .dash-table{width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
    .dash-table .data-table{width:max-content;min-width:640px}
    .dash-quick-link>span:nth-child(2){min-width:0}
    .dash-quick-link strong,.dash-quick-link small{overflow-wrap:anywhere}
    @media(max-width:900px){
        .dash-layout{grid-template-columns:minmax(0,1fr)}
        .dash-market-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    }
    @media(max-width:720px){
        .dash-hero{gap:15px;margin-bottom:15px;padding:17px}
        .dash-hero p{max-width:58ch}
        .dash-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .dash-actions .button{min-width:0;padding:11px 9px;font-size:11px;white-space:normal;text-align:center}
        .dash-metrics{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
        .dash-metric{padding:13px}
        .dash-metric-top{font-size:9px;letter-spacing:.055em}
        .dash-metric-icon{width:28px;height:28px;flex:0 0 28px}
        .dash-metric strong{font-size:clamp(17px,5vw,23px);overflow-wrap:anywhere}
        .dash-secondary{grid-template-columns:repeat(3,minmax(0,1fr));gap:7px;margin-bottom:14px}
        .dash-secondary-item{display:grid;align-content:space-between;gap:8px;padding:11px 9px}
        .dash-secondary-item span{font-size:10px;line-height:1.4}
        .dash-secondary-item strong{font-size:16px}
        .dash-panel{padding:15px;margin-bottom:13px}
        .dash-panel .panel-head{align-items:flex-start;flex-wrap:wrap;gap:8px;margin-bottom:14px}
        .dash-panel .panel-head .dash-link{flex:0 0 auto;margin-left:auto}
        .dash-chart{gap:6px;padding-inline:0}
        .dash-chart-track{max-width:28px}
        .dash-pending-row{align-items:flex-start;flex-wrap:wrap}
        .dash-pending-row>.dash-status{margin-left:auto}
    }
    @media(max-width:480px){
        .dash-market-grid{grid-template-columns:minmax(0,1fr);padding:0 12px 12px;gap:8px}
        .dash-market-card{padding:11px}
        .dash-sparkline{height:54px}
        .dash-secondary{grid-template-columns:minmax(0,1fr)}
        .dash-secondary-item{display:flex;align-items:center}
        .dash-quick-grid{grid-template-columns:minmax(0,1fr)}
        .dash-actions{grid-template-columns:minmax(0,1fr)}
        .dash-hero h2{font-size:19px}
        .dash-chart{height:145px}
        .dash-chart-track{height:103px}
        .dash-status{font-size:8px}
        .dash-table .data-table{min-width:600px}
    }
    @media(max-width:360px){
        .dash-metrics{gap:7px}
        .dash-metric{padding:10px}
        .dash-metric-top{font-size:8px}
        .dash-metric-icon{width:25px;height:25px;flex-basis:25px}
        .dash-metric strong{font-size:17px}
        .dash-panel{padding:12px}
        .dash-hero{padding:14px}
    }

    .dash-opportunities{display:grid;gap:14px;margin:0 0 20px;padding:19px;border:1px solid var(--line,#263247);border-radius:16px;background:linear-gradient(120deg,rgba(32,111,164,.10),rgba(201,145,10,.07))}
    .dash-opportunities-heading h2{margin:4px 0 5px;font-size:18px;letter-spacing:-.025em}
    .dash-opportunities-heading p{margin:0;color:var(--muted,#91a0b5);font-size:11px;line-height:1.6}
    .dash-opportunities-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .dash-opportunity{display:grid;grid-template-columns:38px minmax(0,1fr);gap:10px;align-items:start;min-width:0;padding:14px;border:1px solid var(--line,#263247);border-radius:12px;background:rgba(9,18,31,.72)}
    .dash-opportunity-icon{display:grid;place-items:center;width:36px;height:36px;border-radius:10px;background:rgba(91,170,215,.13);color:#80c8ef}
    .dash-opportunity-icon svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
    .dash-opportunity-ai .dash-opportunity-icon{background:rgba(212,168,67,.13);color:#e5bd63}
    .dash-opportunity .eyebrow{font-size:8px;letter-spacing:.1em}
    .dash-opportunity h3{margin:3px 0 5px;font-size:14px}
    .dash-opportunity p{margin:0;color:var(--muted,#91a0b5);font-size:10px;line-height:1.6}
    .dash-opportunity .button{grid-column:2;justify-self:start;margin-top:3px;min-height:36px;padding:8px 12px;font-size:10px}
    @media(max-width:650px){.dash-opportunities{padding:14px}.dash-opportunities-grid{grid-template-columns:1fr}.dash-opportunity{padding:12px}}

</style>
@endpush

@section('content')
    <section class="dash-hero">
        <div class="dash-hero-copy">
            <h2>Your {{ $selectedAccount === 'real' ? 'real' : 'demo' }} trading command center</h2>
            <p>Review your {{ $selectedAccount }}-account performance, monitor recent activity and continue trading.</p>
        </div>
        <div class="dash-actions">
            <a href="{{ route('trading.index') }}" class="button button-primary button-large"><svg class="nav-icon"><use href="#i-chart"/></svg> Open trading</a>
            @if($selectedAccount === 'real')
                <a href="{{ route('wallet-requests.index', ['account' => 'real']) }}#deposit-form" class="button button-quiet"><svg class="nav-icon"><use href="#i-wallet"/></svg> Deposit funds</a>
            @else
                <a href="{{ route('portfolio.index') }}" class="button button-quiet"><svg class="nav-icon"><use href="#i-wallet"/></svg> Manage demo wallet</a>
            @endif
        </div>
    </section>

    <div class="dash-metrics">
        <article class="dash-metric">
            <div class="dash-metric-top"><span>Demo balance</span><span class="dash-metric-icon"><svg><use href="#i-wallet"/></svg></span></div>
            <strong>@money($demoBalance)</strong><small>Simulation credits · {{ $walletCurrency }}</small>
        </article>
        <article class="dash-metric">
            <div class="dash-metric-top"><span>Real balance</span><span class="dash-metric-icon"><svg><use href="#i-shield"/></svg></span></div>
            <strong>@money($realBalance)</strong><small>Real wallet · {{ $walletCurrency }}</small>
        </article>
        <article class="dash-metric">
            <div class="dash-metric-top"><span>Open positions</span><span class="dash-metric-icon"><svg><use href="#i-clock"/></svg></span></div>
            <strong>{{ number_format((int) ($tradeStats->open ?? 0)) }}</strong><small>Awaiting settlement or expiry processing</small>
        </article>
        <article class="dash-metric">
            <div class="dash-metric-top"><span>Win rate</span><span class="dash-metric-icon"><svg><use href="#i-chart"/></svg></span></div>
            <strong>{{ $winRate === null ? '—' : number_format($winRate, 1) . '%' }}</strong><small>{{ number_format((int) ($tradeStats->won ?? 0)) }} wins from {{ number_format(($tradeStats->won ?? 0) + ($tradeStats->lost ?? 0)) }} resolved wins/losses · ties excluded</small>
        </article>
    </div>

    <div class="dash-secondary">
        <div class="dash-secondary-item"><span>Trades in last 7 days</span><strong>{{ number_format($dailyActivity->sum('total')) }}</strong></div>
        <div class="dash-secondary-item"><span>Pending deposits</span><strong class="{{ $pendingDeposits > 0 ? 'dash-neutral' : '' }}">{{ $pendingDeposits }}</strong></div>
        <div class="dash-secondary-item"><span>Pending withdrawals</span><strong class="{{ $pendingWithdrawals > 0 ? 'dash-neutral' : '' }}">{{ $pendingWithdrawals }}</strong></div>
    </div>

    <section class="panel dash-panel dash-live-markets" aria-labelledby="dash-live-markets-title">
        <div class="panel-head">
            <div><span class="eyebrow">LIVE MARKET MOMENTUM · 1 MIN CANDLES</span><h2 id="dash-live-markets-title">Markets in motion</h2><p class="dash-market-subtitle">See which pairs are rising, falling or moving strongly before opening the trading terminal.</p></div>
            <a href="{{ route('markets.index') }}" class="dash-link">All markets ↗</a>
        </div>
        <div class="dash-market-grid" id="dash-market-grid">
            @foreach($dashboardSymbols as $symbol)
                <article class="dash-market-card" data-symbol="{{ $symbol }}">
                    <div class="dash-market-card-top"><strong>{{ $symbol }}</strong><span class="dash-trend-badge neutral" data-trend>LOADING</span></div>
                    <div class="dash-market-card-price" data-price>—</div>
                    <div class="dash-market-card-change neutral" data-change>Fetching recent candles…</div>
                    <canvas class="dash-sparkline" width="320" height="88" aria-label="{{ $symbol }} recent price trend"></canvas>
                    <div class="dash-market-card-bottom"><span data-updated>Waiting for market data</span><a href="{{ route('trading.index', ['symbol' => $symbol]) }}" class="dash-trade-link">Trade pair ↗</a></div>
                    <p class="dash-market-error" data-error hidden>Market chart temporarily unavailable.</p>
                </article>
            @endforeach
        </div>
        <p class="dash-market-note">Momentum is calculated from the latest 30 one-minute candle closes. “ON FIRE” means a rise of at least 0.5% over that short window; it is not a prediction or a trading signal. Prices can reverse quickly.</p>
    </section>

    <section class="dash-opportunities" aria-labelledby="dash-opportunities-title">
        <div class="dash-opportunities-heading">
            <span class="eyebrow">TWO WAYS TO PARTICIPATE</span>
            <h2 id="dash-opportunities-title">Choose how you want to take part</h2>
            <p>Trade independently or apply for an AI-managed investment plan. Both services are available from your Phantom Trades account.</p>
        </div>
        <div class="dash-opportunities-grid">
            <article class="dash-opportunity dash-opportunity-manual">
                <span class="dash-opportunity-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 6-7"/></svg></span>
                <div><span class="eyebrow">SELF-DIRECTED</span><h3>Manual Trading</h3><p>Choose your markets, analyze price movements and manage your own trading positions.</p></div>
                <a href="{{ route('trading.index') }}" class="button button-secondary">Open trading <span aria-hidden="true">→</span></a>
            </article>
            <article class="dash-opportunity dash-opportunity-ai">
                <span class="dash-opportunity-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1"/><circle cx="12" cy="12" r="4"/></svg></span>
                <div><span class="eyebrow">AI-MANAGED</span><h3>AI-Powered Investment</h3><p>Choose an investment plan with defined terms while the AI team manages the trading strategy. Phantom Trades backs the principal and agreed return under the plan agreement.</p></div>
                <a href="{{ route('investments.index') }}" class="button button-primary">Explore AI plans <span aria-hidden="true">→</span></a>
            </article>
        </div>
    </section>

    <div class="dash-layout">
        <div>
            <section class="panel dash-panel">
                <div class="panel-head">
                    <div><span class="eyebrow">LAST 7 DAYS</span><h2>Trading activity</h2></div>
                    <a href="{{ route('activity.index') }}" class="dash-link">Full history ↗</a>
                </div>
                @if($dailyActivity->sum('total') > 0)
                    <div class="dash-chart" role="img" aria-label="Number of trades opened on each of the last seven days">
                        @foreach($dailyActivity as $day)
                            <div class="dash-chart-day" title="{{ $day['date'] }}: {{ $day['total'] }} trades, {{ $day['wins'] }} wins">
                                <div class="dash-chart-track"><span class="dash-chart-bar" style="height: {{ max(4, ($day['total'] / $dailyMax) * 100) }}%"></span></div>
                                <small>{{ $day['label'] }}</small>
                            </div>
                        @endforeach
                    </div>
                    <div class="dash-chart-legend"><i></i> Positions opened per day</div>
                @else
                    <div class="dash-empty">No {{ $selectedAccount }} trades in the last seven days. Open a {{ $selectedAccount }} position to start building this activity history.</div>
                @endif
            </section>

            <section class="panel dash-panel">
                <div class="panel-head">
                    <div><span class="eyebrow">YOUR ACCOUNT</span><h2>Recent trades</h2></div>
                    <a href="{{ route('activity.index') }}" class="dash-link">View all ↗</a>
                </div>
                <div class="table-wrap dash-table">
                    <table class="data-table">
                        <thead><tr><th>PAIR</th><th>DIRECTION</th><th>STAKE</th><th>OPEN PRICE</th><th>CLOSE PRICE</th><th>STATUS</th></tr></thead>
                        <tbody>
                        @forelse($recentTrades as $trade)
                            <tr>
                                <td><strong>{{ $trade->symbol }}</strong><small style="display:block;color:var(--muted);font-size:10px">{{ \Illuminate\Support\Carbon::parse($trade->opened_at)->format('M j, H:i') }}</small></td>
                                <td>{{ $trade->direction }}</td>
                                <td>@money($trade->stake) {{ $trade->wallet_currency ?? $walletCurrency }}</td>
                                <td>@decimal($trade->opening_price)</td>
                                <td>{{ $trade->closing_price === null ? '—' : \App\Support\NumberFormatter::decimal($trade->closing_price) }}</td>
                                <td><span class="dash-status {{ $trade->status === 'won' ? 'won' : ($trade->status === 'lost' ? 'lost' : ($trade->status === 'open' ? 'open' : '')) }}">{{ $trade->status === 'void' ? 'VOID / REFUNDED' : strtoupper($trade->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="table-empty">No trades yet. Your completed and open positions will appear here.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div>
            <section class="panel dash-panel">
                <div class="panel-head"><div><span class="eyebrow">QUICK ACCESS</span><h2>What would you like to do?</h2></div></div>
                <div class="dash-quick-grid">
                    <a class="dash-quick-link" href="{{ route('trading.index') }}"><span class="dash-quick-icon"><svg><use href="#i-chart"/></svg></span><span><strong>Trade {{ $selectedAccount }}</strong><small>Open a {{ $selectedAccount }} position</small></span><b class="dash-quick-arrow">↗</b></a>
                    <a class="dash-quick-link" href="{{ route('wallet-requests.index', ['account' => 'real']) }}#deposit-form"><span class="dash-quick-icon"><svg><use href="#i-wallet"/></svg></span><span><strong>Deposit funds</strong><small>Fund real wallet</small></span><b class="dash-quick-arrow">↗</b></a>
                    <a class="dash-quick-link" href="{{ route('portfolio.index') }}"><span class="dash-quick-icon"><svg><use href="#i-briefcase"/></svg></span><span><strong>My wallets</strong><small>Review balances</small></span><b class="dash-quick-arrow">↗</b></a>
                    <a class="dash-quick-link" href="{{ route('markets.index') }}"><span class="dash-quick-icon"><svg><use href="#i-chart"/></svg></span><span><strong>Explore markets</strong><small>Check available pairs</small></span><b class="dash-quick-arrow">↗</b></a>
                    <a class="dash-quick-link" href="{{ route('convert.index') }}"><span class="dash-quick-icon"><svg><use href="#i-repeat"/></svg></span><span><strong>Convert assets</strong><small>Convert supported wallet assets</small></span><b class="dash-quick-arrow">↗</b></a>
                    <a class="dash-quick-link" href="{{ route('activity.index') }}"><span class="dash-quick-icon"><svg><use href="#i-receipt"/></svg></span><span><strong>Trade history</strong><small>Review past results</small></span><b class="dash-quick-arrow">↗</b></a>
                </div>
            </section>


        </div>
    </div>
@endsection
@push('scripts')
<script>
(() => {
    const grid = document.getElementById('dash-market-grid');
    if (!grid) return;
    const endpoint = @json($candlesUrl);
    const formatPrice = value => new Intl.NumberFormat(undefined, {maximumFractionDigits: 8, minimumFractionDigits: 2}).format(value);
    function draw(canvas, values, trend) {
        const ctx = canvas.getContext('2d'); if (!ctx || values.length < 2) return;
        const w = canvas.width, h = canvas.height, pad = 7;
        const low = Math.min(...values), high = Math.max(...values), range = high - low || Math.max(Math.abs(high) * .0001, .00000001);
        ctx.clearRect(0, 0, w, h); ctx.beginPath();
        values.forEach((v, i) => { const x = pad + i * (w - pad * 2) / (values.length - 1); const y = h - pad - ((v - low) / range) * (h - pad * 2); i ? ctx.lineTo(x, y) : ctx.moveTo(x, y); });
        ctx.lineWidth = 3; ctx.lineJoin = 'round'; ctx.lineCap = 'round'; ctx.strokeStyle = trend === 'down' ? '#ff7888' : '#51d6a2'; ctx.stroke();
        const last = values[values.length - 1], x = w - pad, y = h - pad - ((last - low) / range) * (h - pad * 2);
        ctx.beginPath(); ctx.arc(x, y, 4, 0, Math.PI * 2); ctx.fillStyle = ctx.strokeStyle; ctx.fill();
    }
    async function loadCard(card) {
        const symbol = card.dataset.symbol;
        const params = new URLSearchParams({symbol, interval:'1m', limit:'30'});
        try {
            const response = await fetch(endpoint + '?' + params, {headers:{'Accept':'application/json'}, credentials:'same-origin'});
            const data = await response.json(); if (!response.ok) throw new Error(data.message || 'Chart unavailable');
            const candles = Array.isArray(data.candles) ? data.candles : [];
            const values = candles.map(c => Number(c.close)).filter(Number.isFinite);
            if (values.length < 2) throw new Error('Not enough recent candles');
            const first = values[0], last = values[values.length - 1], change = first ? ((last - first) / first) * 100 : 0;
            const trend = change >= .5 ? 'hot' : (change > 0 ? 'up' : (change < 0 ? 'down' : 'neutral'));
            const badge = card.querySelector('[data-trend]'), changeEl = card.querySelector('[data-change]');
            badge.className = 'dash-trend-badge ' + trend; badge.textContent = trend === 'hot' ? '🔥 ON FIRE' : (trend === 'up' ? 'RISING' : (trend === 'down' ? 'FALLING' : 'FLAT'));
            card.querySelector('[data-price]').textContent = formatPrice(last) + ' USDT';
            changeEl.className = 'dash-market-card-change ' + (change > 0 ? 'up' : (change < 0 ? 'down' : 'neutral'));
            changeEl.textContent = (change > 0 ? '+' : '') + change.toFixed(3) + '% · last 30 minutes';
            draw(card.querySelector('canvas'), values, change < 0 ? 'down' : 'up');
            card.querySelector('[data-updated]').textContent = 'Updated ' + new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit', second:'2-digit'});
            card.querySelector('[data-error]').hidden = true;
        } catch (error) {
            card.querySelector('[data-error]').hidden = false;
            card.querySelector('[data-error]').textContent = error.message || 'Market chart temporarily unavailable.';
            card.querySelector('[data-trend]').textContent = 'NO FEED';
            card.querySelector('[data-trend]').className = 'dash-trend-badge neutral';
        }
    }
    const cards = [...grid.querySelectorAll('[data-symbol]')];
    const refresh = () => cards.forEach(loadCard);
    refresh(); window.setInterval(refresh, 30000);
})();
</script>
@endpush

