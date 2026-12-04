<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Réinitialiser le mot de passe | Wassili Route</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
        }

        body {
            background: #f7f8fc;
        }

        .page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 44% 56%;
        }

        .left {
            position: relative;
            min-height: 100vh;
            background: linear-gradient(145deg, #2f007f, #ff7a2f);
            color: white;
            padding: 55px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            text-align: center;
        }

        .left::before,
        .left::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,.13);
            animation: float 7s ease-in-out infinite;
        }

        .left::before {
            width: 360px;
            height: 360px;
            bottom: -90px;
            left: -80px;
        }

        .left::after {
            width: 220px;
            height: 220px;
            top: 80px;
            right: -50px;
        }

        .logo-box {
            position: relative;
            z-index: 2;
            background: white;
            padding: 20px 32px;
            border-radius: 25px;
            box-shadow: 0 25px 60px rgba(0,0,0,.25);
            animation: fadeDown .9s ease;
        }

        .logo-box img {
            width: 220px;
            display: block;
        }

        .left h1 {
            position: relative;
            z-index: 2;
            font-size: 38px;
            margin-top: 35px;
            font-weight: 900;
            animation: fadeUp 1s ease;
        }

        .reset-card-illustration {
            position: relative;
            z-index: 2;
            width: 330px;
            height: 230px;
            margin-top: 70px;
            border-radius: 35px;
            background: rgba(255,255,255,.17);
            border: 1px solid rgba(255,255,255,.25);
            backdrop-filter: blur(14px);
            animation: float 5s ease-in-out infinite;
        }

        .lock {
            position: absolute;
            top: 42px;
            left: 50%;
            transform: translateX(-50%);
            width: 85px;
            height: 70px;
            background: white;
            border-radius: 18px;
        }

        .lock::before {
            content: "";
            position: absolute;
            width: 52px;
            height: 45px;
            border: 10px solid white;
            border-bottom: none;
            border-radius: 50px 50px 0 0;
            top: -42px;
            left: 50%;
            transform: translateX(-50%);
        }

        .keyhole {
            position: absolute;
            width: 15px;
            height: 15px;
            background: #2f007f;
            border-radius: 50%;
            top: 22px;
            left: 50%;
            transform: translateX(-50%);
        }

        .keyhole::after {
            content: "";
            position: absolute;
            width: 6px;
            height: 24px;
            background: #2f007f;
            top: 12px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 10px;
        }

        .mail {
            position: absolute;
            bottom: 40px;
            left: 50%;
            transform: translateX(-50%);
            width: 210px;
            height: 95px;
            background: white;
            border-radius: 18px;
        }

        .mail::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, transparent 49%, rgba(255,122,47,.35) 50%, transparent 51%);
            border-radius: 18px;
        }

        .right {
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 45px;
        }

        .form-card {
            width: 100%;
            max-width: 520px;
            padding: 48px;
            border-radius: 28px;
            background: white;
            box-shadow: 0 30px 80px rgba(47,0,127,.12);
            animation: cardIn .9s ease;
        }

        .form-card h2 {
            text-align: center;
            font-size: 30px;
            font-weight: 900;
            color: #2f007f;
        }

        .desc {
            text-align: center;
            margin: 14px 0 28px;
            color: #9ca3af;
            font-weight: 700;
            line-height: 1.5;
        }

        .status {
            background: #ecfdf5;
            color: #047857;
            padding: 14px;
            border-radius: 14px;
            font-weight: 800;
            margin-bottom: 20px;
            text-align: center;
        }

        label {
            display: block;
            font-weight: 900;
            margin-bottom: 8px;
            color: #07122f;
        }

        input {
            width: 100%;
            height: 58px;
            border: 2px solid transparent;
            border-radius: 15px;
            background: #f1f4f8;
            padding: 0 18px;
            font-size: 16px;
            outline: none;
            transition: .3s;
        }

        input:focus {
            background: white;
            border-color: #ff7a2f;
            box-shadow: 0 0 0 5px rgba(255,122,47,.14);
            transform: translateY(-2px);
        }

        .error {
            color: #e11d48;
            margin-top: 7px;
            font-size: 14px;
            font-weight: 700;
        }

        .btn {
            width: 100%;
            height: 58px;
            margin-top: 28px;
            border: none;
            border-radius: 16px;
            color: white;
            background: linear-gradient(135deg, #2f007f, #ff7a2f);
            font-size: 17px;
            font-weight: 900;
            cursor: pointer;
            transition: .3s;
            box-shadow: 0 18px 40px rgba(255,122,47,.28);
        }

        .btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 24px 45px rgba(47,0,127,.28);
        }

        .back {
            text-align: center;
            margin-top: 22px;
        }

        .back a {
            color: #2f007f;
            font-weight: 900;
            text-decoration: none;
        }

        footer {
            position: fixed;
            right: 26%;
            bottom: 28px;
            color: #9ca3af;
            font-weight: 700;
        }

        @keyframes float {
            0%,100% { transform: translateY(0); }
            50% { transform: translateY(-18px); }
        }

        @keyframes fadeDown {
            from { opacity: 0; transform: translateY(-35px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(35px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes cardIn {
            from { opacity: 0; transform: translateX(45px) scale(.96); }
            to { opacity: 1; transform: translateX(0) scale(1); }
        }

        @media(max-width: 950px) {
            .page {
                grid-template-columns: 1fr;
            }

            .left {
                min-height: 480px;
                padding: 35px 24px;
            }

            .left h1 {
                font-size: 30px;
            }

            .right {
                padding: 35px 22px;
            }

            .form-card {
                padding: 34px 24px;
            }

            footer {
                position: static;
                text-align: center;
                padding: 25px;
            }
        }
    </style>
</head>

<body>

<div class="page">

    <section class="left">
        <div class="logo-box">
            <img src="{{ asset('images/wassiliroute-logo.png') }}" alt="Wassili Route">
        </div>

        <h1>Bienvenue sur Wassili Route</h1>

        <div class="reset-card-illustration">
            <div class="lock">
                <div class="keyhole"></div>
            </div>
            <div class="mail"></div>
        </div>
    </section>

    <section class="right">
        <div class="form-card">
            <h2>Réinitialisez votre mot de passe</h2>

            <p class="desc">
                Entrez votre adresse e-mail et nous vous enverrons
                un lien pour réinitialiser votre mot de passe.
            </p>

            @if (session('status'))
                <div class="status">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                >

                @error('email')
                    <div class="error">{{ $message }}</div>
                @enderror

                <button type="submit" class="btn">
                    Envoyer un email
                </button>
            </form>

            <div class="back">
                <a href="{{ route('login') }}">Retour à la connexion</a>
            </div>
        </div>
    </section>

</div>

<footer>
    Copyright {{ date('Y') }} © Wassili Route
</footer>

</body>
</html>
