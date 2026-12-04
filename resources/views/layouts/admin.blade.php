<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Admin') | {{ $appSettings['company_name'] ?? 'Wassili Route' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('shared.pwa')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/css/unified.css', 'resources/css/mobile.css', 'resources/js/app.js'])

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .tb-user-chip{display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:0 14px;border-radius:999px;border:1px solid #dce6f4;background:linear-gradient(180deg,#ffffff,#f8fbff);color:#334155;font-size:12px;font-weight:900}
    /* ===== ADMIN MOBILE HEADER FIX ONLY ===== */
@media(max-width:768px){

    .izo-topbar{
        display:flex!important;
        align-items:center!important;
        justify-content:space-between!important;
        min-height:72px!important;
        padding:10px 14px!important;
        gap:10px!important;
        overflow:visible!important;
    }

    .tb-left{
        display:flex!important;
        align-items:center!important;
        flex:0 0 auto!important;
        gap:10px!important;
        min-width:auto!important;
    }

    .tb-left h1,
    .tb-left p{
        display:none!important;
    }

    .mobile-menu-btn{
        display:flex!important;
        align-items:center!important;
        justify-content:center!important;
        width:52px!important;
        height:52px!important;
        min-width:52px!important;
        padding:0!important;
        margin:0!important;
        border-radius:16px!important;
        background:#fff!important;
        border:1px solid #dbe3ef!important;
        color:#2e2161!important;
        box-shadow:0 4px 14px rgba(15,23,42,.08)!important;
        opacity:1!important;
        visibility:visible!important;
    }

    .mobile-menu-btn i{
        font-size:31px!important;
        color:#2e2161!important;
        line-height:1!important;
    }

    .tb-right{
        display:flex!important;
        align-items:center!important;
        justify-content:flex-end!important;
        gap:10px!important;
        margin-left:auto!important;
        flex:0 0 auto!important;
    }

    .tb-search{
        display:none!important;
    }

    .izo-notifications{
        position:relative!important;
        display:flex!important;
        align-items:center!important;
    }

    .tb-bell{
        display:flex!important;
        align-items:center!important;
        justify-content:center!important;
        width:52px!important;
        height:52px!important;
        min-width:52px!important;
        padding:0!important;
        margin:0!important;
        border-radius:16px!important;
        background:#fff!important;
        border:1px solid #dbe3ef!important;
        color:#2e2161!important;
        box-shadow:0 4px 14px rgba(15,23,42,.08)!important;
    }

    .tb-bell i{
        font-size:24px!important;
        color:#2e2161!important;
        line-height:1!important;
    }

    .izo-notification-count{
        position:absolute!important;
        top:-5px!important;
        right:-5px!important;
        min-width:18px!important;
        height:18px!important;
        padding:0 5px!important;
        border-radius:999px!important;
        background:#ef4444!important;
        color:#fff!important;
        font-size:10px!important;
        font-weight:900!important;
        display:flex!important;
        align-items:center!important;
        justify-content:center!important;
        z-index:20!important;
    }

    .izo-notification-panel{
        position:fixed!important;
        top:76px!important;
        left:12px!important;
        right:12px!important;
        width:auto!important;
        max-width:none!important;
        z-index:9999!important;
    }

    .tb-user{
        min-width:52px!important;
        height:52px!important;
        padding:0!important;
        border-radius:16px!important;
    }

    .tb-user-copy,
    .tb-user .ti-chevron-down{
        display:none!important;
    }

    .tb-av{
        width:42px!important;
        height:42px!important;
    }
}

@media(min-width:769px){
    .mobile-menu-btn{
        display:none!important;
    }
}
    </style>
    @stack('styles')
</head>

<body>
@php
    try {
        $sidebarIntegrations = \App\Models\Integration::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'short_name']);
    } catch (\Throwable $e) {
        $sidebarIntegrations = collect();
    }

    $ciParam = request()->route('integration');
    $currentIntegrationId = $ciParam instanceof \App\Models\Integration ? (int) $ciParam->id : (int) $ciParam;
    $currentIntegrationType = (string) request()->route('type');

    $currentUser = auth()->user();
    $userName = $currentUser->name ?? 'Admin Wassili Route';
    $userInitials = strtoupper(substr($userName, 0, 2));
    $currentUserPhotoUrl = $currentUser?->profilePhotoUrl();
    $isShipperPortalUser = in_array((string) ($currentUser->role ?? ''), ['expediteur', 'shipper'], true);

    $canAdminScope = fn (string $scope): bool => $currentUser?->canAccessAdminScope($scope) ?? false;
    $canDashboard = $canAdminScope('dashboard');
    $canNetwork = $canAdminScope('network');
    $canOrders = $canAdminScope('orders');
    $canDepots = $canAdminScope('depots');
    $canStock = $canAdminScope('stock');
    $canAttendance = $canAdminScope('attendance') && in_array((string) ($currentUser->role ?? ''), ['chef_stock', 'admin'], true);
    $canTransfers = $canAdminScope('transfers');
    $canRunsheets = $canAdminScope('runsheets');
    $canReturns = $canAdminScope('returns');
    $canPayments = $canAdminScope('payments');
    $canStaff = $canAdminScope('staff');
    $canDrivers = $canAdminScope('drivers');
    $canShippers = $canAdminScope('shippers');
    $canIntegrations = $canAdminScope('integrations');
    $canSettings = $canAdminScope('settings');

    $userRoleLabel = match ((string) ($currentUser->role ?? 'admin')) {
        'admin' => 'Administrateur',
        'agent_stock' => 'Agent stock',
        'chef_stock' => 'Responsable depot',
        'livreur' => 'Livreur',
        'livreur_prive' => 'Livreur prive',
        'driver' => 'Driver',
        'service_client' => 'Service client',
        'financier' => 'Financier',
        'expediteur', 'shipper' => 'Expediteur',
        default => 'Utilisateur',
    };
