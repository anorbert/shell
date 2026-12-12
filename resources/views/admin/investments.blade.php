@extends('layouts.app')
@section('title', 'Investment management')
@section('eyebrow', 'CAPITAL OPERATIONS')
@section('heading', 'Investment management')

@push('styles')
<style>
.invest-admin{display:grid;gap:19px;color:var(--text,#e9edf7)}.ia-flash{padding:12px 14px;border:1px solid rgba(34,197,94,.25);border-radius:10px;color:#7cdaa9;font-size:12px}.ia-errors{color:#ff929c;font-size:11px}.ia-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px}.ia-stat,.ia-panel{min-width:0;border:1px solid var(--line,#263247);border-radius:15px;background:var(--panel,#101a2b)}.ia-stat{padding:15px}.ia-stat small{display:block;color:var(--muted,#91a0b5);font-size:9px;font-weight:800;letter-spacing:.09em}.ia-stat strong{display:block;margin-top:9px;font-size:23px;font-weight:850;letter-spacing:-.04em}.ia-stat span{color:var(--muted,#91a0b5);font-size:10px}.ia-panel{overflow:hidden}.ia-head{padding:17px 19px;border-bottom:1px solid var(--line,#263247)}.ia-head h2{margin:0;font-size:15px}.ia-head p{margin:5px 0 0;color:var(--muted,#91a0b5);font-size:11px;line-height:1.55}.ia-body{padding:18px}.ia-form-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px}.ia-field{display:grid;gap:6px;color:var(--muted,#91a0b5);font-size:10px;font-weight:700}.ia-field input,.ia-field textarea,.ia-field select{width:100%;min-width:0;padding:10px;border:1px solid var(--line,#34445a);border-radius:8px;background:#0b1423;color:var(--text,#e9edf7);font:inherit;font-size:12px}.ia-check{display:flex;align-items:center;gap:8px;color:var(--muted,#91a0b5);font-size:11px}.ia-check input{width:15px}.ia-btn{border:1px solid #b58a37;border-radius:8px;padding:10px 13px;background:linear-gradient(120deg,#d2a94f,#98702b);color:#111827;font-size:10px;font-weight:850;cursor:pointer}.ia-btn.secondary{border-color:var(--line,#34445a);background:#172337;color:#e8edf5}.ia-package-list{display:grid;gap:11px}.ia-package{padding:15px;border:1px solid var(--line,#263247);border-radius:12px;background:rgba(8,17,31,.35)}.ia-package-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}.ia-package-head strong{font-size:13px}.ia-package-head small{display:block;margin-top:3px;color:var(--muted,#91a0b5);font-size:10px}.ia-table-wrap{overflow-x:auto}.ia-table{width:100%;min-width:940px;border-collapse:collapse}.ia-table th,.ia-table td{padding:12px 13px;border-bottom:1px solid var(--line,#263247);text-align:left;vertical-align:top;font-size:11px}.ia-table th{color:var(--muted,#91a0b5);font-size:9px;letter-spacing:.1em}.ia-status{display:inline-flex;padding:5px 8px;border-radius:20px;background:rgba(148,163,184,.1);color:#bdc8d7;font-size:9px;font-weight:800;text-transform:uppercase}.ia-status.pending{color:#edc36b;background:rgba(245,158,11,.12)}.ia-status.accepted{color:#67d6a2;background:rgba(34,197,94,.12)}.ia-status.rejected{color:#f28b8b;background:rgba(239,68,68,.12)}.ia-status.settlement_pending{color:#edc36b;background:rgba(245,158,11,.12)}.ia-review{display:grid;gap:7px;min-width:190px}.ia-review textarea{min-height:52px;resize:vertical;padding:8px;border:1px solid var(--line,#34445a);border-radius:7px;background:#0b1423;color:var(--text,#e9edf7);font:inherit;font-size:10px}.ia-actions{display:flex;gap:6px;flex-wrap:wrap}.ia-note{padding:12px 14px;border:1px solid rgba(224,174,75,.25);border-radius:10px;background:rgba(201,145,10,.06);color:#e6c681;font-size:11px;line-height:1.6}@media(max-width:1000px){.ia-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.ia-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}.ia-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.ia-jumps{display:flex;gap:7px;flex-wrap:wrap}.ia-jumps a{padding:8px 10px;border:1px solid var(--line,#34445a);border-radius:8px;color:#cbd5e1;text-decoration:none;font-size:10px;font-weight:800}.ia-section-kicker{color:#d7b66d;font-size:9px;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.ia-stat.primary{border-color:rgba(201,145,10,.4);background:linear-gradient(145deg,rgba(201,145,10,.12),var(--panel,#101a2b))}.ia-stat.alert{border-color:rgba(245,158,11,.35)}.ia-status.confirmed,.ia-status.refunded,.ia-status.settled,.ia-status.paid{color:#67d6a2;background:rgba(34,197,94,.12)}.ia-status.blocked,.ia-status.failed{color:#f28b8b;background:rgba(239,68,68,.12)}.ia-status.active,.ia-status.reserved{color:#78c7f2;background:rgba(56,189,248,.12)}.ia-status.consumed{color:#67d6a2;background:rgba(34,197,94,.12)}.ia-subtle{display:block;margin-top:5px;color:var(--muted,#91a0b5);font-size:10px;line-height:1.5}.ia-table tbody tr:hover{background:rgba(148,163,184,.035)}.ia-review input{width:100%;min-width:0;padding:9px;border:1px solid var(--line,#34445a);border-radius:7px;background:#0b1423;color:var(--text,#e9edf7);font:inherit;font-size:11px}.ia-btn:disabled{opacity:.38;cursor:not-allowed}.ia-btn.danger{border-color:rgba(239,68,68,.35);background:rgba(127,29,29,.25);color:#ffb2b2}.ia-funding-state{display:grid;gap:4px;min-width:115px}.ia-funding-state small{color:var(--muted,#91a0b5);font-size:9px}.ia-head-row{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.ia-count{padding:5px 8px;border:1px solid var(--line,#34445a);border-radius:20px;color:#cbd5e1;font-size:9px;font-weight:800;white-space:nowrap}.ia-empty{padding:25px;text-align:center;color:var(--muted,#91a0b5);font-size:11px}@media(max-width:1000px){.ia-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.ia-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.ia-stats{gap:8px}.ia-stat{padding:12px}.ia-stat strong{font-size:19px}.ia-form-grid{grid-template-columns:1fr}.ia-body{padding:13px}.ia-package-head{align-items:flex-start;flex-direction:column}.ia-head{padding:14px}.ia-table th,.ia-table td{padding:10px}.ia-jumps{width:100%}.ia-jumps a{flex:1;text-align:center}}
.ia-modal{width:min(720px,calc(100% - 28px));max-width:720px;max-height:min(88vh,900px);padding:0;border:1px solid #34445a;border-radius:16px;background:#101a2b;color:#e9edf7;box-shadow:0 24px 90px rgba(0,0,0,.65)}.ia-modal::backdrop{background:rgba(2,7,16,.78);backdrop-filter:blur(4px)}.ia-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:18px 20px;border-bottom:1px solid #263247}.ia-modal-head h2{margin:0;font-size:16px}.ia-modal-head p{margin:5px 0 0;color:#91a0b5;font-size:11px}.ia-modal-close{width:34px;height:34px;border:1px solid #34445a;border-radius:9px;background:#172337;color:#e9edf7;font-size:22px;line-height:1;cursor:pointer}.ia-modal-body{max-height:calc(88vh - 76px);overflow:auto;padding:18px 20px}.ia-modal-body .ia-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ia-modal-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:8px;padding-top:12px;border-top:1px solid #263247}.ia-modal[open]{animation:iaModalIn .16s ease-out}@keyframes iaModalIn{from{opacity:0;transform:translateY(8px) scale(.99)}to{opacity:1;transform:none}}@media(max-width:600px){.ia-modal-body{padding:14px}.ia-modal-head{padding:14px}.ia-modal-body .ia-form-grid{grid-template-columns:1fr}}
</style>
@endpush

@section('content')
<div class="invest-admin">
    @if(session('status'))<div class="ia-flash">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="ia-errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <div class="ia-toolbar"><div class="ia-section-kicker">Investment operations overview</div><nav class="ia-jumps" aria-label="Investment sections"><a href="#ia-packages">Packages</a><a href="#ia-deposits">Deposits</a><a href="#ia-upgrades">Upgrades</a><a href="#ia-applications">Applications</a><a href="#ia-register">Investments</a><a href="#ia-payouts">Payout schedule</a></nav></div>
    <div class="ia-stats">
        <article class="ia-stat"><small>TOTAL APPLICATIONS</small><strong>{{ number_format((int)$stats->total) }}</strong><span>All client submissions</span></article>
        <article class="ia-stat"><small>PENDING REVIEW</small><strong>{{ number_format((int)$stats->pending) }}</strong><span>Awaiting admin decision</span></article>
        <article class="ia-stat"><small>ACCEPTED REQUESTS</small><strong>{{ number_format((int)$stats->accepted) }}</strong><span>Application acceptance only</span></article>
        <article class="ia-stat"><small>ACCEPTED REQUEST VALUE</small><strong>$ {{ number_format((float)$stats->accepted_requested_usd,2) }}</strong><span>Not funds received or invested</span></article>
        <article class="ia-stat primary"><small>OPEN INVESTMENTS</small><strong>{{ number_format((int)($investmentStats->active_count ?? 0)) }}</strong><span>Activated contracts</span></article>
        <article class="ia-stat"><small>PRINCIPAL OUTSTANDING</small><strong>$ {{ number_format((float)($investmentStats->principal_outstanding ?? 0),2) }}</strong><span>Outstanding client principal</span></article>
        <article class="ia-stat alert"><small>UNPAID PROFIT OBLIGATION</small><strong>$ {{ number_format((float)($investmentStats->profit_outstanding ?? 0),2) }}</strong><span>Projected under activated terms</span></article>
        <article class="ia-stat"><small>PROFIT ALREADY PAID</small><strong>$ {{ number_format((float)($investmentStats->profit_paid ?? 0),2) }}</strong><span>Ledger-confirmed payout total</span></article>
    </div>
    <div class="ia-note"><strong>Investment funding is separately controlled.</strong> Clients can submit crypto deposits using the configured USDT/USDC receiving methods. Operations must independently verify each transaction before confirming the deposit. Deposit confirmation does not credit a trading wallet, activate an investment, or authorize ROI payments. Displayed ROI ranges remain proposed terms, not verified or guaranteed returns.</div>

    <section class="ia-panel" id="ia-settlement-gates">
        <div class="ia-head"><h2>Settlement readiness</h2><p>All four deployment flags must be enabled before the scheduler can credit investment payouts to REAL wallets. These flags are operator attestations, not proof of licensing or external cash reserves.</p></div>
        <div class="ia-body"><div class="ia-stats">
            @foreach($settlementGates as $gate)
                <article class="ia-stat {{ $gate['enabled'] ? 'primary' : 'alert' }}">
                    <small>{{ strtoupper($gate['label']) }}</small>
                    <strong>{{ $gate['enabled'] ? 'ON' : 'OFF' }}</strong>
                    <span>{{ $gate['enabled'] ? 'Deployment flag enabled' : 'Deployment flag disabled' }}</span>
                    <form method="POST" action="{{ route('admin.investments.settlement-gates.update', $gate['key']) }}" style="margin-top:12px" onsubmit="return confirm('Are you sure you want to {{ $gate['enabled'] ? 'DISABLE' : 'ENABLE' }} {{ $gate['label'] }}? This change will be recorded in the audit log.');">
                        @csrf
                        <input type="hidden" name="enabled" value="{{ $gate['enabled'] ? 0 : 1 }}">
                        <input type="hidden" name="confirm_change" value="1">
                        <button class="ia-btn {{ $gate['enabled'] ? 'danger' : '' }}" type="submit">{{ $gate['enabled'] ? 'Disable flag' : 'Enable flag' }}</button>
                    </form>
                </article>
            @endforeach
        </div></div>
        <div class="ia-body"><div class="ia-note">Do not enable settlement merely to clear this panel. Legal authorization, reconciled segregated funds, and production ledger sign-off must be evidenced outside this dashboard first. Per-payout funding reservations are also required.</div></div>
    </section>

    <section class="ia-panel" id="ia-packages">
        <div class="ia-head"><div class="ia-head-row"><div><h2>Package setup</h2><p>Create new package terms in a focused dialog. Changes affect future applications only.</p></div><button class="ia-btn" type="button" data-modal-open="ia-create-package">+ Create package</button></div></div>
        <div class="ia-body">
            <div class="ia-note">New packages start inactive unless deliberately enabled. Confirm legal, funding and risk approvals before making a package available.</div>
        </div>
        <dialog class="ia-modal" id="ia-create-package" aria-labelledby="ia-create-title">
          <div class="ia-modal-head"><div><h2 id="ia-create-title">Create investment package</h2><p>Define the investment limits and payout periods.</p></div><button type="button" class="ia-modal-close" data-modal-close aria-label="Close">×</button></div>
          <div class="ia-modal-body">
            <form method="POST" action="{{ route('admin.investments.packages.store') }}" class="ia-form-grid">
                @csrf
                <label class="ia-field">Package name<input name="name" required maxlength="60" placeholder="e.g. Starter"></label>
                <label class="ia-field">Minimum amount (USD)<input type="number" name="min_amount_usd" min="1" step="0.01" required></label>
                <label class="ia-field">Maximum amount (USD)<input type="number" name="max_amount_usd" min="1" step="0.01" required></label>
                <label class="ia-field">Minimum ROI per period (%)<input type="number" name="roi_min_percent" min="0" max="100" step="0.0001" required></label>
                <label class="ia-field">Maximum ROI per period (%)<input type="number" name="roi_max_percent" min="0" max="100" step="0.0001" required></label>
                <label class="ia-field">Principal lock (days)<input type="number" name="duration_days" min="1" max="3650" step="1" required></label>
                <label class="ia-field">Profit period (days)<input type="number" name="profit_period_days" min="1" max="3650" step="1" required></label>
                <input type="hidden" name="is_active" value="0">
                <label class="ia-check"><input type="checkbox" name="is_active" value="1"> Make package available immediately</label>
                <div class="ia-modal-actions"><button class="ia-btn secondary" type="button" data-modal-close>Cancel</button><button class="ia-btn" type="submit">Create package</button></div>
            </form>
          </div>
        </dialog>
    </section>

    <section class="ia-panel">
        <div class="ia-head"><h2>Configured packages</h2><p>Edit package ranges, proposed ROI and availability. Deactivating a package prevents new applications but does not erase existing records.</p></div>
        <div class="ia-body"><div class="ia-package-list">
            @forelse($packages as $package)
            <article class="ia-package">
                <div class="ia-package-head"><div><strong>{{ $package->name }}</strong><small>Lock {{ $package->duration_days }} days · profit every {{ $package->profit_period_days }} days · {{ $package->is_active ? 'Available to clients' : 'Inactive' }}</small></div><button class="ia-btn secondary" type="button" data-modal-open="ia-edit-package-{{ $package->id }}">Edit package</button></div>
                <dialog class="ia-modal" id="ia-edit-package-{{ $package->id }}" aria-labelledby="ia-edit-title-{{ $package->id }}">
                  <div class="ia-modal-head"><div><h2 id="ia-edit-title-{{ $package->id }}">Edit {{ $package->name }}</h2><p>Updates apply to new applications. Existing investment terms remain frozen.</p></div><button type="button" class="ia-modal-close" data-modal-close aria-label="Close">×</button></div>
                  <div class="ia-modal-body">
                    <form method="POST" action="{{ route('admin.investments.packages.update', $package->id) }}">
                      @csrf @method('PUT')
                <div class="ia-form-grid">
                    <label class="ia-field">Package name<input name="name" value="{{ $package->name }}" maxlength="60" required></label>
                    <label class="ia-field">Minimum amount (USD)<input type="number" name="min_amount_usd" value="{{ $package->min_amount_usd }}" min="1" step="0.01" required></label>
                    <label class="ia-field">Maximum amount (USD)<input type="number" name="max_amount_usd" value="{{ $package->max_amount_usd }}" min="1" step="0.01" required></label>
                    <label class="ia-field">Minimum ROI (%)<input type="number" name="roi_min_percent" value="{{ $package->roi_min_percent }}" min="0" max="100" step="0.0001" required></label>
                    <label class="ia-field">Maximum ROI (%)<input type="number" name="roi_max_percent" value="{{ $package->roi_max_percent }}" min="0" max="100" step="0.0001" required></label>
                    <label class="ia-field">Principal lock (days)<input type="number" name="duration_days" value="{{ $package->duration_days }}" min="1" max="3650" step="1" required></label>
                    <label class="ia-field">Profit period (days)<input type="number" name="profit_period_days" value="{{ $package->profit_period_days }}" min="1" max="3650" step="1" required></label>
                    <input type="hidden" name="is_active" value="0">
                    <label class="ia-check"><input type="checkbox" name="is_active" value="1" {{ $package->is_active ? 'checked' : '' }}> Available to clients</label>
                    <div class="ia-modal-actions"><button class="ia-btn secondary" type="button" data-modal-close>Cancel</button><button class="ia-btn" type="submit">Save package changes</button></div>
                  </div>
                    </form>
                  </div>
                </dialog>
            </article>
            @empty<div class="invest-empty">No packages configured.</div>@endforelse
        </div></div>
    </section>

    <section class="ia-panel" id="ia-deposits">
        <div class="ia-head"><h2>Investment crypto deposits</h2><p>Review the uploaded payment screenshot against the receiving address, selected network and amount. Confirm the actual transfer independently before approving. This records investment funding evidence only; it never credits a trading wallet.</p></div>
        <div class="ia-table-wrap"><table class="ia-table"><thead><tr><th>CLIENT / PACKAGE</th><th>REQUESTED</th><th>TRANSFER REPORTED</th><th>DESTINATION</th><th>PAYMENT SCREENSHOT</th><th>STATUS</th><th>VERIFICATION</th></tr></thead><tbody>
        @forelse($deposits as $deposit)
            <tr><td><strong>{{ $deposit->client_name }}</strong><small style="display:block;color:var(--muted,#91a0b5)">{{ $deposit->client_email }} · {{ $deposit->package_name }}</small></td>
                <td>$ {{ number_format((float)$deposit->requested_amount_usd,2) }} USD</td><td><strong>{{ number_format((float)$deposit->asset_amount,8) }} {{ $deposit->asset }}</strong><small style="display:block;color:var(--muted,#91a0b5)">{{ $deposit->network }}</small></td>
                <td style="max-width:180px;overflow-wrap:anywhere"><code>{{ $deposit->wallet_address }}</code>@if($deposit->memo_value)<small style="display:block">{{ $deposit->memo_label }}: {{ $deposit->memo_value }}</small>@endif</td>
                <td>@if($deposit->proof_path)<a href="{{ route('admin.investments.deposits.proof', $deposit->id) }}" target="_blank" rel="noopener" style="color:#69b8e6;font-weight:800">View payment screenshot</a>@else<span>Not available</span>@endif</td><td><span class="ia-status {{ $deposit->status }}">{{ $deposit->status }}</span>@if($deposit->verified_amount_usd)<small style="display:block">Verified USD {{ number_format((float)$deposit->verified_amount_usd,2) }}</small>@endif @if($deposit->transaction_hash)<small class="ia-subtle">Verification ref: {{ $deposit->transaction_hash }}</small>@endif @if($deposit->refund_transaction_hash)<small class="ia-subtle">Refund TX {{ substr($deposit->refund_transaction_hash,0,16) }}…</small><small class="ia-subtle">{{ $deposit->refund_admin_note }}</small>@endif</td>
                <td>@if($deposit->status === "pending")
                    <button class="ia-btn secondary" type="button" data-modal-open="ia-review-deposit-{{ $deposit->id }}">Review deposit</button>
                    <dialog class="ia-modal" id="ia-review-deposit-{{ $deposit->id }}">
                      <div class="ia-modal-head"><div><h2>Verify crypto deposit</h2><p>{{ $deposit->client_name }} · Requested ${{ number_format((float)$deposit->requested_amount_usd,2) }} USD</p></div><button type="button" class="ia-modal-close" data-modal-close aria-label="Close">×</button></div>
                      <div class="ia-modal-body">
                    <form method="POST" action="{{ route("admin.investments.deposits.review", $deposit->id) }}" class="ia-review">
                        @csrf
                        <input name="transaction_hash" type="text" maxlength="255" required placeholder="Verification reference or admin note">
                        <small class="ia-subtle">The requested USD amount, reported crypto amount, asset, network and receiving address are already shown in this request. Review the uploaded screenshot and submitted payment details before deciding.</small>
                        <div class="ia-actions"><button class="ia-btn" name="status" value="confirmed" type="submit" onclick="return confirm('Approve this deposit after reviewing the submitted screenshot and payment details?')">Approve deposit</button><button class="ia-btn secondary" name="status" value="rejected" type="submit" formnovalidate onclick="return confirm('Reject this investment deposit?')">Reject deposit</button></div>
                        <div class="ia-modal-actions"><button class="ia-btn secondary" type="button" data-modal-close>Cancel</button></div>
                    </form>
                      </div>
                    </dialog>
                    @else
                        @if($deposit->status === 'confirmed' && !$deposit->linked_investment_id && $deposit->principal_reconciliation_id)
                            <button class="ia-btn danger" type="button" data-modal-open="ia-refund-deposit-{{ $deposit->id }}">Record refund</button>
                            <dialog class="ia-modal" id="ia-refund-deposit-{{ $deposit->id }}">
                                <div class="ia-modal-head"><div><h2>Record external crypto refund</h2><p>{{ $deposit->client_name }} · Deposit #{{ $deposit->id }}</p></div><button type="button" class="ia-modal-close" data-modal-close aria-label="Close">×</button></div>
                                <div class="ia-modal-body">
                                    <div class="ia-note">Send the full refund to the client first. This form records the completed on-chain refund; it does not transfer funds. The unactivated application will be rejected after the refund is recorded.</div>
                                    <form method="POST" action="{{ route('admin.investments.deposits.refund', $deposit->id) }}" class="ia-review">
                                        @csrf
                                        <input name="refund_amount_usd" value="{{ $deposit->verified_amount_usd }}" placeholder="Refunded USD value" required>
                                        <input name="refund_asset_amount" value="{{ $deposit->verified_asset_amount }}" placeholder="Refunded {{ $deposit->asset }} amount" required>
                                        <input name="transaction_hash" placeholder="Refund transaction hash" required>
                                        <input name="reference" maxlength="120" placeholder="Optional refund reference">
                                        <textarea name="admin_note" minlength="10" maxlength="2000" placeholder="Record destination wallet, network, asset and refund verification" required></textarea>
                                        <label class="ia-check"><input type="checkbox" name="refund_sent" value="1" required> I sent and independently verified the full crypto refund on the correct network.</label>
                                        <div class="ia-modal-actions"><button class="ia-btn secondary" type="button" data-modal-close>Cancel</button><button class="ia-btn danger" type="submit">Confirm refund recorded</button></div>
                                    </form>
                                </div>
                            </dialog>
                        @endif
                        <span>{{ $deposit->reviewer_name ?: "Admin" }}</span>
                        <small style="display:block;color:var(--muted,#91a0b5)">{{ $deposit->reviewed_at }} · {{ $deposit->admin_note }}</small>
                        @if($deposit->refund_transaction_hash)<small class="ia-subtle">Refund TX {{ substr($deposit->refund_transaction_hash,0,16) }}… · {{ $deposit->refunded_at }}</small>@endif
                    @endif</td></tr>
        @empty<tr><td colspan="7" class="invest-empty">No investment deposits submitted yet.</td></tr>@endforelse
        </tbody></table></div><div style="padding:12px 16px">{{ $deposits->links() }}</div>
    </section>

    @if($unreconciledDeposits->isNotEmpty())
    <section class="ia-panel" id="ia-legacy-principal">
        <div class="ia-head"><h2>Legacy principal verification</h2><p>These previously confirmed deposits predate transaction-hash and treasury-reconciliation records. Recheck each on-chain transfer before making it eligible for maturity settlement.</p></div>
        <div class="ia-table-wrap"><table class="ia-table"><thead><tr><th>CLIENT</th><th>NETWORK / ASSET</th><th>REPORTED AMOUNT</th><th>USD CONFIRMED</th><th>ACTION</th></tr></thead><tbody>
        @foreach($unreconciledDeposits as $legacyDeposit)
            <tr><td>{{ $legacyDeposit->client_name }}<small class="ia-subtle">Deposit #{{ $legacyDeposit->id }}</small></td>
                <td>{{ $legacyDeposit->asset }} · {{ $legacyDeposit->network }}</td>
                <td>{{ $legacyDeposit->asset_amount }}</td>
                <td>$ {{ number_format((float)$legacyDeposit->verified_amount_usd, 2) }}</td>
                <td><button class="ia-btn secondary" type="button" data-modal-open="ia-legacy-principal-{{ $legacyDeposit->id }}">Reconcile principal</button>
                    <dialog class="ia-modal" id="ia-legacy-principal-{{ $legacyDeposit->id }}">
                        <div class="ia-modal-head"><div><h2>Verify legacy principal</h2><p>{{ $legacyDeposit->client_name }} · Deposit #{{ $legacyDeposit->id }}</p></div><button type="button" class="ia-modal-close" data-modal-close aria-label="Close">×</button></div>
                        <div class="ia-modal-body">
                            <form method="POST" action="{{ route('admin.investments.deposits.reconcile-principal', $legacyDeposit->id) }}" class="ia-review">
                                @csrf
                                <input name="verified_amount_usd" value="{{ $legacyDeposit->verified_amount_usd }}" placeholder="Verified USD value" required>
                                <input name="verified_asset_amount" placeholder="Actual on-chain asset amount" required>
                                <input name="transaction_hash" placeholder="Actual blockchain transaction hash" required>
                                <textarea name="admin_note" minlength="10" maxlength="2000" placeholder="Record the independent chain verification and treasury location" required></textarea>
                                <div class="ia-modal-actions"><button class="ia-btn secondary" type="button" data-modal-close>Cancel</button><button class="ia-btn" type="submit">Save principal reconciliation</button></div>
                            </form>
                        </div>
                    </dialog>
                </td>
            </tr>
        @endforeach
        </tbody></table></div>
    </section>
    @endif

    <section class="ia-panel" id="ia-register">
        <div class="ia-head"><h2>Investment register</h2><p>Terms are snapshotted at activation. The schedule is immutable; package edits affect new investments only.</p></div>
        <div class="ia-table-wrap"><table class="ia-table"><thead><tr><th>CLIENT / PACKAGE</th><th>PRINCIPAL</th><th>LOCK / PROFIT PERIOD</th><th>ROI PER PERIOD</th><th>ACTIVATED</th><th>MATURITY</th><th>PROJECTED PROFIT</th><th>STATUS</th></tr></thead><tbody>
        @forelse($investments as $investment)
            @php($investmentTerms = json_decode($investment->terms_snapshot, true) ?: [])
            <tr><td><strong>{{ $investment->client_name }}</strong><small style="display:block;color:var(--muted,#91a0b5)">{{ $investmentTerms['package_name'] ?? $investment->package_name }} · #{{ $investment->id }}</small></td>
            <td>$ {{ number_format((float)$investment->principal_amount,2) }}</td><td>{{ $investment->principal_lock_days }} days / {{ $investment->profit_period_days }} days</td>
            <td>{{ rtrim(rtrim(number_format((float)$investment->period_roi_percent,4), '0'), '.') }}%</td><td>{{ $investment->activated_at }}</td><td>{{ $investment->matures_at }}</td><td>$ {{ number_format((float)$investment->total_profit_due,2) }}</td><td><span class="ia-status {{ $investment->status }}">{{ str_replace("_", " ", $investment->status) }}</span></td></tr>
        @empty<tr><td colspan="8" class="invest-empty">No investments activated.</td></tr>@endforelse
        </tbody></table></div><div style="padding:12px 16px">{{ $investments->links() }}</div>
    </section>
    <section class="ia-panel" id="ia-payouts">
        <div class="ia-head"><h2>Profit and maturity schedule</h2><p>Every payout requires a funding reservation. Final profit, principal and any earlier unpaid periods settle together at maturity. Wallet credits remain disabled until all production gates are approved.</p></div>
        <div class="ia-table-wrap"><table class="ia-table"><thead><tr><th>CLIENT</th><th>TYPE</th><th>PERIOD</th><th>DUE</th><th>AMOUNT</th><th>STATUS</th><th>FUNDING</th><th>CONTROL NOTE</th></tr></thead><tbody>
        @forelse($payouts as $payout)
            <tr><td>{{ $payout->client_name }}</td><td>{{ strtoupper($payout->payout_type) }}{{ $payout->is_final ? ' · FINAL' : '' }}</td><td>{{ $payout->sequence_number }}</td><td>{{ $payout->due_at }}</td><td>$ {{ number_format((float)$payout->amount_due,2) }}</td><td><span class="ia-status {{ $payout->status === 'paid' ? 'paid' : ($payout->status === 'reserved' ? 'active' : ($payout->status === 'blocked' ? 'rejected' : 'pending')) }}">{{ $payout->status }}</span></td><td>{{ $payout->funding_status ?: 'Not reserved' }}<small class="ia-subtle">{{ $payout->funding_reference }}</small></td><td>{{ $payout->failure_reason ?: 'Scheduled; awaiting due date' }} @if(in_array($payout->status, ['scheduled','blocked'], true))<form method="POST" action="{{ route('admin.investments.payouts.reserve', $payout->id) }}" class="ia-review">@csrf<select name="reconciliation_id" required><option value="">Select funding</option>@foreach($fundingReconciliations as $reconciliation)@if($reconciliation->status === 'active' && (float)$reconciliation->available_amount > 0 && (($payout->payout_type === 'principal' && $reconciliation->source_type === 'investment_principal' && (int)$reconciliation->deposit_id === (int)$payout->investment_deposit_id) || ($payout->payout_type === 'profit' && $reconciliation->source_type === 'company_profit_reserve')))<option value="{{ $reconciliation->id }}">{{ $reconciliation->reference }} · ${{ number_format((float)$reconciliation->available_amount,2) }}</option>@endif @endforeach</select><button class="ia-btn secondary" type="submit">Reserve funding</button></form>@endif
                @if($payout->status === 'reserved')
                    <form method="POST" action="{{ route('admin.investments.payouts.release', $payout->id) }}" class="ia-review">@csrf
                        <input name="admin_note" minlength="10" maxlength="2000" placeholder="Reason to release reservation" required>
                        <button class="ia-btn danger" type="submit">Release reservation</button>
                    </form>
                @endif
                </td></tr>
        @empty<tr><td colspan="8" class="invest-empty">No payout schedule generated.</td></tr>@endforelse
        </tbody></table></div><div style="padding:12px 16px">{{ $payouts->links() }}</div>
    </section>


    <section class="ia-panel" id="ia-upgrades">
        <div class="ia-head"><h2>Investment upgrade requests</h2><p>Wallet-only upgrades activate automatically when an existing reconciled profit reserve can cover the revised schedule. If reserve capacity is unavailable, they remain queued. External crypto must be confirmed against the exact remaining amount. Upgrade ROI is fixed automatically at the new package maximum; administrators cannot override it.</p></div>
        <div class="ia-table-wrap"><table class="ia-table"><thead><tr><th>CLIENT / INVESTMENT</th><th>PACKAGE CHANGE</th><th>PRINCIPAL CHANGE</th><th>FUNDING SPLIT</th><th>STATUS</th><th>ADMIN ACTION</th></tr></thead><tbody>
        @forelse($upgrades as $upgrade)
            <tr>
                <td><strong>{{ $upgrade->client_name }}</strong><small class="ia-subtle">{{ $upgrade->client_email }} · Investment #{{ $upgrade->investment_id }} · Upgrade #{{ $upgrade->id }}</small></td>
                <td>{{ $upgrade->old_package_name }} → <strong>{{ $upgrade->new_package_name }}</strong><small class="ia-subtle">New ROI: {{ $upgrade->new_period_roi_percent }}% per {{ $upgrade->new_profit_period_days }} days (package maximum)</small></td>
                <td>USD {{ number_format((float)$upgrade->previous_principal,2) }} → USD {{ number_format((float)$upgrade->target_principal,2) }}<small class="ia-subtle">Difference: USD {{ number_format((float)$upgrade->upgrade_amount,2) }}</small></td>
                <td>REAL Wallet: USD {{ number_format((float)$upgrade->wallet_amount,2) }}<small class="ia-subtle">Crypto remainder: USD {{ number_format((float)$upgrade->external_amount,2) }}</small>
                    @if($upgrade->external_amount > 0)<small class="ia-subtle">Deposit #{{ $upgrade->upgrade_deposit_id }} · {{ $upgrade->upgrade_deposit_status ?: 'Not submitted' }} · verified USD {{ $upgrade->upgrade_verified_amount ?: '—' }}</small>@endif
                </td>
                <td><span class="ia-status {{ $upgrade->status }}">{{ str_replace('_',' ',$upgrade->status) }}</span></td>
                <td>
                    @if($upgrade->status === 'pending_admin_activation')
                    <form method="POST" action="{{ route('admin.investments.upgrades.activate', $upgrade->id) }}" class="ia-review" onsubmit="return confirm('Activate this upgrade on the existing investment and replace future payout terms?')">
                        @csrf
                        <label class="ia-field">Company profit reserve
                            <select name="profit_reconciliation_id" required><option value="">Select profit reserve</option>
                                @foreach($profitFundingOptions as $profitOption)<option value="{{ $profitOption->id }}">{{ $profitOption->reference }} · USD {{ number_format((float)$profitOption->available_amount,2) }} available</option>@endforeach
                            </select>
                        </label>
                        <textarea name="admin_note" minlength="10" maxlength="2000" placeholder="Record activation verification" required></textarea>
                        <button class="ia-btn" type="submit" {{ $profitFundingOptions->isEmpty() ? 'disabled' : '' }}>Activate upgrade</button>
                    </form>
                    @elseif($upgrade->status === 'pending_funding')
                        <span class="ia-subtle">Waiting for the exact crypto remainder to be verified. Reject the linked deposit in the deposit queue to release the wallet hold.</span>
                    @endif
                    @if($upgrade->external_amount <= 0 && in_array($upgrade->status, ['pending_funding', 'pending_admin_activation'], true))
                        <form method="POST" action="{{ route('admin.investments.upgrades.reject', $upgrade->id) }}" class="ia-review" onsubmit="return confirm('Reject this wallet-funded upgrade and return the reserved REAL Wallet amount?')">
                            @csrf
                            <input name="admin_note" minlength="10" maxlength="2000" placeholder="Reason for rejection" required>
                            <button class="ia-btn danger" type="submit">Reject & release wallet</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty<tr><td colspan="6" class="ia-empty">No pending upgrade requests.</td></tr>@endforelse
        </tbody></table></div>
    </section>

    <section class="ia-panel" id="ia-applications">
        <div class="ia-head"><h2>Client investment applications</h2><p>Accept or reject each pending application with a recorded note. Acceptance is blocked until its crypto deposit has been independently verified.</p></div>
        <div class="ia-table-wrap"><table class="ia-table"><thead><tr><th>CLIENT</th><th>PACKAGE</th><th>AMOUNT</th><th>FUNDING</th><th>SUBMITTED</th><th>STATUS</th><th>REVIEW ACTION</th></tr></thead><tbody>
        @forelse($applications as $application)
            @php($applicationTerms = $application->terms_snapshot ? json_decode($application->terms_snapshot, true) : [])
            <tr>
                <td><strong>{{ $application->client_name }}</strong><small style="display:block;color:var(--muted,#91a0b5)">{{ $application->client_email }}</small></td>
                <td>{{ $applicationTerms['package_name'] ?? $application->package_name }}<small style="display:block;color:var(--muted,#91a0b5)">Lock {{ $applicationTerms['principal_lock_days'] ?? $application->duration_days }} days · profit every {{ $applicationTerms['profit_period_days'] ?? $application->profit_period_days }} days</small></td>
                <td><strong>$ {{ number_format((float)$application->amount_usd,2) }}</strong></td>
                <td>
                    <div class="ia-funding-state">
                        @if($application->deposit_status)
                            <span class="ia-status {{ $application->deposit_status }}">{{ str_replace('_', ' ', $application->deposit_status) }}</span>
                            @if($application->deposit_status === 'confirmed')
                                <small>Verified USD {{ number_format((float) $application->deposit_verified_amount, 2) }}</small>
                                @if($application->principal_reconciliation_id)
                                    <small style="color:#67d6a2">Principal reconciled</small>
                                @else
                                    <small style="color:#fca5a5">Principal reconciliation required</small>
                                @endif
                            @else
                                <small>{{ $application->deposit_asset }} · {{ $application->deposit_network }}</small>
                            @endif
                        @else
                            <span class="ia-status blocked">Not submitted</span>
                            <small>Deposit required</small>
                        @endif
                    </div>
                </td>
                <td>{{ \Illuminate\Support\Carbon::parse($application->created_at)->format('d M Y, H:i') }}</td>
                <td><span class="ia-status {{ $application->status }}">{{ $application->status }}</span></td>
                <td>
                    @if($application->status === 'pending')
                    <button class="ia-btn secondary" type="button" data-modal-open="ia-review-application-{{ $application->id }}">Review application</button>
                    <dialog class="ia-modal" id="ia-review-application-{{ $application->id }}">
                      <div class="ia-modal-head"><div><h2>Review investment application</h2><p>{{ $application->client_name }} · {{ $applicationTerms['package_name'] ?? $application->package_name }} · ${{ number_format((float)$application->amount_usd,2) }}</p></div><button type="button" class="ia-modal-close" data-modal-close aria-label="Close">×</button></div>
                      <div class="ia-modal-body">
                    <form method="POST" action="{{ route('admin.investments.applications.review', $application->id) }}" class="ia-review" onsubmit="return confirm('Submit this application decision? It will be recorded in the audit log.')">
                        @csrf
                        <textarea name="admin_note" required minlength="3" maxlength="2000" placeholder="Required review note"></textarea>
                        <div class="ia-actions"><button class="ia-btn" name="status" value="accepted" type="submit" title="Confirm linked deposit first" {{ $application->deposit_status === "confirmed" && $application->principal_reconciliation_id ? "" : "disabled" }}>Accept application</button><button class="ia-btn danger" name="status" value="rejected" type="submit" {{ in_array($application->deposit_status, ["pending", "confirmed"], true) ? "disabled" : "" }}>Reject</button></div>
                        @if($application->deposit_status !== 'confirmed' || !$application->principal_reconciliation_id)
                            <small class="ia-subtle">Acceptance requires a confirmed deposit and an active principal reconciliation linked to this exact application.</small>
                        @endif
                        @if(in_array($application->deposit_status, ['pending', 'confirmed'], true))
                            <small class="ia-subtle">Reject or refund the linked deposit first. A confirmed payment must be fully refunded on-chain before rejecting this application.</small>
                        @endif
                        <div class="ia-modal-actions"><button class="ia-btn secondary" type="button" data-modal-close>Close</button></div>
                    </form>
                      </div>
                    </dialog>
                    @elseif($application->status === 'accepted' && !$application->investment_id)
                    <button class="ia-btn secondary" type="button" data-modal-open="ia-activate-application-{{ $application->id }}">Activate investment</button>
                    <dialog class="ia-modal" id="ia-activate-application-{{ $application->id }}">
                        <div class="ia-modal-head"><div><h2>Activate investment</h2><p>{{ $application->client_name }} · {{ $application->package_name }}</p></div><button type="button" class="ia-modal-close" data-modal-close aria-label="Close">×</button></div>
                        <div class="ia-modal-body">
                            <form method="POST" action="{{ route('admin.investments.applications.activate', $application->id) }}" class="ia-review" onsubmit="return confirm('Activate this investment and reserve its full payout schedule?')">
                                @csrf
                                <label class="ia-field">Approved ROI per completed period (%)<input name="period_roi_percent" type="number" min="{{ $applicationTerms['roi_min_percent'] ?? $application->roi_min_percent }}" max="{{ $applicationTerms['roi_max_percent'] ?? $application->roi_max_percent }}" step="0.0001" required></label>
                                <label class="ia-field">SHELL profit reserve<select name="profit_reconciliation_id" required>
                                    <option value="">Select reconciled profit funding</option>
                                    @foreach($profitFundingOptions as $fundingOption)
                                        <option value="{{ $fundingOption->id }}">{{ $fundingOption->reference }} · USD {{ $fundingOption->available_amount }} available</option>
                                    @endforeach
                                </select></label>
                                <small class="ia-subtle">Activation reserves the full projected profit obligation and the verified principal deposit. No REAL wallet credit occurs at activation.</small>
                                @if($profitFundingOptions->isEmpty())<small class="ia-subtle" style="color:#fca5a5">No unallocated company profit reserve is available. Record reconciled funds before activation.</small>@endif
                                <div class="ia-modal-actions"><button class="ia-btn secondary" type="button" data-modal-close>Cancel</button><button class="ia-btn" type="submit" {{ $profitFundingOptions->isEmpty() ? 'disabled' : '' }}>Activate & reserve schedule</button></div>
                            </form>
                        </div>
                    </dialog>
                    @else
                    <span>{{ $application->investment_id ? 'Activated as investment #'.$application->investment_id : ($application->reviewer_name ?: 'Admin') }}</span><small style="display:block;color:var(--muted,#91a0b5)">{{ $application->reviewed_at }} · {{ $application->admin_note }}</small>
                    @endif
                </td>
            </tr>
        @empty<tr><td colspan="7" class="ia-empty">No investment applications received yet.</td></tr>@endforelse
        </tbody></table></div>
        <div style="padding:12px 16px">{{ $applications->links() }}</div>
    </section>
</div>
@push('scripts')
<script>
document.addEventListener('click', function(event) {
    const opener = event.target.closest('[data-modal-open]');
    if (opener) {
        const dialog = document.getElementById(opener.dataset.modalOpen);
        if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
    }
    if (event.target.closest('[data-modal-close]')) {
        const dialog = event.target.closest('dialog');
        if (dialog) dialog.close();
    }
});
document.querySelectorAll('.ia-modal').forEach(function(dialog) {
    dialog.addEventListener('click', function(event) {
        if (event.target === dialog) dialog.close();
    });
});
</script>
@endpush
@endsection
