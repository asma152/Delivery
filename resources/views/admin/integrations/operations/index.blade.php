@extends('layouts.admin')

@section('title', $meta['history_title'] . ' - ' . $integration->name)

@section('content')
    @include('admin.integrations._style')

    <div class="integration-page integration-workspace">
        <div class="integration-breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            <span></span>
            <a href="{{ route('admin.integrations.index') }}">Intégrations</a>
            <span></span>
            <span>{{ $meta['label'] }}</span>
        </div>

        <div class="integration-hero integration-ops-hero integration-premium-hero">
            <div class="integration-title">
                <div class="integration-title-line">
                    <span class="integration-flow-badge">{{ $meta['label'] }}</span>
                    <h1>{{ $meta['history_title'] }} {{ \Illuminate\Support\Str::title($integration->name) }}</h1>
                    @if($integration->logo_path)
                        <img src="{{ asset('storage/' . $integration->logo_path) }}" alt="{{ $integration->name }}" class="integration-title-logo">
                    @endif
                </div>
                <p>{{ $meta['history_subtitle'] }}. Chaque opération est un lot réel lié à la base de données.</p>
            </div>

            <form method="POST" action="{{ route('admin.integrations.operations.create', [$integration, $type]) }}">
                @csrf
                <button class="action-btn primary integration-main-action" @disabled($eligibleCount === 0) title="{{ $eligibleCount === 0 ? 'Aucune commande éligible pour ouvrir une opération' : '' }}">
                    {{ $meta['cta'] }} ({{ $eligibleCount }})
                    <span>?</span>
                </button>
            </form>
        </div>

        <div class="integration-flow-kpis">
            <article>
                <span>Opérations</span>
                <strong>{{ $operations->total() }}</strong>
                <small>Historique complet du flux</small>
            </article>
            <article>
                <span>Commandes prêtes</span>
                <strong>{{ $eligibleCount }}</strong>
                <small>Éligibles selon les règles</small>
            </article>
            <article>
                <span>Partenaire</span>
                <strong>{{ strtoupper($integration->short_name) }}</strong>
                <small>{{ \Illuminate\Support\Str::title($integration->name) }}</small>
            </article>
        </div>

        <form class="integration-toolbar" method="GET" action="{{ route('admin.integrations.operations', [$integration, $type]) }}">
            <div class="integration-search-wrap">
                <input
                    class="input-field"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Rechercher opération, commande, client ou code-barres..."
                >
                <button class="action-btn secondary" title="Rechercher">Rechercher</button>
            </div>

            <select class="select-field integration-toolbar-select" name="visibility" onchange="this.form.submit()">
                <option value="all" @selected($visibility === 'all')>Tous les statuts</option>
                <option value="open" @selected($visibility === 'open')>Ouvertes</option>
                <option value="closed" @selected($visibility === 'closed')>Clôturées</option>
            </select>

            <a class="action-btn secondary" href="{{ route('admin.integrations.eligible', [$integration, $type]) }}">
                Commandes éligibles
            </a>
        </form>

        <div class="integration-data-shell">
            <div class="integration-table-meta">
                <strong>Total: {{ $operations->total() }} élément(s)</strong>
                <span>{{ $eligibleCount }} commande(s) prêtes pour ce flux</span>
            </div>

            <div class="int-table-container">
                <table class="int-table">
                    <thead>
                        <tr>
                            <th>Operation ID <i class="ti ti-selector"></i></th>
                            <th>Status <i class="ti ti-selector"></i></th>
                            <th>Commandes</th>
                            <th>Ouvert <i class="ti ti-selector"></i></th>
                            <th>{{ $meta['summary_label'] }}</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($operations as $operation)
                            <tr>
                                <td>
                                    <strong>#{{ $operation->id }}</strong>
                                </td>
                                <td>
                                    <div class="int-status-pill">
                                        {{ $type === 'send' ? 'Send' : 'Receive' }}
                                        <i class="ti ti-printer" style="color: #10b981;"></i>
                                    </div>
                                </td>
                                <td>
                                    <div class="int-cmd-wrap">
                                        <div class="int-cmd-pill">
                                            {{ $operation->orders_count }} Commandes
                                        </div>
                                        @if($operation->orders_count > 0)
                                            <div class="int-cmd-dropdown">
                                                <div class="int-cmd-dropdown-header">
                                                    {{ $operation->orders_count }} Commandes • {{ $operation->orders_count }} total
                                                </div>
                                                <div class="int-cmd-dropdown-body">
                                                    @foreach($operation->orders as $order)
                                                        <span class="int-cmd-tag">#{{ $order->id }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="int-date-cell">
                                        {{ optional($operation->opened_at)->format('d/m/Y H:i:s') ?: '-' }}<br>
                                        <small>by <strong>{{ $operation->openedBy->name ?? 'Système' }}</strong></small>
                                    </div>
                                </td>
                                <td>
                                    @if(isset($operation->summary['payment_rate']) || isset($operation->summary['delivery_rate']))
                                        {{ $operation->summary['payment_rate'] ?? 0 }}% payé, {{ $operation->summary['delivery_rate'] ?? 0 }}% livré
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span class="int-notes">{{ $operation->notes ?: '-' }}</span>
                                </td>
                                <td>
                                    <div class="int-actions">
                                        <a href="{{ route('admin.integrations.operations.print', [$integration, $type, $operation]) }}" class="int-action-btn green" title="Imprimer">
                                            <i class="ti ti-printer"></i>
                                        </a>
                                        <a href="{{ route('admin.integrations.operations.show', [$integration, $type, $operation]) }}" class="int-action-btn" title="Voir">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                        @if($operation->status === 'open')
                                            <a href="{{ route('admin.integrations.operations.scan', [$integration, $type, $operation]) }}" class="int-action-btn primary" title="Scanner">
                                                <i class="ti ti-barcode"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="integration-empty compact">Aucune opération pour ce flux.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="integration-pagination">
                {{ $operations->links() }}
            </div>
        </div>
    </div>
@endsection

