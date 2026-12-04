<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Portail Commercial') | {{ $appSettings['company_name'] ?? 'Wassili Route' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('shared.pwa')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/unified.css', 'resources/css/mobile.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    @stack('styles')
</head>
<body>
@php
    $currentUser  = auth()->user();
    $userName     = $currentUser->name ?? 'Commercial';
    $currentUserPhotoUrl = $currentUser?->profilePhotoUrl();
    $userInitials = collect(explode(' ', trim($userName)))
        ->filter()->take(2)->map(fn($p) => strtoupper(mb_substr($p,0,1)))->implode('');
    $appSettings  = $appSettings ?? app(\App\Services\Settings\AppSettingsService::class)->all();

    // Compteurs sidebar
    $pendingCount    = \App\Models\User::whereIn('role', ['expediteur','shipper'])->where('status','pending')->count();
    $inactiveCount   = \App\Models\User::whereIn('role', ['expediteur','shipper'])->where('status','active')
                         ->where(fn($q) => $q->whereNull('last_shipper_activity_at')->orWhere('last_shipper_activity_at','<',now()->subDays(30)))->count();
    $openPaymentsCount  = \App\Models\PaymentOperation::where('status','open')->count();
    $closedReturnsCount = \App\Models\ReturnOperation::where('status','closed')->count();
@endphp

