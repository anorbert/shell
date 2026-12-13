<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:0;background-color:#eef1f5;font-family:Arial,Helvetica,sans-serif;color:#172033;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
        An important update from SHELL Financial Terminal.
    </div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#eef1f5;padding:34px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:640px;background:#ffffff;border:1px solid #e2e7ee;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="padding:25px 34px;background:#081222;border-bottom:3px solid #c99b45;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <div style="font-size:25px;line-height:1;font-weight:800;letter-spacing:4px;color:#f5f0e5;">SHELL</div>
                                        <div style="margin-top:7px;font-size:9px;line-height:1.4;font-weight:700;letter-spacing:2px;color:#c5a66a;">FINANCIAL TERMINAL</div>
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="display:inline-block;padding:7px 10px;border:1px solid #695634;border-radius:20px;color:#e4c98f;font-size:9px;line-height:1;font-weight:700;letter-spacing:1px;">CLIENT UPDATE</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:34px 34px 10px;">
                            <p style="margin:0 0 11px;color:#a47b35;font-size:10px;line-height:1.4;font-weight:800;letter-spacing:1.8px;text-transform:uppercase;">A message from SHELL</p>
                            <h1 style="margin:0;color:#111c2d;font-size:25px;line-height:1.3;font-weight:750;letter-spacing:-.4px;">{{ $subjectLine }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 34px 34px;">
                            <div style="padding:22px 23px;background:#f7f8fa;border:1px solid #e9edf2;border-left:3px solid #c99b45;border-radius:9px;color:#344154;font-size:15px;line-height:1.85;white-space:pre-line;overflow-wrap:anywhere;">{{ $messageBody }}</div>
                            <p style="margin:23px 0 0;color:#596579;font-size:13px;line-height:1.7;">
                                Sent by <strong style="color:#172033;">{{ $senderName }}</strong> on behalf of SHELL Financial Terminal.
                            </p>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin-top:23px;">
                                <tr>
                                    <td bgcolor="#172438" style="border-radius:7px;">
                                        <a href="{{ rtrim(config('app.url'), '/') }}/login" style="display:inline-block;padding:13px 20px;color:#f5e7c4;text-decoration:none;font-size:12px;line-height:1;font-weight:700;letter-spacing:.3px;">OPEN YOUR ACCOUNT&nbsp; &rarr;</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:25px 34px;background:#f5f6f8;border-top:1px solid #e7ebf0;">
                            <p style="margin:0 0 12px;color:#172438;font-size:12px;line-height:1.5;font-weight:800;letter-spacing:.5px;">Need assistance?</p>
                            <p style="margin:0 0 17px;color:#667286;font-size:12px;line-height:1.7;">
                                Contact our support team at
                                <a href="mailto:{{ config('app.support_email') }}" style="color:#8a672d;text-decoration:underline;font-weight:700;">{{ config('app.support_email') }}</a>.
                            </p>
                            <p style="margin:0 0 12px;font-size:11px;line-height:1.7;">
                                <a href="{{ rtrim(config('app.url'), '/') }}" style="color:#8a672d;text-decoration:none;font-weight:700;">Visit SHELL</a>
                                <span style="padding:0 8px;color:#b4bdc9;">|</span>
                                <a href="{{ rtrim(config('app.url'), '/') }}/login" style="color:#8a672d;text-decoration:none;font-weight:700;">Sign in</a>
                                <span style="padding:0 8px;color:#b4bdc9;">|</span>
                                <a href="mailto:{{ config('app.support_email') }}" style="color:#8a672d;text-decoration:none;font-weight:700;">Contact support</a>
                            </p>
                            <div style="height:1px;background:#e0e5eb;margin:17px 0;"></div>
                            <p style="margin:0;color:#788395;font-size:10px;line-height:1.7;">
                                <strong style="color:#4c5869;">{{ config('app.company_name') }}</strong><br>
                                {{ config('app.business_address') }}
                            </p>
                            <p style="margin:13px 0 0;color:#9aa3af;font-size:10px;line-height:1.6;">
                                This is an account communication from SHELL Financial Terminal. Please do not reply directly to this automated email. Use the support contact above if you need help.
                            </p>
                        </td>
                    </tr>
                </table>
                <p style="margin:17px 0 0;color:#9aa3af;font-size:10px;line-height:1.5;text-align:center;">
                    &copy; {{ date('Y') }} {{ config('app.company_name') }}. All rights reserved.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
