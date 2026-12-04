{{--
    Wassili Route — PWA (Progressive Web App)
    Inclure dans le <head> de chaque layout :
    @include('shared.pwa')
--}}

{{-- Manifest PWA --}}
<link rel="manifest" href="/manifest.json">

{{-- iOS / Safari : permettre l'installation "sur l'écran d'accueil" --}}
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
<link rel="apple-touch-icon" href="/images/pwa-icon-192.png">
<link rel="icon" type="image/png" href="/images/favicon.png">

{{-- Android / Chrome couleur de barre --}}
<meta name="theme-color" content="#1E3F73">
<meta name="mobile-web-app-capable" content="yes">

{{-- Description + Open Graph --}}
<meta name="description" content="Wassili Route — Gestion de livraisons, runsheets, paiements et suivi colis en temps réel.">

{{-- Bannière d'installation PWA + Service Worker --}}
<style>
/* ── Bannière PWA ────────────────────────────────────────────── */
#pwa-install-banner {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 99999;
    background: linear-gradient(135deg, #1E3F73, #2C5AA0);
    color: #fff;
    padding: 14px 16px;
    padding-bottom: max(14px, env(safe-area-inset-bottom));
    box-shadow: 0 -8px 32px rgba(30,63,115,.35);
    animation: pwaSlideUp .3s ease;
}
@keyframes pwaSlideUp {
    from { transform: translateY(100%); opacity: 0; }
    to   { transform: translateY(0);    opacity: 1; }
}
#pwa-install-banner.visible { display: flex; align-items: center; gap: 12px; }
.pwa-banner-icon {
    width: 44px; height: 44px; border-radius: 12px;
    background: rgba(255,255,255,.15);
    display: grid; place-items: center; flex-shrink: 0; font-size: 22px;
}
.pwa-banner-copy { flex: 1; min-width: 0; }
.pwa-banner-copy strong { display: block; font-size: 14px; font-weight: 900; }
.pwa-banner-copy span   { display: block; font-size: 11px; color: rgba(255,255,255,.8); margin-top: 2px; }
.pwa-install-btn {
    min-height: 40px; padding: 0 18px;
    border-radius: 10px; border: none;
    background: #fff; color: #1E3F73;
    font-size: 13px; font-weight: 900;
    cursor: pointer; white-space: nowrap; flex-shrink: 0;
    transition: background .15s;
}
.pwa-install-btn:hover { background: #EEF3FA; }
.pwa-close-btn {
    width: 32px; height: 32px; border-radius: 8px; border: none;
    background: rgba(255,255,255,.15); color: #fff;
    font-size: 18px; cursor: pointer; flex-shrink: 0;
    display: grid; place-items: center; line-height: 1;
}

/* iOS : bouton "Ajouter" dans la topbar —— uniquement sur iOS Safari */
#pwa-ios-hint {
    display: none;
    position: fixed;
    bottom: max(16px, env(safe-area-inset-bottom));
    left: 50%;
    transform: translateX(-50%);
    z-index: 99999;
    background: #1e293b;
    color: #fff;
    border-radius: 14px;
    padding: 12px 18px;
    font-size: 12px; font-weight: 700;
    text-align: center;
    box-shadow: 0 8px 32px rgba(0,0,0,.35);
    width: min(320px, calc(100vw - 32px));
    animation: pwaSlideUp .3s ease;
}
#pwa-ios-hint.visible { display: block; }
#pwa-ios-hint strong  { display: block; font-size: 13px; font-weight: 900; margin-bottom: 4px; }
</style>

{{-- Bannière Android/Chrome --}}
<div id="pwa-install-banner" role="complementary" aria-label="Installer l'application">
    <div class="pwa-banner-icon">📦</div>
    <div class="pwa-banner-copy">
        <strong>{{ $appSettings['company_name'] ?? 'Wassili Route' }}</strong>
        <span>Installer l'app — accès rapide, fonctionne hors ligne</span>
    </div>
    <button class="pwa-install-btn" id="pwa-install-btn">Installer</button>
    <button class="pwa-close-btn" id="pwa-close-btn" aria-label="Fermer">×</button>
</div>

{{-- Guide iOS (Safari ne supporte pas l'API d'install native) --}}
<div id="pwa-ios-hint" role="alert">
    <strong>📲 Installer Wassili Route</strong>
    Appuyez sur <strong>Partager</strong> <span style="font-size:16px">⬆️</span>
    puis <strong>"Sur l'écran d'accueil"</strong>
</div>

<script>
/* ── Service Worker ──────────────────────────────────────────── */
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' })
            .then((reg) => {
                /* Vérifier les mises à jour toutes les 30 min */
                setInterval(() => reg.update(), 30 * 60 * 1000);
            })
            .catch(() => { /* silencieux si bloqué */ });
    });
}

/* ── Bannière d'installation (Android/Chrome) ────────────────── */
let deferredPrompt = null;
const banner      = document.getElementById('pwa-install-banner');
const installBtn  = document.getElementById('pwa-install-btn');
const closeBtn    = document.getElementById('pwa-close-btn');
const iosHint     = document.getElementById('pwa-ios-hint');

/* Déjà installée ? → ne pas afficher */
const isStandalone = window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone === true;

if (!isStandalone) {

    /* ── Android Chrome : événement beforeinstallprompt ── */
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;

        /* Afficher la bannière seulement si l'utilisateur ne l'a pas fermée */
        if (!sessionStorage.getItem('pwa_banner_dismissed')) {
            banner?.classList.add('visible');
        }
    });

    if (installBtn) {
        installBtn.addEventListener('click', async () => {
            if (!deferredPrompt) return;
            banner?.classList.remove('visible');
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            if (outcome === 'accepted') {
                console.log('PWA installée');
            }
            deferredPrompt = null;
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            banner?.classList.remove('visible');
            sessionStorage.setItem('pwa_banner_dismissed', '1');
        });
    }

    /* ── iOS Safari : aucune API native → afficher guide manuel ── */
    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    const isSafari = /^((?!chrome|android).)*safari/i.test(navigator.userAgent);

    if (isIOS && isSafari && !sessionStorage.getItem('pwa_ios_dismissed')) {
        /* Afficher le guide iOS après 3 secondes */
        setTimeout(() => {
            iosHint?.classList.add('visible');
            /* Auto-masquer après 8 secondes */
            setTimeout(() => {
                iosHint?.classList.remove('visible');
                sessionStorage.setItem('pwa_ios_dismissed', '1');
            }, 8000);
        }, 3000);
    }
}

/* ── Masquer la bannière si l'app vient d'être installée ── */
window.addEventListener('appinstalled', () => {
    banner?.classList.remove('visible');
    iosHint?.classList.remove('visible');
    console.log('Wassili Route installée avec succès !');
});
</script>
