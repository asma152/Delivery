<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('code') — @yield('title') | Wassili Route</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --brand:   #2e2161;
            --brand2:  #4f46e5;
            --accent:  #6366f1;
            --bg:      #f1f5fb;
            --card:    #ffffff;
            --text:    #1e293b;
            --muted:   #64748b;
            --border:  #e2e8f0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .err-card {
            background: var(--card);
            border-radius: 24px;
            border: 1px solid var(--border);
            box-shadow: 0 8px 40px rgba(46,33,97,.09);
            padding: 48px 40px 40px;
            max-width: 520px;
            width: 100%;
            text-align: center;
        }

        .err-icon {
            width: 80px; height: 80px;
            border-radius: 22px;
            display: inline-grid;
            place-items: center;
            font-size: 38px;
            margin-bottom: 20px;
        }

        .err-code {
            font-size: 72px;
            font-weight: 900;
            letter-spacing: -3px;
            background: linear-gradient(135deg, var(--brand), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
            margin-bottom: 8px;
        }

        .err-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 10px;
        }

        .err-msg {
            font-size: 14px;
            color: var(--muted);
            line-height: 1.65;
            margin-bottom: 32px;
        }

        .err-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            min-height: 44px;
            padding: 0 22px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--brand), var(--brand2));
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: opacity .15s, transform .15s;
        }
        .btn-primary:hover { opacity: .88; transform: translateY(-1px); }

        .btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            min-height: 44px;
            padding: 0 22px;
            border-radius: 12px;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid var(--border);
            cursor: pointer;
            transition: background .15s;
        }
        .btn-secondary:hover { background: #e9eef7; }

        .err-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 36px;
        }
        .err-logo-dot {
            width: 38px; height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--brand), var(--brand2));
            display: grid; place-items: center;
            color: #fff; font-size: 18px; font-weight: 900;
        }
        .err-logo-name {
            font-size: 18px; font-weight: 900; color: var(--brand);
        }

        .err-divider {
            border: none;
            border-top: 1px solid var(--border);
            margin: 28px 0 20px;
        }

        .err-hint {
            font-size: 12px;
            color: var(--muted);
        }

        @media (max-width: 480px) {
            .err-card { padding: 32px 20px 28px; }
            .err-code  { font-size: 56px; }
            .err-title { font-size: 17px; }
        }
    </style>
    @stack('extra-style')
</head>
<body>
    <div class="err-card">
        <div class="err-logo">
            <div class="err-logo-dot">IZ</div>
            <span class="err-logo-name">Wassili Route</span>
        </div>

        @yield('body')

        <hr class="err-divider">
        <p class="err-hint">
            Si le problème persiste, contactez le support technique.
        </p>
    </div>
</body>
</html>
