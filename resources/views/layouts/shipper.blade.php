<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Espace expéditeur') | {{ $appSettings['company_name'] ?? 'Wassili Route' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('shared.pwa')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/unified.css', 'resources/css/mobile.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
@php
    $currentUser  = auth()->user();
    $userName     = $currentUser->name ?? 'Expéditeur';
    $currentUserPhotoUrl = $currentUser?->profilePhotoUrl();
    $userInitials = collect(explode(' ', trim($userName)))
        ->filter()->take(2)
        ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
        ->implode('');
    $appSettings  = $appSettings ?? app(\App\Services\Settings\AppSettingsService::class)->all();
@endphp

<style>
/* ─── Shipper sidebar ─────────────────────────────────────────────── */
.shipper-pill{
    margin:6px 12px 0;padding:12px 14px;border-radius:16px;
    border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.07);color:#fff;
    display:flex;align-items:center;gap:10px;
}
.shipper-pill i{font-size:18px;opacity:.7}
.shipper-pill span{font-size:11px;font-weight:700;opacity:.8}
.sh-meta-pill{
    min-height:36px;padding:0 12px;border-radius:10px;border:1px solid #e2e8f0;
    background:#fff;display:inline-flex;align-items:center;gap:8px;
    color:#334155;font-size:12px;font-weight:700;
}


