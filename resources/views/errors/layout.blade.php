<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#132238">
    <title>@yield('code') · @yield('title') · SmartHome</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#f5f7f4;color:#152235;font-family:system-ui,-apple-system,'Segoe UI',sans-serif}
        .err-card{width:100%;max-width:400px;background:#fff;border:1px solid #e4ebe5;border-radius:20px;padding:32px 26px;text-align:center;box-shadow:0 16px 38px rgba(19,34,56,.08)}
        .err-mark{width:54px;height:54px;margin:0 auto 14px;border-radius:16px;background:#132238;display:grid;place-items:center}
        .err-mark svg{width:32px;height:32px;display:block}
        .err-code{display:inline-block;padding:4px 10px;border-radius:99px;background:#edf5ef;color:#1f6b43;font-size:12px;font-weight:800;letter-spacing:.6px;margin-bottom:10px}
        h1{font-size:21px;margin:0 0 8px;letter-spacing:-.4px}
        p{font-size:14px;color:#62717c;margin:0 0 22px;line-height:1.55}
        .err-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
        .btn{display:inline-block;padding:11px 18px;border-radius:12px;font-size:13px;font-weight:700;text-decoration:none}
        .btn-primary{background:#25865d;color:#fff}
        .btn-soft{background:#eaf4ee;color:#1d6443}
    </style>
</head>
<body>
    <main class="err-card">
        <div class="err-mark" aria-hidden="true">
            <svg viewBox="0 0 256 256" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path fill="#b4ebc9" fill-rule="evenodd" d="M 116 30 A 17 17 0 0 1 140 30 L 214 104 A 20 20 0 0 1 220 118 V 206 A 28 28 0 0 1 192 234 H 146 V 175 A 44 44 0 1 0 110 175 V 234 H 64 A 28 28 0 0 1 36 206 V 118 A 20 20 0 0 1 42 104 Z"/>
                <circle cx="128" cy="134" r="21" fill="#ffffff"/>
            </svg>
        </div>
        <span class="err-code">ERROR @yield('code')</span>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="err-actions">
            <a class="btn btn-primary" href="/">Kembali ke Beranda</a>
            <a class="btn btn-soft" href="">Muat ulang</a>
        </div>
    </main>
</body>
</html>
