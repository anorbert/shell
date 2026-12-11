<details class="panel ops-section" open style="--ops-accent:#f59e0b;--ops-tint:rgba(245,158,11,.09);--ops-border:rgba(245,158,11,.22)">
    <summary><div class="panel-head"><div><span class="eyebrow">TRADING CONFIGURATION</span><h2><span class="ops-heading-icon">%</span>Duration-based net profit rules</h2><p class="muted">Rates apply to new positions only. Existing positions keep their locked payout.</p></div></div></summary>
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
                <form method="POST" action="{{ route('admin.trading-payout-rules.update', $rule->id) }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
                    @csrf @method('PUT')
                    <input aria-label="Duration in minutes" name="duration_minutes" type="number" min="1" max="10080" value="{{ (int) ($rule->duration_seconds / 60) }}" required style="width:85px">
                    <input aria-label="Net profit percentage" name="profit_percentage" type="number" min="0" max="500" step="0.01" value="{{ number_format($rule->profit_basis_points / 100, 2, '.', '') }}" required style="width:95px">
                    <button class="button button-secondary" type="submit">Save</button>
                </form>
                <div style="display:flex;gap:6px;margin-top:7px;flex-wrap:wrap">
                    <form method="POST" action="{{ route('admin.trading-payout-rules.toggle', $rule->id) }}">@csrf<button class="button button-secondary" type="submit">{{ $rule->is_enabled ? 'Disable' : 'Enable' }}</button></form>
                    @if(!$rule->is_enabled)
                        <form method="POST" action="{{ route('admin.trading-payout-rules.destroy', $rule->id) }}" onsubmit="return confirm('Delete this unused duration rule?')">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Delete</button></form>
                    @endif
                </div>
            </td>
        </tr>
    @empty<tr><td colspan="6" class="table-empty">No payout rules configured. Add at least one active duration before clients can open trades.</td></tr>@endforelse
    </tbody></table></div>
    <form method="POST" action="{{ route('admin.trading-payout-rules.store') }}" class="ops-filter" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        @csrf
        <div><label>NEW DURATION (MINUTES)</label><input name="duration_minutes" type="number" min="1" max="10080" placeholder="e.g. 2" required></div>
        <div><label>NET PROFIT (%)</label><input name="profit_percentage" type="number" min="0" max="500" step="0.01" placeholder="e.g. 25" required></div>
        <div class="ops-filter-actions"><button class="button button-primary" type="submit">Add duration rule</button></div>
    </form>
    <div class="ops-disclaimer"><strong>Important:</strong> Net profit is additional to the returned stake. A 35% rule on a $100 winning stake pays $35 profit plus $100 stake ($135 total). A losing trade loses its stake; a tie or invalid expiry quote is refunded under the existing settlement policy. Higher rates increase the platform's payout exposure; test and approve real-money economics before enabling a schedule.</div>
</details>