/* ─── Menu profil expéditeur ─────────────────────────────────────── */
.sh-user-menu{position:relative;display:inline-flex;align-items:center}
.sh-user-trigger{
    min-height:44px;padding:4px 10px 4px 6px;border-radius:14px;border:1px solid #e2e8f0;
    background:#fff;color:#334155;display:inline-flex;align-items:center;gap:9px;
    cursor:pointer;font-family:inherit;box-shadow:0 2px 10px rgba(15,23,42,.04)
}
.sh-user-trigger:hover{background:#f8fafc}
.sh-user-avatar{
    width:34px;height:34px;border-radius:50%;display:grid;place-items:center;overflow:hidden;
    background:#fef3c7;color:#b45309;font-size:12px;font-weight:900;flex-shrink:0
}
.sh-user-avatar img{width:100%;height:100%;object-fit:cover}
.sh-user-copy{display:grid;text-align:left;line-height:1.15}
.sh-user-copy strong{font-size:12px;font-weight:900;color:#1e293b}
.sh-user-copy span{font-size:10px;font-weight:700;color:#94a3b8}
.sh-user-dropdown{
    position:absolute;right:0;top:calc(100% + 8px);width:210px;background:#fff;border:1px solid #e8edf5;
    border-radius:14px;box-shadow:0 18px 45px rgba(15,23,42,.16);padding:6px;z-index:9999;
    display:none
}
.sh-user-menu.open .sh-user-dropdown{display:block}
.sh-user-dropdown a,.sh-user-dropdown button{
    width:100%;min-height:38px;border:0;background:transparent;border-radius:10px;padding:0 10px;
    display:flex;align-items:center;gap:8px;text-decoration:none;color:#334155;
    font-size:12px;font-weight:800;font-family:inherit;cursor:pointer;text-align:left
}
.sh-user-dropdown a:hover,.sh-user-dropdown button:hover{background:#f8fafc;color:#2e2161}
.sh-user-dropdown form{margin:0}
.sh-user-sep{height:1px;background:#edf2f7;margin:6px 0}
@media(max-width:768px){.sh-user-menu{display:none!important}}


/* ─── Header expéditeur corrigé : PC + mobile ───────────────────── */

/* Barre de recherche header */
.tb-search-form{flex:1;max-width:480px;min-width:0}
.tb-search-wrap{position:relative;display:flex;align-items:center}
.tb-search-icon{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:17px;pointer-events:none;z-index:1}
.tb-search-input{
    width:100%;height:42px;padding:0 14px 0 40px;
    border:1.5px solid #e2e8f0;border-radius:14px;
    background:#f8fafc;color:#1e293b;font-size:13px;font-weight:700;
    outline:none;font-family:inherit;transition:.15s;
}
.tb-search-input:focus{border-color:#2e2161;background:#fff;box-shadow:0 0 0 3px rgba(46,33,97,.08)}
.tb-search-input::placeholder{color:#94a3b8;font-weight:600}

/* Desktop/tablette large */
.izo-topbar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    width:100%;
    background:#fff;
}

.tb-left{
    display:flex;
    align-items:center;
    gap:12px;
    min-width:0;
    flex:1 1 auto;
}

.tb-left > div{
    min-width:0;
}

.tb-left h1{
    margin:0;
    font-size:20px;
    font-weight:900;
    color:#2e2161;
    line-height:1.15;
}

.tb-left p{
    margin:4px 0 0;
    font-size:12px;
    font-weight:700;
    color:#64748b;
    line-height:1.25;
}

.tb-right{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:10px;
    margin-left:auto;
    flex:0 0 auto;
}

.mobile-menu-btn{
    display:none!important;
}

.mobile-menu-btn,
.tb-bell{
    align-items:center;
    justify-content:center;
    border:1px solid #e2e8f0;
    background:#fff;
    color:#2e2161;
    cursor:pointer;
    line-height:1;
    padding:0;
}

.mobile-menu-btn i,
.tb-bell i{
    line-height:1;
}

.izo-notifications{
    position:relative;
    flex:0 0 auto;
}

.tb-bell{
    position:relative;
    display:inline-flex;
    width:42px;
    height:42px;
    min-width:42px;
    border-radius:14px;
    color:#64748b;
}

.izo-notification-count{
    position:absolute;
    top:-6px;
    right:-6px;
    min-width:18px;
    height:18px;
    padding:0 5px;
    border-radius:999px;
    background:#ef4444;
    color:#fff;
    font-size:10px;
    font-weight:900;
    display:flex;
    align-items:center;
    justify-content:center;
}

/* Mobile : menu à gauche, notification à droite */
@media(max-width:768px){
    html,body{
        max-width:100%;
        overflow-x:hidden;
    }

    .izo-main{
        width:100%;
        max-width:100%;
        min-width:0;
    }

    .izo-topbar{
        min-height:82px!important;
        width:100%!important;
        max-width:100%!important;
        padding:12px 16px!important;
        margin:0!important;
        display:flex!important;
        align-items:center!important;
        justify-content:space-between!important;
        gap:12px!important;
        background:#fff!important;
        border-bottom:1px solid #e5e7eb!important;
        overflow:visible!important;
        position:sticky!important;
        top:0!important;
        z-index:5000!important;
    }

    .tb-left{
        flex:0 0 auto!important;
        width:64px!important;
        min-width:64px!important;
        max-width:64px!important;
        margin:0!important;
        padding:0!important;
        display:flex!important;
        align-items:center!important;
        justify-content:flex-start!important;
        overflow:visible!important;
    }

    .tb-left > div,
    .tb-left h1,
    .tb-left p{
        display:none!important;
    }

    .tb-search-form{display:none!important}

    .tb-right{
        flex:0 0 auto!important;
        width:64px!important;
        min-width:64px!important;
        max-width:64px!important;
        margin:0!important;
        padding:0!important;
        display:flex!important;
        align-items:center!important;
        justify-content:flex-end!important;
        gap:0!important;
        overflow:visible!important;
    }

    .tb-right .sh-meta-pill,
    .tb-right > :not(.izo-notifications){
        display:none!important;
    }

    .izo-notifications{
        display:block!important;
        position:relative!important;
        width:64px!important;
        min-width:64px!important;
        height:64px!important;
        flex:0 0 64px!important;
        margin:0!important;
        padding:0!important;
        overflow:visible!important;
    }

    .mobile-menu-btn,
    .tb-bell{
        display:inline-flex!important;
        align-items:center!important;
        justify-content:center!important;
        width:60px!important;
        height:60px!important;
        min-width:60px!important;
        max-width:60px!important;
        flex:0 0 60px!important;
        margin:0!important;
        padding:0!important;
        border-radius:18px!important;
        border:1px solid #e2e8f0!important;
        background:#fff!important;
        box-shadow:0 8px 22px rgba(15,23,42,.08)!important;
        opacity:1!important;
        visibility:visible!important;
        overflow:visible!important;
        position:relative!important;
        transform:none!important;
        z-index:9999!important;
    }

    .mobile-menu-btn{
        color:#2e2161!important;
    }

    .tb-bell{
        color:#64748b!important;
        background:#f8fafc!important;
    }

    .mobile-menu-btn i{
        display:block!important;
        font-size:34px!important;
        line-height:1!important;
        color:#2e2161!important;
        opacity:1!important;
    }

    .tb-bell i{
        display:block!important;
        font-size:31px!important;
        line-height:1!important;
        color:#64748b!important;
        opacity:1!important;
    }

    .tb-bell-dot{
        display:none!important;
    }

    .izo-notification-count{
        top:-4px!important;
        right:-4px!important;
        z-index:10000!important;
    }

    .izo-notification-panel{
        position:fixed!important;
        top:82px!important;
        right:12px!important;
        left:12px!important;
        width:auto!important;
        max-width:none!important;
        z-index:10000!important;
    }

    .izo-page{
        padding:14px 12px!important;
        max-width:100%!important;
        overflow-x:hidden!important;
    }

}

</style>

{{-- Overlay mobile --}}
<div class="izo-sidebar-overlay" id="sidebarOverlay" onclick="document.body.classList.remove('sidebar-open')"></div>

<div class="izo-app">
    <aside class="izo-sidebar">
        <div class="sb-logo-inner logo-real">
            <img src="{{ $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png') }}"
                 alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
        </div>

        {{-- Quick Actions --}}
        <div style="display: flex; gap: 8px; margin: 10px 14px;">
            <a href="{{ route('shipper.orders.index', ['create' => 'manual']) }}" 
               style="flex: 1; min-height: 36px; border-radius: 10px; background: #ea580c; color: #fff; text-decoration: none; font-size: 10px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 4px; box-shadow: 0 4px 10px rgba(234,88,12,.2);">
                <i class="ti ti-plus"></i> Créer commande
            </a>
            <a href="{{ route('shipper.orders.index', ['create' => 'import']) }}" 
               style="flex: 1; min-height: 36px; border-radius: 10px; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12); color: #fff; text-decoration: none; font-size: 10px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 4px;">
                <i class="ti ti-file-upload"></i> Importer Excel
            </a>
        </div>

        <nav class="sb-nav">
            <div class="sb-section">Mon espace</div>

            <a class="sb-link {{ request()->routeIs('shipper.dashboard') ? 'active' : '' }}"
               href="{{ route('shipper.dashboard') }}">
                <i class="ti ti-layout-dashboard"></i>
                <span>Tableau de bord</span>
            </a>

            <div class="sb-section">Création</div>

            <a class="sb-link {{ request('create') === 'manual' ? 'active' : '' }}"
               href="{{ route('shipper.orders.index', ['create' => 'manual']) }}">
                <i class="ti ti-plus"></i>
                <span>Créer Colis</span>
            </a>

            <a class="sb-link {{ request('create') === 'import' ? 'active' : '' }}"
               href="{{ route('shipper.orders.index', ['create' => 'import']) }}">
                <i class="ti ti-file-upload"></i>
                <span>Importer Excel</span>
            </a>

           

            <div class="sb-section">Mes colis</div>

            <a class="sb-link {{ request()->routeIs('shipper.orders.index') && !request()->filled('status') && request('scope') !== 'pickup' ? 'active' : '' }}"
               href="{{ route('shipper.orders.index') }}">
                <i class="ti ti-list-details"></i>
                <span>Tous les colis</span>
            </a>

            <a class="sb-link {{ request()->routeIs('shipper.orders.to-verify') ? 'active' : '' }}"
               href="{{ route('shipper.orders.to-verify') }}">
                <i class="ti ti-alert-circle"></i>
                <span>Vérification</span>
            </a>

            <a class="sb-link {{ request('status') === 'Livré' ? 'active' : '' }}"
               href="{{ route('shipper.orders.index', ['status' => 'Livré']) }}">
                <i class="ti ti-circle-check"></i>
                <span>Livrés</span>
            </a>

            <a class="sb-link {{ request()->routeIs('shipper.orders.pending') ? 'active' : '' }}"
               href="{{ route('shipper.orders.pending') }}">
                <i class="ti ti-package"></i>
                <span>Pickups</span>
            </a>

            <div class="sb-section">Finance</div>

            <a class="sb-link {{ request()->routeIs('shipper.payments.*') ? 'active' : '' }}"
               href="{{ route('shipper.payments.index') }}">
                <i class="ti ti-wallet"></i>
                <span>Finance & paiements</span>
            </a>

            <div class="sb-section">Intégration</div>

            <a class="sb-link {{ request()->routeIs('shipper.api.*') ? 'active' : '' }}"
               href="{{ route('shipper.api.index') }}">
                <i class="ti ti-api"></i>
                <span>API Wassili Route</span>
            </a>
        </nav>

        <div class="shipper-pill">
            <i class="ti ti-building-store"></i>
            <span>Expéditeur Wassili Route</span>
        </div>

        <div class="sb-user">
            <div class="sb-user-inner">
                <div class="sb-av">
                    @if($currentUserPhotoUrl)
                        <img src="{{ $currentUserPhotoUrl }}" alt="Photo">
                    @else
                        {{ $userInitials }}
                    @endif
                </div>
                <div>
                    <span class="sb-uname">{{ $userName }}</span>
                    <span class="sb-urole">Expéditeur</span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:8px">
                @csrf
                <button class="sb-logout" type="submit">
                    <i class="ti ti-logout"></i>
                    Déconnexion
                </button>
            </form>
        </div>
    </aside>

    <div class="izo-main">
        <header class="izo-topbar">
            <div class="tb-left">
                <button type="button" class="mobile-menu-btn" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Ouvrir le menu">
                    <i class="ti ti-menu-2"></i>
                </button>
                <form method="GET" action="{{ route('shipper.orders.index') }}" class="tb-search-form">
                    <div class="tb-search-wrap">
                        <i class="ti ti-search tb-search-icon"></i>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Rechercher un colis..." class="tb-search-input" autocomplete="off">
                    </div>
                </form>
            </div>

            <div class="tb-right">
                @yield('topbar-actions')

                <div class="izo-notifications" data-notifications
                     data-index-url="{{ route('shipper.notifications.index') }}"
                     data-mark-all-url="{{ route('shipper.notifications.mark-all-read') }}"
                     data-mark-url-template="{{ url('/shipper/notifications/__ID__/read') }}">
                    <button class="tb-bell notification-btn" type="button" data-notification-toggle aria-label="Notifications">
                        <i class="ti ti-bell"></i>
                        <span class="tb-bell-dot"></span>
                        <span class="izo-notification-count" data-notification-count>0</span>
                    </button>
                    <div class="izo-notification-panel" data-notification-panel>
                        <div class="izo-notification-head">
                            <div>
                                <strong><span data-notification-total>0</span> notification(s)</strong>
                                <span>Alertes expéditeur</span>
                            </div>
                            <button type="button" class="izo-notification-mark" data-notification-mark-all>
                                <i class="ti ti-checks"></i> Tout marquer comme lu
                            </button>
                        </div>
                        <div class="izo-notification-list" data-notification-list>
                            <div class="izo-notification-empty">Chargement...</div>
                        </div>
                    </div>
                </div>

                <div class="sh-user-menu" id="shipperUserMenu">
                    <button type="button" class="sh-user-trigger" onclick="document.getElementById('shipperUserMenu').classList.toggle('open')">
                        <div class="sh-user-avatar">
                            @if($currentUserPhotoUrl)
                                <img src="{{ $currentUserPhotoUrl }}" alt="Photo">
                            @else
                                {{ $userInitials ?: 'M' }}
                            @endif
                        </div>
                        <div class="sh-user-copy">
                            <strong>{{ $userName }}</strong>
                            <span>Expéditeur</span>
                        </div>
                        <i class="ti ti-chevron-down"></i>
                    </button>

                    <div class="sh-user-dropdown">
                       
                        <a href="{{ route('shipper.api.index') }}">
                            <i class="ti ti-api"></i>
                            <span>API Docs</span>
                        </a>
                        <div class="sh-user-sep"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">
                                <i class="ti ti-logout"></i>
                                <span>Déconnexion</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="izo-page" style="padding:18px 20px;display:grid;gap:16px">
            @if(session('success'))
                <div style="padding:12px 16px;background:#d1fae5;border:1px solid #6ee7b7;border-radius:10px;color:#065f46;font-size:13px;font-weight:800">
                    <i class="ti ti-circle-check"></i> {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div style="padding:12px 16px;background:#fee2e2;border:1px solid #fca5a5;border-radius:10px;color:#7f1d1d;font-size:13px;font-weight:800">
                    <i class="ti ti-alert-circle"></i> {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div style="padding:12px 16px;background:#fee2e2;border:1px solid #fca5a5;border-radius:10px;color:#7f1d1d;font-size:13px;font-weight:700">
                    @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

{{-- Traçabilité désactivée pour le compte expéditeur --}}
<script>
document.addEventListener('click', function(e){
    const menu = document.getElementById('shipperUserMenu');
    if(menu && !menu.contains(e.target)){ menu.classList.remove('open'); }
});
</script>
@stack('scripts')
</body>
</html>
