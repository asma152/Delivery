@extends('layouts.driver')

@php
    $orders = collect($routeOrders ?? []);
    $totalOrders = $orders->count();
    $deliveredCount = $orders->where('state', 'delivered')->count();
    $returnedCount = $orders->where('state', 'returned')->count();
    $pendingCount = $orders->where('state', 'pending')->count();
    $activeCount = $orders->where('state', 'active')->count();
    $previewableCount = (int) ($previewableStops ?? 0);
    $missingPreviewCount = (int) ($missingPreviewStops ?? 0);
@endphp

@section('title', 'Carte & itineraire')
@section('page-title', 'Carte & itineraire')
@section('page-subtitle', 'Suivi terrain de votre runsheet et navigation rapide')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
.route-page{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(380px,.85fr);gap:18px}
.route-card{background:#fff;border:1px solid #e9edf5;border-radius:24px;box-shadow:0 14px 38px rgba(15,23,42,.06);padding:22px}
.route-head{display:flex;justify-content:space-between;gap:14px;align-items:flex-start;margin-bottom:18px}
.route-head h3{margin:0;color:#17134f;font-size:22px;font-weight:950}
.route-head p{margin:6px 0 0;color:#65718d;font-size:13px;font-weight:800}
.route-btn{height:44px;padding:0 18px;border-radius:14px;border:1px solid #e6eaf3;background:#fff;color:#4f2df5;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:8px;font-size:13px;font-weight:950;cursor:pointer}
.route-btn.primary{background:linear-gradient(135deg,#6d4aff,#4f2df5);color:#fff;border:none}
.route-legend{display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px;color:#64748b;font-size:12px;font-weight:850}
.route-dot{width:12px;height:12px;border-radius:999px;display:inline-block;margin-right:7px;vertical-align:-1px}
.route-map{height:620px;border-radius:20px;overflow:hidden;border:1px solid #e8eef7;background:#f8fafc}
.route-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:16px}
.route-stat{padding:16px;border-radius:18px;border:1px solid #edf2f7;background:#fff}
.route-stat span{display:block;color:#64748b;font-size:12px;font-weight:850}
.route-stat strong{display:block;margin-top:8px;color:#17134f;font-size:22px;font-weight:950}
.route-timeline{position:relative;display:grid;gap:18px;padding-left:34px}
.route-timeline::before{content:"";position:absolute;left:13px;top:20px;bottom:20px;width:2px;background:#d8d0ff}
.route-step{position:relative}
.route-step-marker{position:absolute;left:-34px;top:6px;width:30px;height:30px;border-radius:50%;display:grid;place-items:center;color:#fff;font-size:13px;font-weight:950;background:#6d4aff;box-shadow:0 10px 20px rgba(109,74,255,.18)}
.route-step-card{padding:16px;border:1px solid #edf2f7;border-radius:18px;background:#fff;box-shadow:0 8px 22px rgba(15,23,42,.04)}
.route-step-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.route-step-top strong{color:#17134f;font-size:14px;font-weight:950}
.route-badge{padding:6px 10px;border-radius:999px;font-size:11px;font-weight:950}
.route-badge.pending{background:#fff0df;color:#f97316}
.route-badge.active{background:#edf0ff;color:#4f46e5}
.route-badge.delivered{background:#dcfce7;color:#16a34a}
.route-badge.returned{background:#ffe4ec;color:#ef476f}
.route-step-address{margin-top:8px;color:#64748b;font-size:12px;font-weight:800;line-height:1.5}
.route-step-meta{display:grid;grid-template-columns:1fr 1fr auto;gap:10px;margin-top:14px;padding-top:14px;border-top:1px solid #edf2f7}
.route-step-meta small{display:block;color:#64748b;font-size:11px;font-weight:850}
.route-step-meta b{display:block;margin-top:5px;color:#17134f;font-size:13px}
.route-icon-btn{width:36px;height:36px;border-radius:13px;border:1px solid #edf2f7;background:#fff;color:#4f2df5;display:inline-grid;place-items:center;text-decoration:none}
.route-empty{padding:18px;border-radius:18px;background:#fff7ed;color:#9a3412;font-size:13px;font-weight:850}
.route-helper{margin-top:14px;padding:14px 16px;border-radius:18px;background:#f8fafc;border:1px solid #edf2f7;color:#475467;font-size:12px;font-weight:800;line-height:1.6}
.leaflet-popup-content{font-family:"Plus Jakarta Sans",sans-serif}
@media(max-width:1200px){.route-page{grid-template-columns:1fr}.route-map{height:520px}}
@media(max-width:720px){.route-card{padding:16px}.route-stats{grid-template-columns:1fr 1fr}.route-step-meta{grid-template-columns:1fr}.route-map{height:420px}}
</style>
@endpush

@section('content')
<div class="route-page">
    <section class="route-card">
        <div class="route-head">
            <div>
                <h3>Carte de votre tournee</h3>
                <p>Le portail affiche les arrets deja geolocalises et garde la navigation Google Maps pour toutes les adresses.</p>
            </div>
            <button class="route-btn" type="button" onclick="window.location.reload()">
                <i class="ti ti-refresh"></i> Actualiser
            </button>
        </div>

        <div class="route-legend">
            <span><i class="route-dot" style="background:#f97316"></i>En attente</span>
            <span><i class="route-dot" style="background:#4f46e5"></i>En cours</span>
            <span><i class="route-dot" style="background:#22c55e"></i>Livre</span>
            <span><i class="route-dot" style="background:#ef476f"></i>Retour</span>
            <span><i class="route-dot" style="background:#111827"></i>Position live</span>
        </div>

        @if($orders->isEmpty())
            <div class="route-empty">
                Aucune commande disponible dans la runsheet active.
            </div>
        @elseif($previewableCount === 0)
            <div class="route-empty">
                Aucune commande n'a encore de coordonnees GPS. La navigation reste disponible avec les adresses Google Maps.
            </div>
        @endif

        <div id="routeMap" class="route-map"></div>

        <div class="route-stats">
            <div class="route-stat"><span>Distance tracee</span><strong id="distanceTotal">0 km</strong></div>
            <div class="route-stat"><span>Duree estimee</span><strong id="durationTotal">0 min</strong></div>
            <div class="route-stat"><span>Arrets geolocalises</span><strong>{{ $previewableCount }}/{{ $totalOrders }}</strong></div>
            <div class="route-stat"><span>Progression</span><strong>{{ $totalOrders > 0 ? round((($deliveredCount + $returnedCount) / $totalOrders) * 100) : 0 }}%</strong></div>
        </div>

        @if($missingPreviewCount > 0)
            <div class="route-helper">
                {{ $missingPreviewCount }} arret(s) n'ont pas encore de latitude/longitude. Le livreur peut quand meme lancer la navigation via les liens individuels ou le bouton global ci-contre.
            </div>
        @endif
    </section>

    <aside class="route-card">
        <div class="route-head">
            <div>
                <h3>Itineraire lineaire</h3>
                <p>Etapes reelles de votre runsheet, prêtes a etre traitees.</p>
            </div>
            <a class="route-btn" href="{{ route('driver.runsheets.current') }}">
                <i class="ti ti-layout-list"></i> Ouvrir la runsheet
            </a>
        </div>

        <div class="route-timeline" id="timeline">
            <div class="route-step">
                <div class="route-step-marker"><i class="ti ti-home"></i></div>
                <div class="route-step-card">
                    <div class="route-step-top">
                        <strong>Point de depart</strong>
                        <span id="startTime">Maintenant</span>
                    </div>
                    <div class="route-step-address">Depart depuis la position live du livreur ou le depot de rattachement.</div>
                </div>
            </div>

            @foreach($orders as $index => $order)
                <div class="route-step">
                    <div class="route-step-marker">{{ $index + 1 }}</div>
                    <div class="route-step-card">
                        <div class="route-step-top">
                            <strong>{{ $order['client_name'] ?: 'Client #' . $order['id'] }}</strong>
                            <span class="route-badge {{ $order['state'] }}">{{ $order['label'] }}</span>
                        </div>

                        <div class="route-step-address">
                            {{ $order['address'] ?: '-' }}{{ $order['city'] ? ', ' . $order['city'] : '' }}
                        </div>

                        <div class="route-step-meta">
                            <div>
                                <small>Montant</small>
                                <b>{{ number_format((float) $order['total'], 2, ',', ' ') }} DT</b>
                            </div>
                            <div>
                                <small>Telephone</small>
                                <b>{{ $order['phone'] ?: '-' }}</b>
                            </div>
                            <div>
                                @php
                                    $contactUrl = $runsheet
                                        ? route('driver.runsheets.orders.contact.store', [$runsheet, $order['id']])
                                        : null;
                                @endphp
                                @if($order['phone'])
                                    <a class="route-icon-btn"
                                       href="tel:{{ $order['phone'] }}"
                                       @if($contactUrl) data-driver-contact-url="{{ $contactUrl }}" data-driver-contact-channel="phone" @endif><i class="ti ti-phone"></i></a>
                                @endif
                                <a class="route-icon-btn" target="_blank" href="{{ $order['maps_url'] }}">
                                    <i class="ti ti-send"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="route-step">
                <div class="route-step-marker" style="background:#ef476f"><i class="ti ti-flag"></i></div>
                <div class="route-step-card">
                    <div class="route-step-top">
                        <strong>Point de retour</strong>
                        <span>Fin tournee</span>
                    </div>
                    <div class="route-step-address">Retour a la base ou au depot en fin de runsheet.</div>
                </div>
            </div>
        </div>

        <div style="margin-top:18px">
            <a id="startNavigation" class="route-btn primary" target="_blank" href="https://www.google.com/maps">
                <i class="ti ti-send"></i> Demarrer navigation
            </a>
        </div>
    </aside>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
const routeOrders = @json($orders->values());
const depotPosition = @json($depotPosition);
const fallbackCenter = depotPosition ? [Number(depotPosition.lat), Number(depotPosition.lng)] : [36.8065, 10.1815];
const map = L.map('routeMap', {
    scrollWheelZoom: true
}).setView(fallbackCenter, depotPosition ? 12 : 8);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap'
}).addTo(map);

const colors = {
    pending: '#f97316',
    active: '#4f46e5',
    delivered: '#22c55e',
    returned: '#ef476f'
};

function formatKm(meters) {
    return meters >= 1000
        ? (meters / 1000).toFixed(1) + ' km'
        : Math.round(meters) + ' m';
}

function formatDuration(seconds) {
    const minutes = Math.round(seconds / 60);

    if (minutes < 60) {
        return minutes + ' min';
    }

    const hours = Math.floor(minutes / 60);
    const remaining = minutes % 60;

    return hours + 'h ' + String(remaining).padStart(2, '0') + ' min';
}

function buildNavigationUrl(originOverride = null) {
    const link = document.getElementById('startNavigation');

    if (!link) {
        return;
    }

    const stops = routeOrders
        .map((order) => String(order.search_address || '').trim())
        .filter(Boolean);

    if (stops.length === 0) {
        link.href = 'https://www.google.com/maps';
        return;
    }

    const destination = stops[stops.length - 1];
    const waypoints = stops.slice(0, -1);
    const params = new URLSearchParams({
        api: '1',
        destination,
        travelmode: 'driving'
    });

    const origin = originOverride || (depotPosition ? `${depotPosition.lat},${depotPosition.lng}` : '');

    if (origin) {
        params.set('origin', origin);
    }

    if (waypoints.length > 0) {
        params.set('waypoints', waypoints.join('|'));
    }

    link.href = `https://www.google.com/maps/dir/?${params.toString()}`;
}

const routePoints = [];
const bounds = [];

if (depotPosition && depotPosition.lat && depotPosition.lng) {
    const depotLatLng = [Number(depotPosition.lat), Number(depotPosition.lng)];
    routePoints.push(depotLatLng);
    bounds.push(depotLatLng);

    L.circleMarker(depotLatLng, {
        radius: 11,
        color: '#fff',
        weight: 4,
        fillColor: '#111827',
        fillOpacity: 1
    }).addTo(map).bindPopup('<b>Depot de depart</b>');
}

routeOrders.forEach((order) => {
    if (order.latitude === null || order.longitude === null) {
        return;
    }

    const latLng = [Number(order.latitude), Number(order.longitude)];
    routePoints.push(latLng);
    bounds.push(latLng);

    L.circleMarker(latLng, {
        radius: 11,
        color: '#fff',
        weight: 4,
        fillColor: colors[order.state] || '#4f46e5',
        fillOpacity: 1
    }).addTo(map).bindPopup(`
        <b>${order.client_name || ('Client #' + order.id)}</b><br>
        ${(order.address || '')}${order.city ? ', ' + order.city : ''}<br>
        ${order.label || ''}
    `);
});

if (bounds.length > 0) {
    map.fitBounds(bounds, {
        padding: [40, 40]
    });
}

if (routePoints.length > 1) {
    L.polyline(routePoints, {
        color: '#6d4aff',
        weight: 5,
        opacity: 0.85
    }).addTo(map);

    let totalDistance = 0;

    for (let index = 1; index < routePoints.length; index += 1) {
        totalDistance += map.distance(routePoints[index - 1], routePoints[index]);
    }

    document.getElementById('distanceTotal').textContent = formatKm(totalDistance);
    document.getElementById('durationTotal').textContent = formatDuration((totalDistance / 1000) / 32 * 3600);
}

buildNavigationUrl();

if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition((position) => {
        const livePosition = [
            position.coords.latitude,
            position.coords.longitude
        ];

        L.circleMarker(livePosition, {
            radius: 11,
            color: '#fff',
            weight: 4,
            fillColor: '#111827',
            fillOpacity: 1
        }).addTo(map).bindPopup('<b>Votre position actuelle</b>');

        buildNavigationUrl(`${position.coords.latitude},${position.coords.longitude}`);
    });
}
</script>
@endsection
