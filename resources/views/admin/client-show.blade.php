@extends('layouts.app')
@section('title','Client profile')
@section('eyebrow','ADMINISTRATION / CLIENT ACCOUNTS')
@section('heading','Client profile')
@section('content')
<style>
    .client-profile{--cp-border:rgba(148,163,184,.2);--cp-muted:var(--muted,#94a3b8);display:grid;gap:20px}
    .client-profile .panel{border:1px solid var(--cp-border);overflow:hidden}
    .client-hero{position:relative;background:linear-gradient(120deg,rgba(37,99,235,.12),rgba(15,23,42,.04) 58%,rgba(245,158,11,.08));border-color:rgba(59,130,246,.28)!important}
    .client-hero:before{content:"";position:absolute;inset:0 auto 0 0;width:4px;background:linear-gradient(180deg,#3b82f6,#f59e0b)}
    .client-hero .panel-head{align-items:flex-start;padding:22px 22px 16px}
    .client-identity{display:flex;gap:14px;align-items:flex-start}
    .client-avatar{width:48px;height:48px;flex:0 0 48px;border-radius:14px;display:grid;place-items:center;background:rgba(59,130,246,.16);color:#60a5fa;font-size:19px;font-weight:800;border:1px solid rgba(96,165,250,.28)}
    .client-identity h2{margin:0 0 5px}
    .client-identity p{margin:4px 0}
    .client-flags{display:flex;flex-wrap:wrap;gap:7px;margin-top:12px}
    .cp-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:999px;font-size:10px;font-weight:800;letter-spacing:.055em;border:1px solid transparent;white-space:nowrap}
    .cp-good{color:#34d399;background:rgba(16,185,129,.11);border-color:rgba(16,185,129,.25)}
    .cp-warn{color:#fbbf24;background:rgba(245,158,11,.11);border-color:rgba(245,158,11,.27)}
    .cp-info{color:#60a5fa;background:rgba(59,130,246,.11);border-color:rgba(59,130,246,.25)}
    .cp-neutral{color:var(--cp-muted);background:rgba(148,163,184,.09);border-color:var(--cp-border)}
    .cp-danger{color:#fb7185;background:rgba(244,63,94,.11);border-color:rgba(244,63,94,.25)}
    .client-metrics{padding:0 22px 20px}
    .client-metrics .metric-card{position:relative;overflow:hidden;border:1px solid var(--cp-border);background:linear-gradient(145deg,rgba(148,163,184,.055),transparent);border-radius:13px}
    .client-metrics .metric-card:before{content:"";position:absolute;inset:0 auto 0 0;width:3px;background:var(--metric-accent,#64748b)}
    .client-metrics .metric-card:nth-child(1){--metric-accent:#3b82f6}
    .client-metrics .metric-card:nth-child(2){--metric-accent:{{ $user->email_verified_at ? '#10b981' : '#f59e0b' }}}
    .client-metrics .metric-card:nth-child(3){--metric-accent:#8b5cf6}
    .client-metrics .metric-card:nth-child(4){--metric-accent:#f59e0b}
    .client-metrics .metric-card strong{font-variant-numeric:tabular-nums}
    .cp-trades .form-field{display:flex;flex-direction:column;gap:8px;min-width:0;color:var(--text,#e2e8f0);font-size:12px;font-weight:700;letter-spacing:.035em}
    .cp-trades .form-field select{
        display:block;width:100%;min-height:48px;padding:0 42px 0 14px;
        border:1px solid rgba(148,163,184,.38);border-radius:10px;
        background-color:#111c31;color:#f8fafc;color-scheme:dark;
        font:600 14px/1.4 inherit;letter-spacing:normal;
        appearance:auto;-webkit-appearance:menulist;
        box-shadow:inset 0 1px 2px rgba(0,0,0,.18);
        cursor:pointer;outline:none;
    }
    .cp-trades .form-field select:focus{border-color:#8b5cf6;box-shadow:0 0 0 3px rgba(139,92,246,.2)}
    .cp-trades .form-field select option{background:#111c31;color:#f8fafc}
    .cp-trades .form-field select option:checked{background:#433078;color:#fff}
    .cp-trades form .btn{min-height:48px;white-space:nowrap}
    @media(max-width:700px){.cp-trades form{grid-template-columns:minmax(0,1fr)!important}.cp-trades form .btn{width:100%}}
    .cp-section-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .cp-section-head .eyebrow{display:flex;align-items:center;gap:8px}
    .cp-dot{width:8px;height:8px;border-radius:50%;display:inline-block;background:var(--section-accent,#64748b);box-shadow:0 0 0 4px color-mix(in srgb,var(--section-accent,#64748b) 15%,transparent)}
    .cp-wallet-add-btn,.cp-wallet-confirm-btn{display:inline-flex!important;align-items:center;justify-content:center;gap:9px;font-weight:800;letter-spacing:.01em;border:1px solid rgba(16,185,129,.45)!important;background:linear-gradient(135deg,#059669,#047857)!important;color:#fff!important;box-shadow:0 7px 18px rgba(5,150,105,.22);transition:transform .16s ease,box-shadow .16s ease,filter .16s ease}
    .cp-wallet-add-btn{min-height:46px;padding:0 19px!important;border-radius:11px!important;font-size:13px}
    .cp-wallet-confirm-btn{min-height:48px;padding:0 20px!important;border-radius:10px!important;font-size:13px}
    .cp-wallet-add-btn:hover,.cp-wallet-confirm-btn:hover{filter:brightness(1.1);transform:translateY(-1px);box-shadow:0 10px 22px rgba(5,150,105,.3)}
    .cp-wallet-add-btn:focus-visible,.cp-wallet-confirm-btn:focus-visible{outline:3px solid rgba(52,211,153,.5);outline-offset:3px}
    .cp-wallet-add-btn .cp-icon,.cp-wallet-confirm-btn .cp-icon{width:18px;height:18px;flex:0 0 18px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .cp-wallet-credit{--section-accent:#10b981}.cp-wallet-credit-dialog{width:min(680px,calc(100vw - 28px));max-width:680px;max-height:min(88vh,850px);padding:0;border:1px solid rgba(148,163,184,.3);border-radius:16px;background:#0c172b;color:#f8fafc;box-shadow:0 24px 80px rgba(0,0,0,.55)}.cp-wallet-credit-dialog::backdrop{background:rgba(2,6,23,.76);backdrop-filter:blur(4px)}.cp-wallet-credit-dialog .dialog-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:20px 22px;border-bottom:1px solid var(--cp-border)}.cp-wallet-credit-dialog .dialog-head h2{margin:4px 0 0;font-size:20px}.cp-wallet-credit-dialog .dialog-close{width:36px;height:36px;border:1px solid rgba(148,163,184,.3);border-radius:9px;background:rgba(148,163,184,.08);color:#e2e8f0;font-size:22px;cursor:pointer}.cp-wallet-credit-dialog .dialog-body{max-height:calc(88vh - 90px);overflow:auto}.cp-wallet-credit-dialog .credit-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;padding:18px 22px 22px}.cp-wallet-credit-dialog .credit-form label{display:flex;flex-direction:column;gap:7px;color:var(--text,#e2e8f0);font-size:11px;font-weight:800;letter-spacing:.04em}.cp-wallet-credit-dialog .credit-form input,.cp-wallet-credit-dialog .credit-form select,.cp-wallet-credit-dialog .credit-form textarea{width:100%;min-height:44px;padding:10px 12px;border:1px solid rgba(148,163,184,.35);border-radius:9px;background:#111c31;color:#f8fafc;color-scheme:dark;font:500 14px inherit;letter-spacing:normal}.cp-wallet-credit-dialog .credit-form textarea{min-height:82px;resize:vertical}.cp-wallet-credit-dialog .credit-form .wide{grid-column:1/-1}.cp-wallet-credit-dialog .credit-form .btn{min-height:46px;justify-self:start}.cp-wallet-credit-dialog .credit-hint{margin:0 22px 18px;color:var(--cp-muted);font-size:12px}.cp-ledger{--section-accent:#3b82f6}.cp-finance{--section-accent:#06b6d4}.cp-trades{--section-accent:#8b5cf6}.cp-convert{--section-accent:#0d9488}.cp-support{--section-accent:#f59e0b}.cp-security{--section-accent:#f43f5e}
    .client-profile .data-table tbody tr:hover{background:rgba(59,130,246,.045)}
    .cp-cell-main{font-weight:700;color:var(--text,#e2e8f0)}
    .cp-amount{font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap}
    .cp-credit{color:#34d399}.cp-debit{color:#fb7185}
    .cp-direction{display:inline-flex;padding:4px 8px;border-radius:6px;font-size:10px;font-weight:800;letter-spacing:.05em;background:rgba(148,163,184,.1);color:var(--cp-muted)}
    .cp-direction.up,.cp-direction.call,.cp-direction.buy{background:rgba(16,185,129,.12);color:#34d399}
    .cp-direction.down,.cp-direction.put,.cp-direction.sell{background:rgba(244,63,94,.12);color:#fb7185}
    .cp-status{display:inline-flex;padding:4px 8px;border-radius:6px;font-size:10px;font-weight:800;letter-spacing:.04em;background:rgba(148,163,184,.1);color:var(--cp-muted)}
    .cp-status.open,.cp-status.pending{background:rgba(245,158,11,.12);color:#fbbf24}
    .cp-status.won,.cp-status.completed,.cp-status.closed,.cp-status.resolved{background:rgba(16,185,129,.12);color:#34d399}
    .cp-status.lost,.cp-status.failed,.cp-status.rejected{background:rgba(244,63,94,.12);color:#fb7185}
    .cp-status.active{background:rgba(59,130,246,.12);color:#60a5fa}
    .cp-audit-note{margin:0 22px 20px;padding:11px 13px;border:1px solid rgba(59,130,246,.2);border-radius:10px;background:rgba(59,130,246,.06);color:var(--cp-muted);font-size:12px}
    .cp-empty{padding:24px!important;text-align:center;color:var(--cp-muted)}

    .cp-icon{width:17px;height:17px;flex:0 0 17px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;vertical-align:middle}
    .cp-heading-icon{display:inline-grid;place-items:center;width:32px;height:32px;flex:0 0 32px;border-radius:9px;background:color-mix(in srgb,var(--section-accent,#64748b) 13%,transparent);color:var(--section-accent,#94a3b8);border:1px solid color-mix(in srgb,var(--section-accent,#64748b) 24%,transparent)}
    .cp-section-title{display:flex;align-items:center;gap:10px}
    .cp-metric-label{display:flex;align-items:center;gap:7px}
    .cp-metric-label .cp-icon{width:14px;height:14px;opacity:.85}
    .cp-statement-link{display:inline-flex;align-items:center;justify-content:center;gap:7px}
    .cp-statement-link .cp-icon{width:14px;height:14px}

    .cp-collapsible>summary{list-style:none;cursor:pointer;user-select:none;padding:18px 20px;transition:background .18s ease}
    .cp-collapsible>summary::-webkit-details-marker{display:none}
    .cp-collapsible>summary:hover{background:rgba(6,182,212,.045)}
    .cp-collapse-meta{display:flex;align-items:center;gap:14px}
    .cp-chevron{display:grid;place-items:center;width:28px;height:28px;border:1px solid var(--cp-border);border-radius:8px;color:var(--cp-muted);font-size:19px;line-height:1;transition:transform .18s ease,background .18s ease}
    .cp-collapsible[open] .cp-chevron{transform:rotate(180deg);background:rgba(6,182,212,.08)}
    .cp-collapsible:not([open]){border-color:rgba(6,182,212,.24)}
    .cp-collapsible .table-wrap{border-top:1px solid var(--cp-border)}
    @media(max-width:700px){.cp-collapsible>summary{padding:15px}.cp-collapse-meta{gap:8px}.cp-collapse-meta .cp-badge{font-size:9px}}
    @media(max-width:700px){.cp-wallet-credit-dialog .credit-form{grid-template-columns:minmax(0,1fr);padding:15px}.cp-wallet-credit-dialog .credit-form .wide{grid-column:auto}.cp-wallet-credit-dialog .credit-form .btn{width:100%}.cp-wallet-credit-dialog .dialog-head{padding:16px}.cp-wallet-credit-dialog .credit-hint{margin:0 15px 15px}.client-hero .panel-head{padding:17px}.client-identity{gap:10px}.client-avatar{width:40px;height:40px;flex-basis:40px}.client-metrics{padding:0 14px 16px}.cp-audit-note{margin:0 14px 16px}.cp-section-head{align-items:flex-start}}
</style>
<div class="client-profile">
    <div class="panel client-hero">
        <div class="panel-head">
            <div class="client-identity">
                <div class="client-avatar" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                <div>
                    <span class="eyebrow">CLIENT ACCOUNT · #{{ $user->id }}</span>
                    <h2>{{ $user->name }}</h2>
                    <p class="muted">{{ $user->email }}</p>
                    <p class="muted">Country: {{ $user->country_code ?? 'Not provided' }} · Phone: {{ $user->phone_e164 ?? 'Not provided' }}</p>
                    <div class="client-flags">
                        <span class="cp-badge {{ $user->email_verified_at ? 'cp-good' : 'cp-warn' }}">{{ $user->email_verified_at ? '✓ EMAIL VERIFIED' : '! EMAIL UNVERIFIED' }}</span>
                        <span class="cp-badge {{ $user->phone_verified_at ? 'cp-good' : 'cp-warn' }}">{{ $user->phone_verified_at ? '✓ PHONE VERIFIED' : '! PHONE NOT VERIFIED' }}</span>
                        @if(!$user->email_verified_at)
                            <form method="POST" action="{{ route('admin.clients.verify-email', $user->id) }}" onsubmit="return confirm('Manually verify this client email address? Only proceed if you have independently confirmed the account owner controls this email.');">
                                @csrf
                                <button type="submit" class="btn btn-secondary">Verify email manually</button>
                            </form>
                        @else
                            <span class="cp-badge cp-info">EMAIL VERIFIED</span>
                        @endif
                    </div>
                </div>
            </div>
            <span class="cp-badge {{ $user->email_verified_at ? 'cp-good' : 'cp-warn' }}">{{ $user->email_verified_at ? 'VERIFIED' : 'ACTION REQUIRED' }}</span>
        </div>
        <div class="metric-grid client-metrics">
            <article class="metric-card"><span class="metric-label cp-metric-label"><svg class="cp-icon" aria-hidden="true"><use href="#i-clock"/></svg>REGISTERED</span><strong>{{ $user->created_at->format('d M Y') }}</strong><small>Client since</small></article>
            <article class="metric-card"><span class="metric-label cp-metric-label"><svg class="cp-icon" aria-hidden="true"><use href="#i-user"/></svg>EMAIL STATUS</span><strong>{{ $user->email_verified_at ? 'Verified' : 'Unverified' }}</strong><small>{{ $user->email_verified_at ? 'Email confirmed' : 'Verification outstanding' }}</small></article>
            <article class="metric-card"><span class="metric-label cp-metric-label"><svg class="cp-icon" aria-hidden="true"><use href="#i-wallet"/></svg>WALLET ACCOUNTS</span><strong>{{ $accounts->count() }}</strong><small>Statements available per account</small></article>
            <article class="metric-card"><span class="metric-label cp-metric-label"><svg class="cp-icon" aria-hidden="true"><use href="#i-message"/></svg>SUPPORT TICKETS</span><strong>{{ $tickets->count() }}</strong><small>Latest 10 shown below</small></article>
        </div>
        <p class="cp-audit-note">Wallet funding is managed through the audited credit action below. Trading controls remain separate from financial ledger operations.</p>
    </div>

    <div class="cp-wallet-credit-launch" style="display:flex;justify-content:flex-end;gap:10px;align-items:center;margin-top:-8px">
        <span class="cp-badge cp-good">REAL WALLET · CREDIT ONLY</span>
        <button type="button" class="btn btn-primary cp-wallet-add-btn" id="openRealWalletCredit">
            <svg class="cp-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18M7 6V4h12v2M16 15h2"/><path d="M10 13v4m-2-2h4"/></svg>
            <span>Add funds</span>
        </button>
    </div>
    <dialog class="cp-wallet-credit-dialog" id="realWalletCreditDialog" aria-labelledby="realWalletCreditTitle">
        <div class="dialog-head">
            <div><span class="eyebrow">ADMINISTRATOR WALLET ACTION</span><h2 id="realWalletCreditTitle">Add funds to Real Wallet</h2></div>
            <button type="button" class="dialog-close" id="closeRealWalletCredit" aria-label="Close dialog">×</button>
        </div>
        <div class="dialog-body">
            <p class="cp-wallet-credit credit-hint">Enter the amount to credit directly to this client's USD Real Wallet. This action is separate from deposit-request approval. Demo funds are not affected.</p>
            @if($errors->has('real_wallet_credit'))
                <div class="cp-audit-note" role="alert">{{ $errors->first('real_wallet_credit') }}</div>
            @endif
            <form class="credit-form" method="POST" action="{{ route('admin.clients.real-wallet.credit', $user->id) }}" onsubmit="return confirm('Confirm crediting this amount to the client's Real Wallet?');">
                @csrf
                <input type="hidden" name="request_key" value="{{ old('request_key', $walletCreditRequestKey) }}">
                <label>CLIENT
                    <input type="text" value="{{ $user->name }} · {{ $user->email }}" readonly>
                </label>
                <label>AMOUNT (USD)
                    <input type="number" name="amount_usd" min="0.01" max="99999999" step="0.01" value="{{ old('amount_usd') }}" placeholder="0.00" required>
                </label>
                <div class="wide"><button type="submit" class="btn btn-primary cp-wallet-confirm-btn">
                    <svg class="cp-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5"/><path d="M5 17v3h14v-3"/></svg>
                    <span>Confirm and credit Real Wallet</span>
                </button></div>
            </form>
        </div>
    </dialog>
    <script>
        (() => {
            const dialog = document.getElementById('realWalletCreditDialog');
            const open = document.getElementById('openRealWalletCredit');
            const close = document.getElementById('closeRealWalletCredit');
            if (!dialog || !open || !close) return;
            open.addEventListener('click', () => dialog.showModal());
            close.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', event => {
                if (event.target === dialog) dialog.close();
            });
            @if($errors->has('real_wallet_credit') || $errors->any())
                dialog.showModal();
            @endif
        })();
    </script>

    <section class="panel cp-trades">
        <div class="panel-head cp-section-head"><div><div class="cp-section-title"><span class="cp-heading-icon"><svg class="cp-icon" aria-hidden="true"><use href="#i-activity"/></svg></span><div><span class="eyebrow">TRADING PERMISSIONS</span><h2>Trading controls</h2></div></div></div><span class="cp-badge cp-info">ACCOUNT LEVEL</span></div>
        <div style="padding:0 22px 20px">
            <form method="POST" action="{{ route('admin.clients.trading-controls', $user->id) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px">
                @csrf
                <label class="form-field"><span>DEMO ACCOUNT MODE</span><select name="demo_trading_mode" required>
                    <option value="normal" @selected(($user->demo_trading_mode ?? 'normal') === 'normal')>Normal — market simulation</option>
                    <option value="winning" @selected(($user->demo_trading_mode ?? 'normal') === 'winning')>Winning — demo simulation</option>
                    <option value="losing" @selected(($user->demo_trading_mode ?? 'normal') === 'losing')>Losing — demo simulation</option>
                    <option value="blocked" @selected(($user->demo_trading_mode ?? 'normal') === 'blocked')>Blocked — no new trades</option>
                </select></label>
                <label class="form-field"><span>REAL ACCOUNT MODE</span><select name="real_trading_mode" required>
                    <option value="normal" @selected(($user->real_trading_mode ?? 'normal') === 'normal')>Normal — verified market settlement</option>
                    <option value="blocked" @selected(($user->real_trading_mode ?? 'normal') === 'blocked')>Blocked — no new trades</option>
                </select></label>
                <div style="display:flex;align-items:end"><button type="submit" class="btn btn-primary">Save trading controls</button></div>
            </form>
            <p class="cp-audit-note" style="margin:14px 0 0">Demo simulation applies only to demo positions opened after saving. Real positions always settle against verified market prices. Blocking prevents new positions; already-open positions settle normally.</p>
        </div>
    </section>

    <section class="panel cp-ledger"><div class="panel-head cp-section-head"><div><div class="cp-section-title"><span class="cp-heading-icon"><svg class="cp-icon" aria-hidden="true"><use href="#i-wallet"/></svg></span><div><span class="eyebrow">LEDGER ACCOUNTS</span><h2>Wallet balances</h2></div></div></div><span class="cp-badge cp-info">{{ $accounts->count() }} ACCOUNTS</span></div><div class="table-wrap"><table class="data-table"><thead><tr><th>ACCOUNT</th><th>CURRENCY</th><th>NORMAL SIDE</th><th>LEDGER BALANCE</th><th>STATEMENT</th></tr></thead><tbody>
    @forelse($accounts as $account)<tr><td class="cp-cell-main">{{ $account->code }}</td><td>{{ $account->currency }}</td><td><span class="cp-badge cp-neutral">{{ strtoupper($account->normal_side) }}</span></td><td class="cp-amount">@money($account->balance)</td><td><a class="btn btn-secondary cp-statement-link" href="{{ route('admin.clients.wallets.statement', ['client' => $user->id, 'account' => $account->id]) }}"><svg class="cp-icon" aria-hidden="true"><use href="#i-receipt"/></svg>View statement</a></td></tr>@empty<tr><td colspan="5" class="table-empty cp-empty">No ledger accounts provisioned.</td></tr>@endforelse
    </tbody></table></div></section>

    <details class="panel cp-finance cp-collapsible">
        <summary class="panel-head cp-section-head">
            <div><div class="cp-section-title"><span class="cp-heading-icon"><svg class="cp-icon" aria-hidden="true"><use href="#i-receipt"/></svg></span><div><span class="eyebrow">FINANCIAL AUDIT</span><h2>Recent ledger entries</h2></div></div></div>
            <span class="cp-collapse-meta"><span class="cp-badge cp-info">LAST 50 ENTRIES</span><span class="cp-chevron" aria-hidden="true">⌄</span></span>
        </summary>
        <div class="table-wrap"><table class="data-table"><thead><tr><th>DATE</th><th>DESCRIPTION</th><th>ACCOUNT</th><th>ENTRY</th><th>AMOUNT</th><th>REFERENCE</th></tr></thead><tbody>
        @forelse($transactions as $entry)<tr><td>{{ $entry->posted_at }}</td><td class="cp-cell-main">{{ $entry->description }}</td><td>{{ $entry->code }} · {{ $entry->currency }}</td><td><span class="cp-badge {{ $entry->side === 'credit' ? 'cp-good' : 'cp-danger' }}">{{ strtoupper($entry->side) }}</span></td><td class="cp-amount {{ $entry->side === 'credit' ? 'cp-credit' : 'cp-debit' }}">@money($entry->amount)</td><td><small>{{ $entry->idempotency_key }}</small></td></tr>@empty<tr><td colspan="6" class="table-empty cp-empty">No ledger activity found.</td></tr>@endforelse
        </tbody></table></div>
    </details>

    <section class="panel cp-convert"><div class="panel-head cp-section-head"><div><div class="cp-section-title"><span class="cp-heading-icon"><svg class="cp-icon" aria-hidden="true"><use href="#i-repeat"/></svg></span><div><span class="eyebrow">CONVERSION HISTORY</span><h2>Recent simulated conversions</h2></div></div></div><span class="cp-badge cp-info">LATEST {{ $conversions->count() }}</span></div><div class="table-wrap"><table class="data-table"><thead><tr><th>DATE</th><th>FROM</th><th>TO</th><th>RATE</th></tr></thead><tbody>
    @forelse($conversions as $conversion)<tr><td>{{ $conversion->created_at }}</td><td class="cp-amount">@decimal($conversion->amount_in) {{ $conversion->from_currency }}</td><td class="cp-amount cp-credit">@decimal($conversion->amount_out) {{ $conversion->to_currency }}</td><td>@decimal($conversion->source_price) / @decimal($conversion->target_price)</td></tr>@empty<tr><td colspan="4" class="table-empty cp-empty">No conversions found.</td></tr>@endforelse
    </tbody></table></div></section>

    <section class="panel cp-support"><div class="panel-head cp-section-head"><div><div class="cp-section-title"><span class="cp-heading-icon"><svg class="cp-icon" aria-hidden="true"><use href="#i-message"/></svg></span><div><span class="eyebrow">CUSTOMER SUPPORT</span><h2>Recent tickets</h2></div></div></div><span class="cp-badge cp-warn">{{ $tickets->count() }} RECENT TICKETS</span></div><div class="table-wrap"><table class="data-table"><thead><tr><th>SUBJECT</th><th>CATEGORY</th><th>STATUS</th><th>LAST MESSAGE</th></tr></thead><tbody>
    @forelse($tickets as $ticket)@php($ticketStatus = strtolower((string) $ticket->status))<tr><td class="cp-cell-main">{{ $ticket->subject }}</td><td>{{ $ticket->category }}</td><td><span class="cp-status {{ $ticketStatus }}">{{ strtoupper($ticketStatus) }}</span></td><td>{{ $ticket->last_message_at }}</td></tr>@empty<tr><td colspan="4" class="table-empty cp-empty">No support tickets found.</td></tr>@endforelse
    </tbody></table></div></section>

    <section class="panel cp-security"><div class="panel-head cp-section-head"><div><div class="cp-section-title"><span class="cp-heading-icon"><svg class="cp-icon" aria-hidden="true"><use href="#i-shield"/></svg></span><div><span class="eyebrow">SECURITY HISTORY</span><h2>Recent login events</h2></div></div></div><span class="cp-badge cp-danger">{{ $loginEvents->count() }} RECENT EVENTS</span></div><div class="table-wrap"><table class="data-table"><thead><tr><th>EVENT</th><th>IP ADDRESS</th><th>USER AGENT</th><th>DATE</th></tr></thead><tbody>
    @forelse($loginEvents as $event)<tr><td><span class="cp-badge cp-neutral">{{ strtoupper($event->event_type ?? 'LOGIN') }}</span></td><td class="cp-cell-main">{{ $event->ip_address ?? '—' }}</td><td><small>{{ $event->user_agent ?? '—' }}</small></td><td>{{ $event->created_at }}</td></tr>@empty<tr><td colspan="4" class="table-empty cp-empty">No login events found.</td></tr>@endforelse
    </tbody></table></div></section>
</div>
@endsection
