@extends('layouts.magasinier')
@section('title', 'Tableau de bord')
@section('page-title', 'Tableau de bord')
@section('page-subtitle', 'Votre espace de travail — ' . now()->format('d/m/Y'))
@section('content')

@php
    $hour = now()->hour;
    $greet = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon après-midi' : 'Bonsoir');
    $userName = auth()->user()->name ?? 'Magasinier';

    $cashClosed = isset($cashRegister) ? !$cashRegister->isOpen() : false;
    $cashExpected = isset($cashRegister) ? (float) $cashRegister->total_expected : 0;
    $cashReceived = isset($cashRegister) ? (float) $cashRegister->total_received : 0;
    $cashMissing = isset($cashRegister) ? (float) $cashRegister->total_missing : 0;
    $cashEntries = isset($cashRegister) ? ($cashRegister->entries ?? collect()) : collect();
    $cColors = ['#2e2161','#7c3aed','#059669','#2563eb','#d97706','#dc2626','#0d9488','#ea580c'];
@endphp

<style>
.mg-dash{display:grid;gap:16px}
.mg-welcome{background:linear-gradient(135deg,#0f766e 0%,#0d9488 60%,#0891b2 100%);border-radius:18px;padding:22px 26px;color:#fff;position:relative;overflow:hidden}
.mg-welcome::before{content:'';position:absolute;top:-50px;right:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06)}
.mg-welcome h2{font-size:19px;font-weight:800;margin:0 0 3px;position:relative;z-index:1}
.mg-welcome p{font-size:12px;opacity:.8;margin:0;position:relative;z-index:1;font-weight:500}
.mg-depot-pill{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:999px;padding:3px 12px;font-size:11px;font-weight:700;margin-bottom:10px;position:relative;z-index:1}

.mg-quick{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.mg-ql{background:#fff;border:1.5px solid #e2e8f0;border-radius:14px;padding:16px;display:flex;flex-direction:column;gap:8px;text-decoration:none;color:#1e293b;transition:all .18s;position:relative;overflow:hidden}
.mg-ql:hover{border-color:#0d9488;box-shadow:0 4px 16px rgba(13,148,136,.1);transform:translateY(-2px)}
.mg-ql-icon{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;font-size:20px}
.mg-ql strong{font-size:13px;font-weight:800}
.mg-ql span{font-size:11px;color:#64748b;font-weight:600}
.mg-ql .mg-badge{position:absolute;top:12px;right:12px;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-size:10px;font-weight:800;background:#dc2626;color:#fff}

.mg-caisse-widget{background:#fff;border:1.5px solid #e2e8f0;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,.05)}
.mg-caisse-head{background:linear-gradient(135deg,#2e2161,#4f46e5);padding:16px 20px;color:#fff;display:flex;align-items:center;justify-content:space-between}
.mg-caisse-head h3{margin:0;font-size:14px;font-weight:800}
.mg-caisse-kpis{display:grid;grid-template-columns:repeat(3,1fr);border-bottom:1px solid #f1f5f9}
.mg-caisse-kpi{padding:14px 16px;border-right:1px solid #f1f5f9}
.mg-caisse-kpi:last-child{border-right:none}
.mg-caisse-kpi .lbl{font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em}
.mg-caisse-kpi .val{font-size:18px;font-weight:800;margin-top:3px}

@media(max-width:768px){
    .mg-quick{grid-template-columns:repeat(2,1fr)}
    .mg-caisse-kpis{grid-template-columns:1fr}
    .mg-caisse-kpi{border-right:none;border-bottom:1px solid #f1f5f9}
}
</style>

<div class="mg-dash">

    {{-- FLASH --}}
    @if(session('success'))
        <div style="padding:12px 16px;background:#d1fae5;border:1px solid #6ee7b7;border-radius:10px;color:#065f46;font-size:13px;font-weight:700">
            <i class="ti ti-circle-check"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="padding:12px 16px;background:#fee2e2;border:1px solid #fca5a5;border-radius:10px;color:#7f1d1d;font-size:13px;font-weight:700">
            <i class="ti ti-alert-circle"></i> {{ session('error') }}
        </div>
    @endif

    {{-- WELCOME --}}
    <div class="mg-welcome">
        <div class="mg-depot-pill">
            <i class="ti ti-building-warehouse"></i>
            {{ $depot?->name ?? 'Dépôt' }}
        </div>
        <h2>{{ $greet }}, {{ $userName }} 👋</h2>
        <p>Magasinier · {{ now()->translatedFormat('l d F Y') }}</p>
    </div>

    {{-- CAISSE WIDGET --}}
    @if(isset($cashRegister))
        <div>
            <div style="font-size:13px;font-weight:800;color:#1e293b;margin-bottom:10px;display:flex;align-items:center;gap:8px">
                <i class="ti ti-cash-register" style="color:#4f46e5"></i> Caisse du jour
                <a href="{{ route('admin.cash.index') }}" style="margin-left:auto;font-size:12px;font-weight:700;color:#4f46e5;text-decoration:none">
                    Gérer <i class="ti ti-arrow-right" style="font-size:12px"></i>
                </a>
            </div>
            <div class="mg-caisse-widget">
                <div class="mg-caisse-head">
                    <h3><i class="ti ti-cash" style="margin-right:6px"></i>Caisse {{ now()->format('d/m/Y') }}</h3>
                    <span style="padding:4px 12px;border-radius:999px;font-size:11px;font-weight:800;{{ $cashClosed ? 'background:rgba(0,0,0,.2)' : 'background:rgba(255,255,255,.2)' }};color:#fff;border:1px solid rgba(255,255,255,.25)">
                        <i class="ti ti-{{ $cashClosed ? 'lock' : 'lock-open' }}"></i>
                        {{ $cashClosed ? 'Clôturée' : 'Ouverte' }}
                    </span>
                </div>
                <div class="mg-caisse-kpis">
                    <div class="mg-caisse-kpi">
                        <div class="lbl">Solde du jour</div>
                        <div class="val" style="color:#2563eb">{{ number_format($cashExpected, 0, ',', ' ') }} TND</div>
                    </div>
                    <div class="mg-caisse-kpi">
                        <div class="lbl">Reçu</div>
                        <div class="val" style="color:#059669">{{ number_format($cashReceived, 0, ',', ' ') }} TND</div>
                    </div>
                    <div class="mg-caisse-kpi">
                        <div class="lbl">Manque</div>
                        <div class="val" style="color:{{ $cashMissing > 0 ? '#dc2626' : '#059669' }}">
                            {{ number_format($cashMissing, 0, ',', ' ') }} TND
                        </div>
                    </div>
                </div>
                {{-- Alerte --}}
                @php $mgMissing = $cashEntries->filter(fn($e) => $e->status === 'missing'); @endphp
                @if($mgMissing->isNotEmpty())
                    <div style="padding:10px 16px;background:#fef3c7;font-size:12px;font-weight:700;color:#78350f;display:flex;gap:8px;align-items:center;border-bottom:1px solid #fde68a">
                        <i class="ti ti-alert-triangle"></i>
                        Manque : {{ $mgMissing->map(fn($e) => $e->driver?->name ?? '?')->implode(', ') }}
                    </div>
                @endif
                {{-- Livreurs --}}
                @foreach($cashEntries->take(3) as $ci => $ce)
                    @php $cc = $cColors[$ci % count($cColors)]; $cp = explode(' ', $ce->driver?->name ?? '?'); $ci2 = strtoupper(mb_substr($cp[0]??'?',0,1).mb_substr($cp[1]??'',0,1)); @endphp
                    <div style="display:flex;align-items:center;gap:10px;padding:10px 16px;border-bottom:1px solid #f8fafc">
                        <div style="width:34px;height:34px;border-radius:50%;background:{{ $cc }};display:grid;place-items:center;font-size:11px;font-weight:800;color:#fff;flex-shrink:0">{{ $ci2 }}</div>
                        <div style="flex:1"><div style="font-size:13px;font-weight:700">{{ $ce->driver?->name ?? '—' }}</div><div style="font-size:10px;color:#94a3b8">{{ $ce->parcels_count }} colis</div></div>
                        <div style="text-align:right;font-size:12px;font-weight:700;color:{{ $ce->status === 'missing' ? '#dc2626' : ($ce->status === 'complete' ? '#059669' : '#94a3b8') }}">
                            @if($ce->received_amount !== null) {{ number_format($ce->received_amount,0,',',' ') }} TND @else — @endif
                        </div>
                        <span style="padding:3px 10px;border-radius:999px;font-size:10px;font-weight:800;{{ $ce->status === 'complete' ? 'background:#d1fae5;color:#065f46' : ($ce->status === 'missing' ? 'background:#fee2e2;color:#7f1d1d' : 'background:#f1f5f9;color:#475569') }}">
                            {{ $ce->status === 'complete' ? 'Complet' : ($ce->status === 'missing' ? 'Manque' : 'Attente') }}
                        </span>
                    </div>
                @endforeach
                <div style="padding:10px 16px;text-align:center">
                    <a href="{{ route('admin.cash.index') }}" class="caisse-btn primary" style="display:inline-flex;align-items:center;gap:7px;padding:8px 20px;background:linear-gradient(135deg,#2e2161,#4f46e5);color:#fff;border:none;border-radius:10px;font-size:12px;font-weight:800;text-decoration:none;cursor:pointer">
                        <i class="ti ti-cash"></i> Gérer la caisse complète
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- ACCÈS RAPIDES --}}
    <div>
        <div style="font-size:13px;font-weight:800;color:#1e293b;margin-bottom:10px;display:flex;align-items:center;gap:8px">
            <i class="ti ti-bolt" style="color:#0d9488"></i> Accès rapides
        </div>
        <div class="mg-quick">
            <a class="mg-ql" href="{{ route('admin.cash.index') }}">
                <div class="mg-ql-icon" style="background:#ede9fe;color:#7c3aed"><i class="ti ti-cash-register"></i></div>
                <strong>Caisse du jour</strong>
                <span>Enregistrer les remises livreurs</span>
                @if(isset($cashRegister) && $cashMissing > 0)
                    <div class="mg-badge">!</div>
                @endif
            </a>

            <a class="mg-ql" href="{{ route('admin.runsheets.index') }}">
                <div class="mg-ql-icon" style="background:#dbeafe;color:#2563eb"><i class="ti ti-file-text"></i></div>
                <strong>Runsheets</strong>
                <span>Feuilles de route livreurs</span>
            </a>

            <a class="mg-ql" href="{{ route('admin.transfers.manifests.index', ['depot_id' => $depot?->id]) }}">
                <div class="mg-ql-icon" style="background:#ccfbf1;color:#0d9488"><i class="ti ti-file-description"></i></div>
                <strong>Lots de transfert</strong>
                <span>Créer et gérer les lots</span>
            </a>

            <a class="mg-ql" href="{{ route('admin.transfers.sessions.index', ['depot_id' => $depot?->id]) }}">
                <div class="mg-ql-icon" style="background:#f0fdf9;color:#059669"><i class="ti ti-scan"></i></div>
                <strong>Scanner colis</strong>
                <span>Session de scan</span>
            </a>

            <a class="mg-ql" href="{{ route('admin.transfers.loadings.index', ['depot_id' => $depot?->id]) }}">
                <div class="mg-ql-icon" style="background:#fff7ed;color:#ea580c"><i class="ti ti-truck-loading"></i></div>
                <strong>Chargement camion</strong>
                <span>Bon de chargement</span>
            </a>

            <a class="mg-ql" href="{{ route('admin.transfers.unloading.index', ['depot_id' => $depot?->id]) }}">
                <div class="mg-ql-icon" style="background:#fef3c7;color:#d97706"><i class="ti ti-package-import"></i></div>
                <strong>Déchargement</strong>
                <span>Réception à l'arrivée</span>
            </a>
        </div>
    </div>

    {{-- STATS TRANSFERT DU JOUR --}}
    @if(isset($stats))
        <div>
            <div style="font-size:13px;font-weight:800;color:#1e293b;margin-bottom:10px;display:flex;align-items:center;gap:8px">
                <i class="ti ti-chart-bar" style="color:#0d9488"></i> Activité du dépôt
            </div>
            <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px">
                @php
                    $quickStats = [
                        ['val' => $stats['at_depot'] ?? 0, 'label' => 'Au dépôt', 'color' => '#dbeafe', 'text' => '#1e3a8a', 'icon' => 'ti-building-warehouse'],
                        ['val' => $stats['in_transit'] ?? 0, 'label' => 'En transit', 'color' => '#ffedd5', 'text' => '#9a3412', 'icon' => 'ti-truck'],
                        ['val' => $stats['in_delivery'] ?? 0, 'label' => 'En livraison', 'color' => '#ccfbf1', 'text' => '#134e4a', 'icon' => 'ti-motorbike'],
                        ['val' => $stats['manifests_active'] ?? 0, 'label' => 'Lots actifs', 'color' => '#ede9fe', 'text' => '#4c1d95', 'icon' => 'ti-transfer'],
                    ];
                @endphp
                @foreach($quickStats as $qs)
                    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px;box-shadow:0 1px 6px rgba(15,23,42,.04)">
                        <div style="width:38px;height:38px;border-radius:10px;background:{{ $qs['color'] }};display:grid;place-items:center;font-size:18px;color:{{ $qs['text'] }};margin-bottom:10px"><i class="ti {{ $qs['icon'] }}"></i></div>
                        <div style="font-size:22px;font-weight:800;color:{{ $qs['text'] }}">{{ $qs['val'] }}</div>
                        <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em;margin-top:3px">{{ $qs['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
