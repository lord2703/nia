{{-- Overrides Laravel's plain error layout, so every error page (404, 403, 419, 429, 500, 503) looks like
     the portal. Self-contained on purpose: no database, session or app scripts, because it is also
     shown when those are what failed. --}}
@php
    $code = trim($__env->yieldContent('code'));
    $help = [
        '403' => 'You do not have permission to open this page.',
        '404' => 'The page you are looking for does not exist or was moved.',
        '419' => 'Your session expired. Go back, reload the page and try again.',
        '429' => 'Too many attempts in a short time. Please wait a few minutes and try again.',
        '500' => 'Something went wrong on our side. Please try again in a moment. If it keeps happening, tell the BFIA office.',
        '503' => 'The portal is being updated. Please try again in a few minutes.',
    ][$code] ?? 'Something went wrong. Please try again.';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | BFIA Portal</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: linear-gradient(135deg, #0a4d8c, #15803d);
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
            color: #1e293b;
        }

        .card {
            width: 100%;
            max-width: 440px;
            padding: 36px 32px 30px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25);
            text-align: center;
        }

        .logo {
            width: 64px;
            height: 64px;
            object-fit: contain;
        }

        .brand {
            margin: 8px 0 22px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 1.5px;
            color: #15803d;
            text-transform: uppercase;
        }

        .code {
            margin: 0;
            font-size: 56px;
            font-weight: 800;
            line-height: 1;
            color: #0a4d8c;
        }

        h1 {
            margin: 10px 0 8px;
            font-size: 20px;
        }

        p {
            margin: 0 0 24px;
            font-size: 15px;
            line-height: 1.6;
            color: #475569;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }

        .actions a {
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        .primary {
            background: #15803d;
            color: #ffffff;
        }

        .secondary {
            border: 1.5px solid #15803d;
            color: #15803d;
        }

        .primary:hover {
            background: #14532d;
        }

        .secondary:hover {
            background: #15803d;
            color: #ffffff;
        }

        .actions a:focus-visible {
            outline: 3px solid #f59e0b;
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <main class="card">
        <img class="logo" src="{{ asset('images/nia-logo.png') }}" alt="BFIA logo">
        <div class="brand">BFIA Portal</div>
        <div class="code">{{ $code }}</div>
        <h1>@yield('message')</h1>
        <p>{{ $help }}</p>
        <div class="actions">
            <a class="primary" href="{{ url('/') }}">Back to homepage</a>
            <a class="secondary" href="{{ url('/login') }}">Staff sign in</a>
        </div>
    </main>
</body>
</html>
