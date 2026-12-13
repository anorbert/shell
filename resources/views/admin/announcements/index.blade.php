@extends('layouts.app')
@section('title', 'Client announcements')
@section('eyebrow', 'CLIENT COMMUNICATIONS')
@section('heading', 'Client announcements')
@section('content')
<style>
.announcement-page{display:grid;gap:18px}
.announcement-page .panel{border:1px solid rgba(148,163,184,.14);background:linear-gradient(145deg,rgba(15,23,42,.94),rgba(10,18,34,.9));border-radius:14px;padding:22px}
.announcement-page .panel h2{margin:0 0 7px;font-size:18px}
.announcement-page .muted{color:#94a3b8;font-size:13px;line-height:1.55}
.announcement-page .field{display:grid;gap:7px;margin-top:16px}
.announcement-page label{font-size:11px;font-weight:800;letter-spacing:.08em;color:#aebbd0}
.announcement-page input,.announcement-page textarea{width:100%;border:1px solid #34445a;border-radius:9px;background:#0b1422;color:#f1f5f9;padding:12px;font:inherit}
.announcement-page textarea{min-height:210px;resize:vertical;line-height:1.6}
.announcement-page .send-row{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:18px}
.announcement-page .checkline{display:flex;align-items:flex-start;gap:9px;color:#cbd5e1;font-size:12px;line-height:1.5}
.announcement-page .checkline input{width:auto;margin-top:2px}
.announcement-page .metric-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.announcement-page .metric{border:1px solid rgba(148,163,184,.14);border-radius:10px;padding:15px;background:#111c2b}
.announcement-page .metric strong{display:block;font-size:24px;color:#f0d99f}
.announcement-page .metric small{color:#94a3b8}
.announcement-page .status{font-size:10px;font-weight:800;letter-spacing:.06em;padding:5px 8px;border-radius:20px;background:#253247;color:#cbd5e1;white-space:nowrap}
.announcement-page .status.sent{background:#12372c;color:#8ce0b6}
.announcement-page .status.completed_with_errors,.announcement-page .status.failed{background:#432329;color:#ffb4bd}
.announcement-page .table-wrap{overflow-x:auto}
.announcement-page table{width:100%;border-collapse:collapse;min-width:680px}
.announcement-page th,.announcement-page td{text-align:left;padding:12px;border-bottom:1px solid #263448;font-size:12px;vertical-align:top}
.announcement-page th{color:#8fa0b7;font-size:10px;letter-spacing:.08em}
@media(max-width:640px){.announcement-page .panel{padding:15px}.announcement-page .metric-grid{grid-template-columns:1fr 1fr}}
</style>
<div class="announcement-page">
    @if(session('status'))<div class="notice-banner"><span class="notice-icon">✓</span><div><strong>Announcement queued</strong><p>{{ session('status') }}</p></div></div>@endif
    @if($errors->any())<div class="form-error">{{ $errors->first() }}</div>@endif
    <section class="panel">
        <span class="eyebrow">NEW BROADCAST</span>
        <h2>Write a message to your clients</h2>
        <p class="muted">One submission creates an in-system notification for every client account and sends an individual email to each client with an email address. Messages are processed in the background; they are not sent instantly from this page.</p>
        <div class="metric-grid">
            <div class="metric"><strong>{{ number_format($clientCount) }}</strong><small>Client accounts receiving an in-system notification</small></div>
            <div class="metric"><strong>{{ number_format($emailCount) }}</strong><small>Client accounts with an email address</small></div>
        </div>
        <form method="POST" action="{{ route('admin.announcements.store') }}">
            @csrf
            <div class="field"><label for="title">IN-SYSTEM NOTIFICATION TITLE</label><input id="title" name="title" maxlength="180" required value="{{ old('title') }}" placeholder="e.g. Important platform update"></div>
            <div class="field"><label for="email_subject">EMAIL SUBJECT</label><input id="email_subject" name="email_subject" maxlength="180" required value="{{ old('email_subject') }}" placeholder="Subject clients will see in their inbox"></div>
            <div class="field"><label for="message">MESSAGE CONTENT</label><textarea id="message" name="message" maxlength="12000" required placeholder="Write the message you want every client to receive...">{{ old('message') }}</textarea><small class="muted">Plain text is used in both channels. New lines are preserved. HTML and scripts are not accepted.</small></div>
            <div class="send-row">
                <label class="checkline"><input type="checkbox" name="confirm_send" value="1" required> I have reviewed this message and authorize sending it to all client accounts.</label>
                <button class="button button-primary" type="submit" onclick="return confirm('Send this announcement to all client accounts? This action cannot be recalled.')">Queue announcement</button>
            </div>
        </form>
    </section>
    <section class="panel">
        <span class="eyebrow">DELIVERY HISTORY</span>
        <h2>Previous announcements</h2>
        <p class="muted">Delivery counts update as the queue processes each client.</p>
        <div class="table-wrap"><table><thead><tr><th>ANNOUNCEMENT</th><th>CREATED BY</th><th>RECIPIENTS</th><th>IN-SYSTEM SENT</th><th>EMAIL SENT</th><th>FAILED</th><th>STATUS</th><th>DATE</th></tr></thead><tbody>
        @forelse($campaigns as $campaign)
            <tr>
                <td><strong>{{ $campaign->title }}</strong><br><span class="muted">{{ $campaign->email_subject }}</span></td>
                <td>{{ $campaign->admin_name }}</td>
                <td>{{ number_format($campaign->recipient_count) }}</td>
                <td>{{ number_format($campaign->sent_count) }}</td>
                <td>{{ number_format($campaign->email_sent_count) }}</td>
                <td>{{ number_format($campaign->failed_count) }}</td>
                <td><span class="status {{ $campaign->status }}">{{ str_replace('_',' ',strtoupper($campaign->status)) }}</span></td>
                <td>{{ \Illuminate\Support\Carbon::parse($campaign->created_at)->format('d M Y, H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No announcements have been sent yet.</td></tr>
        @endforelse
        </tbody></table></div>
        {{ $campaigns->links() }}
    </section>
</div>
@endsection
