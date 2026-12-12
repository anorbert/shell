@extends('layouts.app')
@section('title', 'AI-Powered Investment')
@section('eyebrow', 'CAPITAL OPPORTUNITIES')
@section('heading', 'AI-Powered Investment')

@push('styles')
<style>
.invest-page{display:grid;gap:20px;color:var(--text,#e9edf7)}.invest-intro{padding:20px 22px;border:1px solid var(--line,#263247);border-radius:16px;background:linear-gradient(115deg,rgba(201,145,10,.12),rgba(16,26,43,.8))}.invest-intro{position:relative;overflow:hidden}.invest-intro-kicker{display:flex;align-items:center;gap:8px;margin-bottom:9px;color:#d9b65f;font-size:9px;font-weight:900;letter-spacing:.16em}.invest-intro-mark{display:grid;place-items:center;width:22px;height:22px;border:1px solid rgba(212,168,67,.35);border-radius:7px;background:rgba(212,168,67,.1);font-size:13px}.invest-intro h2{margin:0 0 7px;font-size:22px;letter-spacing:-.025em}.invest-intro p{margin:0;color:var(--muted,#91a0b5);font-size:12px;line-height:1.7}.invest-warning{margin-top:12px;padding:11px 13px;border:1px solid rgba(224,174,75,.25);border-radius:10px;color:#e6c681;background:rgba(201,145,10,.07);font-size:11px;line-height:1.6}.invest-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.invest-card{--tier:#d4a843;--tier-rgb:212,168,67;position:relative;isolation:isolate;min-width:0;overflow:hidden;padding:20px;border:1px solid rgba(var(--tier-rgb),.32);border-radius:18px;background:linear-gradient(155deg,rgba(var(--tier-rgb),.105),rgba(16,26,43,.98) 42%);box-shadow:0 12px 28px rgba(0,0,0,.16);transition:transform .22s ease,border-color .22s ease,box-shadow .22s ease}.invest-card:before{content:"";position:absolute;z-index:-1;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,transparent,var(--tier),transparent)}.invest-card:after{content:"";position:absolute;z-index:-1;width:150px;height:150px;right:-70px;top:-70px;border-radius:50%;background:rgba(var(--tier-rgb),.09);filter:blur(4px)}.invest-card:hover{transform:translateY(-4px);border-color:rgba(var(--tier-rgb),.7);box-shadow:0 18px 36px rgba(0,0,0,.25)}.invest-card.tier-starter{--tier:#60a5fa;--tier-rgb:96,165,250}.invest-card.tier-silver{--tier:#cbd5e1;--tier-rgb:203,213,225}.invest-card.tier-gold{--tier:#f5c451;--tier-rgb:245,196,81}.invest-card.tier-diamond{--tier:#67d9ed;--tier-rgb:103,217,237}.invest-card.tier-platinum{--tier:#b9a7ff;--tier-rgb:185,167,255}.invest-card.tier-vip{--tier:#f0a7d0;--tier-rgb:240,167,208}.invest-card-top{display:flex;justify-content:space-between;align-items:center;gap:8px}.invest-card-identity{display:flex;align-items:center;gap:11px;min-width:0}.invest-icon{display:grid;place-items:center;width:43px;height:43px;flex:0 0 43px;border:1px solid rgba(var(--tier-rgb),.38);border-radius:13px;background:rgba(var(--tier-rgb),.12);color:var(--tier)}.invest-icon svg{width:22px;height:22px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}.invest-card h3{margin:0;font-size:17px;font-weight:850;letter-spacing:-.02em}.invest-tier-caption{margin-top:3px;color:var(--muted,#91a0b5);font-size:9px;font-weight:800;letter-spacing:.11em;text-transform:uppercase}.invest-days{padding:6px 9px;border:1px solid rgba(var(--tier-rgb),.28);border-radius:30px;background:rgba(var(--tier-rgb),.09);color:var(--tier);font-size:9px;font-weight:900;white-space:nowrap}.invest-roi{margin:19px 0 4px;color:var(--tier);font-size:29px;font-weight:900;letter-spacing:-.045em}.invest-card .invest-label{font-size:9px}.invest-card .invest-range{font-size:15px}.invest-card .invest-btn{border-color:rgba(var(--tier-rgb),.8);background:linear-gradient(115deg,var(--tier),rgba(var(--tier-rgb),.72));box-shadow:0 5px 14px rgba(var(--tier-rgb),.12)}.invest-card .invest-btn:hover{filter:brightness(1.08)}.invest-label{color:var(--muted,#91a0b5);font-size:9px;font-weight:800;letter-spacing:.1em}.invest-range{margin-top:5px;font-size:14px;font-weight:750}.invest-term{margin-top:8px;color:#c9d4e4;font-size:10px;line-height:1.5}.invest-card-example{margin-top:12px;padding:9px 11px;border:1px solid rgba(103,214,162,.18);border-radius:9px;background:rgba(34,197,94,.04);color:var(--muted,#91a0b5);font-size:9px;line-height:1.5}.invest-card-example strong{color:#f1d28e;font-size:12px;font-weight:850}.invest-estimate{display:grid;gap:10px;padding:14px;border:1px solid rgba(103,214,162,.24);border-radius:11px;background:rgba(34,197,94,.055)}.invest-estimate-title{font-size:10px;font-weight:850;letter-spacing:.09em;color:#a8b8ca}.invest-estimate-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px}.invest-estimate-item{min-width:0}.invest-estimate-item span{display:block;color:var(--muted,#91a0b5);font-size:9px;line-height:1.5}.invest-estimate-item strong{display:block;margin-top:3px;color:#67d6a2;font-size:16px;font-weight:850;overflow-wrap:anywhere}.invest-estimate-total{padding-top:9px;border-top:1px solid rgba(148,163,184,.18)}.invest-estimate-total strong{font-size:20px;color:#f1d28e}.invest-btn{display:inline-flex;justify-content:center;align-items:center;width:100%;margin-top:17px;border:1px solid #b58a37;border-radius:8px;padding:11px 13px;background:linear-gradient(120deg,#d2a94f,#98702b);color:#111827;font-size:11px;font-weight:850;cursor:pointer}.invest-panel{overflow:hidden;border:1px solid var(--line,#263247);border-radius:15px;background:var(--panel,#101a2b)}.invest-panel-head{padding:17px 19px;border-bottom:1px solid var(--line,#263247)}.invest-panel-head h2{margin:0;font-size:15px}.invest-table-wrap{overflow-x:auto}.invest-table{width:100%;min-width:1100px;border-collapse:collapse}.invest-table th,.invest-table td{padding:13px 15px;border-bottom:1px solid var(--line,#263247);text-align:left;font-size:11px}.invest-table th{color:var(--muted,#91a0b5);font-size:9px;letter-spacing:.1em}.invest-status{display:inline-flex;padding:5px 8px;border-radius:20px;background:rgba(148,163,184,.1);color:#bdc8d7;font-size:9px;font-weight:800;text-transform:uppercase}.invest-status.pending{color:#edc36b;background:rgba(245,158,11,.12)}.invest-status.accepted,.invest-status.confirmed{color:#67d6a2;background:rgba(34,197,94,.12)}.invest-status.rejected{color:#f28b8b;background:rgba(239,68,68,.12)}.invest-empty{padding:22px;text-align:center;color:var(--muted,#91a0b5);font-size:12px}.invest-flash{padding:12px 14px;border:1px solid rgba(34,197,94,.25);border-radius:10px;color:#7cdaa9;font-size:12px}.invest-error{padding:11px 13px;border:1px solid rgba(239,68,68,.25);border-radius:9px;color:#ff929c;font-size:11px}.invest-modal{position:fixed;inset:0;z-index:10000;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(3,8,18,.78);backdrop-filter:blur(5px)}.invest-modal.is-open{display:flex}.invest-modal-dialog{position:relative;width:min(100%,490px);max-height:min(88vh,760px);overflow-y:auto;padding:22px;border:1px solid #34445a;border-radius:16px;background:#101a2b;box-shadow:0 24px 80px rgba(0,0,0,.5)}.invest-modal-head{display:flex;justify-content:space-between;align-items:flex-start;gap:15px;margin-bottom:17px}.invest-modal-head h2{margin:0;font-size:18px}.invest-modal-subtitle{margin-top:5px;color:var(--muted,#91a0b5);font-size:11px;line-height:1.5}.invest-modal-close{width:34px;height:34px;flex:0 0 34px;border:1px solid var(--line,#34445a);border-radius:9px;background:#0b1423;color:#e9edf7;font-size:20px;cursor:pointer}.invest-form{display:grid;gap:12px}.invest-form label{display:grid;gap:6px;color:var(--muted,#91a0b5);font-size:10px;font-weight:700}.invest-form input:not([type=checkbox]),.invest-form textarea{width:100%;min-width:0;padding:11px 12px;border:1px solid var(--line,#34445a);border-radius:8px;background:#0b1423;color:var(--text,#e9edf7);font:inherit;font-size:12px}.invest-form textarea{min-height:75px;resize:vertical}.invest-check{display:flex!important;grid-template-columns:15px 1fr;align-items:start;gap:8px!important;line-height:1.5;font-weight:500!important}.invest-check input{width:14px;margin-top:2px}.invest-form .invest-btn{margin-top:3px}.invest-btn:disabled{opacity:.45;cursor:not-allowed}.invest-crypto-section{display:grid;gap:9px;padding:12px;border:1px solid rgba(105,184,230,.22);border-radius:11px;background:rgba(39,103,145,.06)}.invest-crypto-method{padding:10px;border:1px solid #34445a;border-radius:8px;background:#0b1423;color:#e9edf7;font-size:11px;cursor:pointer}.invest-crypto-method.is-selected{border-color:#69b8e6;background:rgba(39,103,145,.2)}.invest-crypto-details{display:grid;gap:10px;padding-top:10px;border-top:1px solid #34445a}.invest-crypto-address-layout{display:grid;grid-template-columns:110px minmax(0,1fr);gap:10px}.invest-crypto-qr{display:grid;place-items:center;gap:5px;padding:8px;background:#fff;color:#43546a;border-radius:8px}.invest-crypto-qr>div{width:96px;height:96px;display:grid;place-items:center}.invest-crypto-qr small{font-size:9px}.invest-crypto-address-layout code,.invest-crypto-details code{display:block;margin:6px 0;overflow-wrap:anywhere;font-size:10px;color:#e9edf7}.invest-crypto-address-layout button{padding:7px 9px;border:1px solid #40536d;border-radius:7px;background:#172337;color:#dce7f4;font-size:9px}.invest-crypto-details>div[data-invest-memo-wrap],.invest-crypto-details>div[data-invest-instructions]{padding:9px;border:1px solid #34445a;border-radius:8px;background:rgba(105,184,230,.07);font-size:10px;white-space:pre-line}.invest-crypto-details label{display:grid;gap:6px;color:var(--muted,#91a0b5);font-size:10px;font-weight:700}.invest-crypto-details input[type=file]{font-size:10px;padding:8px}.invest-proof-preview{display:grid;gap:7px;margin-top:8px;padding:9px;border:1px solid rgba(105,184,230,.25);border-radius:9px;background:rgba(39,103,145,.07)}.invest-proof-preview[hidden]{display:none}.invest-proof-preview img{display:block;width:auto;max-width:min(100%,260px);max-height:150px;object-fit:contain;object-position:left center;border-radius:6px;background:#080f1b}.invest-proof-preview{justify-items:start}.invest-proof-preview span{max-width:100%}.invest-proof-preview span{color:#91a0b5;font-size:9px;overflow-wrap:anywhere}.invest-crypto-details label small{font-size:9px;line-height:1.5;color:#91a0b5;font-weight:500}.invest-crypto-details input{width:100%;padding:11px 12px;border:1px solid #34445a;border-radius:8px;background:#0b1423;color:#e9edf7;font-size:12px}@media(max-width:480px){.invest-crypto-address-layout{grid-template-columns:1fr}.invest-crypto-qr{grid-template-columns:96px 1fr;justify-items:start}}.invest-modal-note{padding:10px 12px;border:1px solid rgba(224,174,75,.2);border-radius:8px;color:#d9c18e;background:rgba(201,145,10,.06);font-size:10px;line-height:1.55}@media(max-width:950px){.invest-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:620px){.invest-grid{grid-template-columns:1fr}.invest-intro{padding:17px}.invest-card{padding:16px}.invest-modal{padding:10px;align-items:flex-end}.invest-modal-dialog{max-height:90vh;padding:18px;border-radius:16px 16px 10px 10px}}

/* Compact, aligned investment return calculator */
.invest-estimate{gap:12px;padding:15px;border-color:rgba(103,214,162,.22);background:linear-gradient(145deg,rgba(34,197,94,.065),rgba(11,20,35,.55))}
.invest-estimate-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;cursor:pointer;list-style:none}
.invest-estimate-heading::-webkit-details-marker{display:none}
.invest-estimate-heading::marker{content:""}
.invest-estimate-summary-right{display:flex;align-items:center;gap:9px}
.invest-estimate-chevron{display:grid;place-items:center;width:22px;height:22px;border:1px solid rgba(148,163,184,.2);border-radius:7px;color:#a8b8ca;font-size:15px;line-height:1;transition:transform .18s ease}
.invest-estimate[open] .invest-estimate-chevron{transform:rotate(180deg)}
.invest-estimate-content{display:grid;gap:12px;padding-top:2px}
.invest-estimate:not([open]){padding-top:13px;padding-bottom:13px}
.invest-estimate-heading:focus-visible{outline:2px solid #d4a843;outline-offset:4px;border-radius:5px}
.invest-estimate-title{color:#dce7f4;font-size:11px;font-weight:900;letter-spacing:.11em}
.invest-estimate-frequency{flex:0 0 auto;padding:5px 8px;border:1px solid rgba(103,214,162,.2);border-radius:20px;background:rgba(34,197,94,.07);color:#8ee0b6;font-size:9px;font-weight:800}
.invest-estimate-grid{gap:10px}
.invest-estimate-item{padding:10px 11px;border:1px solid rgba(148,163,184,.13);border-radius:9px;background:rgba(8,15,27,.45)}
.invest-estimate-item span{font-size:9px}
.invest-estimate-item strong{font-size:19px;line-height:1.25}
.invest-estimate-summary{display:grid;gap:0;border:1px solid rgba(148,163,184,.16);border-radius:9px;overflow:hidden;background:rgba(8,15,27,.42)}
.invest-estimate-summary-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 12px}
.invest-estimate-summary-row+.invest-estimate-summary-row{border-top:1px solid rgba(148,163,184,.14)}
.invest-estimate-summary-row>span{color:#a8b8ca;font-size:10px;font-weight:700}
.invest-estimate-summary-row>strong{color:#67d6a2;font-size:13px;font-weight:850;text-align:right;overflow-wrap:anywhere}
.invest-estimate-maturity{background:rgba(201,145,10,.055)}
.invest-estimate-maturity>strong{color:#f1d28e;font-size:17px}
.invest-estimate-maturity small{display:block;margin-top:3px;color:var(--muted,#91a0b5);font-size:9px;font-weight:500}
.invest-estimate-note{margin:0;color:var(--muted,#91a0b5);font-size:9px;line-height:1.55}
@media(max-width:420px){.invest-estimate{padding:12px}.invest-estimate-item{padding:9px}.invest-estimate-item strong{font-size:16px}.invest-estimate-summary-row{align-items:flex-start;flex-direction:column;gap:5px}.invest-estimate-summary-row>strong{text-align:left}}

.invest-model-panel{display:grid;gap:13px;padding:19px;border:1px solid rgba(212,168,67,.27);border-radius:15px;background:linear-gradient(125deg,rgba(201,145,10,.09),rgba(16,26,43,.88) 55%)}
.invest-model-top{display:flex;align-items:center;gap:11px}.invest-model-toggle{cursor:pointer;list-style:none}.invest-model-toggle::-webkit-details-marker{display:none}.invest-model-toggle::marker{content:""}.invest-model-chevron{display:grid;place-items:center;flex:0 0 28px;width:28px;height:28px;margin-left:auto;border:1px solid rgba(212,168,67,.25);border-radius:8px;color:#e5bd63;font-size:19px;line-height:1;transition:transform .18s ease}.invest-model-panel[open] .invest-model-chevron{transform:rotate(180deg)}.invest-model-toggle:focus-visible{outline:2px solid #d4a843;outline-offset:5px;border-radius:7px}.invest-model-panel:not([open]){gap:0}.invest-model-panel:not([open]) .invest-model-toggle{min-height:38px}.invest-model-mark{display:grid;place-items:center;flex:0 0 38px;height:38px;border:1px solid rgba(212,168,67,.3);border-radius:11px;background:rgba(212,168,67,.12);color:#e8c36c;font-size:20px}
.invest-model-top h2{margin:3px 0 0;font-size:17px;letter-spacing:-.02em}.invest-model-panel>p{margin:0;color:var(--muted,#91a0b5);font-size:11px;line-height:1.65}
.invest-model-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px}
.invest-model-steps>div{display:grid;gap:5px;align-content:start;min-width:0;padding:11px;border:1px solid rgba(148,163,184,.13);border-radius:10px;background:rgba(7,15,27,.45)}
.invest-model-steps strong{color:#e5bd63;font-size:10px;letter-spacing:.08em}.invest-model-steps span{font-size:11px;font-weight:800}.invest-model-steps small{color:var(--muted,#91a0b5);font-size:9px;line-height:1.5}
.invest-model-panel .invest-model-note{font-size:9px}.invest-model-manual{justify-self:start;color:#e5bd63;font-size:10px;font-weight:800;text-decoration:none}.invest-model-manual:hover{text-decoration:underline}
@media(max-width:760px){.invest-model-steps{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:420px){.invest-model-panel{padding:14px}.invest-model-top h2{font-size:15px}.invest-model-steps{gap:7px}.invest-model-steps>div{padding:9px}}

</style>
@endpush

@php
    $formatInvestmentNumber = static fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
@endphp

@section('content')
<div class="invest-page">
    @if(session('status'))<div class="invest-flash">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="invest-error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <section class="invest-intro">
        <h2>AI Investment Plans</h2>
        <p>Choose a plan for an AI-managed trading strategy. Review its investment range, duration, profit schedule and agreed return terms before submitting your application for administrative review.</p>
    </section>
    <details class="invest-model-panel">
        <summary class="invest-model-top invest-model-toggle">
            <span class="invest-model-mark" aria-hidden="true">✦</span>
            <div><span class="eyebrow">HOW THE SERVICE WORKS</span><h2>AI-managed trading. Clear plan terms.</h2></div>
            <span class="invest-model-chevron" aria-hidden="true">⌄</span>
        </summary>
        <p>AI manages trading according to the strategy and terms of your approved investment plan. Before you proceed, the plan sets out your investment amount, duration, profit schedule and agreed fixed return.</p>
        <div class="invest-model-steps">
            <div><strong>01</strong><span>Choose a plan</span><small>Review the amount range and duration.</small></div>
            <div><strong>02</strong><span>Submit your application</span><small>Provide the requested details and payment evidence.</small></div>
            <div><strong>03</strong><span>AI-managed execution</span><small>AI carries out trading according to the approved plan's strategy.</small></div>
            <div><strong>04</strong><span>Plan settlement</span><small>Payments follow the approved plan and agreement.</small></div>
        </div>
        <p class="invest-model-note">The exact amount, applicable return, payment dates, duration, approval status and withdrawal conditions are governed by the approved plan and investment agreement. Review these terms before submitting an application.</p>
        <a href="{{ route('trading.index') }}" class="invest-model-manual">Prefer to make your own trading decisions? Explore Manual Trading <span aria-hidden="true">→</span></a>
    </details>

    @php
        $activeInvestment = $investments->where('status', 'active')->sortByDesc('activated_at')->first();
        $hasActivePlan = $activeInvestment !== null;
        $hasPendingUpgrade = $upgradeRequests->contains(fn ($upgrade) => in_array($upgrade->status, ['pending', 'awaiting_funding', 'awaiting_review'], true));
    @endphp
    @if($packages->isNotEmpty())
    <div class="invest-grid">
        @foreach($packages as $package)
        <article class="invest-card tier-{{ \Illuminate\Support\Str::contains(strtolower($package->name), 'vip') ? 'vip' : \Illuminate\Support\Str::slug($package->name) }}">
            <div class="invest-card-top">
                <div class="invest-card-identity">
                    <span class="invest-icon" aria-hidden="true">
                        @if(\Illuminate\Support\Str::contains(strtolower($package->name), 'starter'))
                            <svg viewBox="0 0 24 24"><path d="m13 2-9 12h7l-1 8 10-13h-7z"/></svg>
                        @elseif(\Illuminate\Support\Str::contains(strtolower($package->name), 'silver'))
                            <svg viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg>
                        @elseif(\Illuminate\Support\Str::contains(strtolower($package->name), 'gold'))
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="m8.2 13-1 8 4.8-2.5 4.8 2.5-1-8"/></svg>
                        @elseif(\Illuminate\Support\Str::contains(strtolower($package->name), 'diamond'))
                            <svg viewBox="0 0 24 24"><path d="M6 3h12l4 6-10 12L2 9l4-6Z"/><path d="M2 9h20M6 3l3 6 3 12 3-12 3-6"/></svg>
                        @elseif(\Illuminate\Support\Str::contains(strtolower($package->name), 'platinum'))
                            <svg viewBox="0 0 24 24"><path d="m3 8 5 4 4-8 4 8 5-4-2 12H5L3 8Z"/><path d="M5 17h14"/></svg>
                        @else
                            <svg viewBox="0 0 24 24"><path d="m12 2 2.4 6.1L21 10l-6.6 1.9L12 18l-2.4-6.1L3 10l6.6-1.9L12 2Z"/><path d="m19 15 1.2 2.8L23 19l-2.8 1.2L19 23l-1.2-2.8L15 19l2.8-1.2L19 15Z"/></svg>
                        @endif
                    </span>
                    <div><h3>{{ $package->name }}</h3><div class="invest-tier-caption">Investment tier</div></div>
                </div>
                <span class="invest-days">LOCK {{ $package->duration_days }}D</span>
            </div>
            <div class="invest-roi">{{ ($formatInvestmentNumber)($package->roi_min_percent) }}%–{{ ($formatInvestmentNumber)($package->roi_max_percent) }}%</div>
            <div class="invest-label">ROI EVERY {{ $package->profit_period_days }} DAYS</div>
            <div style="margin-top:15px"><div class="invest-label">INVESTMENT RANGE</div><div class="invest-range">$ {{ ($formatInvestmentNumber)($package->min_amount_usd) }} – $ {{ ($formatInvestmentNumber)($package->max_amount_usd) }}</div></div>
            <div class="invest-card-example">Estimated profit every {{ $package->profit_period_days }} days at minimum investment: <strong data-card-period-profit>—</strong></div>
            @if(!$hasActivePlan)
                <button class="invest-btn" type="button" data-invest-open="invest-modal-{{ $package->id }}">Apply Now</button>
            @elseif((int) $package->id === (int) $activeInvestment->package_id)
                <div class="invest-plan-current"><span class="invest-plan-current-dot"></span> Current plan</div>
            @elseif((int) $package->sort_order > (int) $activeInvestment->package_sort_order)
                <button class="invest-btn invest-btn-upgrade" type="button" data-invest-open="upgrade-modal-{{ $package->id }}" {{ $hasPendingUpgrade ? 'disabled' : '' }}>{{ $hasPendingUpgrade ? 'Upgrade pending' : 'Upgrade' }}</button>
            @else
                <button class="invest-btn invest-btn-muted" type="button" disabled>Lower than current plan</button>
            @endif
        </article>

        @if($hasActivePlan && (int) $package->sort_order > (int) $activeInvestment->package_sort_order)
        <div class="invest-modal" id="upgrade-modal-{{ $package->id }}" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="upgrade-modal-title-{{ $package->id }}">
            <div class="invest-modal-dialog" role="document">
                <div class="invest-modal-head">
                    <div><h2 id="upgrade-modal-title-{{ $package->id }}">Upgrade to {{ $package->name }}</h2>
                        <div class="invest-modal-subtitle">Current plan: {{ $activeInvestment->package_name }} · Investment #{{ $activeInvestment->id }}</div>
                    </div>
                    <button class="invest-modal-close" type="button" data-invest-close aria-label="Close upgrade form">&times;</button>
                </div>
                <div class="invest-upgrade-summary">
                    <div><span>Current principal</span><strong>USD {{ ($formatInvestmentNumber)($activeInvestment->principal_amount) }}</strong></div>
                    <div><span>REAL Wallet available</span><strong>USD {{ ($formatInvestmentNumber)($realWalletBalance) }}</strong></div>
                    <p>The upgrade adds only the difference between your current principal and the new target. Your existing investment record and paid profits remain intact.</p>
                </div>
                <form method="POST" enctype="multipart/form-data" action="{{ route('investments.upgrade', $activeInvestment->id) }}" class="invest-upgrade-form">
                    @csrf
                    <select name="package_id" required hidden>
                        <option value="{{ $package->id }}" data-min="{{ $package->min_amount_usd }}" data-max="{{ $package->max_amount_usd }}" data-roi="{{ $package->roi_max_percent }}" selected>{{ $package->name }}</option>
                    </select>
                    <label>New total principal (USD)
                        <input name="target_principal" type="number" min="{{ max((float) $package->min_amount_usd, (float) $activeInvestment->principal_amount + 0.01) }}" max="{{ $package->max_amount_usd }}" step="0.01" data-current="{{ $activeInvestment->principal_amount }}" value="{{ max((float) $package->min_amount_usd, (float) $activeInvestment->principal_amount + 0.01) }}" required>
                        <small>Package range: USD {{ ($formatInvestmentNumber)($package->min_amount_usd) }} – {{ ($formatInvestmentNumber)($package->max_amount_usd) }}</small>
                    </label>
                    <div class="invest-upgrade-calculation">The upgrade difference and funding split will be calculated here.</div>
                    <div class="invest-upgrade-crypto" data-upgrade-crypto hidden>
                        <strong>Pay crypto remainder</strong>
                        <div class="invest-upgrade-networks">
                            @forelse($depositMethods as $upgradeMethod)
                                <button type="button" class="invest-crypto-method" data-invest-crypto-method data-method-id="{{ $upgradeMethod->id }}" data-asset="{{ $upgradeMethod->asset }}" data-network="{{ $upgradeMethod->network }}" data-address="{{ $upgradeMethod->wallet_address }}" data-memo-label="{{ $upgradeMethod->memo_label }}" data-memo="{{ $upgradeMethod->memo_value }}" data-instructions="{{ $upgradeMethod->instructions }}">{{ strtoupper($upgradeMethod->asset) }} · {{ $upgradeMethod->network }}</button>
                            @empty
                                <div class="invest-modal-note">Crypto deposits are currently unavailable. You cannot submit this upgrade until a deposit method is enabled or your REAL Wallet covers the full difference.</div>
                            @endforelse
                        </div>
                        <input type="hidden" name="method_id" value="" data-invest-method-id>
                        <div class="invest-crypto-details" data-invest-crypto-details hidden>
                            <div><strong data-invest-asset></strong> · <span data-invest-network></span></div>
                            <div class="invest-crypto-address-layout">
                                <div class="invest-crypto-qr"><div data-invest-qr></div><small>Scan to pay</small></div>
                                <div><strong>Deposit address</strong><code data-invest-address></code><button type="button" data-invest-copy>Copy address</button></div>
                            </div>
                            <div data-invest-memo-wrap hidden><strong data-invest-memo-label></strong><code data-invest-memo></code></div>
                            <div data-invest-instructions hidden></div>
                            <label>Crypto amount sent
                                <input name="asset_amount" type="number" min="0.00000001" step="0.00000001" data-upgrade-asset disabled>
                            </label>
                            <label>Payment screenshot
                                <input name="payment_screenshot" type="file" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-invest-proof-input disabled>
                                <small>Upload proof of the completed transfer.</small>
                            </label>
                            <div class="invest-proof-preview" data-invest-proof-preview hidden><img data-invest-proof-image alt="Payment screenshot preview"><span data-invest-proof-name></span></div>
                        </div>
                    </div>
                    <div class="invest-modal-note">New ROI: {{ ($formatInvestmentNumber)($package->roi_max_percent) }}% per period. Applies to future unpaid profits.</div>
                    <label class="invest-check"><input type="checkbox" name="terms_accepted" value="1" required><span>I accept the new package terms.</span></label>
                    <button type="submit" class="invest-btn">Confirm upgrade</button>
                </form>
            </div>
        </div>
        @endif

        <div class="invest-modal" id="invest-modal-{{ $package->id }}" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="invest-modal-title-{{ $package->id }}">
            <div class="invest-modal-dialog" role="document">
                <div class="invest-modal-head">
                    <div><h2 id="invest-modal-title-{{ $package->id }}">Apply for {{ $package->name }}</h2><div class="invest-modal-subtitle">Lock: {{ $package->duration_days }} days · Profit every {{ $package->profit_period_days }} days · ROI: {{ ($formatInvestmentNumber)($package->roi_min_percent) }}%–{{ ($formatInvestmentNumber)($package->roi_max_percent) }}%</div></div>
                    <button class="invest-modal-close" type="button" data-invest-close aria-label="Close application form">&times;</button>
                </div>
                <form class="invest-form" method="POST" enctype="multipart/form-data" action="{{ route('investments.applications.store') }}">
                    @csrf
                    <input type="hidden" name="package_id" value="{{ $package->id }}">
                    <label>Requested amount (USD)
                        <input class="invest-amount-input" type="number" name="amount_usd" min="{{ $package->min_amount_usd }}" max="{{ $package->max_amount_usd }}" step="0.01" value="{{ old('package_id') == $package->id ? old('amount_usd') : '' }}" placeholder="{{ number_format((float)$package->min_amount_usd,2,'.','') }}" data-min-roi="{{ $package->roi_min_percent }}" data-max-roi="{{ $package->roi_max_percent }}" data-min-amount="{{ $package->min_amount_usd }}" data-max-amount="{{ $package->max_amount_usd }}" data-duration="{{ $package->duration_days }}" data-profit-days="{{ $package->profit_period_days }}" data-period-count="{{ intdiv((int)$package->duration_days, max(1, (int)$package->profit_period_days)) }}" required>
                    </label>
                    <details class="invest-estimate">
                        <summary class="invest-estimate-heading">
                            <span class="invest-estimate-title">PROJECTED RETURNS</span>
                            <span class="invest-estimate-summary-right">
                                <span class="invest-estimate-frequency">Every {{ $package->profit_period_days }} {{ (int) $package->profit_period_days === 1 ? 'day' : 'days' }}</span>
                                <span class="invest-estimate-chevron" aria-hidden="true">⌄</span>
                            </span>
                        </summary>
                        <div class="invest-estimate-content">
                        <div class="invest-estimate-grid">
                            <div class="invest-estimate-item"><span>Minimum rate</span><strong data-profit-min>—</strong></div>
                            <div class="invest-estimate-item"><span>Maximum rate</span><strong data-profit-max>—</strong></div>
                        </div>
                        <div class="invest-estimate-summary">
                            <div class="invest-estimate-summary-row"><span>Total profit · {{ $package->duration_days }} days</span><strong data-total-range>Enter an amount within the package range</strong></div>
                            <div class="invest-estimate-summary-row invest-estimate-maturity"><span>Total at maturity <small>Principal + profit</small></span><strong data-maturity-range>—</strong></div>
                        </div>
                        <p class="invest-estimate-note">Estimates only. The administrator confirms your rate at activation. Profit is calculated on your original investment; the final profit and principal are paid together at maturity.</p>
                        </div>
                    </details>
                    <input type="hidden" name="method_id" value="" data-invest-method-id>
                    <div class="invest-crypto-section">
                        <strong>Choose crypto deposit network</strong>
                        @forelse($depositMethods as $method)
                            <button type="button" class="invest-crypto-method" data-invest-crypto-method data-method-id="{{ $method->id }}" data-asset="{{ $method->asset }}" data-network="{{ $method->network }}" data-address="{{ $method->wallet_address }}" data-memo-label="{{ $method->memo_label }}" data-memo="{{ $method->memo_value }}" data-instructions="{{ $method->instructions }}">{{ strtoupper($method->asset) }} · {{ $method->network }}</button>
                        @empty <div class="invest-modal-note">No crypto deposit networks are currently enabled.</div> @endforelse
                        <div class="invest-crypto-details" data-invest-crypto-details hidden>
                            <div><strong data-invest-asset></strong> · <span data-invest-network></span></div>
                            <div class="invest-crypto-address-layout"><div class="invest-crypto-qr"><div data-invest-qr></div><small>Scan to pay</small></div><div><strong>Receiving address</strong><code data-invest-address></code><button type="button" data-invest-copy>Copy address</button></div></div>
                            <div data-invest-memo-wrap hidden><strong data-invest-memo-label></strong><code data-invest-memo></code></div>
                            <div data-invest-instructions hidden></div>
                            <label>Stablecoin amount sent<input name="asset_amount" type="number" min="0.00000001" step="0.00000001" disabled required></label>
                            <label>Payment screenshot<input name="payment_screenshot" type="file" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-invest-proof-input disabled required><small>Upload a clear screenshot showing the completed transfer, amount, asset and destination.</small></label><div class="invest-proof-preview" data-invest-proof-preview hidden><img data-invest-proof-image alt="Selected payment screenshot preview"><span data-invest-proof-name></span></div>
                        </div>
                    </div>
                    <label class="invest-check"><input type="checkbox" name="terms_accepted" value="1" required {{ old('package_id') == $package->id && old('terms_accepted') ? 'checked' : '' }}><span>I understand the deposit remains pending until the payment screenshot and transfer are verified.</span></label>
                    <div class="invest-modal-note">Your crypto transfer is submitted for investment-deposit verification.</div>
                    <button class="invest-btn" type="submit" disabled>Submit investment deposit</button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
    @else
        <section class="invest-panel"><div class="invest-empty">There are currently no investment packages open for applications.</div></section>
    @endif


    <style>
.invest-plan-current{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;margin-top:17px;padding:11px 13px;border:1px solid rgba(103,214,162,.28);border-radius:8px;background:rgba(34,197,94,.08);color:#8ee0b6;font-size:11px;font-weight:850}
.invest-plan-current-dot{width:7px;height:7px;border-radius:50%;background:#67d6a2;box-shadow:0 0 0 4px rgba(103,214,162,.12)}
.invest-btn-upgrade{background:linear-gradient(115deg,#d5ad58,#a77a2c);color:#111827}
.invest-btn-muted{border-color:rgba(148,163,184,.18)!important;background:rgba(148,163,184,.08)!important;color:#8190a5!important;box-shadow:none!important;cursor:not-allowed}
.invest-upgrade-summary{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-bottom:15px}
.invest-upgrade-summary>div{padding:12px;border:1px solid rgba(148,163,184,.14);border-radius:9px;background:rgba(7,15,27,.5)}
.invest-upgrade-summary span{display:block;color:var(--muted,#91a0b5);font-size:9px;font-weight:700}
.invest-upgrade-summary strong{display:block;margin-top:5px;color:#e8c36c;font-size:15px}
.invest-upgrade-summary p{grid-column:1/-1;margin:0;color:var(--muted,#91a0b5);font-size:10px;line-height:1.6}
.invest-upgrade-form{display:grid;gap:11px}
.invest-upgrade-form label{display:grid;gap:6px;color:var(--muted,#91a0b5);font-size:10px;font-weight:750}
.invest-upgrade-form input:not([type=checkbox]),.invest-upgrade-form select{width:100%;min-width:0;padding:11px 12px;border:1px solid var(--line,#34445a);border-radius:8px;background:#0b1423;color:#e9edf7;font:inherit;font-size:12px}
.invest-upgrade-form small,.invest-upgrade-calculation{font-size:10px;line-height:1.55;color:var(--muted,#91a0b5)}
.invest-upgrade-calculation{padding:11px 12px;border:1px solid rgba(212,168,67,.2);border-radius:9px;background:rgba(201,145,10,.07);color:#e5c77f}
.invest-upgrade-form .invest-btn{margin-top:2px}
.invest-upgrade-crypto{display:grid;gap:9px;padding:12px;border:1px solid rgba(105,184,230,.22);border-radius:11px;background:rgba(39,103,145,.06)}
.invest-upgrade-crypto[hidden]{display:none}
.invest-upgrade-networks{display:flex;flex-wrap:wrap;gap:8px}
.invest-upgrade-crypto .invest-crypto-details{margin-top:2px}
.invest-upgrade-crypto .invest-crypto-details[hidden]{display:none}
.invest-upgrade-crypto .invest-crypto-details label{display:grid;gap:6px;color:var(--muted,#91a0b5);font-size:10px;font-weight:700}
.invest-upgrade-crypto .invest-crypto-details input{width:100%;padding:11px 12px;border:1px solid #34445a;border-radius:8px;background:#0b1423;color:#e9edf7;font-size:12px}
.invest-upgrade-crypto .invest-crypto-details input[type=file]{font-size:10px}
.invest-upgrade-form .invest-modal-note{font-size:10px;line-height:1.5}
</style>
@if($investments->isNotEmpty())
    <section class="invest-panel">
        <div class="invest-panel-head"><h2>My active investments</h2></div>
        @if($investments->isEmpty())
            <div class="invest-empty">No investment has been activated yet. An application becomes active only after payment verification, application approval and admin activation.</div>
        @else
        <div class="invest-table-wrap"><table class="invest-table"><thead><tr><th>PACKAGE</th><th>PRINCIPAL LOCKED</th><th>APPROVED ROI RATE</th><th>PROFIT EVERY</th><th>PROJECTED PROFIT</th><th>PROFIT PAID</th><th>MATURITY</th><th>STATUS</th></tr></thead><tbody>
        @foreach($investments as $investment)
            @php($investmentTerms = json_decode($investment->terms_snapshot, true) ?: [])
            <tr><td><strong>{{ $investmentTerms['package_name'] ?? $investment->package_name }}</strong><small style="display:block;color:var(--muted,#91a0b5)">#{{ $investment->id }}</small></td>
            <td>$ {{ ($formatInvestmentNumber)($investment->principal_amount) }} · {{ $investment->principal_lock_days }} days</td>
            <td>{{ ($formatInvestmentNumber)($investment->period_roi_percent) }}%</td><td>Every {{ $investment->profit_period_days }} days</td>
            <td>$ {{ ($formatInvestmentNumber)($investment->total_profit_due) }}</td><td>$ {{ ($formatInvestmentNumber)($investment->total_profit_paid) }}</td>
            <td>{{ \Illuminate\Support\Carbon::parse($investment->matures_at)->format('d M Y, H:i') }}</td><td><span class="invest-status {{ $investment->status }}">{{ str_replace("_", " ", $investment->status) }}</span></td>
            </tr>
        @endforeach
        </tbody></table></div>
        @endif
    </section>
    <section class="invest-panel">
        <div class="invest-panel-head"><h2>Profit and maturity history</h2></div>
        <div class="invest-table-wrap"><table class="invest-table"><thead><tr><th>TYPE</th><th>PAYOUT #</th><th>DUE DATE</th><th>AMOUNT</th><th>STATUS</th><th>DETAIL</th></tr></thead><tbody>
        @forelse($investmentPayouts as $payout)
            <tr><td>{{ strtoupper($payout->payout_type) }}{{ $payout->is_final ? ' · FINAL' : '' }}</td><td>{{ $payout->sequence_number }}</td>
            <td>{{ \Illuminate\Support\Carbon::parse($payout->due_at)->format('d M Y, H:i') }}</td><td>$ {{ ($formatInvestmentNumber)($payout->amount_due) }}</td>
            <td><span class="invest-status {{ $payout->status === 'blocked' ? 'rejected' : ($payout->status === 'paid' ? 'confirmed' : 'pending') }}">{{ $payout->status }}</span></td>
            <td>{{ $payout->failure_reason ?: ($payout->is_final ? 'Final profit and principal are scheduled for one maturity settlement' : 'Scheduled profit payout') }}</td></tr>
        @empty<tr><td colspan="6" class="invest-empty">No payout schedule is available yet.</td></tr>@endforelse
        </tbody></table></div>
    </section>

    @endif


    @if($upgradeRequests->isNotEmpty())
    <section class="invest-panel">
        <div class="invest-panel-head"><h2>My upgrade requests</h2></div>
        <div class="invest-table-wrap"><table class="invest-table"><thead><tr><th>REQUESTED</th><th>PACKAGE CHANGE</th><th>PRINCIPAL DIFFERENCE</th><th>FUNDING</th><th>STATUS</th><th>ADMIN NOTE</th></tr></thead><tbody>
            @foreach($upgradeRequests as $upgradeRequest)
            <tr><td>#{{ $upgradeRequest->id }}<small>{{ \Illuminate\Support\Carbon::parse($upgradeRequest->created_at)->format('d M Y, H:i') }}</small></td>
                <td>{{ $upgradeRequest->old_package_name }} → {{ $upgradeRequest->new_package_name }}<small>New ROI {{ $upgradeRequest->new_period_roi_percent }}% per period</small></td>
                <td>USD {{ ($formatInvestmentNumber)($upgradeRequest->upgrade_amount) }}<small>Target principal USD {{ ($formatInvestmentNumber)($upgradeRequest->target_principal) }}</small></td>
                <td>REAL Wallet USD {{ ($formatInvestmentNumber)($upgradeRequest->wallet_amount) }}<small>Crypto USD {{ ($formatInvestmentNumber)($upgradeRequest->external_amount) }} · {{ $upgradeRequest->deposit_status ?: 'Not required' }}</small></td>
                <td><span class="invest-status {{ $upgradeRequest->status }}">{{ str_replace('_',' ',$upgradeRequest->status) }}</span></td>
                <td>{{ $upgradeRequest->admin_note ?: 'Awaiting review' }}</td>
            </tr>
            @endforeach
        </tbody></table></div>
    </section>
    @endif

    <section class="invest-panel">
        <div class="invest-panel-head"><h2>My investment applications</h2></div>
        <div class="invest-table-wrap"><table class="invest-table"><thead><tr><th>PACKAGE</th><th>REQUESTED AMOUNT</th><th>LOCK / PROFIT SCHEDULE</th><th>SUBMITTED</th><th>APPLICATION</th><th>DEPOSIT</th><th>ASSET / NETWORK</th><th>PAYMENT PROOF</th><th>ADMIN NOTE</th></tr></thead><tbody>
        @forelse($applications as $application)
            @php($applicationTerms = $application->terms_snapshot ? json_decode($application->terms_snapshot, true) : [])
            <tr><td><strong>{{ $applicationTerms['package_name'] ?? $application->package_name }}</strong></td><td>$ {{ ($formatInvestmentNumber)($application->amount_usd) }}</td><td>{{ $applicationTerms['principal_lock_days'] ?? $application->duration_days }} days lock · every {{ $applicationTerms['profit_period_days'] ?? $application->duration_days }} days</td><td>{{ \Illuminate\Support\Carbon::parse($application->created_at)->format('d M Y, H:i') }}</td><td><span class="invest-status {{ $application->status }}">{{ $application->status }}</span></td><td><span class="invest-status {{ $application->deposit_status }}">{{ $application->deposit_status ?: 'not submitted' }}</span></td><td>{{ $application->deposit_asset ? $application->deposit_asset . ' · ' . $application->deposit_network : '—' }}</td><td style="max-width:220px;overflow-wrap:anywhere">{{ $application->proof_path ? 'Screenshot submitted' : '—' }}@if($application->transaction_hash)<small style="display:block;color:#67d6a2">On-chain transfer verified</small><code style="font-size:9px">{{ substr($application->transaction_hash, 0, 16) }}…</code><small style="display:block">Verified {{ $application->verified_asset_amount }} {{ $application->deposit_asset }} · USD {{ $application->verified_amount_usd }}</small>@endif @if($application->refund_transaction_hash)<small style="display:block;color:#67d6a2">Refund completed {{ $application->refunded_at }}</small><code style="font-size:9px">{{ substr($application->refund_transaction_hash, 0, 16) }}…</code>@endif</td><td>{{ $application->admin_note ?: '—' }}</td></tr>
        @empty<tr><td colspan="9" class="invest-empty">You have not submitted an investment application.</td></tr>@endforelse
        </tbody></table></div>
        <div style="padding:12px 16px">{{ $applications->links() }}</div>
    </section>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    let activeModal = null;
    let previousFocus = null;
    function openModal(modal) {
        if (!modal) return;
        activeModal = modal;
        previousFocus = document.activeElement;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        const firstField = modal.querySelector('input:not([type="hidden"]), textarea, button');
        if (firstField) firstField.focus();
    }
    function closeModal() {
        if (!activeModal) return;
        const modal = activeModal;
        if (modal.contains(document.activeElement)) document.activeElement.blur();
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        activeModal = null;
        document.body.style.overflow = '';
        if (previousFocus && previousFocus.isConnected) previousFocus.focus();
        previousFocus = null;
    }
    const money = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 0, maximumFractionDigits: 2 });
    document.querySelectorAll('.invest-card').forEach(function (card) {
        const principalText = card.querySelector('.invest-range')?.textContent.match(/[0-9,.]+/);
        const roi = card.querySelector('.invest-roi')?.textContent.match(/[0-9.]+/g) || [];
        const duration = Number(card.querySelector('.invest-days')?.textContent.match(/[0-9]+/)?.[0] || 0);
        const interval = Number(card.querySelector('.invest-label')?.textContent.match(/[0-9]+/)?.[0] || 0);
        const principal = Number((principalText?.[0] || '0').replace(/,/g, ''));
        const count = interval > 0 ? Math.floor(duration / interval) : 0;
        const target = card.querySelector('[data-card-period-profit]');
        if (!target || !principal || !count || roi.length < 2) return;
        target.textContent = money.format(principal * Number(roi[0]) / 100) + ' – ' + money.format(principal * Number(roi[1]) / 100);
    });
    function updateEstimate(input) {
        const modal = input.closest('.invest-modal');
        if (!modal) return;
        const amount = Number(input.value);
        const min = Number(input.dataset.minAmount);
        const max = Number(input.dataset.maxAmount);
        const minRate = Number(input.dataset.minRoi) / 100;
        const maxRate = Number(input.dataset.maxRoi) / 100;
        const periodCount = Number(input.dataset.periodCount) || 1;
        const profitDays = Number(input.dataset.profitDays) || 1;
        const profitMin = modal.querySelector('[data-profit-min]');
        const profitMax = modal.querySelector('[data-profit-max]');
        const totalRange = modal.querySelector('[data-total-range]');
        const maturityRange = modal.querySelector('[data-maturity-range]');
        if (!Number.isFinite(amount) || amount <= 0 || amount < min || amount > max) {
            profitMin.textContent = '—';
            profitMax.textContent = '—';
            totalRange.textContent = 'Enter an amount within the package range';
            maturityRange.textContent = '—';
            return;
        }
        const lowProfit = amount * minRate;
        const highProfit = amount * maxRate;
        const lowTotalProfit = lowProfit * periodCount;
        const highTotalProfit = highProfit * periodCount;
        profitMin.textContent = money.format(lowProfit);
        profitMax.textContent = money.format(highProfit);
        totalRange.textContent = money.format(lowTotalProfit) + ' – ' + money.format(highTotalProfit);
        maturityRange.textContent = money.format(amount + lowTotalProfit) + ' – ' + money.format(amount + highTotalProfit);
    }
    document.querySelectorAll('.invest-amount-input').forEach(function (input) {
        input.addEventListener('input', function () { updateEstimate(input); });
        if (input.value) updateEstimate(input);
    });
    document.querySelectorAll('[data-invest-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            openModal(document.getElementById(button.getAttribute('data-invest-open')));
        });
    });
    document.querySelectorAll('[data-invest-close]').forEach(function (button) {
        button.addEventListener('click', closeModal);
    });
    document.querySelectorAll('.invest-modal').forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });
    function drawInvestmentQr(target, address) {
        if (!target) return;
        target.replaceChildren();
        if (!address || typeof QRCode === 'undefined') { target.textContent = 'QR unavailable'; return; }
        new QRCode(target, { text: address, width: 96, height: 96, colorDark: '#101c2c', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
    }
    document.querySelectorAll('[data-invest-proof-input]').forEach(function (input) {
        let previewUrl = null;
        const preview = input.closest('.invest-crypto-details').querySelector('[data-invest-proof-preview]');
        const image = preview.querySelector('[data-invest-proof-image]');
        const fileName = preview.querySelector('[data-invest-proof-name]');
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            image.removeAttribute('src');
            fileName.textContent = '';
            preview.hidden = true;
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                input.value = '';
                return;
            }
            previewUrl = URL.createObjectURL(file);
            image.src = previewUrl;
            fileName.textContent = file.name + ' · ' + (file.size / 1024 / 1024).toFixed(2) + ' MB';
            preview.hidden = false;
        });
        input.closest('form').addEventListener('reset', function () {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            preview.hidden = true;
            image.removeAttribute('src');
            fileName.textContent = '';
        });
    });
    document.querySelectorAll("[data-invest-crypto-method]").forEach(function (button) {
        button.addEventListener('click', function () {
            const modal = button.closest('.invest-modal');
            const details = modal.querySelector('[data-invest-crypto-details]');
            const form = button.closest('form');
            const methodInput = form.querySelector('[data-invest-method-id]');
            if (methodInput.value && methodInput.value !== String(button.dataset.methodId)) {
                details.querySelector('[name="asset_amount"]').value = '';
                details.querySelector('[name="payment_screenshot"]').value = '';
                details.querySelector('[name="payment_screenshot"]').dispatchEvent(new Event('change', { bubbles: true }));
            }
            modal.querySelectorAll('[data-invest-crypto-method]').forEach(el => el.classList.toggle('is-selected', el === button));
            methodInput.value = button.dataset.methodId || '';
            form.querySelector('button[type="submit"]').disabled = false;
            details.hidden = false;
            details.querySelectorAll("input").forEach(el => el.disabled = false);
            details.querySelector('[data-invest-asset]').textContent = button.dataset.asset || '';
            details.querySelector('[data-invest-network]').textContent = button.dataset.network || '';
            details.querySelector('[data-invest-address]').textContent = button.dataset.address || '';
            drawInvestmentQr(details.querySelector('[data-invest-qr]'), button.dataset.address || '');
            const memo = details.querySelector('[data-invest-memo-wrap]'); memo.hidden = !button.dataset.memo;
            details.querySelector('[data-invest-memo-label]').textContent = button.dataset.memoLabel || 'Memo / destination tag';
            details.querySelector('[data-invest-memo]').textContent = button.dataset.memo || '';
            const instructions = details.querySelector('[data-invest-instructions]'); instructions.hidden = !button.dataset.instructions; instructions.textContent = button.dataset.instructions || '';
        });
    });
    document.querySelectorAll("[data-invest-copy]").forEach(function (button) {
        button.addEventListener('click', async function () {
            const address = button.closest('[data-invest-crypto-details]').querySelector('[data-invest-address]').textContent;
            try { if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(address); else { const field=document.createElement('textarea'); field.value=address; field.style.position='fixed'; field.style.opacity='0'; document.body.appendChild(field); field.select(); const ok=document.execCommand('copy'); field.remove(); if(!ok) throw new Error('Copy unavailable'); } button.textContent='Address copied'; }
            catch (error) { button.textContent='Copy failed'; }
        });
    });

    document.querySelectorAll('.invest-upgrade-form').forEach(function(form) {
        const packageSelect = form.querySelector('[name="package_id"]');
        const targetInput = form.querySelector('[name="target_principal"]');
        const methodInput = form.querySelector('[name="method_id"]');
        const assetInput = form.querySelector('[name="asset_amount"]');
        const proofInput = form.querySelector('[name="payment_screenshot"]');
        const cryptoSection = form.querySelector('[data-upgrade-crypto]');
        const output = form.querySelector('.invest-upgrade-calculation');
        const current = Number(targetInput.dataset.current || 0);
        const walletAvailable = Number(@json($realWalletBalance) || 0);
        function calculateUpgrade() {
            const option = packageSelect.selectedOptions[0];
            const target = Number(targetInput.value || 0);
            if (!option || !option.value || !target) {
                output.textContent = 'Select a package and enter the new total principal.';
                methodInput.required = assetInput.required = proofInput.required = false;
                return;
            }
            const minimum = Number(option.dataset.min || 0);
            const maximum = Number(option.dataset.max || 0);
            if (target <= current || target < minimum || target > maximum) {
                output.textContent = 'Target must be higher than current principal and within this package range.';
                methodInput.required = assetInput.required = proofInput.required = false;
                return;
            }
            const difference = target - current;
            const walletPart = Math.min(walletAvailable, difference);
            const cryptoPart = Math.max(0, difference - walletPart);
            output.textContent = 'Upgrade difference: ' + money.format(difference) +
                ' · REAL Wallet: ' + money.format(walletPart) +
                ' · Crypto remainder: ' + money.format(cryptoPart) +
                ' · New ROI: ' + option.dataset.roi + '% per period (package maximum).';
            cryptoSection.hidden = cryptoPart <= 0;
            methodInput.required = false;
            assetInput.required = proofInput.required = cryptoPart > 0;
            if (cryptoPart <= 0) {
                methodInput.value = '';
                assetInput.value = '';
                proofInput.value = '';
                form.querySelector('[data-invest-crypto-details]').hidden = true;
                form.querySelectorAll('[data-invest-crypto-method]').forEach(button => button.classList.remove('is-selected'));
                assetInput.disabled = proofInput.disabled = true;
            }
        }
        form.addEventListener('submit', function(event) {
            if (!cryptoSection.hidden && !methodInput.value) {
                event.preventDefault();
                alert('Select a crypto deposit network to view its address and continue.');
            }
        });
        packageSelect.addEventListener('change', calculateUpgrade);
        targetInput.addEventListener('input', calculateUpgrade);
        calculateUpgrade();
    });

    const failedPackage = @json(old('package_id'));
    if (failedPackage) {
        const failedModal = document.getElementById('invest-modal-' + failedPackage);
        openModal(failedModal);
        const oldMethod = @json(old('method_id'));
        if (oldMethod) failedModal.querySelectorAll('[data-invest-crypto-method]').forEach(button => { if (String(button.dataset.methodId) === String(oldMethod)) button.click(); });
    }
});
</script>
@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
@endpush