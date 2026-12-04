<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Espace Livreur') | {{ $appSettings['company_name'] ?? 'Wassili Route' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('shared.pwa')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/unified.css', 'resources/css/mobile.css', 'resources/js/app.js'])

    @stack('styles')
    @include('driver.partials.styles')
    <style>
        .driver-menu-badge {
            margin-left: auto;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            background: var(--o);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 900;
            box-shadow: 0 2px 8px rgba(234, 88, 12, 0.4);
        }
        .driver-date {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0 14px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            color: var(--ink2);
            font-size: 12px;
            font-weight: 800;
            box-shadow: var(--shadow-card);
        }
        .driver-date i {
            font-size: 16px;
            color: var(--muted);
        }
    </style>
</head>

<body>
@php
    $currentUser = auth()->user();
    $userName = (string) ($currentUser->name ?? 'Livreur Wassili Route');
    $userFirstName = trim(explode(' ', $userName)[0] ?? $userName) ?: 'Livreur';
    $currentUserPhotoUrl = $currentUser?->profilePhotoUrl();

    $userInitials = collect(preg_split('/\s+/', trim($userName)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $userInitials = $userInitials !== '' ? $userInitials : strtoupper(mb_substr($userName, 0, 2));

    $todayLabel = now()->locale('fr')->translatedFormat('d M Y');
    $profileSection = (string) request()->query('section', '');

    $profileUrl = route('profile.edit');
    $configurationUrl = route('profile.edit', ['section' => 'configuration']) . '#profileSecurity';
    $mapUrl = Route::has('driver.route-map')
        ? route('driver.route-map')
        : route('driver.dashboard') . '#driverMap';
    $notificationUrl = route('driver.dashboard') . '#driverActivity';

    $activeMenu = match (true) {
        request()->routeIs('driver.dashboard') => 'dashboard',
        request()->routeIs('driver.runsheets.current') => 'runsheet',
        request()->routeIs('driver.runsheets.history') || request()->routeIs('driver.runsheets.show') => 'history',
        request()->routeIs('profile.edit') && $profileSection === 'configuration' => 'configuration',
        request()->routeIs('profile.edit') => 'profile',
        request()->routeIs('driver.route-map') => 'map',
        default => '',
    };

    $driverPendingBadge = 0;

    try {
        $completedStatuses = [
            'Livré', 'Livrée', 'Livree', 'Retour', 'Retour dépôt', 'Retour final', 'Retour reçu',
            'Inter-retour', 'Retourné', 'À vérifier', 'A verifier', 'LivrÃ©', 'LivrÃ©e',
            'Retour dÃ©pÃ´t', 'Retour reÃ§u', 'RetournÃ©', 'Ã€ vÃ©rifier',
        ];

        $openRunsheet = \App\Models\Runsheet::query()
            ->where('driver_id', $currentUser?->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->latest('id')
            ->first();

        if ($openRunsheet) {
            $driverPendingBadge = (int) $openRunsheet->orders()
                ->whereNotIn('order_status', $completedStatuses)
                ->count();
        }
    } catch (\Throwable $exception) {
        $driverPendingBadge = 0;
    }
@endphp

{{-- Overlay mobile --}}
<div class="izo-sidebar-overlay" id="sidebarOverlay" onclick="document.body.classList.remove('sidebar-open')"></div>

<div class="izo-app">
    <aside class="izo-sidebar">
        <div class="sb-logo-inner logo-real">
            <img src="{{ $appSettings['logo_url'] ?? asset('images/wassiliroute-logo.png') }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
        </div>

        <nav class="sb-nav">
            <div class="sb-section">Menu</div>

            <a href="{{ route('driver.dashboard') }}" class="sb-link {{ $activeMenu === 'dashboard' ? 'active' : '' }}">
                <i class="ti ti-layout-dashboard"></i>
                <span>Tableau de bord</span>
            </a>

            <a href="{{ route('driver.runsheets.current') }}" class="sb-link {{ $activeMenu === 'runsheet' ? 'active' : '' }}">
                <i class="ti ti-clipboard-list"></i>
                <span>Ma runsheet</span>
                @if($driverPendingBadge > 0)
                    <span class="driver-menu-badge">{{ $driverPendingBadge }}</span>
                @endif
            </a>

            <a href="{{ $mapUrl }}" class="sb-link {{ $activeMenu === 'map' ? 'active' : '' }}">
                <i class="ti ti-map-2"></i>
                <span>Carte & itinéraire</span>
            </a>

            <div class="sb-section">Historique & Configuration</div>

            <a href="{{ route('driver.runsheets.history') }}" class="sb-link {{ $activeMenu === 'history' ? 'active' : '' }}">
                <i class="ti ti-history"></i>
                <span>Historique</span>
            </a>

            <a href="{{ $configurationUrl }}" class="sb-link {{ $activeMenu === 'configuration' ? 'active' : '' }}">
                <i class="ti ti-settings"></i>
                <span>Configuration</span>
            </a>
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
                    <span class="sb-urole">Livreur</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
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
            {{-- Hamburger hors de tb-left pour ne pas étirer le flex ──── --}}
            <button class="mobile-menu-btn" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Menu">
                <i class="ti ti-menu-2"></i>
            </button>

            <div class="tb-left">
                <h1>@yield('page-title', 'Bonjour, ' . $userFirstName . ' !')</h1>
                <p>@yield('page-subtitle', 'Vue globale de votre activité livraison')</p>
            </div>

            <div class="tb-right">
                {{-- Date : visible uniquement sur desktop, cachée sur mobile --}}
                <div class="driver-date">
                    <i class="ti ti-calendar-event"></i>
                    <span>{{ $todayLabel }}</span>
                </div>

                <div class="izo-notifications" data-notifications
                     data-index-url="{{ route('driver.notifications.index') }}"
                     data-mark-all-url="{{ route('driver.notifications.mark-all-read') }}"
                     data-mark-url-template="{{ url('/driver/notifications/__ID__/read') }}">
                    <button class="tb-bell" type="button" data-notification-toggle>
                        <i class="ti ti-bell"></i>
                        <span class="tb-bell-dot"></span>
                        <span class="izo-notification-count" data-notification-count>0</span>
                    </button>

                    <div class="izo-notification-panel" data-notification-panel>
                        <div class="izo-notification-head">
                            <div>
                                <strong><span data-notification-total>0</span> notification(s)</strong>
                                <span>Suivi prix et statut de vos commandes</span>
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
                            <span class="tb-urole">Livreur</span>
                        </div>

                        <i class="ti ti-chevron-down"></i>
                    </button>

                    <div class="tb-user-dropdown" data-user-menu-panel>
                        <div class="tb-user-dropdown-head" style="background: linear-gradient(135deg, var(--p2), var(--p)); color: #fff;">
                            <div class="tb-user-dropdown-avatar">
                                @if($currentUserPhotoUrl)
                                    <img src="{{ $currentUserPhotoUrl }}" alt="Photo">
                                @else
                                    {{ $userInitials }}
                                @endif
                            </div>

                            <div class="tb-user-dropdown-copy">
                                <strong>{{ $userName }}</strong>
                                <span>Livreur</span>
                            </div>
                        </div>

                        <a href="{{ $profileUrl }}" class="tb-user-dropdown-link {{ request()->routeIs('profile.edit') && $profileSection !== 'configuration' ? 'active' : '' }}">
                            <i class="ti ti-user-circle"></i>
                            <span>Mon profil</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="tb-user-dropdown-link tb-user-dropdown-link--danger">
                                <i class="ti ti-logout"></i>
                                <span>Déconnexion</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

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

        <main class="izo-page">
            @yield('content')
        </main>
    </div>
</div>

<script>
document.querySelectorAll('.sb-link').forEach(link => {
    link.addEventListener('click', () => {
        document.body.classList.remove('sidebar-open');
    });
});

window.logDriverOrderContact = function (url, channel) {
    if (!url || !channel) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const payload = new URLSearchParams({
        _token: token,
        channel: channel,
    });

    if (navigator.sendBeacon) {
        const blob = new Blob([payload.toString()], {
            type: 'application/x-www-form-urlencoded; charset=UTF-8',
        });

        navigator.sendBeacon(url, blob);
        return;
    }

    fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-CSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: payload.toString(),
    }).catch(() => {});
};

document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-driver-contact-url]');

    if (!link) {
        return;
    }

    window.logDriverOrderContact(link.dataset.driverContactUrl, link.dataset.driverContactChannel);
});
</script>
@stack('scripts')
</body>
</html>
