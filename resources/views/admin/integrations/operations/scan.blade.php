@extends('layouts.admin')

@section('title', $meta['scan_title'])

@section('content')
    @include('admin.integrations._style')

    <div class="integration-page integration-workspace">
        <div class="integration-breadcrumb">
            <a href="{{ route('admin.integrations.index') }}">Intégrations</a>
            <span></span>
            <a href="{{ route('admin.integrations.operations', [$integration, $type]) }}">{{ $meta['label'] }}</a>
            <span></span>
            <span>Opération #{{ $operation->id }}</span>
        </div>

        <div class="integration-hero integration-premium-hero">
            <div class="integration-title">
                <div class="integration-title-line">
                    <span class="integration-flow-badge">{{ $meta['label'] }}</span>
                    <h1>{{ $meta['scan_title'] }} - {{ \Illuminate\Support\Str::title($integration->name) }}</h1>
                    <span class="integration-chip dark">#{{ $operation->id }}</span>
                </div>
                <p>{{ $meta['scan_subtitle'] }}</p>
            </div>

            <div class="integration-actions">
                <a class="action-btn secondary" href="{{ route('admin.integrations.operations.show', [$integration, $type, $operation]) }}">Voir</a>
                <form method="POST" action="{{ route('admin.integrations.operations.close', [$integration, $type, $operation]) }}">
                    @csrf
                    <button class="action-btn primary" onclick="return confirm('Clôturer cette opération ?')">Clôturer</button>
                </form>
            </div>
        </div>

        <div class="integration-scan-box integration-scan-premium">
            <div class="integration-scan-head">
                <div>
                    <strong>Zone de scan</strong>
                    <span>Douchette, caméra mobile ou saisie manuelle — focus maintenu automatiquement.</span>
                </div>
                <span class="integration-chip soft">{{ $stats['orders'] }} scannée(s)</span>
            </div>
            <form class="integration-scan-form" method="POST" action="{{ route('admin.integrations.operations.scan.store', [$integration, $type, $operation]) }}" data-izo-scan-wrap style="display:flex;gap:8px;flex-wrap:wrap">
                @csrf
                <input class="integration-scan-input" name="barcode"
                       autofocus autocomplete="off"
                       placeholder="Scanner ID, code-barres externe ou code intégration..."
                       data-izo-scan
                       data-izo-scan-autosubmit="true"
                       data-izo-scan-refocus="true"
                       style="flex:1;min-width:0">
                <button class="action-btn primary" type="submit">Scanner</button>
                {{-- Bouton caméra auto-injecté par IzoScan --}}
            </form>
        </div>

        <div class="integration-grid integration-compact-stats">
            <div class="integration-card">
                <div class="label">Commandes</div>
                <div class="value">{{ $stats['orders'] }}</div>
            </div>
            <div class="integration-card">
                <div class="label">{{ $type === 'payment' ? 'Confirmees partenaire' : 'Payees' }}</div>
                <div class="value green">{{ $stats['paid'] }}</div>
            </div>
            <div class="integration-card">
                <div class="label">Livrées</div>
                <div class="value purple">{{ $stats['delivered'] }}</div>
            </div>
            <div class="integration-card">
                <div class="label">Montant</div>
                <div class="value orange">{{ number_format($stats['total_amount'], 2) }} DT</div>
            </div>
        </div>

        @include('admin.integrations.operations._orders_table', [
            'title' => 'Commandes dans cette opération',
            'subtitle' => 'Toutes les données sont lues directement depuis la base.',
            'orders' => $operation->orders,
            'showRemove' => true,
        ])
    </div>

    {{-- Focus, blur-refocus et Tab géré par IzoScan (shared.scan-engine) --}}
@endsection