@endphp

{{-- Overlay mobile (ferme la sidebar quand on tape dehors) --}}
<div class="izo-sidebar-overlay" id="sidebarOverlay" onclick="document.body.classList.remove('sidebar-open')"></div>

<div class="izo-app">
    <aside class="izo-sidebar">
        <div class="sb-logo-inner logo-real">
            <img src="{{ $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png') }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
        </div>

        <nav class="sb-nav">
            @if($isShipperPortalUser)
                <div class="sb-section">Menu</div>

                <a class="sb-link {{ request()->routeIs('shipper.dashboard') ? 'active' : '' }}"
                   href="{{ route('shipper.dashboard') }}">
                    <i class="ti ti-layout-dashboard"></i>
                    <span>Tableau de bord</span>
                </a>

                <a class="sb-link {{ request()->routeIs('shipper.orders.index') ? 'active' : '' }}"
                   href="{{ route('shipper.orders.index') }}">
                    <i class="ti ti-clipboard-list"></i>
                    <span>Pick up</span>
                </a>

                <a class="sb-link {{ request()->routeIs('shipper.orders.to-verify') ? 'active' : '' }}"
                   href="{{ route('shipper.orders.to-verify') }}">
                    <i class="ti ti-shield-search"></i>
                    <span>A verifier</span>
                </a>

                <a class="sb-link {{ request()->routeIs('shipper.orders.pending') ? 'active' : '' }}"
                   href="{{ route('shipper.orders.pending') }}">
                    <i class="ti ti-hourglass-high"></i>
                    <span>Pick up en attente</span>
                </a>

                <div class="sb-section">Finance</div>

                <a class="sb-link {{ request()->routeIs('shipper.payments.*') ? 'active' : '' }}"
                   href="{{ route('shipper.payments.index') }}">
                    <i class="ti ti-credit-card"></i>
                    <span>Paiement</span>
                </a>

                <a class="sb-link {{ request()->routeIs('shipper.returns.*') ? 'active' : '' }}"
                   href="{{ route('shipper.returns.index') }}">
                    <i class="ti ti-arrow-back-up"></i>
                    <span>Retour</span>
                </a>
            @else
                @if($canDashboard || $canNetwork || $canOrders || $canDepots || $canStock || $canAttendance || $canTransfers)
                    <div class="sb-section">Menu</div>

                    @if($canDashboard)
                        <a class="sb-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                           href="{{ route('admin.dashboard') }}">
                            <i class="ti ti-layout-dashboard"></i>
                            <span>Tableau de bord</span>
                        </a>
                    @endif

                    @if($canNetwork)
                        <a class="sb-link {{ request()->routeIs('admin.izo-network.*') ? 'active' : '' }}"
                           href="{{ route('admin.izo-network.index') }}">
                            <i class="ti ti-speakerphone"></i>
                            <span>Wassili Network</span>
                        </a>
                    @endif

                    @if($canOrders)
                        <a class="sb-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}"
                           href="{{ route('admin.orders.index') }}">
                            <i class="ti ti-clipboard-list"></i>
                            <span>Commandes</span>
                        </a>
                    @endif

                    @if($canDepots)
                        <a class="sb-link {{ request()->routeIs('admin.depots.*') ? 'active' : '' }}"
                           href="{{ route('admin.depots.index') }}">
                            <i class="ti ti-building-warehouse"></i>
                            <span>Depots</span>
                        </a>
                    @endif

                    @if($canStock)
                        <a class="sb-link {{ request()->routeIs('admin.stock.*') ? 'active' : '' }}"
                           href="{{ route('admin.stock.index') }}">
                            <i class="ti ti-shopping-cart-plus"></i>
                            <span>Ajouter au stock</span>
                        </a>
                    @endif

                    @if($canTransfers)
    @php
        $transferOpen = request()->routeIs('admin.transfers.*');
    @endphp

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
               href="{{ route('admin.transfers.manifests.index') }}">
                <i class="ti ti-file-description"></i>
                <span>Manifeste transfert</span>
            </a>

            <a class="sb-tree-link {{ request()->routeIs('admin.transfers.sessions.*') ? 'active' : '' }}"
               href="{{ route('admin.transfers.sessions.index') }}">
                <i class="ti ti-scan"></i>
                <span>Scan session</span>
            </a>

            <a class="sb-tree-link {{ request()->routeIs('admin.transfers.loadings.*') ? 'active' : '' }}"
               href="{{ route('admin.transfers.loadings.index') }}">
                <i class="ti ti-truck-loading"></i>
                <span>Chargement camion</span>
            </a>

            <a class="sb-tree-link {{ request()->routeIs('admin.transfers.unloading.*') ? 'active' : '' }}"
               href="{{ route('admin.transfers.unloading.index') }}">
                <i class="ti ti-package-import"></i>
                <span>Déchargement camion</span>
            </a>

            <a class="sb-tree-link {{ request()->routeIs('admin.transfers.runsheet-transfer.*') ? 'active' : '' }}"
               href="{{ route('admin.transfers.runsheet-transfer.index') }}">
                <i class="ti ti-clipboard-list"></i>
                <span>Runsheet Transfert</span>
            </a>

            <a class="sb-tree-link {{ request()->routeIs('admin.transfers.history.*') ? 'active' : '' }}"
               href="{{ route('admin.transfers.history.index') }}">
                <i class="ti ti-history"></i>
                <span>Historique transfert</span>
            </a>
        </div>
    </details>
