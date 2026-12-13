<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:24px;background:#f3f5f9;font-family:Arial,sans-serif;color:#172033;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#fff;border:1px solid #e5e9f0;border-radius:12px;">
    <tr><td style="padding:28px 32px 12px;">
        <p style="margin:0 0 8px;color:#b48a37;font-size:12px;font-weight:bold;letter-spacing:2px;">SHELL · CLIENT ANNOUNCEMENT</p>
        <h1 style="margin:0;font-size:22px;line-height:1.35;">{{ $subjectLine }}</h1>
    </td></tr>
    <tr><td style="padding:16px 32px 28px;font-size:15px;line-height:1.75;white-space:pre-line;">{{ $messageBody }}</td></tr>
    <tr><td style="padding:18px 32px;background:#f8f9fb;border-top:1px solid #edf0f4;color:#778295;font-size:12px;line-height:1.6;">
        Sent by {{ $senderName }} on behalf of SHELL. If you need assistance, please contact support through your account.
    </td></tr>
</table>
</body>
</html>
