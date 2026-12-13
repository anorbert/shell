@extends('layouts.app')
@section('title', 'Client announcements')
@section('eyebrow', 'CLIENT COMMUNICATIONS')
@section('heading', 'Announcements')

@section('content')
<style>
    .broadcast-page{display:grid;gap:22px;max-width:1440px;margin:0 auto}
    .broadcast-page *{box-sizing:border-box}
    .broadcast-hero{position:relative;overflow:hidden;display:flex;align-items:flex-start;justify-content:space-between;gap:24px;padding:26px 28px;border:1px solid #34445a;border-radius:16px;background:radial-gradient(ellipse at 90% 0%,rgba(201,145,10,.14),transparent 38%),linear-gradient(135deg,#111e30,#0b1422 72%);box-shadow:0 14px 35px rgba(0,0,0,.12)}
    .broadcast-hero-copy{max-width:720px;min-width:0}
    .broadcast-kicker{display:inline-flex;align-items:center;gap:8px;color:#d8b66b;font-size:10px;font-weight:800;letter-spacing:.16em;text-transform:uppercase}
    .broadcast-kicker:before{content:"";width:7px;height:7px;border-radius:50%;background:#d4a843;box-shadow:0 0 0 4px rgba(212,168,67,.12)}
    .broadcast-hero h2{margin:12px 0 8px;color:#f4f6fa;font:800 clamp(21px,2.5vw,29px)/1.2 'Manrope',sans-serif;letter-spacing:-.035em}
    .broadcast-hero p{max-width:680px;margin:0;color:#a4b1c3;font-size:13px;line-height:1.7}
    .broadcast-hero-tag{flex:0 0 auto;display:grid;place-items:center;width:54px;height:54px;border:1px solid rgba(212,168,67,.3);border-radius:15px;background:rgba(212,168,67,.09);color:#e2c47e;font-size:22px}
    .broadcast-alert{display:flex;align-items:flex-start;gap:12px;padding:14px 16px;border:1px solid rgba(91,190,145,.25);border-radius:12px;background:rgba(24,104,72,.13);color:#b9efd3;font-size:12px;line-height:1.6}
    .broadcast-alert.error{border-color:rgba(245,110,125,.28);background:rgba(130,35,48,.14);color:#ffc0c7}
    .broadcast-alert strong{display:block;margin-bottom:2px;color:inherit;font-size:13px}
    .broadcast-metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .broadcast-metric{display:flex;align-items:center;gap:14px;min-width:0;padding:18px 20px;border:1px solid #2a394e;border-radius:13px;background:linear-gradient(145deg,#121f31,#0e1827)}
    .broadcast-metric-icon{display:grid;place-items:center;flex:0 0 42px;width:42px;height:42px;border-radius:11px;background:#263246;color:#d8bd7d;font-size:18px}
    .broadcast-metric-copy{display:grid;gap:4px;min-width:0}
    .broadcast-metric-copy strong{color:#f4f6fa;font:800 24px/1 'Manrope',sans-serif;font-variant-numeric:tabular-nums}
    .broadcast-metric-copy span{color:#91a1b6;font-size:11px;line-height:1.4}
    .broadcast-composer{display:grid;grid-template-columns:minmax(0,1fr) 270px;gap:0;border:1px solid #2b3a4f;border-radius:15px;overflow:hidden;background:#101b2a;box-shadow:0 12px 32px rgba(0,0,0,.1)}
    .broadcast-form{min-width:0;padding:25px 27px}
    .broadcast-side{padding:24px 21px;border-left:1px solid #2b3a4f;background:linear-gradient(180deg,#142135,#101a29)}
    .broadcast-section-head{display:flex;align-items:flex-start;gap:12px;margin-bottom:22px}
    .broadcast-section-icon{display:grid;place-items:center;flex:0 0 38px;width:38px;height:38px;border-radius:10px;background:rgba(212,168,67,.11);color:#dfc17b;font-size:17px}
    .broadcast-section-head h3{margin:0 0 5px;color:#f0f3f8;font:750 16px/1.3 'Manrope',sans-serif}
    .broadcast-section-head p{margin:0;color:#8f9eb2;font-size:12px;line-height:1.55}
    .broadcast-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px}
    .broadcast-field{display:grid;gap:8px;min-width:0}
    .broadcast-field.full{grid-column:1/-1}
    .broadcast-field label{color:#b8c4d4;font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
    .broadcast-field input,.broadcast-field textarea{display:block;width:100%;min-width:0;border:1px solid #35465c;border-radius:9px;outline:none;background:#0a1422;color:#f1f5f9;padding:12px 13px;font:500 13px/1.5 'DM Sans',sans-serif;transition:border-color .18s,box-shadow .18s}
    .broadcast-field input{height:46px}
    .broadcast-field textarea{min-height:190px;resize:vertical;line-height:1.7}
    .broadcast-field input::placeholder,.broadcast-field textarea::placeholder{color:#68788e}
    .broadcast-field input:focus,.broadcast-field textarea:focus{border-color:#b38b3d;box-shadow:0 0 0 3px rgba(212,168,67,.1)}
    .broadcast-field .field-hint{color:#8190a5;font-size:10px;line-height:1.5}
    .broadcast-field .field-error{color:#ff9ca8;font-size:11px}
    .broadcast-consent{display:flex;align-items:flex-start;gap:10px;margin-top:19px;padding:13px 14px;border:1px solid #2c3b50;border-radius:10px;background:#0c1624;color:#aebbd0;font-size:11px;line-height:1.55}
    .broadcast-consent input{flex:0 0 auto;width:15px;height:15px;margin:1px 0 0;accent-color:#c99a3e}
    .broadcast-actions{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:20px;padding-top:18px;border-top:1px solid #2b3a4e}
    .broadcast-actions-note{max-width:390px;color:#8291a5;font-size:10px;line-height:1.55}
    .broadcast-submit{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:44px;padding:0 19px;border:1px solid #d5ad5c;border-radius:9px;background:linear-gradient(135deg,#d4ad61,#b98732);color:#171b22;font:800 12px 'Manrope',sans-serif;cursor:pointer;box-shadow:0 6px 16px rgba(185,135,50,.16);transition:transform .15s,filter .15s}
    .broadcast-submit:hover{filter:brightness(1.06);transform:translateY(-1px)}
    .broadcast-submit:focus-visible{outline:3px solid rgba(212,168,67,.3);outline-offset:3px}
    .broadcast-side h4{margin:0 0 14px;color:#e7ebf2;font:750 12px 'Manrope',sans-serif}
    .broadcast-channel{display:flex;align-items:flex-start;gap:10px;padding:12px 0;border-bottom:1px solid #2a394d}
    .broadcast-channel:last-of-type{border-bottom:0}
    .broadcast-channel-icon{display:grid;place-items:center;flex:0 0 29px;width:29px;height:29px;border-radius:8px;background:#243248;color:#d7bd80;font-size:13px}
    .broadcast-channel strong{display:block;margin:1px 0 4px;color:#dce3ed;font-size:11px}
    .broadcast-channel span{display:block;color:#8999ae;font-size:10px;line-height:1.55}
    .broadcast-side-note{margin-top:16px;padding:12px;border:1px solid rgba(212,168,67,.2);border-radius:9px;background:rgba(212,168,67,.06);color:#b8a77e;font-size:10px;line-height:1.6}
    .broadcast-history{overflow:hidden;border:1px solid #2b3a4f;border-radius:15px;background:#101b2a}
    .broadcast-history-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;padding:22px 24px;border-bottom:1px solid #2b3a4f}
    .broadcast-history-head h3{margin:0 0 5px;color:#f0f3f8;font:750 16px 'Manrope',sans-serif}
    .broadcast-history-head p{margin:0;color:#8f9eb2;font-size:11px;line-height:1.5}
    .broadcast-history-label{color:#d4b66f;font-size:9px;font-weight:800;letter-spacing:.13em;text-transform:uppercase}
    .broadcast-table-wrap{width:100%;overflow-x:auto}
    .broadcast-table{width:100%;min-width:900px;border-collapse:collapse}
    .broadcast-table th{padding:12px 15px;background:#0d1725;color:#8191a7;text-align:left;font-size:9px;font-weight:800;letter-spacing:.1em;white-space:nowrap}
    .broadcast-table td{padding:15px;border-top:1px solid #253449;color:#c7d0dd;text-align:left;font-size:11px;vertical-align:middle}
    .broadcast-table tbody tr:hover{background:rgba(255,255,255,.018)}
    .broadcast-campaign-title{display:block;max-width:240px;overflow:hidden;color:#eef2f7;font-size:12px;font-weight:700;text-overflow:ellipsis;white-space:nowrap}
    .broadcast-campaign-subject{display:block;max-width:240px;margin-top:4px;overflow:hidden;color:#8292a8;font-size:10px;text-overflow:ellipsis;white-space:nowrap}
    .broadcast-number{font-variant-numeric:tabular-nums;font-weight:700;color:#e2e8f0}
    .broadcast-status{display:inline-flex;align-items:center;gap:6px;padding:5px 8px;border:1px solid #34445a;border-radius:30px;background:#1c2a3d;color:#c2ccda;font-size:9px;font-weight:800;letter-spacing:.04em;white-space:nowrap}
    .broadcast-status:before{content:"";width:6px;height:6px;border-radius:50%;background:#8fa0b5}
    .broadcast-status.sent{border-color:rgba(87,190,143,.25);background:rgba(27,111,76,.15);color:#91dfb7}
    .broadcast-status.sent:before{background:#6dc99a}
    .broadcast-status.completed_with_errors,.broadcast-status.failed,.broadcast-status.dispatch_failed{border-color:rgba(240,107,122,.25);background:rgba(137,39,53,.15);color:#ffadb7}
    .broadcast-status.completed_with_errors:before,.broadcast-status.failed:before,.broadcast-status.dispatch_failed:before{background:#f17d8a}
    .broadcast-status.sending{border-color:rgba(212,168,67,.25);background:rgba(150,111,35,.12);color:#e8ca83}
    .broadcast-status.sending:before{background:#d4a843}
    .broadcast-empty{padding:38px 20px!important;text-align:center!important;color:#8797ad!important}
    .broadcast-pagination{padding:16px 20px;border-top:1px solid #253449}
    .broadcast-pagination nav{display:flex;justify-content:flex-end}
    @media(max-width:900px){.broadcast-composer{grid-template-columns:minmax(0,1fr)}.broadcast-side{border-left:0;border-top:1px solid #2b3a4f}.broadcast-side-inner{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 20px}.broadcast-side h4,.broadcast-side-note{grid-column:1/-1}.broadcast-channel:nth-of-type(3){border-bottom:0}}
    @media(max-width:640px){.broadcast-page{gap:15px}.broadcast-hero{padding:20px 18px}.broadcast-hero-tag{width:42px;height:42px;border-radius:12px;font-size:18px}.broadcast-metrics{gap:9px}.broadcast-metric{align-items:flex-start;gap:9px;padding:13px 11px}.broadcast-metric-icon{width:32px;height:32px;flex-basis:32px;font-size:14px}.broadcast-metric-copy strong{font-size:20px}.broadcast-metric-copy span{font-size:9px}.broadcast-form{padding:20px 16px}.broadcast-fields{grid-template-columns:minmax(0,1fr);gap:14px}.broadcast-field.full{grid-column:auto}.broadcast-side{padding:18px 16px}.broadcast-side-inner{grid-template-columns:minmax(0,1fr)}.broadcast-side h4,.broadcast-side-note{grid-column:auto}.broadcast-channel:nth-of-type(3){border-bottom:1px solid #2a394d}.broadcast-actions{align-items:stretch}.broadcast-actions-note{max-width:none}.broadcast-submit{width:100%}.broadcast-history-head{padding:18px 16px}.broadcast-pagination{padding:12px}}
</style>

<div class="broadcast-page">
    <header class="broadcast-hero">
        <div class="broadcast-hero-copy">
            <span class="broadcast-kicker">Client communications</span>
            <h2>Reach your clients in one place.</h2>
            <p>Create a single announcement and deliver it through the in-app notification centre and email. Review the audience size before you send the announcement, then track each delivery channel from the history below.</p>
        </div>
        <div class="broadcast-hero-tag" aria-hidden="true">✉</div>
    </header>

    @if(session('status'))
        <div class="broadcast-alert" role="status">
            <span aria-hidden="true">✓</span>
            <div><strong>Campaign accepted</strong>{{ session('status') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="broadcast-alert error" role="alert">
            <span aria-hidden="true">!</span>
            <div><strong>Please review the form</strong>{{ $errors->first() }}</div>
        </div>
    @endif

    <section class="broadcast-metrics" aria-label="Announcement audience">
        <div class="broadcast-metric">
            <div class="broadcast-metric-icon" aria-hidden="true">♙</div>
            <div class="broadcast-metric-copy">
                <strong>{{ number_format($clientCount) }}</strong>
                <span>Client accounts · in-app audience</span>
            </div>
        </div>
        <div class="broadcast-metric">
            <div class="broadcast-metric-icon" aria-hidden="true">✉</div>
            <div class="broadcast-metric-copy">
                <strong>{{ number_format($emailCount) }}</strong>
                <span>Email-verified clients with an email address</span>
            </div>
        </div>
    </section>

    <section class="broadcast-composer">
        <div class="broadcast-form">
            <div class="broadcast-section-head">
                <div class="broadcast-section-icon" aria-hidden="true">✎</div>
                <div>
                    <h3>Compose announcement</h3>
                    <p>Write the notification and email content. The message body is shared across both channels.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.announcements.store') }}">
                @csrf
                <div class="broadcast-fields">
                    <div class="broadcast-field">
                        <label for="title">In-app notification title</label>
                        <input id="title" name="title" maxlength="180" required value="{{ old('title') }}" placeholder="e.g. Important account update" autocomplete="off">
                        @error('title')<span class="field-error">{{ $message }}</span>@enderror
                        <span class="field-hint">Shown as the heading in each client's notification centre.</span>
                    </div>

                    <div class="broadcast-field">
                        <label for="email_subject">Email subject</label>
                        <input id="email_subject" name="email_subject" maxlength="180" required value="{{ old('email_subject') }}" placeholder="Write a clear email subject" autocomplete="off">
                        @error('email_subject')<span class="field-error">{{ $message }}</span>@enderror
                        <span class="field-hint">Shown in the recipient's email inbox.</span>
                    </div>

                    <div class="broadcast-field full">
                        <label for="message">Announcement message</label>
                        <textarea id="message" name="message" maxlength="12000" required placeholder="Write your announcement here. Keep it clear, useful and easy to understand...">{{ old('message') }}</textarea>
                        @error('message')<span class="field-error">{{ $message }}</span>@enderror
                        <span class="field-hint">Plain text is sent to both channels. Line breaks are preserved; HTML and scripts are not accepted.</span>
                    </div>
                </div>

                <label class="broadcast-consent">
                    <input type="checkbox" name="confirm_send" value="1" required @checked(old('confirm_send'))>
                    <span>I have checked the title, subject and message. I understand the in-app notification will reach all {{ number_format($clientCount) }} client accounts, while email will be sent only to clients with a verified email address ({{ number_format($emailCount) }} eligible accounts). Delivery cannot be recalled once it begins.</span>
                </label>
                @error('confirm_send')<span class="field-error">{{ $message }}</span>@enderror

                <div class="broadcast-actions">
                    <span class="broadcast-actions-note">Delivery starts automatically in the background. The server queue worker must be running; email also requires valid SMTP settings.</span>
                    <button class="broadcast-submit" type="submit" onclick="return confirm('Send the in-app announcement to all client accounts and email only to email-verified clients? This action cannot be recalled once delivery begins.')">
                        <span aria-hidden="true">➤</span> Send announcement
                    </button>
                </div>
            </form>
        </div>

        <aside class="broadcast-side">
            <div class="broadcast-side-inner">
                <h4>Automatic delivery</h4>
                <div class="broadcast-channel">
                    <div class="broadcast-channel-icon" aria-hidden="true">▣</div>
                    <div><strong>In-system notification</strong><span>Every client account receives the announcement in the app.</span></div>
                </div>
                <div class="broadcast-channel">
                    <div class="broadcast-channel-icon" aria-hidden="true">✉</div>
                    <div><strong>Email delivery</strong><span>An individual email is sent only to clients whose email address is verified. KYC status is not considered.</span></div>
                </div>
                <div class="broadcast-channel">
                    <div class="broadcast-channel-icon" aria-hidden="true">↻</div>
                    <div><strong>Automatic processing</strong><span>The server processes each recipient automatically and retries temporary failures.</span></div>
                </div>
                <div class="broadcast-side-note"><strong>Audience rules:</strong> In-app notifications go to all client accounts. Emails go only to clients with a non-empty address and a verified email timestamp. KYC approval is not required.</div>
            </div>
        </aside>
    </section>

    <section class="broadcast-history">
        <div class="broadcast-history-head">
            <div>
                <span class="broadcast-history-label">Campaign records</span>
                <h3>Delivery history</h3>
                <p>Track in-app and email delivery independently while the background worker processes recipients.</p>
            </div>
        </div>

        <div class="broadcast-table-wrap">
            <table class="broadcast-table">
                <thead>
                    <tr>
                        <th>ANNOUNCEMENT</th>
                        <th>CREATED BY</th>
                        <th>RECIPIENTS</th>
                        <th>IN-APP SENT</th>
                        <th>EMAIL SENT</th>
                        <th>FAILED</th>
                        <th>STATUS</th>
                        <th>CREATED</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campaigns as $campaign)
                        <tr>
                            <td>
                                <span class="broadcast-campaign-title" title="{{ $campaign->title }}">{{ $campaign->title }}</span>
                                <span class="broadcast-campaign-subject" title="{{ $campaign->email_subject }}">{{ $campaign->email_subject }}</span>
                            </td>
                            <td>{{ $campaign->admin_name }}</td>
                            <td class="broadcast-number">{{ number_format($campaign->recipient_count) }}</td>
                            <td class="broadcast-number">{{ number_format($campaign->sent_count) }}</td>
                            <td class="broadcast-number">{{ number_format($campaign->email_sent_count) }}</td>
                            <td class="broadcast-number">{{ number_format($campaign->failed_count) }}</td>
                            <td><span class="broadcast-status {{ $campaign->status }}">{{ str_replace('_', ' ', strtoupper($campaign->status)) }}</span></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($campaign->created_at)->format('d M Y, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="broadcast-empty">No announcements yet. Your sent campaigns will appear here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($campaigns->hasPages())
            <div class="broadcast-pagination">{{ $campaigns->links() }}</div>
        @endif
    </section>
</div>
@endsection
