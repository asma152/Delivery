<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'RH & Finance') | {{ $appSettings['company_name'] ?? 'Wassili Route' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/css/unified.css', 'resources/css/mobile.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
    /* ── HR Layout extras ── */
    .izo-app{display:flex;min-height:100vh;background:#f4f6fb}
    .izo-sidebar{position:fixed;top:0;left:0;height:100vh;width:220px;display:flex;flex-direction:column;z-index:300;overflow-y:auto;overflow-x:hidden}
    .izo-main{margin-left:220px;flex:1;display:flex;flex-direction:column;min-width:0}
    .izo-topbar{height:64px;background:rgba(255,255,255,.97);backdrop-filter:blur(12px);border-bottom:1px solid #edf2f7;display:flex;align-items:center;justify-content:space-between;padding:0 22px;gap:16px;position:sticky;top:0;z-index:200;box-shadow:0 1px 0 rgba(255,255,255,.8),0 8px 28px rgba(15,23,42,.04)}
    .izo-page{padding:18px 22px 32px;display:grid;gap:18px;flex:1}
    .tb-left{display:flex;align-items:center;gap:14px;min-width:0}
    .tb-left h1{font-size:18px;font-weight:800;letter-spacing:-.03em;background:linear-gradient(135deg,#1e1545,#4f46e5);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;white-space:nowrap}
    .tb-left p{font-size:11px;font-weight:500;color:#64748b;margin-top:1px;white-space:nowrap}
    .tb-right{display:flex;align-items:center;gap:10px;flex-shrink:0}
    .tb-date-badge{display:flex;align-items:center;gap:6px;padding:0 12px;min-height:36px;border-radius:12px;border:1px solid #edf2f7;background:#f9fafb;color:#64748b;font-size:11px;font-weight:700;white-space:nowrap}
    .tb-date-badge i{font-size:15px}
    /* Sidebar nav */
    .sb-nav{flex:1;padding:8px 0;overflow-y:auto;overflow-x:hidden}
    .sb-section{padding:16px 14px 6px;font-size:9px;font-weight:900;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.36)}
    .sb-link{display:flex;align-items:center;gap:10px;padding:0 14px;min-height:40px;border-radius:12px;margin:2px 8px;font-size:11.5px;font-weight:700;color:rgba(255,255,255,.72);text-decoration:none;transition:background .15s,color .15s}
    .sb-link:hover{background:rgba(255,255,255,.10);color:#fff}
    .sb-link.active{background:rgba(255,255,255,.16);color:#fff;font-weight:900}
    .sb-link i{font-size:17px;width:20px;text-align:center;flex-shrink:0}
    /* Collapsible group */
    .sb-group{margin:2px 8px}
    .sb-group summary{list-style:none;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:0 6px 0 6px;min-height:40px;border-radius:12px;font-size:11.5px;font-weight:700;color:rgba(255,255,255,.72);cursor:pointer;transition:background .15s,color .15s}
    .sb-group summary::-webkit-details-marker{display:none}
    .sb-group summary:hover{background:rgba(255,255,255,.10);color:#fff}
    .sb-group.is-current summary{background:rgba(255,255,255,.14);color:#fff;font-weight:900}
    .sb-group-toggle-main{display:flex;align-items:center;gap:10px}
    .sb-group-toggle-main i{font-size:17px;width:20px;text-align:center}
    .sb-chevron{font-size:14px;opacity:.6;transition:transform .2s;flex-shrink:0}
    .sb-group[open] .sb-chevron{transform:rotate(180deg)}
    .sb-group-children{padding:4px 0 4px 16px}
    .sb-tree-link{display:flex;align-items:center;gap:9px;padding:0 10px;min-height:36px;border-radius:10px;font-size:10.8px;font-weight:700;color:rgba(255,255,255,.6);text-decoration:none;margin:1px 0;transition:background .15s,color .15s}
    .sb-tree-link:hover{background:rgba(255,255,255,.09);color:#fff}
    .sb-tree-link.active{background:rgba(255,255,255,.14);color:#fff;font-weight:900}
    .sb-tree-link i{font-size:14px;width:16px;text-align:center;flex-shrink:0}
    /* Sidebar user area */
    .sb-user{padding:12px;border-top:1px solid rgba(255,255,255,.1);flex-shrink:0}
    .sb-user-inner{display:flex;align-items:center;gap:10px;margin-bottom:10px;overflow:hidden}
    .sb-av{width:34px;height:34px;border-radius:11px;background:rgba(255,255,255,.15);color:#fff;display:grid;place-items:center;font-size:12px;font-weight:900;flex-shrink:0;overflow:hidden}
    .sb-av img{width:100%;height:100%;object-fit:cover}
    .sb-uname{display:block;font-size:11px;font-weight:800;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sb-urole{display:block;font-size:9.5px;font-weight:700;color:rgba(255,255,255,.5);margin-top:2px}
    .sb-user-actions{display:flex;gap:8px}
    .sb-action-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;flex:1;min-height:34px;border-radius:10px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.08);color:rgba(255,255,255,.72);font-size:10.5px;font-weight:800;text-decoration:none;cursor:pointer;transition:background .15s}
    .sb-action-btn:hover{background:rgba(255,255,255,.15);color:#fff}
    .sb-action-btn.danger:hover{background:rgba(239,68,68,.25);border-color:rgba(239,68,68,.4);color:#fca5a5}
    /* Flash messages */
    .izo-flash{display:flex;align-items:center;gap:10px;margin:12px 22px 0;padding:12px 16px;border-radius:14px;font-size:11.5px;font-weight:700}
    .izo-flash i{font-size:18px;flex-shrink:0}
    .izo-flash-success{background:#ecfdf3;border:1px solid #bbf7d0;color:#16a34a}
    .izo-flash-error{background:#fff1f2;border:1px solid #fecaca;color:#dc2626}
    /* Mobile */
    .mobile-menu-btn{display:none;align-items:center;justify-content:center;width:38px;height:38px;border-radius:12px;border:1px solid #e5e9f0;background:#fff;color:#475467;cursor:pointer;font-size:18px}
    .sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:290}
    @media(max-width:900px){
        .mobile-menu-btn{display:flex}
        .izo-sidebar{transform:translateX(-100%);transition:transform .25s}
        .izo-main{margin-left:0}
        .sidebar-open .izo-sidebar{transform:translateX(0)}
        .sidebar-open .sidebar-overlay{display:block}
        .tb-date-badge{display:none}
    }

    /* ── FIX MOBILE HEADER RH : menu + notification + profil ── */
    @media(max-width:900px){
        html,body{
            max-width:100%;
            overflow-x:hidden;
        }

        .izo-main{
            margin-left:0!important;
            width:100%!important;
            max-width:100%!important;
            min-width:0!important;
        }

        .izo-topbar{
            height:auto!important;
            min-height:72px!important;
            width:100%!important;
            max-width:100%!important;
            padding:10px 14px!important;
            display:flex!important;
            align-items:center!important;
            justify-content:space-between!important;
            gap:10px!important;
            overflow:visible!important;
            position:sticky!important;
            top:0!important;
            z-index:500!important;
            background:rgba(255,255,255,.98)!important;
        }

        .tb-left{
            display:flex!important;
            align-items:center!important;
            justify-content:flex-start!important;
            gap:0!important;
            flex:0 0 56px!important;
            width:56px!important;
            min-width:56px!important;
            max-width:56px!important;
            overflow:visible!important;
        }

        .tb-left > div,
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
            max-width:52px!important;
            flex:0 0 52px!important;
            margin:0!important;
            padding:0!important;
            border-radius:16px!important;
            border:1px solid #dbe3ef!important;
            background:#fff!important;
            color:#2e2161!important;
            box-shadow:0 6px 16px rgba(15,23,42,.08)!important;
            opacity:1!important;
            visibility:visible!important;
            position:relative!important;
            left:auto!important;
            top:auto!important;
            transform:none!important;
            z-index:999!important;
        }

        .mobile-menu-btn i{
            display:block!important;
            font-size:31px!important;
            line-height:1!important;
            color:#2e2161!important;
            opacity:1!important;
        }

        .tb-right{
            display:flex!important;
            align-items:center!important;
            justify-content:flex-end!important;
            gap:10px!important;
            margin-left:auto!important;
            flex:0 0 auto!important;
            min-width:0!important;
            overflow:visible!important;
        }

        .tb-date-badge,
        .tb-user-copy,
        .tb-user .ti-chevron-down{
            display:none!important;
        }

        .izo-notifications{
            display:flex!important;
            align-items:center!important;
            justify-content:center!important;
            position:relative!important;
            width:52px!important;
            height:52px!important;
            min-width:52px!important;
            flex:0 0 52px!important;
            overflow:visible!important;
            z-index:999!important;
        }

        .tb-bell{
            display:flex!important;
            align-items:center!important;
            justify-content:center!important;
            width:52px!important;
            height:52px!important;
            min-width:52px!important;
            max-width:52px!important;
            margin:0!important;
            padding:0!important;
            border-radius:16px!important;
            border:1px solid #dbe3ef!important;
            background:#fff!important;
            color:#2e2161!important;
            box-shadow:0 6px 16px rgba(15,23,42,.08)!important;
            position:relative!important;
            opacity:1!important;
            visibility:visible!important;
            overflow:visible!important;
        }

        .tb-bell i{
            display:block!important;
            font-size:25px!important;
            line-height:1!important;
            color:#2e2161!important;
            opacity:1!important;
        }

        .tb-bell-dot{
            display:none!important;
        }

        .izo-notification-count{
            position:absolute!important;
            top:-5px!important;
            right:-5px!important;
            min-width:19px!important;
            height:19px!important;
            padding:0 5px!important;
            border-radius:999px!important;
            background:#ef4444!important;
            color:#fff!important;
            font-size:10px!important;
            font-weight:900!important;
            display:flex!important;
            align-items:center!important;
            justify-content:center!important;
            z-index:1000!important;
            border:2px solid #fff!important;
        }

        .izo-notification-panel{
            position:fixed!important;
            top:76px!important;
            left:12px!important;
            right:12px!important;
            width:auto!important;
            max-width:none!important;
            max-height:70vh!important;
            overflow:auto!important;
            z-index:2000!important;
            border-radius:18px!important;
        }

        .tb-user-menu{
            display:flex!important;
            align-items:center!important;
            justify-content:center!important;
            width:52px!important;
            height:52px!important;
            min-width:52px!important;
            flex:0 0 52px!important;
            position:relative!important;
        }

        .tb-user{
            display:flex!important;
            align-items:center!important;
            justify-content:center!important;
            width:52px!important;
            height:52px!important;
            min-width:52px!important;
            margin:0!important;
            padding:0!important;
            border-radius:16px!important;
            border:1px solid #dbe3ef!important;
            background:#fff!important;
            box-shadow:0 6px 16px rgba(15,23,42,.08)!important;
            overflow:hidden!important;
        }

        .tb-av{
            width:40px!important;
            height:40px!important;
            min-width:40px!important;
            border-radius:13px!important;
            margin:0!important;
        }

        .tb-user-dropdown{
            position:fixed!important;
            top:76px!important;
            right:12px!important;
            left:12px!important;
            width:auto!important;
            max-width:none!important;
            z-index:2000!important;
            border-radius:18px!important;
        }

        .izo-page{
            padding:14px 12px 28px!important;
            max-width:100%!important;
            overflow-x:hidden!important;
        }
    }

    @media(min-width:901px){
        .mobile-menu-btn{
            display:none!important;
        }
    }

    </style>
</head>
<body>
@php
    $currentUser   = auth()->user();
    $userName      = $currentUser->name ?? 'Admin RH';
    $currentUserPhotoUrl = $currentUser?->profilePhotoUrl();
    $userInitials  = collect(explode(' ', trim($userName)))->filter()->take(2)->map(fn($p)=>strtoupper(mb_substr($p,0,1)))->implode('');
    $userRoleLabel = match((string)($currentUser->role ?? 'rh')) {
        'rh'          => 'Ressources humaines',
        'financier'   => 'Responsable finance',
        'admin','super_admin' => 'Administrateur',
        default       => 'Collaborateur',
    };
    $isEmployeesSection = request()->routeIs('hr.employees.*') || request()->routeIs('hr.drivers.*') || request()->routeIs('hr.managers.*');
    $isPayrollSection   = request()->routeIs('hr.payroll.*');
@endphp

<div class="izo-app hr-theme">

    {{-- ── SIDEBAR ── --}}
    <aside class="izo-sidebar" id="hrSidebar">
        <div class="sb-logo-inner logo-real">
            <img src="{{ $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png') }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
        </div>

        <nav class="sb-nav">
            {{-- Dashboard --}}
            <a class="sb-link {{ request()->routeIs('hr.dashboard') ? 'active' : '' }}" href="{{ route('hr.dashboard') }}">
                <i class="ti ti-layout-dashboard"></i><span>Tableau de bord</span>
            </a>

            {{-- ── Ressources humaines ── --}}
            <div class="sb-section">Ressources humaines</div>

            <details class="sb-group {{ $isEmployeesSection ? 'is-current' : '' }}" @if($isEmployeesSection) open @endif>
                <summary>
                    <span class="sb-group-toggle-main"><i class="ti ti-users"></i><span>Employés</span></span>
                    <i class="ti ti-chevron-down sb-chevron"></i>
                </summary>
                <div class="sb-group-children">
                    <a class="sb-tree-link {{ request()->routeIs('hr.employees.index') ? 'active' : '' }}" href="{{ route('hr.employees.index') }}">
                        <i class="ti ti-user"></i><span>Tous les employés</span>
                    </a>
                    <a class="sb-tree-link {{ request()->routeIs('hr.drivers.*') && !request()->routeIs('hr.drivers.create') ? 'active' : '' }}" href="{{ route('hr.drivers.index') }}">
                        <i class="ti ti-motorbike"></i><span>Livreurs</span>
                    </a>
                    <a class="sb-tree-link {{ request()->routeIs('hr.managers.*') ? 'active' : '' }}" href="{{ route('hr.managers.index') }}">
                        <i class="ti ti-briefcase"></i><span>Managers</span>
                    </a>
                </div>
            </details>

            <a class="sb-link {{ request()->routeIs('hr.attendance.*') ? 'active' : '' }}" href="{{ route('hr.attendance.index') }}">
                <i class="ti ti-clock-hour-4"></i><span>Présence</span>
            </a>

            <a class="sb-link {{ request()->routeIs('hr.leaves.*') ? 'active' : '' }}" href="{{ route('hr.leaves.index') }}">
                <i class="ti ti-calendar-time"></i><span>Congés & absences</span>
            </a>

            <a class="sb-link {{ request()->routeIs('hr.contracts.*') ? 'active' : '' }}" href="{{ route('hr.contracts.index') }}">
                <i class="ti ti-file-description"></i><span>Contrats</span>
            </a>

            <a class="sb-link {{ request()->routeIs('hr.documents.*') ? 'active' : '' }}" href="{{ route('hr.documents.index') }}">
                <i class="ti ti-id-badge-2"></i><span>Documents chauffeurs</span>
            </a>

            {{-- ── Finance & Paie ── --}}
            <div class="sb-section">Finance & Paie</div>

            <a class="sb-link {{ (request()->routeIs('hr.payroll.monthly') || request()->routeIs('hr.payroll.index')) ? 'active' : '' }}" href="{{ route('hr.payroll.monthly') }}">
                <i class="ti ti-calendar-stats"></i><span>Paie du mois</span>
            </a>

            <a class="sb-link {{ (request()->routeIs('hr.payroll.slips.*') || request()->routeIs('hr.payroll.employee.*')) ? 'active' : '' }}" href="{{ route('hr.payroll.slips.index') }}">
                <i class="ti ti-file-invoice"></i><span>Bulletins de salaire</span>
            </a>

            <a class="sb-link {{ request()->routeIs('hr.payroll.adjustments.*') ? 'active' : '' }}" href="{{ route('hr.payroll.adjustments.index') }}">
                <i class="ti ti-wallet"></i><span>Avances & primes</span>
            </a>

            <a class="sb-link {{ request()->routeIs('hr.payroll.exports') ? 'active' : '' }}" href="{{ route('hr.payroll.exports') }}">
                <i class="ti ti-report-analytics"></i><span>Rapports & exports</span>
            </a>

            {{-- ── Organisation ── --}}
            <div class="sb-section">Organisation</div>

            <a class="sb-link {{ request()->routeIs('hr.organigram.*') ? 'active' : '' }}" href="{{ route('hr.organigram.index') }}">
                <i class="ti ti-sitemap"></i><span>Organigramme</span>
            </a>

            <a class="sb-link {{ request()->routeIs('hr.payroll.legal') ? 'active' : '' }}" href="{{ route('hr.payroll.legal') }}">
                <i class="ti ti-scale"></i><span>Règles de paie</span>
            </a>
        </nav>

        {{-- User area --}}
        <div class="sb-user">
            <div class="sb-user-inner">
                <div class="sb-av">
                    @if($currentUserPhotoUrl)
                        <img src="{{ $currentUserPhotoUrl }}" alt="Photo">
                    @else
                        {{ $userInitials }}
                    @endif
                </div>
                <div style="min-width:0;flex:1">
                    <span class="sb-uname">{{ $userName }}</span>
                    <span class="sb-urole">{{ $userRoleLabel }}</span>
                </div>
            </div>
            <div class="sb-user-actions">
                <a href="{{ route('profile.edit') }}" class="sb-action-btn" title="Mon profil">
                    <i class="ti ti-user-circle"></i><span>Profil</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" style="flex:0 0 auto">
                    @csrf
                    <button class="sb-action-btn danger" type="submit" title="Déconnexion">
                        <i class="ti ti-logout"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ── MAIN ── --}}
    <div class="izo-main">
        <header class="izo-topbar">
            <div class="tb-left">
                <button class="mobile-menu-btn" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Menu">
                    <i class="ti ti-menu-2"></i>
                </button>
                <div>
                    <h1>@yield('page-title', 'RH & Finance')</h1>
                    <p>@yield('page-subtitle', 'Pilotage RH, paie mensuelle et conformité interne')</p>
                </div>
            </div>

            <div class="tb-right">
                <div class="tb-date-badge">
                    <i class="ti ti-calendar-event"></i>
                    <span>{{ \Carbon\Carbon::now()->locale('fr')->translatedFormat('d M Y') }}</span>
                </div>

                {{-- Notifications --}}
                <div class="izo-notifications" data-notifications
                     data-index-url="{{ route('hr.notifications.index') }}"
                     data-mark-all-url="{{ route('hr.notifications.mark-all-read') }}"
                     data-mark-url-template="{{ url('/hr/notifications/__ID__/read') }}">
                    <button class="tb-bell" type="button" data-notification-toggle>
                        <i class="ti ti-bell"></i>
                        <span class="tb-bell-dot"></span>
                        <span class="izo-notification-count" data-notification-count>0</span>
                    </button>
                    <div class="izo-notification-panel" data-notification-panel>
                        <div class="izo-notification-head">
                            <div>
                                <strong><span data-notification-total>0</span> notification(s)</strong>
                                <span>Alertes RH et absences</span>
                            </div>
                            <button type="button" class="izo-notification-mark" data-notification-mark-all>
                                <i class="ti ti-checks"></i> Tout lire
                            </button>
                        </div>
                        <div class="izo-notification-list" data-notification-list>
                            <div class="izo-notification-empty">Chargement...</div>
                        </div>
                    </div>
                </div>

                {{-- User menu --}}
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
                            <i class="ti ti-user-circle"></i><span>Mon profil</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="tb-user-dropdown-link tb-user-dropdown-link--danger">
                                <i class="ti ti-logout"></i><span>Déconnexion</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        @if(session('success'))
            <div class="izo-flash izo-flash-success"><i class="ti ti-circle-check"></i>{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="izo-flash izo-flash-error"><i class="ti ti-alert-circle"></i>{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="izo-flash izo-flash-error">
                <i class="ti ti-alert-circle"></i>
                <span>@foreach($errors->all() as $e){{ $e }}<br>@endforeach</span>
            </div>
        @endif

        <main class="izo-page">
            @yield('content')
        </main>
    </div>
</div>

<div class="sidebar-overlay" onclick="document.body.classList.remove('sidebar-open')"></div>

<script>
document.querySelectorAll('.sb-link,.sb-tree-link').forEach(l => {
    l.addEventListener('click', () => document.body.classList.remove('sidebar-open'));
});
</script>
</body>
</html>