@endif

                    @if($canAttendance)
                        <a class="sb-link {{ request()->routeIs('admin.depot-attendance.today') ? 'active' : '' }}"
                           href="{{ route('admin.depot-attendance.today') }}">
                            <i class="ti ti-calendar-user"></i>
                            <span>Presence depot</span>
                        </a>

                        <a class="sb-link {{ request()->routeIs('admin.depot-attendance.history') ? 'active' : '' }}"
                           href="{{ route('admin.depot-attendance.history') }}">
                            <i class="ti ti-history"></i>
                            <span>Historique presence</span>
                        </a>
                    @endif
                @endif

                @if($canRunsheets)
                    <div class="sb-section">Feuille de route</div>

                    <a class="sb-link {{ request()->routeIs('admin.runsheets.*') ? 'active' : '' }}"
                       href="{{ route('admin.runsheets.index') }}">
                        <i class="ti ti-file-text"></i>
                        <span>Runsheet</span>
                    </a>
                @endif

                @if($canReturns)
                    <div class="sb-section">Retour</div>

                    <a class="sb-link {{ request()->routeIs('admin.returns.index') ? 'active' : '' }}"
                       href="{{ route('admin.returns.index') }}">
                        <i class="ti ti-arrow-back-up"></i>
                        <span>Retours</span>
                    </a>

                    <a class="sb-link {{ request()->routeIs('admin.depot.returns-driver-scan.*') ? 'active' : '' }}"
   href="{{ route('admin.depot.returns-driver-scan.index') }}">
    <i class="ti ti-rotate-clockwise"></i>
    <span>Scan retours livreurs</span>
