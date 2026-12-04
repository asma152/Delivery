<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Espace magasinier') | {{ $appSettings['company_name'] ?? 'Wassili Route' }}</title>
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
    $currentUser = auth()->user();
    $userName = $currentUser->name ?? 'Magasinier';
    $currentUserPhotoUrl = $currentUser?->profilePhotoUrl();
    $userInitials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $canTransfers = $currentUser?->canAccessAdminScope('transfers') ?? false;
    $canRunsheets = $currentUser?->canAccessAdminScope('runsheets') ?? false;
    $depotTitle = $selectedDepot?->name ?? 'Depot a affecter';
    $depotCode = $selectedDepot?->code ? 'Depot ' . $selectedDepot->code : 'Non attribue';
@endphp

<style>
/* Styles spécifiques magasinier */
.mag-side-card{margin:6px 12px 0;padding:14px;border-radius:16px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.08);color:#fff}
.mag-side-card small{display:block;color:rgba(255,255,255,.58);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.08em}
.mag-side-card strong{display:block;margin-top:8px;font-size:14px;font-weight:800}
.mag-side-card span{display:block;margin-top:3px;color:rgba(255,255,255,.7);font-size:11px;font-weight:600}
.mag-meta-pill{min-height:36px;padding:0 12px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;display:inline-flex;align-items:center;gap:8px;color:#334155;font-size:12px;font-weight:700}
</style>

{{-- Overlay mobile --}}
<div class="izo-sidebar-overlay" id="sidebarOverlay" onclick="document.body.classList.remove('sidebar-open')"></div>

<div class="izo-app mag-theme">
    <aside class="izo-sidebar">
        <div class="sb-logo-inner logo-real">
            <img src="{{ $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png') }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
        </div>

        <nav class="sb-nav">
            <div class="sb-section">Espace Magasinier</div>

            <a class="sb-link {{ request()->routeIs('admin.depot-dashboard') ? 'active' : '' }}"
               href="{{ route('admin.depot-dashboard') }}">
                <i class="ti ti-layout-dashboard"></i>
                <span>Tableau de bord</span>
            </a>

            <div class="sb-section">Finance</div>
            <a class="sb-link {{ request()->routeIs('admin.cash.*') ? 'active' : '' }}"
               href="{{ route('admin.cash.index') }}">
                <i class="ti ti-cash-register"></i>
                <span>Caisse du jour</span>
            </a>

            <div class="sb-section">Dépôt</div>
            <a class="sb-link {{ request()->routeIs('magasinier.scan-depot.*') ? 'active' : '' }}"
               href="{{ route('magasinier.scan-depot.index') }}">
                <i class="ti ti-scan"></i>
                <span>Scan réception</span>
            </a>

            @if($canRunsheets)
                <div class="sb-section">Livraison</div>

                <a class="sb-link {{ request()->routeIs('admin.runsheets.*') ? 'active' : '' }}"
                   href="{{ route('admin.runsheets.index') }}">
                    <i class="ti ti-file-text"></i>
                    <span>Runsheets</span>
                </a>
            @endif

            @if($canTransfers)
                @php $transferOpen = request()->routeIs('admin.transfers.*'); @endphp
                <div class="sb-section">Transfert</div>
                <details class="sb-integration-group {{ $transferOpen ? 'is-current' : '' }}" @if($transferOpen) open @endif>
                    <summary class="sb-integration-toggle">
                        <span class="sb-integration-toggle-main">
                            <i class="ti ti-transfer"></i>
                            <span>Transfert</span>
                        </span>
                        <i class="ti ti-chevron-down sb-integration-chevron"></i>
                    </summary>
                    <div class="sb-integration-children">
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.manifests.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.manifests.index', ['depot_id' => $selectedDepot?->id]) }}">
                            <i class="ti ti-file-description"></i><span>Manifeste</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.sessions.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.sessions.index', ['depot_id' => $selectedDepot?->id]) }}">
                            <i class="ti ti-scan"></i><span>Session scan</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.loadings.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.loadings.index', ['depot_id' => $selectedDepot?->id]) }}">
                            <i class="ti ti-truck-loading"></i><span>Chargement camion</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.unloading.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.unloading.index', ['depot_id' => $selectedDepot?->id]) }}">
                            <i class="ti ti-package-import"></i><span>Dechargement</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.runsheet-transfer.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.runsheet-transfer.index', ['depot_id' => $selectedDepot?->id]) }}">
                            <i class="ti ti-clipboard-list"></i><span>Runsheet transfert</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.history.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.history.index', ['depot_id' => $selectedDepot?->id]) }}">
                            <i class="ti ti-history"></i><span>Historique transfert</span>
                        </a>
                    </div>
                </details>
            @endif
        </nav>

        <div class="mag-side-card">
            <small>Depot assigne</small>
            <strong>{{ $depotTitle }}</strong>
            <span>{{ $depotCode }}</span>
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
                    <span class="sb-urole">Magasinier</span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:8px">
                @csrf
                <button class="sb-logout" type="submit">
                    <i class="ti ti-logout"></i>
                    Deconnexion
                </button>
            </form>
        </div>
    </aside>

    <div class="izo-main">
        <header class="izo-topbar">
            <button class="mobile-menu-btn" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Menu">
                <i class="ti ti-menu-2"></i>
            </button>
            <div class="tb-left">
                <h1>@yield('page-title', 'Espace magasinier')</h1>
                <p>@yield('page-subtitle', 'Gestion des transferts et runsheets')</p>
            </div>
            <div class="tb-right">
                @yield('topbar-actions')

                {{-- 1. Cloche notifs en premier --}}
                <div class="izo-notifications" data-notifications
                     data-index-url="{{ route('admin.notifications.index') }}"
                     data-mark-all-url="{{ route('admin.notifications.mark-all-read') }}"
                     data-mark-url-template="{{ url('/admin/notifications/__ID__/read') }}">
                    <button class="tb-bell" type="button" data-notification-toggle>
                        <i class="ti ti-bell"></i>
                        <span class="tb-bell-dot"></span>
                        <span class="izo-notification-count" data-notification-count>0</span>
                    </button>
                    <div class="izo-notification-panel" data-notification-panel>
                        <div class="izo-notification-head">
                            <div>
                                <strong><span data-notification-total>0</span> notification(s)</strong>
                                <span>Alertes magasinier</span>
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

                {{-- 2. Chip dépôt à l'extrême droite --}}
                <div class="mag-meta-pill">
                    <i class="ti ti-building-warehouse"></i>
                    <span>{{ $depotTitle }}</span>
                </div>
            </div>
        </header>

        <main class="izo-page mag-theme" style="padding:18px 20px;display:grid;gap:16px">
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
                    @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

{{-- BOUTON FLOTTANT TRACABILITE --}}
<div id="traceFloatBtn" style="position:fixed;bottom:24px;right:24px;z-index:1000">
    <button onclick="openTraceModal()"
        style="width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,#0f766e,#0d9488);border:none;color:#fff;font-size:24px;box-shadow:0 4px 20px rgba(15,118,110,.45);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:transform .18s"
        onmouseenter="this.style.transform='scale(1.12)'" onmouseleave="this.style.transform='scale(1)'"
        title="Tracer un colis">
        <i class="ti ti-route-2"></i>
    </button>
</div>

@include('shared.traceability-modal')
@include('shared.scan-engine')
@stack('scripts')
</body>
</html>
