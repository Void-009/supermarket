<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Download the M-DELIGHT SINGER STORES Android app.">
    <meta name="theme-color" content="#0f172a">
    <title>Download the Android app | M-DELIGHT SINGER STORES</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            font-family: Inter, sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }
        h1, h2, .brand { font-family: Poppins, sans-serif; }
        .wrap {
            max-width: 32rem;
            margin: 0 auto;
            padding: 2rem 1.25rem 3rem;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.75rem;
            font-weight: 700;
            color: #0f172a;
            text-decoration: none;
        }
        .brand img {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.75rem;
            object-fit: cover;
            border: 1px solid #34d399;
        }
        .card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }
        h1 {
            margin: 0 0 0.5rem;
            font-size: 1.65rem;
            line-height: 1.2;
        }
        .lead, .note, li { color: #475569; line-height: 1.55; }
        .lead { margin: 0 0 1.25rem; }
        .download {
            display: block;
            width: 100%;
            text-align: center;
            background: #059669;
            color: #fff;
            font-weight: 700;
            text-decoration: none;
            border-radius: 0.9rem;
            padding: 0.95rem 1rem;
        }
        .download:hover { background: #047857; }
        .download[aria-disabled="true"] {
            background: #94a3b8;
            pointer-events: none;
        }
        h2 {
            margin: 1.5rem 0 0.75rem;
            font-size: 1.05rem;
        }
        ol { margin: 0; padding-left: 1.2rem; }
        li + li { margin-top: 0.55rem; }
        .note { margin: 1.25rem 0 0; font-size: 0.95rem; }
        .shop {
            display: inline-block;
            margin-top: 1.25rem;
            color: #047857;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <main class="wrap">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ asset('android-chrome-192x192.png') }}" alt="">
            M-DELIGHT SINGER STORES
        </a>

        <section class="card">
            <h1>Download the Android app</h1>
            <p class="lead">
                Install the customer app on your Android phone to shop, track orders, and get store alerts.
                Version {{ $versionName }}.
            </p>

            @if($apkAvailable)
                <a class="download" href="{{ $apkUrl }}">Download Android APK</a>
            @else
                <a class="download" href="{{ $apkUrl }}" aria-disabled="true">Android APK is not on this server yet</a>
            @endif

            <h2>How to install</h2>
            <ol>
                <li>Tap <strong>Download Android APK</strong> and wait for the file to finish.</li>
                <li>Open the downloaded file named <strong>mdelight-customer.apk</strong>.</li>
                <li>If Android asks, allow installs from this browser or Files app.</li>
                <li>Tap Install, then open M-DELIGHT and sign in or create an account.</li>
            </ol>

            @if($changelog !== '')
                <p class="note">{{ $changelog }}</p>
            @endif

            <p class="note">iPhone coming later.</p>
            <a class="shop" href="{{ url('/') }}">Continue on the website</a>
        </section>
    </main>
</body>
</html>