<style>
.cm-badge-count{
    min-width:18px;height:18px;border-radius:9px;background:#ef4444;color:#fff;
    font-size:10px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;
    padding:0 5px;margin-left:auto;
}
.cm-pill{
    margin:6px 12px 0;padding:12px 14px;border-radius:16px;
    border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.07);
    color:#fff;display:flex;align-items:center;gap:10px;
}
.cm-pill i{font-size:18px;opacity:.7}
.cm-pill span{font-size:11px;font-weight:700;opacity:.8}
.cm-meta-pill{
    min-height:36px;padding:0 12px;border-radius:10px;border:1px solid #e2e8f0;
    background:#fff;display:inline-flex;align-items:center;gap:8px;
    color:#334155;font-size:12px;font-weight:700;
}
/* ── Barre de recherche topbar ─────────────── */
.tb-search-wrap{
    flex:1;max-width:420px;margin:0 20px;
}
.tb-search-form{width:100%}
.tb-search-inner{
    position:relative;display:flex;align-items:center;
}
.tb-search-ico{
    position:absolute;left:12px;font-size:15px;
    color:#94a3b8;pointer-events:none;z-index:1;
}
.tb-search-input{
    width:100%;height:38px;padding:0 36px 0 36px;
    border:1.5px solid #e8e6f5;border-radius:10px;
    background:#f8f7ff;font-size:13px;font-weight:500;
    color:#1e293b;outline:none;transition:all .18s;
    font-family:inherit;
}
.tb-search-input::placeholder{color:#b0aacf;font-weight:500}
.tb-search-input:focus{
    background:#fff;border-color:#6366f1;
    box-shadow:0 0 0 3px rgba(99,102,241,.08);
}
.tb-search-clear{
    position:absolute;right:10px;background:none;border:none;
    cursor:pointer;font-size:13px;color:#94a3b8;
    padding:4px;border-radius:5px;transition:.15s;
    display:flex;align-items:center;
}
.tb-search-clear:hover{color:#6366f1;background:#eef2ff}

/* Fix bouton menu commercial mobile */
@media(max-width:768px){
    .izo-topbar{
        min-height:72px!important;
        padding:10px 14px!important;
        display:flex!important;
        align-items:center!important;
        justify-content:space-between!important;
        overflow:visible!important;
    }

    .tb-left{
        display:flex!important;
        align-items:center!important;
        justify-content:flex-start!important;
        width:auto!important;
        min-width:auto!important;
        flex:0 0 auto!important;
        overflow:visible!important;
    }

    .tb-left h1,
    .tb-left p{
        display:none!important;
    }
    .tb-search-wrap{
        display:none!important;
    }

    .mobile-menu-btn{
        display:flex!important;
        align-items:center!important;
        justify-content:center!important;
        width:54px!important;
        height:54px!important;
        min-width:54px!important;
        padding:0!important;
        margin:0!important;
        border-radius:16px!important;
        border:1px solid #e2e8f0!important;
        background:#fff!important;
        color:#2e2161!important;
        box-shadow:0 6px 18px rgba(15,23,42,.08)!important;
        opacity:1!important;
        visibility:visible!important;
        position:relative!important;
        left:0!important;
        top:0!important;
        transform:none!important;
        z-index:9999!important;
    }

    .mobile-menu-btn i{
        font-size:32px!important;
        line-height:1!important;
        color:#2e2161!important;
        opacity:1!important;
    }
}

@media(min-width:769px){
    .mobile-menu-btn{
        display:none!important;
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

        <nav class="sb-nav">
            <div class="sb-section">Vue d'ensemble</div>

            <a class="sb-link {{ request()->routeIs('commercial.dashboard') ? 'active' : '' }}"
               href="{{ route('commercial.dashboard') }}">
                <i class="ti ti-layout-dashboard"></i>
                <span>Tableau de bord</span>
            </a>

            <div class="sb-section">Expéditeurs</div>

            <a class="sb-link {{ request()->routeIs('commercial.shippers') && !request()->routeIs('commercial.shippers.create') ? 'active' : '' }}"
               href="{{ route('commercial.shippers') }}">
                <i class="ti ti-building-store"></i>
                <span>Tous les expéditeurs</span>
            </a>

            <a class="sb-link {{ request()->routeIs('commercial.shippers.create') ? 'active' : '' }}"
               href="{{ route('commercial.shippers.create') }}"
               style="background:rgba(234,88,12,.12);border-radius:10px;margin:0 8px;padding-left:10px">
                <i class="ti ti-user-plus" style="color:#ea580c"></i>
                <span style="color:#fed7aa">Créer un expéditeur</span>
            </a>

            <a class="sb-link {{ request()->routeIs('commercial.requests') ? 'active' : '' }}"
               href="{{ route('commercial.requests') }}">
                <i class="ti ti-clock-pause"></i>
                <span>Demandes en attente</span>
                @if($pendingCount > 0)
                    <span class="cm-badge-count">{{ $pendingCount }}</span>
                @endif
            </a>

            <div class="sb-section">Colis & Finances</div>

            <a class="sb-link {{ request()->routeIs('commercial.orders') ? 'active' : '' }}"
               href="{{ route('commercial.orders') }}">
                <i class="ti ti-packages"></i>
                <span>Commandes & Pick-up</span>
            </a>

            <a class="sb-link {{ request()->routeIs('commercial.payments') ? 'active' : '' }}"
               href="{{ route('commercial.payments') }}">
                <i class="ti ti-cash-banknote"></i>
                <span>Paiements</span>
                @if($openPaymentsCount > 0)
                    <span class="cm-badge-count">{{ $openPaymentsCount }}</span>
                @endif
            </a>

            <a class="sb-link {{ request()->routeIs('commercial.returns') ? 'active' : '' }}"
               href="{{ route('commercial.returns') }}">
                <i class="ti ti-arrow-back-up"></i>
                <span>Retours</span>
                @if($closedReturnsCount > 0)
                    <span class="cm-badge-count" style="background:#d97706">{{ $closedReturnsCount }}</span>
                @endif
            </a>

            <div class="sb-section">Suivi</div>

            <a class="sb-link {{ request()->routeIs('commercial.sessions') ? 'active' : '' }}"
               href="{{ route('commercial.sessions') }}">
                <i class="ti ti-history"></i>
                <span>Historique accès</span>
            </a>
        </nav>

        <div class="cm-pill">
            <i class="ti ti-briefcase"></i>
            <span>Portail Commercial</span>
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
                    <span class="sb-urole">Commercial</span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:8px">
                @csrf
                <button class="sb-logout" type="submit">
                    <i class="ti ti-logout"></i> Déconnexion
                </button>
            </form>
        </div>
    </aside>

    <div class="izo-main">
        <header class="izo-topbar">
            <div class="tb-left">
                <button class="mobile-menu-btn" onclick="document.body.classList.toggle('sidebar-open')">
                    <i class="ti ti-menu-2"></i>
                </button>
                <h1>@yield('page-title', 'Portail Commercial')</h1>
                <p>@yield('page-subtitle', '')</p>
            </div>

            {{-- Barre de recherche globale --}}
            <div class="tb-search-wrap">
                <form method="GET" action="{{ route('commercial.orders') }}" class="tb-search-form" id="tbSearchForm">
                    <div class="tb-search-inner">
                        <i class="ti ti-search tb-search-ico"></i>
                        <input
                            type="text"
                            name="q"
                            id="tbSearchInput"
                            class="tb-search-input"
                            placeholder="Rechercher un colis, expéditeur, destinataire..."
                            value="{{ request()->routeIs('commercial.orders') ? request('q','') : '' }}"
                            autocomplete="off"
                        >
                        <button type="button" class="tb-search-clear" id="tbSearchClear" onclick="clearSearch()" style="display:none">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                </form>
            </div>

            <div class="tb-right">
                @yield('topbar-actions')
                <div class="cm-meta-pill">
                    <i class="ti ti-calendar"></i>
                    <span>{{ now()->format('d/m/Y') }}</span>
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
@stack('scripts')
<script>
(function(){
    const inp = document.getElementById('tbSearchInput');
    const clr = document.getElementById('tbSearchClear');
    if(!inp) return;

    // Afficher/masquer le bouton clear
    function toggleClear(){
        if(clr) clr.style.display = inp.value.trim() ? 'flex' : 'none';
    }
    inp.addEventListener('input', toggleClear);
    toggleClear(); // état initial

    // Soumettre en appuyant Enter (déjà natif dans <form>)
    // Focus rapide avec Ctrl+K ou /
    document.addEventListener('keydown', function(e){
        if((e.ctrlKey && e.key === 'k') || (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA')){
            e.preventDefault();
            inp.focus();
            inp.select();
        }
        if(e.key === 'Escape' && document.activeElement === inp){
            inp.blur();
        }
    });
})();

function clearSearch(){
    const inp = document.getElementById('tbSearchInput');
    const clr = document.getElementById('tbSearchClear');
    if(inp){ inp.value = ''; inp.focus(); }
    if(clr){ clr.style.display = 'none'; }
}
</script>
</body>
</html>
