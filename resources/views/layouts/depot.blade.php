<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Espace depot') | {{ $appSettings['company_name'] ?? 'Wassili Route' }}</title>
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
    $userName = $currentUser->name ?? 'Responsable depot';
    $currentUserPhotoUrl = $currentUser?->profilePhotoUrl();
    $userInitials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $userRoleLabel = match ((string) ($currentUser->role ?? 'chef_stock')) {
        'chef_stock' => 'Responsable depot',
        'admin' => 'Administrateur',
        default => 'Collaborateur',
    };
    $selectedDepot ??= null;
    $canAttendance = $currentUser?->canAccessAdminScope('attendance') ?? false;
    $canTransfers = $currentUser?->canAccessAdminScope('transfers') ?? false;
    $canRunsheets = $currentUser?->canAccessAdminScope('runsheets') ?? false;
    $canDrivers = $currentUser?->canAccessAdminScope('drivers') ?? false;
    $isGlobalAdminDepotView = (string) ($currentUser->role ?? '') === 'admin' && !$selectedDepot;
    $depotTitle = $isGlobalAdminDepotView ? 'Tous les depots' : ($selectedDepot?->name ?? 'Depot a affecter');
    $depotCode = $isGlobalAdminDepotView
        ? 'Vue globale admin'
        : ($selectedDepot?->code ? 'Depot ' . $selectedDepot->code : 'Depot non attribue');
    $depotRouteParams = $selectedDepot?->id ? ['depot_id' => $selectedDepot->id] : [];
@endphp

