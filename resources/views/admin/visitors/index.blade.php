@extends('layouts.app')
@section('title','Visitor management')
@section('eyebrow','ADMINISTRATION')
@section('heading','Visitor management')
@section('content')
<style>
.visitor-stats{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin-bottom:18px}.visitor-stat,.visitor-panel{background:#111d2d;border:1px solid #ffffff12;border-radius:13px;padding:17px}.visitor-stat small{display:block;color:#8797aa;font-size:10px;text-transform:uppercase;letter-spacing:.1em}.visitor-stat strong{display:block;color:#f1d69b;font-size:25px;margin-top:8px;font-variant-numeric:tabular-nums}.visitor-filter{display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin:14px 0}.visitor-filter label{display:grid;gap:5px;color:#aab6c6;font-size:11px}.visitor-filter input,.visitor-filter select{background:#0c1726;color:#edf2f8;border:1px solid #ffffff20;border-radius:8px;padding:10px;min-height:39px}.visitor-table{width:100%;border-collapse:collapse}.visitor-table th,.visitor-table td{padding:13px 10px;border-bottom:1px solid #ffffff10;text-align:left;font-size:12px}.visitor-table th{color:#8191a5;font-size:9px;letter-spacing:.12em}.visitor-table td small{display:block;color:#8291a5;margin-top:4px}.visitor-link{color:#e2c17e;text-decoration:none;font-weight:700}.visitor-muted{color:#8d9bad}
.visitor-toolbar{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin:0 0 18px}
.visitor-cleanup{display:flex;gap:9px;align-items:center;flex-wrap:wrap}
.visitor-cleanup form{margin:0}
.visitor-action{border:1px solid #ffffff25;border-radius:8px;padding:10px 13px;background:#17263a;color:#e8edf5;font-size:11px;font-weight:700;cursor:pointer}
.visitor-action-danger{background:#421d27;border-color:#a94a5c;color:#ffdce2}
.visitor-cleanup-note{font-size:10px;color:#8998aa;max-width:480px}
.visitor-flash{padding:12px 15px;border:1px solid #3c8b6a66;background:#15352b;color:#b9f0d2;border-radius:9px;margin-bottom:14px;font-size:12px}
@media(max-width:600px){.visitor-toolbar{align-items:flex-start}.visitor-cleanup{width:100%}.visitor-cleanup form,.visitor-action{width:100%}}@media(max-width:900px){.visitor-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.visitor-insights-grid{grid-template-columns:1fr!important}.visitor-table-wrap{overflow:auto}}
</style>
@if(session('status'))
<div class="visitor-flash" role="status">{{ session('status') }}</div>
@endif
<div class="visitor-toolbar">
    <div>
        <div style="font-size:11px;color:#aab6c6;font-weight:700">DATA RETENTION &amp; CLEANUP</div>
        <div class="visitor-cleanup-note" style="margin-top:5px">
            {{ number_format($cleanupCounts['profiles']) }} profiles · {{ number_format($cleanupCounts['sessions']) }} sessions · {{ number_format($cleanupCounts['events']) }} events ({{ number_format($cleanupCounts['page_views']) }} page views).
            Cleanup never deletes client accounts or support tickets.
        </div>
    </div>
    <div class="visitor-cleanup">
        <form method="POST" action="{{ route('admin.visitors.clear-activity') }}" onsubmit="return confirmVisitorCleanup(event, 'CLEAR VISITOR ACTIVITY', 'Clear all saved sessions and visitor events? Visitor profiles will remain in the directory.');">
            @csrf
            <input type="hidden" name="confirmation" value="">
            <button class="visitor-action" type="submit">Clear activity history</button>
        </form>
        <form method="POST" action="{{ route('admin.visitors.delete-all') }}" onsubmit="return confirmVisitorCleanup(event, 'DELETE ALL VISITOR DATA', 'Permanently delete every visitor profile, session and event? This cannot be undone.');">
            @csrf
            <input type="hidden" name="confirmation" value="">
            <button class="visitor-action visitor-action-danger" type="submit">Delete all visitor history</button>
        </form>
    </div>
</div>
<div class="visitor-stats">
@foreach([['Consented visitor profiles',$stats['total'],0],['New today',$stats['today'],0],['Returning · 30 days',$stats['returning'],0],['Linked accounts',$stats['registered'],0],['Page views today',$stats['page_views'],0],['Signup conversion · 30 days',$stats['conversion_rate'],1]] as $item)
<div class="visitor-stat"><small>{{ $item[0] }}</small><strong>{{ number_format((float) ($item[1] ?? 0), $item[2], '.', ',') }}{{ $item[2] ? '%' : '' }}</strong></div>
@endforeach
<div class="visitor-stat"><small>Eligible visitors · 30 days</small><strong>{{ number_format($stats['eligible_30d']) }}</strong></div>
<div class="visitor-stat"><small>Completed registrations · 30 days</small><strong>{{ number_format($stats['registrations_30d']) }}</strong></div>
<div class="visitor-stat"><small>Suspected bot sessions · 30 days</small><strong>{{ number_format($stats['suspected_bots']) }}</strong></div>
</div>
<p class="visitor-muted" style="font-size:11px;margin:-5px 0 18px">Signup conversion = completed registrations divided by consented, human-candidate visitor profiles first seen in the last 30 days. Bot detection is a User-Agent heuristic, not proof that a visitor is automated.</p>
<div class="visitor-insights-grid" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:18px">
    @foreach([['Top acquisition sources',$topSources],['Top landing pages',$topLandingPages],['Top visitor countries',$topCountries]] as $insight)
    <section class="visitor-panel"><h3 style="font-size:12px;margin:0 0 12px">{{ $insight[0] }}</h3>
        @forelse($insight[1] as $row)
        <div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #ffffff10;font-size:11px"><span style="overflow-wrap:anywhere">{{ $row->label }}</span><strong style="white-space:nowrap;color:#e2c17e">{{ number_format($row->visitors) }} visitors · {{ number_format($row->sessions) }} sessions</strong></div>
        @empty<p class="visitor-muted" style="font-size:11px">No eligible activity in the last 30 days.</p>@endforelse
    </section>
    @endforeach
</div>
<section class="visitor-panel">
    <div class="panel-head"><div><span class="eyebrow">AUDIENCE ACTIVITY</span><h2>Visitor directory</h2></div></div>
    <form method="GET" class="visitor-filter">
        <label>Search<input name="q" value="{{ request('q') }}" placeholder="Visitor ID, account name or email"></label>
        <label>Identity<select name="status"><option value="">All visitors</option><option value="anonymous" @selected(request('status')==='anonymous')>Guest / not linked</option><option value="registered" @selected(request('status')==='registered')>Registered</option></select></label>
        <label>Device<select name="device"><option value="">All devices</option>@foreach(['desktop','mobile','tablet'] as $device)<option value="{{ $device }}" @selected(request('device')===$device)>{{ ucfirst($device) }}</option>@endforeach</select></label>
        <label>Source<input name="source" value="{{ request('source') }}" placeholder="Campaign or referrer"></label>
        <label>Traffic<select name="traffic"><option value="">All traffic</option><option value="human_candidate" @selected(request('traffic')==='human_candidate')>Human candidate</option><option value="suspected_bot" @selected(request('traffic')==='suspected_bot')>Suspected bot</option><option value="unknown" @selected(request('traffic')==='unknown')>Unknown</option></select></label>
        <label>Last seen from<input type="date" name="from" value="{{ request('from') }}"></label>
        <label>To<input type="date" name="to" value="{{ request('to') }}"></label>
        <button class="button button-primary" type="submit">Apply filters</button>
        <a class="text-link" href="{{ route('admin.visitors.index') }}">Reset</a>
    </form>
    <div class="visitor-table-wrap"><table class="visitor-table"><thead><tr><th>VISITOR</th><th>IDENTITY</th><th>DEVICE / SOURCE</th><th>TRAFFIC</th><th>LOCATION</th><th>SESSIONS</th><th>PAGE VIEWS</th><th>FIRST SEEN</th><th>LAST SEEN</th><th></th></tr></thead><tbody>
    @forelse($visitors as $visitor)
    <tr><td><strong>{{ $visitor->client_name ?: 'Guest browser' }}</strong><small>{{ substr($visitor->visitor_key,0,8) }}…</small></td><td>{{ $visitor->client_email ?: 'No account linked' }}<small>{{ $visitor->user_id ? 'Linked to a registered account' : 'Guest browser · no login linked' }}</small></td><td>{{ ucfirst($visitor->last_device ?: 'Unknown') }}<small>{{ $visitor->last_source ?: 'Direct / unknown' }}<br>First touch: {{ $visitor->first_source ?: 'Direct / unknown' }}</small></td><td>{{ str_replace('_',' ', $visitor->last_traffic ?: 'unknown') }}</td><td>{{ collect([$visitor->last_city, $visitor->last_region, $visitor->last_country_code])->filter()->implode(', ') ?: 'Unknown' }}</td><td>{{ number_format($visitor->session_count) }}</td><td>{{ number_format($visitor->page_views) }}</td><td>{{ \Illuminate\Support\Carbon::parse($visitor->first_seen_at)->format('d M Y, H:i') }}</td><td>{{ \Illuminate\Support\Carbon::parse($visitor->last_seen_at)->diffForHumans() }}</td><td><a class="visitor-link" href="{{ route('admin.visitors.show',$visitor->id) }}">View profile →</a></td></tr>
    @empty<tr><td colspan="10" class="visitor-muted">No consented visitor records yet. Records appear only after a visitor accepts optional analytics.</td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination-wrap">{{ $visitors->links() }}</div>
</section>
<script>
function confirmVisitorCleanup(event, requiredPhrase, message) {
    event.preventDefault();
    const form = event.currentTarget;
    if (!window.confirm(message)) return false;
    const typed = window.prompt('Type exactly: ' + requiredPhrase);
    if (typed !== requiredPhrase) {
        window.alert('Confirmation did not match. Nothing was deleted.');
        return false;
    }
    form.querySelector('input[name="confirmation"]').value = typed;
    form.submit();
    return false;
}
</script>
@endsection
