<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion · Wassili Route</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('shared.pwa')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Poppins:wght@700;800;900&display=swap" rel="stylesheet">
    <style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
body,input,button,select,textarea{font-family:'Inter',system-ui,sans-serif;-webkit-font-smoothing:antialiased}
.ti{font-family:'tabler-icons'!important;font-style:normal;font-weight:400;line-height:1;display:inline-block}

body{
    min-height:100vh;display:flex;
    background:radial-gradient(ellipse 900px 700px at 50% -10%,#EEF3FA 0%,#F2F5FA 55%,#F2F5FA 100%);
}

/* ── LAYOUT ── */
.lw{display:flex;width:100%;min-height:100vh}

/* ── CENTERED PANEL ── */
.rp{flex:1;display:flex;align-items:center;justify-content:center;padding:56px 5%;background:transparent}
.rp-card{width:100%;max-width:600px;background:#fff;border:1px solid #E7EEF6;border-radius:26px;padding:60px 56px;box-shadow:0 30px 80px rgba(15,36,68,.09)}
.rp-logo{display:flex;flex-direction:column;align-items:center;text-align:center;margin-bottom:34px}
.rp-logo img{height:104px;width:auto;object-fit:contain;margin-bottom:14px}
.rp-logo-n{font-family:'Poppins',sans-serif;font-size:32px;font-weight:800;color:#0a0a1a;letter-spacing:-.02em}
.rp-logo-s{font-size:13.5px;font-weight:700;color:#A87A1E;letter-spacing:.08em;text-transform:uppercase;margin-top:4px}
.rp-badge{
    display:flex;align-items:center;justify-content:center;gap:7px;
    background:#EEF3FA;border:1px solid #E7EEF6;border-radius:999px;
    padding:8px 18px;margin:0 auto 30px;width:fit-content;
    font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;
    color:#1E3F73;font-family:monospace;
}
.rp-title{font-size:46px;font-weight:900;color:#0a0a1a;letter-spacing:-.045em;margin-bottom:10px;text-align:center}
.rp-desc{font-size:17px;font-weight:500;color:#8792A2;margin-bottom:38px;text-align:center}
.rp-flash{padding:14px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:12px;font-size:13.5px;font-weight:700;color:#991b1b;display:flex;align-items:center;gap:8px;margin-bottom:22px}
.rp-ok{padding:14px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;font-size:13.5px;font-weight:700;color:#166534;display:flex;align-items:center;gap:8px;margin-bottom:22px}

/* form */
.fg{margin-bottom:18px}
.fg-label{display:block;font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#6b7280;margin-bottom:9px}
.fg-wrap{position:relative}
.fg-ico{position:absolute;left:18px;top:50%;transform:translateY(-50%);font-size:19px;color:#9FB8DC;pointer-events:none}
.fg-input{
    width:100%;height:60px;padding:0 18px 0 50px;
    border:1.5px solid #E7EEF6;border-radius:14px;
    background:#fafafe;font-size:17px;font-weight:500;color:#0a0a1a;
    outline:none;transition:.2s;
}
.fg-input:focus{background:#fff;border-color:#2C5AA0;box-shadow:0 0 0 4px rgba(44,90,160,.08)}
.fg-input.err{border-color:#ef4444;background:#fff5f5}
.fg-pw-eye{position:absolute;right:0;top:0;bottom:0;width:50px;display:grid;place-items:center;background:none;border:none;cursor:pointer;color:#9FB8DC;font-size:18px;transition:.15s}
.fg-pw-eye:hover{color:#2C5AA0}
.fg-err{margin-top:6px;font-size:12.5px;font-weight:700;color:#ef4444;display:flex;align-items:center;gap:4px}
.fg-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:26px}
.fg-check{display:flex;align-items:center;gap:8px;cursor:pointer}
.fg-check input{width:17px;height:17px;border-radius:5px;accent-color:#2C5AA0;cursor:pointer}
.fg-check span{font-size:13.5px;font-weight:600;color:#6b7280}
.fg-link{font-size:13.5px;font-weight:700;color:#2C5AA0;text-decoration:none;transition:.15s}
.fg-link:hover{color:#163D73}

/* button */
.btn-login{
    width:100%;height:60px;border-radius:14px;border:none;cursor:pointer;
    background:linear-gradient(135deg,#14294D 0%,#1E3F73 50%,#2C5AA0 100%);
    background-size:200% 100%;background-position:0% 50%;
    color:#fff;font-size:17px;font-weight:800;
    display:flex;align-items:center;justify-content:center;gap:10px;
    transition:.35s;box-shadow:0 4px 20px rgba(30,63,115,.28);
    position:relative;overflow:hidden;
}
.btn-login::after{content:"";position:absolute;inset:0;background:linear-gradient(135deg,transparent,rgba(44,90,160,.2));opacity:0;transition:.35s}
.btn-login:hover{background-position:100% 50%;transform:translateY(-1px);box-shadow:0 8px 28px rgba(30,63,115,.38)}
.btn-login:hover::after{opacity:1}
.btn-login .pill{width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.18);display:grid;place-items:center;font-size:13px;position:relative;z-index:1}

/* divider & footer */
.rp-div{display:flex;align-items:center;gap:12px;margin:24px 0}
.rp-div-line{flex:1;height:1px;background:#f3f4f6}
.rp-div-txt{font-size:12.5px;font-weight:600;color:#d1d5db;white-space:nowrap}
.rp-bottom{text-align:center;font-size:14.5px;font-weight:500;color:#9ca3af}
.rp-bottom a{color:#2C5AA0;font-weight:800;text-decoration:none}
.rp-bottom a:hover{text-decoration:underline}
.trust{display:flex;align-items:center;justify-content:center;gap:18px;margin-top:26px;padding-top:22px;border-top:1px solid #EEF3FA}
.trust-item{display:flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:#7FA3D1}
.trust-item i{font-size:14px}

@media(max-width:560px){.rp{padding:28px 5%}.rp-card{padding:36px 26px;border-radius:20px}.rp-logo img{height:80px}.rp-logo-n{font-size:26px}.rp-title{font-size:34px}}
    </style>
</head>
<body>
@php $s = app(\App\Services\Settings\AppSettingsService::class)->all(); @endphp

<div class="lw">

    <!-- CENTERED CARD -->
    <main class="rp">
        <div class="rp-card">

            <div class="rp-logo">
                <img src="{{ asset('images/wassiliroute-icon.png') }}" alt="{{ $s['company_name'] ?? 'Wassili Route' }}">
                <span class="rp-logo-n">{{ $s['company_name'] ?? 'Wassili Route' }}</span>
                <span class="rp-logo-s">Logistique &amp; livraison</span>
            </div>

            <div class="rp-badge">
                <i class="ti ti-shield-lock"></i>
                Espace sécurisé
            </div>
            <h1 class="rp-title">Bon retour 👋</h1>
            <p class="rp-desc">Connectez-vous à votre espace Wassili Route.</p>

            @if(session('status'))
                <div class="rp-ok"><i class="ti ti-circle-check"></i> {{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="rp-flash"><i class="ti ti-alert-circle"></i><span>{{ $errors->first() }}</span></div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="fg">
                    <label class="fg-label" for="email">Adresse e-mail</label>
                    <div class="fg-wrap">
                        <i class="ti ti-mail fg-ico"></i>
                        <input id="email" name="email" type="email"
                            class="fg-input {{ $errors->has('email') ? 'err' : '' }}"
                            value="{{ old('email') }}" placeholder="vous@exemple.com"
                            autocomplete="email" required autofocus>
                    </div>
                    @error('email')<p class="fg-err"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror
                </div>

                <div class="fg">
                    <label class="fg-label" for="password">Mot de passe</label>
                    <div class="fg-wrap">
                        <i class="ti ti-lock fg-ico"></i>
                        <input id="password" name="password" type="password"
                            class="fg-input {{ $errors->has('password') ? 'err' : '' }}"
                            placeholder="••••••••" autocomplete="current-password" required>
                        <button type="button" class="fg-pw-eye" onclick="togglePw()" tabindex="-1">
                            <i class="ti ti-eye" id="pwEye"></i>
                        </button>
                    </div>
                    @error('password')<p class="fg-err"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror
                </div>

                <div class="fg-row">
                    <label class="fg-check">
                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        <span>Rester connecté</span>
                    </label>
                    @if(Route::has('password.request'))
                        <a class="fg-link" href="{{ route('password.request') }}">Mot de passe oublié ?</a>
                    @endif
                </div>

                <button type="submit" class="btn-login">
                    <i class="ti ti-login" style="position:relative;z-index:1"></i>
                    <span style="position:relative;z-index:1">Se connecter</span>
                    <span class="pill"><i class="ti ti-arrow-right"></i></span>
                </button>
            </form>

            <div class="rp-div">
                <span class="rp-div-line"></span>
                <span class="rp-div-txt">Pas encore de compte ?</span>
                <span class="rp-div-line"></span>
            </div>
            <div class="rp-bottom">
                <a href="{{ route('register') }}">Créer un compte gratuitement →</a>
            </div>

            <div class="trust">
                <span class="trust-item"><i class="ti ti-shield-check"></i> SSL sécurisé</span>
                <span class="trust-item"><i class="ti ti-lock"></i> Données protégées</span>
                <span class="trust-item"><i class="ti ti-24-hours"></i> Support 24/7</span>
            </div>
        </div>
    </main>
</div>

<script>
function togglePw(){
    var inp = document.getElementById('password');
    var ico = document.getElementById('pwEye');
    if(inp.type==='password'){inp.type='text';ico.className='ti ti-eye-off';}
    else{inp.type='password';ico.className='ti ti-eye';}
}
</script>
</body>
</html>
