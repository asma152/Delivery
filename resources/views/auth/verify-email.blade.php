<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vérification Email | Wassili Route</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Cairo',sans-serif}
        body{background:#f7f8fc}
        .page{min-height:100vh;display:grid;grid-template-columns:44% 56%}
        .left{position:relative;min-height:100vh;background:linear-gradient(145deg,#2f007f,#ff7a2f);color:white;padding:55px;display:flex;flex-direction:column;align-items:center;justify-content:center;overflow:hidden;text-align:center}
        .left:before,.left:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.13);animation:float 7s ease-in-out infinite}
        .left:before{width:360px;height:360px;bottom:-90px;left:-80px}
        .left:after{width:220px;height:220px;top:80px;right:-50px}
        .logo-box{position:relative;z-index:2;background:white;padding:20px 32px;border-radius:25px;box-shadow:0 25px 60px rgba(0,0,0,.25);animation:fadeDown .9s ease}
        .logo-box img{width:220px;display:block}
        .left h1{position:relative;z-index:2;font-size:38px;margin-top:35px;font-weight:900;animation:fadeUp 1s ease}
        .illustration{position:relative;z-index:2;width:330px;height:230px;margin-top:70px;border-radius:35px;background:rgba(255,255,255,.17);border:1px solid rgba(255,255,255,.25);backdrop-filter:blur(14px);animation:float 5s ease-in-out infinite}
        .envelope{position:absolute;left:50%;top:65px;transform:translateX(-50%);width:210px;height:120px;background:white;border-radius:20px;overflow:hidden}
        .envelope:before{content:"";position:absolute;inset:0;background:linear-gradient(135deg,transparent 49%,rgba(255,122,47,.42) 50%,transparent 51%)}
        .badge{position:absolute;right:42px;top:42px;width:58px;height:58px;border-radius:50%;background:#ff7a2f;color:white;display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:900;box-shadow:0 14px 35px rgba(0,0,0,.22)}
        .right{background:white;display:flex;align-items:center;justify-content:center;padding:45px}
        .form-card{width:100%;max-width:560px;padding:48px;border-radius:28px;background:white;box-shadow:0 30px 80px rgba(47,0,127,.12);animation:cardIn .9s ease;text-align:center}
        h2{font-size:30px;font-weight:900;color:#2f007f}
        .desc{margin:16px 0 28px;color:#9ca3af;font-weight:700;line-height:1.6}
        .status{background:#ecfdf5;color:#047857;padding:14px;border-radius:14px;font-weight:800;margin-bottom:20px}
        .btn{width:100%;height:58px;border:none;border-radius:16px;color:white;background:linear-gradient(135deg,#2f007f,#ff7a2f);font-size:17px;font-weight:900;cursor:pointer;transition:.3s;box-shadow:0 18px 40px rgba(255,122,47,.28)}
        .btn:hover{transform:translateY(-4px);box-shadow:0 24px 45px rgba(47,0,127,.28)}
        .logout-btn{margin-top:18px;background:none;border:none;color:#2f007f;font-weight:900;cursor:pointer;font-size:15px}
        footer{position:fixed;right:26%;bottom:28px;color:#9ca3af;font-weight:700}
        @keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-18px)}}
        @keyframes fadeDown{from{opacity:0;transform:translateY(-35px)}to{opacity:1;transform:translateY(0)}}
        @keyframes fadeUp{from{opacity:0;transform:translateY(35px)}to{opacity:1;transform:translateY(0)}}
        @keyframes cardIn{from{opacity:0;transform:translateX(45px) scale(.96)}to{opacity:1;transform:translateX(0) scale(1)}}
        @media(max-width:950px){.page{grid-template-columns:1fr}.left{min-height:450px;padding:35px 24px}.left h1{font-size:30px}.right{padding:35px 22px}.form-card{padding:34px 24px}footer{position:static;text-align:center;padding:25px}}
    </style>
</head>
<body>

<div class="page">
    <section class="left">
        <div class="logo-box">
            <img src="{{ asset('images/wassiliroute-logo.png') }}" alt="Wassili Route">
        </div>

        <h1>Vérifiez votre adresse email</h1>

        <div class="illustration">
            <div class="envelope"></div>
            <div class="badge">&#10003;</div>
        </div>
    </section>

    <section class="right">
        <div class="form-card">
            <h2>Vérification email</h2>

            <p class="desc">
                Merci pour votre inscription. Avant de continuer, veuillez vérifier
                votre adresse email avec le lien que nous vous avons envoyé.
                Si vous n'avez rien reçu, vous pouvez demander un nouveau lien.
            </p>

            @if (session('status') == 'verification-link-sent')
                <div class="status">
                    Un nouveau lien de vérification a été envoyé à votre adresse email.
                </div>
            @endif

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf

                <button type="submit" class="btn">
                    Renvoyer l'email de vérification
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" class="logout-btn">
                    Se déconnecter
                </button>
            </form>
        </div>
    </section>
</div>

<footer>
    Copyright {{ date('Y') }} © Wassili Route
</footer>

</body>
</html>
