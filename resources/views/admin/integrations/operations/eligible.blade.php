@extends('layouts.admin')

@section('title', 'Commandes éligibles')

@section('content')
    @include('admin.integrations._style')

    <div class="integration-page">
        <div class="integration-hero integration-premium-hero">
            <div class="integration-title">
                <div class="integration-title-line">
                    <span class="integration-flow-badge">{{ $meta['label'] }}</span>
                    <h1>Commandes éligibles - {{ \Illuminate\Support\Str::title($integration->name) }}</h1>
                </div>
                <p>Liste réelle filtrée par les règles de cette intégration.</p>
            </div>

            <a class="action-btn secondary" href="{{ route('admin.integrations.operations', [$integration, $type]) }}">Retour</a>
        </div>

        @include('admin.integrations.operations._orders_table', [
            'title' => 'Commandes prêtes pour ce flux',
            'subtitle' => 'Ces commandes peuvent être scannées dans une nouvelle opération.',
            'orders' => $orders->getCollection(),
            'showRemove' => false,
        ])

        <div>{{ $orders->links() }}</div>
    </div>
@endsection

