<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Phantom Trades</title>
</head>
<body style="margin:0;padding:0;background:#f3f5f8;font-family:Arial,Helvetica,sans-serif;color:#172033;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f3f5f8;padding:32px 12px;">
        <tr><td align="center">
            <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;">
                <tr><td style="background:#08122a;padding:30px 36px;text-align:center;">
                    <div style="color:#d4a843;font-size:13px;font-weight:bold;letter-spacing:3px;">PHANTOM TRADES</div>
                    <h1 style="margin:16px 0 0;color:#ffffff;font-size:27px;line-height:1.25;">Welcome aboard!</h1>
                </td></tr>
                <tr><td style="padding:34px 36px 18px;font-size:15px;line-height:1.75;">
                    <p style="margin:0 0 18px;">Hi {{ $user->name }},</p>
                    <p style="margin:0 0 18px;"><strong>Great news — your email address has been verified and your Phantom Trades account is now verified.</strong></p>
                    <p style="margin:0 0 18px;">We're delighted to welcome you to the Phantom Trades community. Thank you for choosing our platform and for placing your trust in us. We know that trust is earned, and we're committed to making your experience clear, dependable and well supported.</p>
                    <p style="margin:0 0 18px;">Phantom Trades brings your trading workspace and account tools together in one place. Take a little time to explore your dashboard, understand the available features and become familiar with the trading conditions before you get started.</p>
                    <h2 style="margin:26px 0 10px;color:#08122a;font-size:17px;">A few helpful first steps</h2>
                    <ol style="margin:0 0 20px;padding-left:22px;">
                        <li style="padding:4px 0;">Visit your dashboard and review your account details.</li>
                        <li style="padding:4px 0;">Explore the platform tools and learn how they work.</li>
                        <li style="padding:4px 0;">Review the applicable trading conditions and risks before placing any trades.</li>
                        <li style="padding:4px 0;">Keep your password and account access details private.</li>
                    </ol>
                    <p style="margin:0 0 20px;">You can access your account using the button below.</p>
                    <p style="margin:26px 0;text-align:center;">
                        <a href="{{ route('dashboard') }}" style="display:inline-block;background:#c9910a;color:#08122a;text-decoration:none;font-weight:bold;padding:13px 25px;border-radius:7px;">Go to My Dashboard</a>
                    </p>
                    <h2 style="margin:28px 0 10px;color:#08122a;font-size:17px;">We're here when you need us</h2>
                    <p style="margin:0 0 18px;">Questions, feedback or need a hand? Please visit our <a href="{{ route('support.index') }}" style="color:#946b08;font-weight:bold;">Support Centre</a> to send our team a request and follow the conversation. We value your feedback and use it to keep improving the platform.</p>
                    @if($supportEmail)
                        <p style="margin:0 0 18px;">You can also reach our support team at <a href="mailto:{{ $supportEmail }}" style="color:#946b08;">{{ $supportEmail }}</a>.</p>
                    @endif
                    <p style="margin:0 0 18px;">Please remember that trading involves risk and losses are possible. Take time to understand the product and never trade with money you cannot afford to lose.</p>
                    <p style="margin:22px 0 0;">Once again, welcome to Phantom Trades. We're glad to have you with us and look forward to supporting your experience.</p>
                    <p style="margin:20px 0 0;">Warm regards,<br><strong>The Phantom Trades Team</strong></p>
                </td></tr>
                <tr><td style="background:#f7f8fa;padding:22px 36px;text-align:center;color:#687386;font-size:12px;line-height:1.7;">
                    <p style="margin:0 0 8px;"><a href="{{ url('/') }}" style="color:#946b08;text-decoration:none;">phantomtrades.co</a></p>
                    <p style="margin:0;">This is an account-related message confirming your successful email verification.</p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
