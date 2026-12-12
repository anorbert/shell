<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $notificationTitle }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6fa;font-family:Arial,sans-serif;color:#172033;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e5e9f0;border-radius:12px;">
        <tr><td style="padding:28px 32px 12px;">
            <p style="margin:0 0 8px;color:#9a762b;font-size:12px;font-weight:bold;letter-spacing:1.5px;">SHELL AI INVESTMENT</p>
            <h1 style="margin:0;font-size:22px;line-height:1.35;">{{ $notificationTitle }}</h1>
        </td></tr>
        <tr><td style="padding:12px 32px 24px;font-size:15px;line-height:1.7;">
            <p style="margin:0 0 18px;">{{ $notificationBody }}</p>
            @if (!empty($details))
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
                    @foreach ($details as $label => $value)
                        @if ($value !== null && $value !== '')
                            <tr>
                                <td style="padding:9px 12px;border-top:1px solid #edf0f4;color:#687386;font-size:13px;width:42%;">{{ \Illuminate\Support\Str::headline((string) $label) }}</td>
                                <td style="padding:9px 12px;border-top:1px solid #edf0f4;color:#172033;font-size:13px;font-weight:600;word-break:break-word;">{{ is_bool($value) ? ($value ? 'Yes' : 'No') : (is_scalar($value) ? $value : json_encode($value)) }}</td>
                            </tr>
                        @endif
                    @endforeach
                </table>
            @endif
        </td></tr>
        <tr><td style="padding:18px 32px;background:#f8f9fb;border-top:1px solid #edf0f4;color:#7a8494;font-size:12px;line-height:1.6;">
            This is an account-related notification from SHELL. It is not a marketing email. For assistance, contact the support channel shown in your account.
        </td></tr>
    </table>
</body>
</html>
