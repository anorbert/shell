<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Temporarily unavailable | SHELL</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #08122a;
            color: #f8fafc;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        main {
            width: min(100%, 480px);
            padding: 36px;
            border: 1px solid rgba(212, 168, 67, .24);
            border-radius: 18px;
            background: #101d38;
            text-align: center;
        }
        .brand { color: #d4a843; font-size: 13px; font-weight: 800; letter-spacing: .22em; }
        h1 { margin: 24px 0 12px; font-size: 25px; }
        p { color: #b8c3d6; line-height: 1.7; }
        a {
            display: inline-block;
            margin-top: 16px;
            padding: 12px 20px;
            border-radius: 9px;
            background: #d4a843;
            color: #08122a;
            font-weight: 700;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <main>
        <div class="brand">SHELL</div>
        <h1>We couldn't load this page</h1>
        <p>Something went wrong while processing your request. Please try again in a moment.</p>
        <a href="{{ route('dashboard') }}">Return to dashboard</a>
    </main>
</body>
</html>
