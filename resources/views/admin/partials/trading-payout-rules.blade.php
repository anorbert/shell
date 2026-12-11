<details class="panel ops-section" style="--ops-accent:#f59e0b;--ops-tint:rgba(245,158,11,.09);--ops-border:rgba(245,158,11,.22)">
    <summary>
        <div class="panel-head">
            <div><span class="eyebrow">TRADING CONFIGURATION</span><h2><span class="ops-heading-icon">%</span>Duration-based net profit rules</h2><p class="muted">Rates apply to new positions only. Existing positions keep their locked payout.</p></div>
        </div>
        <button class="button button-primary" type="button" onclick="event.preventDefault();document.getElementById('payoutRuleModal').showModal();document.getElementById('payoutRuleModalTitle').textContent='Create duration rule';document.getElementById('payoutRuleForm').action='{{ route('admin.trading-payout-rules.store') }}';document.getElementById('payoutRuleMethod').innerHTML='';document.getElementById('payoutDuration').value='';document.getElementById('payoutProfit').value='';">Add duration</button>
    </summary>
    @if(session('status'))<div class="ops-disclaimer" style="color:#34d399">{{ session('status') }}</div>@endif
    @if($errors->has('payout_rules'))<div class="ops-disclaimer">{{ $errors->first('payout_rules') }}</div>@endif
    <div class="table-wrap"><table class="data-table"><thead><tr><th>DURATION</th><th>NET PROFIT</th><th>TOTAL RETURN ON $100 WIN</th><th>STATUS</th><th>LAST UPDATED</th><th>ACTIONS</th></tr></thead><tbody>
    @forelse($payoutRules as $rule)
        <tr>
            <td><strong>{{ $rule->duration_seconds / 60 }} min</strong></td>
            <td>{{ number_format($rule->profit_basis_points / 100, 2) }}%</td>
            <td>$ {{ number_format(100 + ($rule->profit_basis_points / 100), 2) }}</td>
            <td><span class="table-status {{ $rule->is_enabled ? 'verified' : 'neutral' }}">{{ $rule->is_enabled ? 'ENABLED' : 'DISABLED' }}</span></td>
            <td>{{ $rule->updated_at }}</td>
            <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <button class="button button-secondary" type="button"
                        data-edit-payout-rule
                        data-action="{{ route('admin.trading-payout-rules.update', $rule->id) }}"
                        data-duration="{{ (int) ($rule->duration_seconds / 60) }}"
                        data-profit="{{ number_format($rule->profit_basis_points / 100, 2, '.', '') }}">Edit</button>
                    <form method="POST" action="{{ route('admin.trading-payout-rules.toggle', $rule->id) }}">@csrf<button class="button button-secondary" type="submit">{{ $rule->is_enabled ? 'Disable' : 'Enable' }}</button></form>
                    @if(!$rule->is_enabled)
                        <form method="POST" action="{{ route('admin.trading-payout-rules.destroy', $rule->id) }}" onsubmit="return confirm('Delete this unused duration rule?')">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>
                    @endif
                </div>
            </td>
        </tr>
    @empty<tr><td colspan="6" class="table-empty">No payout rules configured. Add at least one active duration before clients can open trades.</td></tr>@endforelse
    </tbody></table></div>

    <dialog id="payoutRuleModal" class="payout-rule-dialog" aria-labelledby="payoutRuleModalTitle">
        <form id="payoutRuleForm" method="POST" action="{{ route('admin.trading-payout-rules.store') }}">
            @csrf
            <span id="payoutRuleMethod"></span>
            <div class="payout-rule-modal-head">
                <div><span class="eyebrow">TRADING CONFIGURATION</span><h3 id="payoutRuleModalTitle">Create duration rule</h3></div>
                <button class="button button-secondary" type="button" data-close-payout-modal aria-label="Close dialog">✕</button>
            </div>
            <p class="muted">Set how much net profit a winning position earns for this duration. The original stake is returned separately.</p>
            <div class="payout-rule-fields">
                <div><label for="payoutDuration">Duration (minutes)</label><input id="payoutDuration" name="duration_minutes" type="number" min="1" max="10080" placeholder="e.g. 2" required></div>
                <div><label for="payoutProfit">Net profit (%)</label><input id="payoutProfit" name="profit_percentage" type="number" min="0" max="500" step="0.01" placeholder="e.g. 25" required></div>
            </div>
            <div class="payout-rule-modal-actions"><button class="button button-secondary" type="button" data-close-payout-modal>Cancel</button><button class="button button-primary" type="submit">Save rule</button></div>
        </form>
    </dialog>
    <style>
        .payout-rule-dialog{width:min(480px,calc(100% - 28px));max-width:none;padding:0;border:1px solid var(--ops-border);border-radius:16px;background:#0f172a;color:#e2e8f0;box-shadow:0 24px 80px rgba(0,0,0,.55)}
        .payout-rule-dialog::backdrop{background:rgba(2,6,23,.78);backdrop-filter:blur(4px)}
        .payout-rule-dialog form{padding:22px}
        .payout-rule-modal-head,.payout-rule-modal-actions{display:flex;align-items:center;justify-content:space-between;gap:12px}
        .payout-rule-modal-head h3{margin:5px 0 0;font-size:20px}
        .payout-rule-dialog p{font-size:13px;line-height:1.55;margin:14px 0 18px}
        .payout-rule-fields{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .payout-rule-fields label{display:block;font-size:11px;font-weight:800;color:#94a3b8;margin-bottom:7px}
        .payout-rule-fields input{width:100%;min-width:0;box-sizing:border-box;background:#1e293b!important;color:#f8fafc!important;-webkit-text-fill-color:#f8fafc;border:1px solid #475569;border-radius:9px;padding:11px 12px;caret-color:#f8fafc;color-scheme:dark}
        .payout-rule-fields input::placeholder{color:#94a3b8!important;-webkit-text-fill-color:#94a3b8;opacity:1}
        .payout-rule-fields input:focus{outline:none;border-color:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.18)}
        .payout-rule-modal-actions{justify-content:flex-end;margin-top:22px}
        @media(max-width:480px){.payout-rule-fields{grid-template-columns:1fr}.ops-section>summary .button{padding:8px 10px;font-size:11px}}
    </style>
    <script>
        (() => {
            const dialog = document.getElementById('payoutRuleModal');
            if (!dialog || dialog.dataset.bound === '1') return;
            dialog.dataset.bound = '1';
            const form = document.getElementById('payoutRuleForm');
            const title = document.getElementById('payoutRuleModalTitle');
            const method = document.getElementById('payoutRuleMethod');
            const duration = document.getElementById('payoutDuration');
            const profit = document.getElementById('payoutProfit');
            document.querySelectorAll('[data-edit-payout-rule]').forEach(button => {
                button.addEventListener('click', () => {
                    title.textContent = 'Edit duration rule';
                    form.action = button.dataset.action;
                    method.innerHTML = '<input type="hidden" name="_method" value="PUT">';
                    duration.value = button.dataset.duration;
                    profit.value = button.dataset.profit;
                    dialog.showModal();
                    duration.focus();
                });
            });
            dialog.querySelectorAll('[data-close-payout-modal]').forEach(button => button.addEventListener('click', () => dialog.close()));
            dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
        })();
    </script>
    <div class="ops-disclaimer"><strong>Important:</strong> Net profit is additional to the returned stake. A 35% rule on a $100 winning stake pays $35 profit plus $100 stake ($135 total). A losing trade loses its stake; a tie or invalid expiry quote is refunded under the existing settlement policy. Higher rates increase the platform's payout exposure; test and approve real-money economics before enabling a schedule.</div>
</details>