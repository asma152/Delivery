@extends('layouts.admin')

@section('title', 'Tableau de bord')

@php
    $hour = now()->hour;
    $welcomeGreeting = $hour < 18 ? 'Bonjour' : 'Bonsoir';
    $currentUserName = auth()->user()->name ?? 'Admin Wassili Route';

    $createOrderUrl = route('admin.orders.index', ['create' => 1]);
    $ordersUrl = Route::has('admin.orders.index') ? route('admin.orders.index') : '#';

    $dashboardOrderLinks = [
        'in_delivery' => route('admin.orders.index', ['dashboard_scope' => 'in_delivery']),
        'received_depot' => route('admin.orders.index', ['dashboard_scope' => 'received_depot']),
        'received_shipper' => route('admin.orders.index', ['dashboard_scope' => 'received_shipper']),
        'delivered_paid' => route('admin.orders.index', ['dashboard_scope' => 'delivered_paid']),
        'to_verify' => route('admin.orders.index', ['dashboard_scope' => 'to_verify']),
        'returns' => route('admin.orders.index', ['dashboard_scope' => 'returns']),
        'all_orders' => route('admin.orders.index', ['dashboard_scope' => 'all_orders']),
    ];
@endphp

@section('page-title', $welcomeGreeting . ', ' . $currentUserName)

@section('content')
@include('shared.dashboard-capture', [
    'createOrderUrl' => $createOrderUrl,
    'ordersUrl' => $ordersUrl,
    'dashboardOrderLinks' => $dashboardOrderLinks,
    'primaryIzoPost' => $primaryIzoPost ?? null,
    'izoNetworkPosts' => $izoNetworkPosts ?? collect(),
    'summary' => $summary ?? [],
    'statuses' => $statuses ?? [],
    'deliveryChart' => $deliveryChart ?? [],
    'returnStats' => $returnStats ?? [],
    'governorateStats' => $governorateStats ?? collect(),
    'showTopShippers' => false,
    'heroSubtitle' => 'Gérez, suivez et optimisez toutes vos livraisons en un seul endroit avec Wassili Route.',
    'receivedShipperLabel' => "Pick up recus par l'expediteur",
])
@endsection
