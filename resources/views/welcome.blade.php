<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Wassili Route · Livraison express Tunisie</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('shared.pwa')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
:root{
    --navy-900:#0F2444; --navy-800:#14294D; --navy-700:#1E3F73; --navy-600:#2C5AA0; --navy-100:#EEF3FA; --navy-50:#F4F8FC; --navy-border:#E1E9F4;
    --gold-700:#A87A1E; --gold-600:#C9972E; --gold-500:#E0B23E; --gold-100:#FBF3E1; --gold-border:#EEDBAE;
    --teal-600:#0F766E; --teal-100:#E6F5F2;
    --ink:#0B1524; --ink-soft:#4A5568; --ink-mute:#8792A2;
    --line:#EAEDF2; --paper:#FBFCFE;
}
body,input,button{font-family:'Inter',system-ui,sans-serif;-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility;color:var(--ink)}
h1,h2,h3,.brand-font{font-family:'Poppins',system-ui,sans-serif}
.ti{font-family:'tabler-icons'!important;font-style:normal;font-weight:400;line-height:1;display:inline-block}
html{scroll-behavior:smooth}
body{background:#fff;overflow-x:hidden}
a{text-decoration:none;color:inherit}

/* ══ NAV ══ */
.nav{position:sticky;top:0;left:0;right:0;z-index:100;height:76px;padding:0 6%;display:flex;align-items:center;justify-content:space-between;gap:24px;background:rgba(255,255,255,.98);backdrop-filter:blur(20px);border-bottom:1px solid var(--line);transition:.3s}
.nav-logo{display:flex;align-items:center;gap:11px;text-decoration:none;flex-shrink:0}
.nav-logo img{height:38px;width:auto;object-fit:contain;display:block}
.nav-logo-text{display:flex;flex-direction:column;line-height:1.15}
.nav-logo-n{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;color:var(--ink);letter-spacing:-.02em}
.nav-logo-s{font-size:9.5px;font-weight:600;color:var(--gold-700);letter-spacing:.06em;text-transform:uppercase}
.nav-links{display:flex;align-items:center;gap:34px;flex:1;justify-content:center}
.nav-links a{font-size:13.5px;font-weight:600;color:var(--ink-soft);transition:.15s;position:relative}
.nav-links a:hover{color:var(--navy-700)}
.nav-r{display:flex;align-items:center;gap:10px;flex-shrink:0}
.btn-nav-out{height:40px;padding:0 20px;border-radius:10px;font-size:13px;font-weight:700;color:var(--ink-soft);border:1.5px solid var(--line);background:#fff;display:inline-flex;align-items:center;gap:7px;transition:.15s}
.btn-nav-out:hover{border-color:var(--navy-600);color:var(--navy-700)}
.btn-nav-fill{height:40px;padding:0 22px;border-radius:10px;font-size:13px;font-weight:700;color:#fff;background:linear-gradient(135deg,var(--gold-600),var(--gold-500));border:none;display:inline-flex;align-items:center;gap:8px;transition:.2s;box-shadow:0 4px 14px rgba(201,151,46,.3)}
.btn-nav-fill:hover{box-shadow:0 6px 20px rgba(201,151,46,.4);transform:translateY(-1px)}

/* ══ HERO ══ */
.hero{position:relative;padding:110px 6% 150px;overflow:hidden;background:var(--navy-900)}
.hero-bg{position:absolute;inset:0;z-index:0;background-size:cover;background-position:center 60%;transition:opacity .8s ease}
.hero-scrim{position:absolute;inset:0;z-index:0;pointer-events:none;
    background:linear-gradient(155deg,rgba(15,36,68,.94) 0%,rgba(20,41,77,.90) 45%,rgba(30,63,115,.82) 100%);
}
.hero-pattern{position:absolute;inset:0;z-index:0;opacity:.06;pointer-events:none;
    background-image:repeating-linear-gradient(120deg,transparent 0 58px,rgba(255,255,255,.5) 58px 60px);
}
.hero-glow{position:absolute;top:-15%;right:-8%;width:520px;height:520px;z-index:0;background:radial-gradient(circle,rgba(224,178,62,.22) 0%,transparent 70%);pointer-events:none}
.hero-inner{position:relative;z-index:1;max-width:820px;margin:0 auto;text-align:center}
.hero-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:11.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--gold-500);background:rgba(224,178,62,.12);border:1px solid rgba(224,178,62,.3);border-radius:999px;padding:7px 18px;margin-bottom:28px}
.hero-eyebrow .dot{width:6px;height:6px;border-radius:50%;background:var(--gold-500);animation:dotPulse 2s infinite;flex-shrink:0}
@keyframes dotPulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.3;transform:scale(.7)}}
.hero-h1{font-size:clamp(38px,5vw,60px);font-weight:800;line-height:1.12;letter-spacing:-.03em;color:#fff;margin-bottom:22px;min-height:2.24em;transition:opacity .4s ease,transform .4s ease}
.hero-h1 .accent{color:var(--gold-500)}
.hero-desc{font-size:16px;font-weight:400;color:rgba(255,255,255,.65);line-height:1.75;max-width:560px;margin:0 auto 38px;min-height:3.5em;transition:opacity .4s ease,transform .4s ease}
.hero-fading{opacity:0;transform:translateY(10px)}
.hero-dots{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:34px}
.hero-dot{width:7px;height:7px;border-radius:50%;background:rgba(255,255,255,.25);border:none;cursor:pointer;transition:.25s;padding:0}
.hero-dot.active{background:var(--gold-500);width:22px;border-radius:4px}
.hero-ctas{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap}

/* floating glass stat cards — depth layer */
.hero-float{position:absolute;z-index:1;display:flex;align-items:center;gap:11px;background:rgba(255,255,255,.1);backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.18);border-radius:14px;padding:12px 16px;box-shadow:0 20px 50px rgba(0,0,0,.25);animation:floatY 5s ease-in-out infinite}
.hero-float-ico{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;font-size:16px;flex-shrink:0}
.hero-float-n{font-family:'Poppins',sans-serif;font-size:17px;font-weight:800;color:#fff;line-height:1}
.hero-float-l{font-size:10px;font-weight:600;color:rgba(255,255,255,.6);text-transform:uppercase;letter-spacing:.05em;margin-top:2px}
.hero-float-1{bottom:14%;left:4%}
.hero-float-1 .hero-float-ico{background:rgba(224,178,62,.22);color:var(--gold-500)}
.hero-float-2{top:22%;right:5%;animation-delay:1.4s}
.hero-float-2 .hero-float-ico{background:rgba(44,90,160,.3);color:#9DBBE6}
@keyframes floatY{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
@media(max-width:900px){.hero-float{display:none}}
@keyframes heroInUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
.hero-eyebrow,.hero-h1,.hero-desc,.hero-ctas{animation:heroInUp .6s ease both}
.hero-eyebrow{animation-delay:.05s}
.hero-h1{animation-delay:.15s}
.hero-desc{animation-delay:.25s}
.hero-ctas{animation-delay:.35s}
.h-btn-gold{height:52px;padding:0 32px;border-radius:12px;font-size:15px;font-weight:700;background:linear-gradient(135deg,var(--gold-600),var(--gold-500));color:#fff;display:inline-flex;align-items:center;gap:9px;transition:.2s;box-shadow:0 8px 24px rgba(201,151,46,.35)}
.h-btn-gold:hover{transform:translateY(-2px);box-shadow:0 12px 32px rgba(201,151,46,.45)}
.h-btn-ghost{height:52px;padding:0 28px;border-radius:12px;font-size:15px;font-weight:700;border:1.5px solid rgba(255,255,255,.25);color:#fff;background:rgba(255,255,255,.05);display:inline-flex;align-items:center;gap:8px;transition:.2s}
.h-btn-ghost:hover{border-color:rgba(255,255,255,.5);background:rgba(255,255,255,.1)}

/* ══ FEATURE STRIP — overlaps hero ══ */
.feat-strip{position:relative;z-index:2;max-width:1160px;margin:-80px auto 0;padding:0 6%}
.feat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;background:transparent}
.feat-card{background:#fff;border-radius:16px;padding:28px 22px;box-shadow:0 20px 50px rgba(15,36,68,.12);border:1px solid var(--line);transition:.2s}
.feat-card:hover{transform:translateY(-4px);box-shadow:0 28px 60px rgba(15,36,68,.16)}
.feat-ico{width:48px;height:48px;border-radius:12px;display:grid;place-items:center;font-size:21px;margin-bottom:16px}
.feat-card:nth-child(1) .feat-ico{background:var(--navy-100);color:var(--navy-700)}
.feat-card:nth-child(2) .feat-ico{background:var(--gold-100);color:var(--gold-700)}
.feat-card:nth-child(3) .feat-ico{background:var(--teal-100);color:var(--teal-600)}
.feat-card:nth-child(4) .feat-ico{background:var(--navy-100);color:var(--navy-600)}
.feat-title{font-size:15.5px;font-weight:700;color:var(--ink);margin-bottom:6px;letter-spacing:-.01em}
.feat-desc{font-size:13px;font-weight:400;color:var(--ink-mute);line-height:1.6}

/* ══ PROMO BANNER ══ */
.promo{
    position:relative;min-height:420px;display:flex;align-items:center;overflow:hidden;
    background:
        linear-gradient(100deg,rgba(11,21,36,.93) 0%,rgba(11,21,36,.78) 42%,rgba(11,21,36,.25) 68%,rgba(11,21,36,.05) 100%),
        url('{{ asset('images/promo-handoff.jpg') }}');
    background-size:cover;
    background-position:center 30%;
    background-attachment:fixed;
}
@media(max-width:1024px){ .promo{background-attachment:scroll} }
.promo-badge{
    position:absolute;top:32px;left:6%;z-index:2;
    display:flex;align-items:center;gap:10px;
    background:#fff;border-radius:14px;padding:10px 18px 10px 12px;
    box-shadow:0 16px 40px rgba(0,0,0,.25);
}
.promo-badge-ico{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,var(--gold-600),var(--gold-500));display:grid;place-items:center;color:#fff;font-size:18px;flex-shrink:0}
.promo-badge-t{font-family:'Poppins',sans-serif;font-size:13px;font-weight:800;color:var(--ink);line-height:1.15}
.promo-badge-s{font-size:10px;font-weight:600;color:var(--ink-mute);letter-spacing:.04em}
.promo-inner{position:relative;z-index:1;max-width:1160px;margin:0 auto;padding:100px 6% 48px;width:100%}
.promo-content{max-width:480px}
.promo-eyebrow{font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--gold-500);margin-bottom:16px}
.promo-title{font-family:'Poppins',sans-serif;font-size:clamp(26px,3.2vw,38px);font-weight:800;color:#fff;line-height:1.2;letter-spacing:-.02em;margin-bottom:16px}
.promo-title .accent{color:var(--gold-500)}
.promo-desc{font-size:14.5px;font-weight:400;color:rgba(255,255,255,.72);line-height:1.75;margin-bottom:28px;max-width:420px}

/* ══ COUNTERS ══ */
.counters{padding:130px 6% 72px;background:var(--paper)}
.counters-inner{max-width:1100px;margin:0 auto}
.counters-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:0;border:1px solid var(--line);border-radius:20px;overflow:hidden;background:#fff}
.cnt{padding:34px 20px;text-align:center;border-right:1px solid var(--line)}
.cnt:last-child{border-right:none}
.cnt-n{font-family:'Poppins',sans-serif;font-size:36px;font-weight:800;letter-spacing:-.03em;color:var(--navy-700);line-height:1;margin-bottom:8px}
.cnt-l{font-size:12px;font-weight:600;color:var(--ink-mute);text-transform:uppercase;letter-spacing:.06em}

/* ══ HOW ══ */
.how{padding:96px 6%;background:#fff}
.how-inner{max-width:1100px;margin:0 auto}
.sec-label{font-size:11px;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:var(--gold-700);margin-bottom:12px;display:flex;align-items:center;gap:8px}
.sec-label::before{content:"";width:20px;height:2px;background:var(--gold-600);display:block}
.sec-title{font-family:'Poppins',sans-serif;font-size:clamp(26px,3vw,36px);font-weight:700;color:var(--ink);letter-spacing:-.02em;line-height:1.2;margin-bottom:52px;max-width:560px}
.how-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:0;position:relative}
.how-grid::before{content:"";position:absolute;top:27px;left:calc(12.5% + 14px);right:calc(12.5% + 14px);height:0;border-top:2px dashed var(--navy-border)}
.how-step{text-align:center;padding:0 14px;position:relative;z-index:1}
.how-step-icon{width:56px;height:56px;border-radius:16px;display:grid;place-items:center;margin:0 auto 20px;font-size:22px;color:#fff}
.how-step:nth-child(1) .how-step-icon{background:var(--navy-700)}
.how-step:nth-child(2) .how-step-icon{background:var(--gold-600)}
.how-step:nth-child(3) .how-step-icon{background:var(--navy-600)}
.how-step:nth-child(4) .how-step-icon{background:var(--teal-600)}
.how-step-n{font-size:12px;font-weight:700;color:var(--navy-border);letter-spacing:.1em;font-family:monospace;margin-bottom:9px}
.how-step-t{font-size:18px;font-weight:700;color:var(--ink);margin-bottom:8px;letter-spacing:-.01em}
.how-step-d{font-size:14.5px;font-weight:400;color:var(--ink-mute);line-height:1.7}

/* ══ SERVICES ══ */
.services{padding:96px 6%;background:var(--paper)}
.services-inner{max-width:1100px;margin:0 auto}
.srv-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:52px}
.srv-card{border:1px solid var(--line);border-radius:16px;padding:30px 26px;transition:.2s;background:#fff}
.srv-card:hover{border-color:var(--navy-600);box-shadow:0 16px 40px rgba(15,36,68,.08);transform:translateY(-2px)}
.srv-ico{width:46px;height:46px;border-radius:12px;display:grid;place-items:center;font-size:20px;margin-bottom:18px}
.srv-card:nth-child(1) .srv-ico{background:var(--teal-100);color:var(--teal-600)}
.srv-card:nth-child(2) .srv-ico{background:var(--gold-100);color:var(--gold-700)}
.srv-card:nth-child(3) .srv-ico{background:var(--navy-100);color:var(--navy-600)}
.srv-card:nth-child(4) .srv-ico{background:var(--navy-100);color:var(--navy-700)}
.srv-card:nth-child(5) .srv-ico{background:var(--teal-100);color:var(--teal-600)}
.srv-card:nth-child(6) .srv-ico{background:var(--gold-100);color:var(--gold-700)}
.srv-title{font-size:15.5px;font-weight:700;color:var(--ink);margin-bottom:8px;letter-spacing:-.01em}
.srv-desc{font-size:13px;font-weight:400;color:var(--ink-mute);line-height:1.7}

/* ══ TESTIMONIALS ══ */
.testi{padding:96px 6%;background:#fff}
.testi-inner{max-width:1100px;margin:0 auto}
.testi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:52px}
.testi-card{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:28px;transition:.2s}
.testi-card:hover{border-color:var(--navy-600);box-shadow:0 12px 32px rgba(15,36,68,.06)}
.testi-stars{display:flex;gap:3px;margin-bottom:16px}
.testi-stars i{font-size:13px;color:var(--gold-500)}
.testi-text{font-size:13.5px;font-weight:400;color:var(--ink-soft);line-height:1.75;margin-bottom:20px}
.testi-author{display:flex;align-items:center;gap:12px}
.testi-avatar{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;font-size:14px;font-weight:700;color:#fff;flex-shrink:0}
.testi-card:nth-child(1) .testi-avatar{background:linear-gradient(135deg,var(--navy-700),var(--navy-600))}
.testi-card:nth-child(2) .testi-avatar{background:linear-gradient(135deg,var(--gold-600),var(--gold-500))}
.testi-card:nth-child(3) .testi-avatar{background:linear-gradient(135deg,var(--teal-600),#14A38F)}
.testi-name{font-size:13px;font-weight:700;color:var(--ink)}
.testi-role{font-size:11.5px;font-weight:500;color:var(--ink-mute)}

/* ══ CTA ══ */
.cta-section{padding:80px 6%;background:linear-gradient(135deg,var(--gold-700) 0%,var(--gold-600) 50%,var(--gold-700) 100%);position:relative;overflow:hidden}
.cta-glow{position:absolute;top:-60px;right:-60px;width:320px;height:320px;background:radial-gradient(circle,rgba(255,255,255,.14) 0%,transparent 70%);border-radius:50%;pointer-events:none}
.cta-inner{max-width:900px;margin:0 auto;text-align:center;position:relative;z-index:1}
.cta-title{font-family:'Poppins',sans-serif;font-size:clamp(26px,3.4vw,40px);font-weight:700;color:#fff;letter-spacing:-.02em;line-height:1.2;margin-bottom:12px}
.cta-sub{font-size:14.5px;font-weight:500;color:rgba(255,255,255,.85);margin-bottom:32px}
.cta-btns{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap}
.cta-btn-w{height:50px;padding:0 32px;border-radius:12px;font-size:14.5px;font-weight:700;background:var(--navy-900);color:#fff;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:9px;transition:.2s}
.cta-btn-w:hover{transform:translateY(-2px);box-shadow:0 10px 26px rgba(0,0,0,.2)}
.cta-btn-out{height:50px;padding:0 26px;border-radius:12px;font-size:14.5px;font-weight:700;background:transparent;color:#fff;border:1.5px solid rgba(255,255,255,.45);display:inline-flex;align-items:center;gap:9px;transition:.2s}
.cta-btn-out:hover{border-color:#fff;background:rgba(255,255,255,.1)}

/* ══ FOOTER ══ */
footer{background:var(--navy-900);padding:60px 6% 0}
.ft-top{display:grid;grid-template-columns:2fr 1fr 1fr 1.3fr;gap:40px;padding-bottom:36px;border-bottom:1px solid rgba(255,255,255,.08)}
.ft-logo-wrap{display:flex;align-items:center;gap:11px;margin-bottom:16px}
.ft-logo-wrap img{height:34px;width:auto;object-fit:contain;background:var(--paper);padding:6px 8px;border-radius:8px}
.ft-logo-n{font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;color:#fff;letter-spacing:-.01em}
.ft-brand-d{font-size:12.5px;color:rgba(255,255,255,.45);line-height:1.7;max-width:260px}
.ft-col h4{font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.14em;color:rgba(255,255,255,.35);margin-bottom:14px}
.ft-col a{display:block;font-size:13px;font-weight:500;color:rgba(255,255,255,.6);margin-bottom:10px;transition:.15s}
.ft-col a:hover{color:var(--gold-500)}
.ft-cities{display:flex;flex-wrap:wrap;gap:7px}
.ft-city{font-size:11.5px;font-weight:600;color:rgba(255,255,255,.7);background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.08);border-radius:999px;padding:5px 12px}
.ft-bottom{padding:22px 0;display:flex;justify-content:space-between;align-items:center;font-size:11.5px;font-weight:500;color:rgba(255,255,255,.35);flex-wrap:wrap;gap:6px;border-top:1px solid rgba(255,255,255,.06);margin-top:32px}

/* ══ REVEAL ══ */
.reveal{opacity:0;transform:translateY(22px);transition:opacity .55s ease,transform .55s ease}
.reveal.on{opacity:1;transform:translateY(0)}

/* ══ RESPONSIVE ══ */
@media(max-width:1024px){
    .feat-grid{grid-template-columns:1fr 1fr}
    .counters-grid{grid-template-columns:1fr 1fr}
    .ft-top{grid-template-columns:1fr 1fr}
}
@media(max-width:768px){
    .nav-links{display:none}
    .nav-r .btn-nav-out{display:none}
    .how-grid{grid-template-columns:1fr 1fr}.how-grid::before{display:none}
    .srv-grid{grid-template-columns:1fr 1fr}
    .testi-grid{grid-template-columns:1fr}
    .ft-top{grid-template-columns:1fr}
}
@media(max-width:480px){
    .hero{padding:64px 5% 130px}
    .feat-grid,.counters-grid,.srv-grid,.how-grid{grid-template-columns:1fr}
    .hero-ctas{flex-direction:column;align-items:stretch}
    .h-btn-gold,.h-btn-ghost{justify-content:center}
}
    </style>
</head>
<body>
@php $s = app(\App\Services\Settings\AppSettingsService::class)->all(); @endphp

<!-- ═══ NAV ═══ -->
<nav class="nav">
    <a href="/" class="nav-logo">
        <img src="{{ asset('images/wassiliroute-icon.png') }}" alt="{{ $s['company_name'] ?? 'Wassili Route' }}">
        <span class="nav-logo-text">
            <span class="nav-logo-n">{{ $s['company_name'] ?? 'Wassili Route' }}</span>
            <span class="nav-logo-s">Logistique &amp; livraison</span>
        </span>
    </a>
    <div class="nav-links">
        <a href="#services">Services</a>
        <a href="#how">Comment ça marche</a>
        <a href="#contact">Contact</a>
    </div>
    <div class="nav-r">
        <a href="{{ route('login') }}" class="btn-nav-out">
            <i class="ti ti-login"></i> Connexion
        </a>
        <a href="{{ route('register') }}" class="btn-nav-fill">
            Commencer gratuitement <i class="ti ti-arrow-right"></i>
        </a>
    </div>
</nav>

<!-- ═══ HERO ═══ -->
<section class="hero">
    <div class="hero-bg" id="heroBg" style="background-image:url('{{ asset('images/hero-highway.jpg') }}')"></div>
    <div class="hero-scrim"></div>
    <div class="hero-pattern"></div>
    <div class="hero-glow"></div>
    <div class="hero-float hero-float-1">
        <div class="hero-float-ico"><i class="ti ti-package"></i></div>
        <div>
            <div class="hero-float-n">1 284</div>
            <div class="hero-float-l">Colis livrés aujourd'hui</div>
        </div>
    </div>
    <div class="hero-float hero-float-2">
        <div class="hero-float-ico"><i class="ti ti-map-pin-check"></i></div>
        <div>
            <div class="hero-float-n">24</div>
            <div class="hero-float-l">Gouvernorats couverts</div>
        </div>
    </div>
    <div class="hero-inner">
        <div class="hero-eyebrow">
            <span class="dot"></span>
            Livraison express · Tunisie 🇹🇳
        </div>
        <h1 class="hero-h1" id="heroH1">Nous garantissons une livraison rapide<br>dans <span class="accent">toutes les régions</span> de la Tunisie.</h1>
        <p class="hero-desc" id="heroDesc">La plateforme qui connecte expéditeurs, dépôts et livreurs. Suivi en temps réel, paiements automatiques, couverture nationale en 24h.</p>
        <div class="hero-ctas">
            <a href="{{ route('register') }}" class="h-btn-gold">
                Commencer gratuitement <i class="ti ti-arrow-right"></i>
            </a>
            <a href="{{ route('login') }}" class="h-btn-ghost">
                <i class="ti ti-login"></i> Se connecter
            </a>
        </div>
        <div class="hero-dots" id="heroDots">
            <button class="hero-dot active" data-i="0" aria-label="Message 1"></button>
            <button class="hero-dot" data-i="1" aria-label="Message 2"></button>
            <button class="hero-dot" data-i="2" aria-label="Message 3"></button>
        </div>
    </div>
</section>

<!-- ═══ FEATURE STRIP ═══ -->
<div class="feat-strip">
    <div class="feat-grid">
        <div class="feat-card reveal">
            <div class="feat-ico"><i class="ti ti-bolt"></i></div>
            <div class="feat-title">Express</div>
            <p class="feat-desc">Livraison partout dans le pays en seulement 24 heures.</p>
        </div>
        <div class="feat-card reveal">
            <div class="feat-ico"><i class="ti ti-map-pin-search"></i></div>
            <div class="feat-title">Traçabilité</div>
            <p class="feat-desc">Suivez chacun de vos colis en temps réel, à chaque étape.</p>
        </div>
        <div class="feat-card reveal">
            <div class="feat-ico"><i class="ti ti-cash-banknote"></i></div>
            <div class="feat-title">Paiement</div>
            <p class="feat-desc">COD ou virement, selon votre préférence, sans surprise.</p>
        </div>
        <div class="feat-card reveal">
            <div class="feat-ico"><i class="ti ti-building-warehouse"></i></div>
            <div class="feat-title">Entreposage</div>
            <p class="feat-desc">Solutions d'entrepôt fiables pour centraliser vos colis.</p>
        </div>
    </div>
</div>

<!-- ═══ COUNTERS ═══ -->
<section class="counters">
    <div class="counters-inner">
        <div class="counters-grid">
            <div class="cnt">
                <div class="cnt-n" data-count="3600">0</div>
                <div class="cnt-l">Expéditeurs actifs</div>
            </div>
            <div class="cnt">
                <div class="cnt-n" data-count="24">0</div>
                <div class="cnt-l">Gouvernorats couverts</div>
            </div>
            <div class="cnt">
                <div class="cnt-n">82%</div>
                <div class="cnt-l">Taux de succès</div>
            </div>
            <div class="cnt">
                <div class="cnt-n">24/7</div>
                <div class="cnt-l">Suivi en temps réel</div>
            </div>
        </div>
    </div>
</section>

<!-- ═══ HOW ═══ -->
<section class="how" id="how">
    <div class="how-inner">
        <div class="sec-label">Processus simple</div>
        <h2 class="sec-title reveal">De l'inscription à la livraison en 4 étapes.</h2>
        <div class="how-grid">
            <div class="how-step reveal">
                <div class="how-step-n">01</div>
                <div class="how-step-icon"><i class="ti ti-user-plus"></i></div>
                <div class="how-step-t">Créez votre compte</div>
                <p class="how-step-d">Inscription gratuite, validation par notre équipe sous 24h.</p>
            </div>
            <div class="how-step reveal">
                <div class="how-step-n">02</div>
                <div class="how-step-icon"><i class="ti ti-package"></i></div>
                <div class="how-step-t">Ajoutez vos colis</div>
                <p class="how-step-d">Manuellement ou via import Excel pour des centaines de commandes.</p>
            </div>
            <div class="how-step reveal">
                <div class="how-step-n">03</div>
                <div class="how-step-icon"><i class="ti ti-map-pin-search"></i></div>
                <div class="how-step-t">Suivi en direct</div>
                <p class="how-step-d">Chaque colis tracé de la prise en charge à la livraison finale.</p>
            </div>
            <div class="how-step reveal">
                <div class="how-step-n">04</div>
                <div class="how-step-icon"><i class="ti ti-cash-banknote"></i></div>
                <div class="how-step-t">Encaissez</div>
                <p class="how-step-d">Net à percevoir calculé automatiquement, COD & frais détaillés.</p>
            </div>
        </div>
    </div>
</section>

<!-- ═══ PROMO BANNER ═══ -->
<section class="promo">
    <div class="promo-badge">
        <div class="promo-badge-ico"><i class="ti ti-clock-bolt"></i></div>
        <div>
            <div class="promo-badge-t">Wassili Route</div>
            <div class="promo-badge-s">Livraison 24H</div>
        </div>
    </div>
    <div class="promo-inner">
        <div class="promo-content reveal">
            <div class="promo-eyebrow">Confiance & proximité</div>
            <h2 class="promo-title">Vous préparez le colis,<br><span class="accent">on s'occupe du reste.</span></h2>
            <p class="promo-desc">De la prise en charge jusqu'à la remise en main propre — nos livreurs assurent chaque étape avec soin, partout en Tunisie.</p>
            <a href="{{ route('register') }}" class="h-btn-gold">
                Commencer gratuitement <i class="ti ti-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- ═══ SERVICES ═══ -->
<section class="services" id="services">
    <div class="services-inner">
        <div class="sec-label">Ce que nous offrons</div>
        <h2 class="sec-title reveal">Tout en une seule plateforme.</h2>
        <div class="srv-grid">
            <div class="srv-card reveal">
                <div class="srv-ico"><i class="ti ti-map-pin-search"></i></div>
                <div class="srv-title">Suivi en temps réel</div>
                <p class="srv-desc">État précis de chaque colis à chaque étape — ramassage, livraison, retour.</p>
            </div>
            <div class="srv-card reveal">
                <div class="srv-ico"><i class="ti ti-receipt-tax"></i></div>
                <div class="srv-title">Paiements transparents</div>
                <p class="srv-desc">COD, frais, TVA, timbre — votre net calculé automatiquement. Zéro surprise.</p>
            </div>
            <div class="srv-card reveal">
                <div class="srv-ico"><i class="ti ti-refresh"></i></div>
                <div class="srv-title">Gestion des retours</div>
                <p class="srv-desc">Lots de retour, confirmation de réception, statuts précis par colis.</p>
            </div>
            <div class="srv-card reveal">
                <div class="srv-ico"><i class="ti ti-chart-bar"></i></div>
                <div class="srv-title">Tableau de bord</div>
                <p class="srv-desc">KPIs en direct, historique complet, rapports pour piloter votre activité.</p>
            </div>
            <div class="srv-card reveal">
                <div class="srv-ico"><i class="ti ti-file-spreadsheet"></i></div>
                <div class="srv-title">Import Excel en masse</div>
                <p class="srv-desc">Créez des centaines de colis en quelques secondes. Zéro saisie manuelle.</p>
            </div>
            <div class="srv-card reveal">
                <div class="srv-ico"><i class="ti ti-api"></i></div>
                <div class="srv-title">API & Intégrations</div>
                <p class="srv-desc">Connectez votre boutique via API REST. Synchronisation automatique.</p>
            </div>
        </div>
    </div>
</section>

<!-- ═══ TESTIMONIALS ═══ -->
<section class="testi">
    <div class="testi-inner">
        <div class="sec-label">Ce qu'ils disent</div>
        <h2 class="sec-title reveal">Ils font confiance à Wassili Route.</h2>
        <div class="testi-grid">
            <div class="testi-card reveal">
                <div class="testi-stars">
                    <i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i>
                    <i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i>
                    <i class="ti ti-star-filled"></i>
                </div>
                <p class="testi-text">Depuis qu'on utilise Wassili Route, notre taux de livraison a augmenté de 30%. Le tableau de bord est clair, les paiements sont transparents.</p>
                <div class="testi-author">
                    <div class="testi-avatar">S</div>
                    <div>
                        <div class="testi-name">Sarra Mansouri</div>
                        <div class="testi-role">E-commerce Mode · Tunis</div>
                    </div>
                </div>
            </div>
            <div class="testi-card reveal">
                <div class="testi-stars">
                    <i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i>
                    <i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i>
                    <i class="ti ti-star-filled"></i>
                </div>
                <p class="testi-text">L'import Excel nous fait gagner des heures chaque jour. Le suivi en temps réel rassure nos clients. L'équipe est réactive et professionnelle.</p>
                <div class="testi-author">
                    <div class="testi-avatar">M</div>
                    <div>
                        <div class="testi-name">Mohamed Jebali</div>
                        <div class="testi-role">Boutique en ligne · Sfax</div>
                    </div>
                </div>
            </div>
            <div class="testi-card reveal">
                <div class="testi-stars">
                    <i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i>
                    <i class="ti ti-star-filled"></i><i class="ti ti-star-filled"></i>
                    <i class="ti ti-star-half-filled"></i>
                </div>
                <p class="testi-text">Interface moderne, gestion des retours impeccable, calcul du COD fiable. Wassili Route nous a permis de scaler sans stress logistique.</p>
                <div class="testi-author">
                    <div class="testi-avatar">R</div>
                    <div>
                        <div class="testi-name">Rania Chaari</div>
                        <div class="testi-role">Startup Cosmétiques · Sousse</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══ CTA ═══ -->
<section class="cta-section" id="contact">
    <div class="cta-glow"></div>
    <div class="cta-inner reveal">
        <h2 class="cta-title">Rejoignez 3600+ expéditeurs qui font confiance à Wassili Route.</h2>
        <p class="cta-sub">Inscription gratuite · Activation sous 24h · Aucune carte requise</p>
        <div class="cta-btns">
            <a href="{{ route('register') }}" class="cta-btn-w">
                <i class="ti ti-user-plus"></i> Créer mon compte gratuit
            </a>
            <a href="{{ route('login') }}" class="cta-btn-out">
                <i class="ti ti-login"></i> J'ai déjà un compte
            </a>
        </div>
    </div>
</section>

<!-- ═══ FOOTER ═══ -->
<footer>
    <div class="ft-top">
        <div>
            <div class="ft-logo-wrap">
                <img src="{{ asset('images/wassiliroute-icon.png') }}" alt="{{ $s['company_name'] ?? 'Wassili Route' }}">
                <span class="ft-logo-n">{{ $s['company_name'] ?? 'Wassili Route' }}</span>
            </div>
            <p class="ft-brand-d">Plateforme logistique de référence en Tunisie. Livraison rapide, fiable et transparente.</p>
        </div>
        <div class="ft-col">
            <h4>Plateforme</h4>
            <a href="{{ route('register') }}">Créer un compte</a>
            <a href="{{ route('login') }}">Connexion</a>
            <a href="#services">Services</a>
            <a href="#how">Comment ça marche</a>
        </div>
        <div class="ft-col">
            <h4>Légal</h4>
            <a href="#">Mentions légales</a>
            <a href="#">Confidentialité</a>
            <a href="#">CGU</a>
        </div>
        <div class="ft-col">
            <h4>Zones couvertes</h4>
            <div class="ft-cities">
                <span class="ft-city">Tunis</span>
                <span class="ft-city">Sfax</span>
                <span class="ft-city">Sousse</span>
                <span class="ft-city">Ben Arous</span>
                <span class="ft-city">Gafsa</span>
                <span class="ft-city">Médenine</span>
            </div>
        </div>
    </div>
    <div class="ft-bottom">
        <span>© {{ date('Y') }} {{ $s['company_name'] ?? 'Wassili Route' }} · Tous droits réservés</span>
        <span>Fait avec ❤️ en Tunisie 🇹🇳</span>
    </div>
</footer>

<script>
const heroSlides = [
    {
        h1: 'Nous garantissons une livraison rapide<br>dans <span class="accent">toutes les régions</span> de la Tunisie.',
        desc: 'La plateforme qui connecte expéditeurs, dépôts et livreurs. Suivi en temps réel, paiements automatiques, couverture nationale en 24h.',
        bg: '{{ asset('images/hero-highway.jpg') }}'
    },
    {
        h1: 'Un transport <span class="accent">fiable et rapide</span><br>pour chacun de vos colis.',
        desc: 'De la prise en charge à la livraison finale, chaque étape est tracée et sécurisée. Zéro colis perdu, zéro surprise sur vos paiements.',
        bg: '{{ asset('images/hero-forest-road.jpg') }}'
    },
    {
        h1: 'Recevez vos commandes<br>en un <span class="accent">temps record</span>, où que vous soyez.',
        desc: 'Import Excel en masse, tableau de bord en temps réel, API prête à connecter votre boutique. Wassili Route s\'adapte à votre volume.',
        bg: '{{ asset('images/promo-handoff.jpg') }}'
    }
];
let heroIdx = 0;
const heroH1 = document.getElementById('heroH1');
const heroDesc = document.getElementById('heroDesc');
const heroBg = document.getElementById('heroBg');
const heroDots = document.querySelectorAll('.hero-dot');
function showHero(i, animate){
    const apply = () => {
        heroH1.innerHTML = heroSlides[i].h1;
        heroDesc.textContent = heroSlides[i].desc;
        heroBg.style.backgroundImage = "url('" + heroSlides[i].bg + "')";
        heroDots.forEach((d,di) => d.classList.toggle('active', di===i));
        if(animate){
            requestAnimationFrame(() => {
                heroH1.classList.remove('hero-fading');
                heroDesc.classList.remove('hero-fading');
                heroBg.style.opacity = '1';
            });
        }
    };
    if(!animate){ apply(); return; }
    heroH1.classList.add('hero-fading');
    heroDesc.classList.add('hero-fading');
    heroBg.style.opacity = '0';
    setTimeout(apply, 400);
}
let heroTimer = setInterval(() => { heroIdx = (heroIdx+1) % heroSlides.length; showHero(heroIdx, true); }, 5500);
heroDots.forEach(dot => dot.addEventListener('click', () => {
    clearInterval(heroTimer);
    heroIdx = parseInt(dot.dataset.i);
    showHero(heroIdx, true);
    heroTimer = setInterval(() => { heroIdx = (heroIdx+1) % heroSlides.length; showHero(heroIdx, true); }, 5500);
}));

const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if(e.isIntersecting) e.target.classList.add('on'); });
}, {threshold:.1});
document.querySelectorAll('.reveal').forEach(el => obs.observe(el));

const counters = document.querySelectorAll('.cnt-n[data-count]');
const cObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
        if(!e.isIntersecting) return;
        const el = e.target, target = parseInt(el.dataset.count);
        const suffix = target >= 500 ? '+' : '';
        let current = 0, step = Math.ceil(target/60);
        const t = setInterval(() => {
            current = Math.min(current + step, target);
            el.textContent = current + suffix;
            if(current >= target) clearInterval(t);
        }, 20);
        cObs.unobserve(el);
    });
}, {threshold:.5});
counters.forEach(c => cObs.observe(c));
</script>
</body>
</html>