<style>
/* Styles spécifiques depot-page qui ne sont pas dans unified.css */
.depot-side-card{margin:6px 12px 0;padding:14px;border-radius:16px;border:1px solid rgba(255,255,255,.08);background:rgba(255,255,255,.06);color:#fff}
.depot-side-card small{display:block;color:rgba(255,255,255,.58);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.08em}
.depot-side-card strong{display:block;margin-top:8px;font-size:14px;font-weight:800}
.depot-side-card span{display:block;margin-top:3px;color:rgba(255,255,255,.72);font-size:11px;font-weight:600}
.depot-meta-pill{min-height:36px;padding:0 12px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;display:inline-flex;align-items:center;gap:8px;color:#334155;font-size:12px;font-weight:700}
.depot-page{padding:18px 22px 24px;display:grid;gap:16px}
.depot-alert{padding:12px 14px;border-radius:12px;border:1px solid #dbe4ef;background:#fff;font-size:12px;font-weight:700;color:#475467}
.depot-alert-success{border-color:#bbf7d0;background:#ecfdf3;color:#166534}
.depot-alert-error{border-color:#fecdd3;background:#fff1f2;color:#be123c}
@media(max-width:600px){
    .depot-page{padding:12px 10px 16px!important;gap:12px!important}
    .depot-meta-pill{font-size:11px;padding:0 10px;min-height:34px}
}
</style>

{{-- Overlay mobile --}}
<div class="izo-sidebar-overlay" id="sidebarOverlay" onclick="document.body.classList.remove('sidebar-open')"></div>

<div class="izo-app depot-theme">
    <aside class="izo-sidebar">
        <div class="sb-logo-inner logo-real">
            <img src="{{ $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png') }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
        </div>

        <nav class="sb-nav">
            <div class="sb-section">Espace depot</div>

            <a class="sb-link {{ request()->routeIs('admin.depot-dashboard') ? 'active' : '' }}"
               href="{{ route('admin.depot-dashboard') }}">
                <i class="ti ti-layout-dashboard"></i>
                <span>Tableau de bord</span>
            </a>

            @if($canAttendance)
                <a class="sb-link {{ request()->routeIs('admin.depot-attendance.today') ? 'active' : '' }}"
                   href="{{ route('admin.depot-attendance.today', $depotRouteParams) }}">
                    <i class="ti ti-calendar-user"></i>
                    <span>Presence du jour</span>
                </a>

                <a class="sb-link {{ request()->routeIs('admin.depot-attendance.history') ? 'active' : '' }}"
                   href="{{ route('admin.depot-attendance.history', $depotRouteParams) }}">
                    <i class="ti ti-history"></i>
                    <span>Historique presence</span>
                </a>
            @endif

            @if($canRunsheets)
                <div class="sb-section">Runsheets</div>

                <a class="sb-link {{ request()->routeIs('admin.runsheets.index') ? 'active' : '' }}"
                   href="{{ route('admin.runsheets.index') }}">
                    <i class="ti ti-file-text"></i>
                    <span>Toutes les runsheets</span>
                </a>

                <a class="sb-link {{ request()->routeIs('admin.runsheets.create') ? 'active' : '' }}"
                   href="{{ route('admin.runsheets.create') }}">
                    <i class="ti ti-plus"></i>
                    <span>Nouvelle runsheet</span>
                </a>
            @endif

            @if($canDrivers)
                <div class="sb-section">Livreurs</div>

                <a class="sb-link {{ request()->routeIs('admin.drivers.index') ? 'active' : '' }}"
                   href="{{ route('admin.drivers.index', $depotRouteParams) }}">
                    <i class="ti ti-motorbike"></i>
                    <span>Liste des livreurs</span>
                </a>

                <a class="sb-link {{ request()->routeIs('admin.drivers.create') ? 'active' : '' }}"
                   href="{{ route('admin.drivers.create') }}">
                    <i class="ti ti-user-plus"></i>
                    <span>Ajouter un livreur</span>
                </a>
            @endif

            <div class="sb-section">Finance</div>

            <a class="sb-link {{ request()->routeIs('admin.cash.*') ? 'active' : '' }}"
               href="{{ route('admin.cash.index') }}">
                <i class="ti ti-cash-register"></i>
                <span>Caisse du jour</span>
            </a>

            <div class="sb-section">Gestion colis</div>

            <a class="sb-link {{ request()->routeIs('admin.depot.scan-reception.*') ? 'active' : '' }}"
               href="{{ route('admin.depot.scan-reception.index', $depotRouteParams ?? []) }}">
                <i class="ti ti-scan"></i>
                <span>Scan réception</span>
            </a>

            <a class="sb-link {{ request()->routeIs('admin.depot.returns-driver-scan.*') ? 'active' : '' }}"
               href="{{ route('admin.depot.returns-driver-scan.index', $depotRouteParams ?? []) }}">
                <i class="ti ti-rotate-clockwise"></i>
                <span>Scan retours livreurs</span>
            </a>

            <a class="sb-link {{ request()->routeIs('admin.stock.inventory') ? 'active' : '' }}"
               href="{{ route('admin.stock.inventory') }}">
                <i class="ti ti-scan"></i>
                <span>Inventaire / Anomalies</span>
            </a>

            <a class="sb-link {{ request()->routeIs('admin.stock.accept-parcel') ? 'active' : '' }}"
               href="{{ route('admin.stock.accept-parcel') }}">
                <i class="ti ti-package-import"></i>
                <span>Accepter un colis</span>
            </a>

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
                           href="{{ route('admin.transfers.manifests.index', $depotRouteParams) }}">
                            <i class="ti ti-file-description"></i><span>Manifeste</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.sessions.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.sessions.index', $depotRouteParams) }}">
                            <i class="ti ti-scan"></i><span>Session scan</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.loadings.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.loadings.index', $depotRouteParams) }}">
                            <i class="ti ti-truck-loading"></i><span>Chargement camion</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.unloading.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.unloading.index', $depotRouteParams) }}">
                            <i class="ti ti-package-import"></i><span>Dechargement</span>
                        </a>
                        @if(Route::has('admin.transfers.discrepancies.index'))
                            <a class="sb-tree-link {{ request()->routeIs('admin.transfers.discrepancies.*') ? 'active' : '' }}"
                               href="{{ route('admin.transfers.discrepancies.index', $depotRouteParams) }}">
                                <i class="ti ti-alert-triangle"></i><span>Ecarts &amp; pertes</span>
                            </a>
                        @else
                            <span class="sb-tree-link" aria-disabled="true">
                                <i class="ti ti-alert-triangle"></i><span>Ecarts &amp; pertes</span>
                            </span>
                        @endif
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.runsheet-transfer.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.runsheet-transfer.index', $depotRouteParams) }}">
                            <i class="ti ti-clipboard-list"></i><span>Runsheet transfert</span>
                        </a>
                        <a class="sb-tree-link {{ request()->routeIs('admin.transfers.history.*') ? 'active' : '' }}"
                           href="{{ route('admin.transfers.history.index', $depotRouteParams) }}">
                            <i class="ti ti-history"></i><span>Historique transfert</span>
                        </a>
                    </div>
                </details>
            @endif

            @if((string) ($currentUser->role ?? '') === 'admin')
                <div class="sb-section">Administration</div>

                <a class="sb-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                   href="{{ route('admin.dashboard') }}">
                    <i class="ti ti-layout-dashboard"></i>
                    <span>Retour admin</span>
                </a>
            @endif
        </nav>

        <div class="depot-side-card">
            <small>Depot gere</small>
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
                    <span class="sb-urole">{{ $userRoleLabel }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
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
            {{-- Hamburger : toujours EN DEHORS de tb-left pour rester correctement positionné --}}
            <button class="mobile-menu-btn" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Menu">
                <i class="ti ti-menu-2"></i>
            </button>

            <div class="tb-left">
                <h1>@yield('page-title', 'Espace dépôt')</h1>
                <p>@yield('page-subtitle', 'Gestion quotidienne des présences, retards et absences')</p>
            </div>

            <div class="tb-right">
                @yield('topbar-actions')

                {{-- Notification bell en premier --}}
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
                                <span>Alertes dépôt et suivi interne</span>
                            </div>
                            <button type="button" class="izo-notification-mark" data-notification-mark-all>
                                <i class="ti ti-checks"></i>
                                Tout marquer comme lu
                            </button>
                        </div>
                        <div class="izo-notification-list" data-notification-list>
                            <div class="izo-notification-empty">Chargement des notifications...</div>
                        </div>
                    </div>
                </div>

                {{-- Chip dépôt : visible uniquement sur desktop, caché sur mobile --}}
                <div class="depot-meta">
                    <div class="depot-meta-pill">
                        <i class="ti ti-building-warehouse"></i>
                        <span>{{ $depotTitle }}</span>
                    </div>
                </div>
            </div>
        </header>

        <main class="depot-page">
            @if(session('success'))
                <div class="depot-alert depot-alert-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="depot-alert depot-alert-error">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="depot-alert depot-alert-error">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
{{-- BOUTON FLOTTANT TRACABILITE --}}
<div id="traceFloatBtn" style="position:fixed;bottom:24px;right:24px;z-index:1000">
    <button onclick="openTraceModal()"
        style="width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,#322560,#4f46e5);border:none;color:#fff;font-size:24px;box-shadow:0 4px 20px rgba(50,37,96,.45);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:transform .18s"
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