</a>
                @endif

                @if($canPayments)
                    <div class="sb-section">Paiement</div>

                    <a class="sb-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}"
                       href="{{ route('admin.payments.index') }}">
                        <i class="ti ti-credit-card"></i>
                        <span>Paiement</span>
                    </a>
                @endif

                @if($canStaff || $canDrivers || $canShippers)
                    <div class="sb-section">Utilisateurs</div>

                    @if($canStaff)
                        <a class="sb-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}"
                           href="{{ route('admin.staff.index') }}">
                            <i class="ti ti-users"></i>
                            <span>Personnel</span>
                        </a>
                    @endif

                    @if($canDrivers)
                        <a class="sb-link {{ request()->routeIs('admin.drivers.*') ? 'active' : '' }}"
                           href="{{ route('admin.drivers.index') }}">
                            <i class="ti ti-motorbike"></i>
                            <span>Livreurs</span>
                        </a>
                    @endif

                    @if($canShippers)
                        <a class="sb-link {{ request()->routeIs('admin.shippers.*') ? 'active' : '' }}"
                           href="{{ route('admin.shippers.index') }}">
                            <i class="ti ti-building-store"></i>
                            <span>Expediteurs</span>
                        </a>
                    @endif
                @endif

                @if($canIntegrations || $canSettings)
                    <div class="sb-section">Autre</div>

                    @if($canIntegrations)
                        <a class="sb-link {{ request()->routeIs('admin.integrations.*') ? 'active' : '' }}"
                           href="{{ route('admin.integrations.pilotage') }}">
                            <i class="ti ti-plug"></i>
                            <span>Integrations</span>
                        </a>

                        @if($sidebarIntegrations->isNotEmpty())
                            @foreach($sidebarIntegrations as $mi)
                                @php
                                    $groupIsCurrent = $currentIntegrationId === (int) $mi->id;
                                    $groupShouldOpen = $groupIsCurrent || (request()->routeIs('admin.integrations.index') && $loop->first);
                                    $integrationLabel = \Illuminate\Support\Str::title($mi->name);
                                    $integrationShortName = filled($mi->short_name) ? ' (' . strtolower((string) $mi->short_name) . ')' : '';
                                @endphp

                                <details class="sb-integration-group {{ $groupIsCurrent ? 'is-current' : '' }}" @if($groupShouldOpen) open @endif>
                                    <summary class="sb-integration-toggle">
                                        <span class="sb-integration-toggle-main">
                                            <i class="ti ti-plug-connected"></i>
                                            <span>{{ $integrationLabel }}{{ $integrationShortName }}</span>
                                        </span>

                                        <i class="ti ti-chevron-down sb-integration-chevron"></i>
                                    </summary>

                                    <div class="sb-integration-children">
                                        <a class="sb-tree-link {{ $groupIsCurrent && $currentIntegrationType === 'send' ? 'active' : '' }}"
                                           href="{{ route('admin.integrations.operations', [$mi, 'send']) }}">
                                            <i class="ti ti-arrow-up"></i>
                                            <span>Envoi</span>
                                        </a>

                                        <a class="sb-tree-link {{ $groupIsCurrent && $currentIntegrationType === 'receive' ? 'active' : '' }}"
                                           href="{{ route('admin.integrations.operations', [$mi, 'receive']) }}">
                                            <i class="ti ti-arrow-down"></i>
                                            <span>Reception</span>
                                        </a>

                                        <a class="sb-tree-link {{ $groupIsCurrent && $currentIntegrationType === 'payment' ? 'active' : '' }}"
                                           href="{{ route('admin.integrations.operations', [$mi, 'payment']) }}">
                                            <i class="ti ti-file-invoice"></i>
                                            <span>Paiement</span>
                                        </a>
                                    </div>
                                </details>
                            @endforeach
                        @endif
                    @endif

                    @if($canShippers || $canSettings)
                        <a class="sb-link {{ request()->routeIs('admin.api.*') ? 'active' : '' }}"
                           href="{{ route('admin.api.index') }}">
                            <i class="ti ti-api"></i>
                            <span>API Wassili Route</span>
                        </a>
                    @endif

                    @if($canSettings)
                        <a class="sb-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"
                           href="{{ route('admin.settings.index') }}">
                            <i class="ti ti-settings"></i>
                            <span>Configuration</span>
                        </a>
                    @endif
                @endif
            @endif
        </nav>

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
            <div class="tb-left">
                <button class="mobile-menu-btn" onclick="document.body.classList.toggle('sidebar-open')">
                    <i class="ti ti-menu-2"></i>
                </button>
                <h1>@yield('page-title', 'Tableau de bord')</h1>
                <p>@yield('page-subtitle', 'Vue globale de votre activite livraison')</p>
            </div>

            <div class="tb-right">
                <div class="tb-search">
                    <i class="ti ti-search"></i>
                    <input type="text" placeholder="Rechercher">
                </div>

                @if($isShipperPortalUser)
                    <div class="izo-notifications" data-notifications
                         data-index-url="{{ route('shipper.notifications.index') }}"
                         data-mark-all-url="{{ route('shipper.notifications.mark-all-read') }}"
                         data-mark-url-template="{{ url('/shipper/notifications/__ID__/read') }}">
                        <button class="tb-bell" type="button" data-notification-toggle>
                            <i class="ti ti-bell"></i>
                            <span class="tb-bell-dot"></span>
                            <span class="izo-notification-count" data-notification-count>0</span>
                        </button>

                        <div class="izo-notification-panel" data-notification-panel>
                            <div class="izo-notification-head">
                                <div>
                                    <strong><span data-notification-total>0</span> notification(s)</strong>
                                    <span>Suivi temps reel de vos colis</span>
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
                @else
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
                                    <span>Suivi temps reel des colis</span>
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
                @endif

                <div class="tb-user-menu" data-user-menu>
                    <button type="button" class="tb-user" data-user-menu-toggle aria-haspopup="true" aria-expanded="false">
                        <div class="tb-av">
                            @if($currentUserPhotoUrl)
                                <img src="{{ $currentUserPhotoUrl }}" alt="Photo">
                            @else
                                {{ $userInitials }}
                            @endif
                        </div>

                        <div class="tb-user-copy">
                            <span class="tb-uname">{{ $userName }}</span>
                            <span class="tb-urole">{{ $userRoleLabel }}</span>
                        </div>

                        <i class="ti ti-chevron-down"></i>
                    </button>

                    <div class="tb-user-dropdown" data-user-menu-panel>
                        <div class="tb-user-dropdown-head">
                            <div class="tb-user-dropdown-avatar">
                                @if($currentUserPhotoUrl)
                                    <img src="{{ $currentUserPhotoUrl }}" alt="Photo">
                                @else
                                    {{ $userInitials }}
                                @endif
                            </div>

                            <div class="tb-user-dropdown-copy">
                                <strong>{{ $userName }}</strong>
                                <span>{{ $userRoleLabel }}</span>
                            </div>
                        </div>

                        <a href="{{ route('profile.edit') }}" class="tb-user-dropdown-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}">
                            <i class="ti ti-user-circle"></i>
                            <span>Mon profil</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="tb-user-dropdown-link tb-user-dropdown-link--danger">
                                <i class="ti ti-logout"></i>
                                <span>Deconnexion</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        @hasSection('flash')
            @yield('flash')
        @else
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-error">
                    <strong>Veuillez corriger les erreurs suivantes :</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif

        <main class="izo-page">
            @yield('content')
        </main>
    </div>
</div>

{{-- BOUTON FLOTTANT TRACABILITE --}}
<div id="traceFloatBtn" style="position:fixed;bottom:24px;right:24px;z-index:1000">
    <button onclick="openTraceModal()"
        style="width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,#2e2161,#4f46e5);border:none;color:#fff;font-size:24px;box-shadow:0 4px 20px rgba(46,33,97,.40);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:transform .18s"
        onmouseenter="this.style.transform='scale(1.12)'" onmouseleave="this.style.transform='scale(1)'"
        title="Tracer un colis">
        <i class="ti ti-route-2"></i>
    </button>
</div>

@include('shared.traceability-modal')

<script>
document.querySelectorAll('.sb-link').forEach((link) => {
    link.addEventListener('click', () => {
        document.body.classList.remove('sidebar-open');
    });
});
</script>
@stack('scripts')
@include('shared.scan-engine')
</body>
</html>
