@extends('layouts.hr')

@section('title', 'Documents RH')
@section('page-title', 'Documents livreurs')
@section('page-subtitle', 'Validation RH des pieces chauffeur: identite, permis, assurance et justificatifs terrain.')

@section('content')
@include('hr._style')

<div class="hr-shell">
    <section class="hr-stats">
        <article class="hr-stat-card">
            <div class="hr-stat-top"><span>En attente</span><div class="hr-stat-icon hr-icon-orange"><i class="ti ti-clock-hour-4"></i></div></div>
            <strong>{{ number_format($stats['pending'] ?? 0, 0, ',', ' ') }}</strong>
            <small>Documents a traiter</small>
        </article>
        <article class="hr-stat-card">
            <div class="hr-stat-top"><span>Valides</span><div class="hr-stat-icon hr-icon-green"><i class="ti ti-file-check"></i></div></div>
            <strong>{{ number_format($stats['validated'] ?? 0, 0, ',', ' ') }}</strong>
            <small>Dossiers conformes</small>
        </article>
        <article class="hr-stat-card">
            <div class="hr-stat-top"><span>Refuses</span><div class="hr-stat-icon hr-icon-red"><i class="ti ti-file-x"></i></div></div>
            <strong>{{ number_format($stats['rejected'] ?? 0, 0, ',', ' ') }}</strong>
            <small>A regulariser</small>
        </article>
    </section>

    <section class="hr-card">
        <form method="GET" action="{{ route('hr.documents.index') }}" class="hr-filter-form">
            <input type="text" name="q" class="hr-input" value="{{ $q }}" placeholder="Nom du fichier, type, livreur...">
            <select name="status" class="hr-select">
                <option value="">Tous les statuts</option>
                <option value="pending" @selected($status === 'pending')>En attente</option>
                <option value="validated" @selected($status === 'validated')>Valide</option>
                <option value="rejected" @selected($status === 'rejected')>Refuse</option>
            </select>
            <button class="hr-btn" type="submit"><i class="ti ti-filter"></i>Filtrer</button>
        </form>
    </section>

    <section class="hr-card">
        <div class="hr-card-head">
            <div>
                <h3>Pieces chauffeur</h3>
                <p>Controle RH avec validation ou rejet immediat.</p>
            </div>
        </div>

        <div class="hr-table-wrap">
            <table class="hr-table">
                <thead>
                    <tr>
                        <th>Livreur</th>
                        <th>Type</th>
                        <th>Fichier</th>
                        <th>Statut</th>
                        <th>Verifie le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $document)
                        <tr>
                            <td>
                                <div class="hr-user">
                                    <div class="hr-avatar">
                                        @if($document->driver?->profile_photo_path)
                                            <img src="{{ asset('storage/' . $document->driver->profile_photo_path) }}" alt="{{ $document->driver?->name }}">
                                        @else
                                            {{ strtoupper(mb_substr($document->driver?->name ?? 'L', 0, 1)) }}
                                        @endif
                                    </div>
                                    <div class="hr-user-copy">
                                        <strong>{{ $document->driver?->name ?? 'Livreur supprime' }}</strong>
                                        <span>{{ $document->driver?->phone ?? 'Telephone non renseigne' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ strtoupper($document->type) }}</td>
                            <td>{{ $document->original_name }}</td>
                            <td><span class="hr-pill {{ $document->status }}">{{ $document->status }}</span></td>
                            <td>{{ $document->verified_at?->format('d/m/Y H:i') ?? '--' }}</td>
                            <td>
                                <div class="hr-actions">
                                    <form method="POST" action="{{ route('hr.documents.status', $document) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="validated">
                                        <button type="submit" class="hr-action-btn">
                                            <i class="ti ti-check"></i>Valider
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('hr.documents.status', $document) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="hr-action-btn">
                                            <i class="ti ti-x"></i>Refuser
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6"><div class="hr-empty">Aucun document trouve.</div></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="hr-filters" style="margin-top:14px">
            <div style="font-size:11px;font-weight:800;color:#667085">
                Affichage de {{ $documents->firstItem() ?? 0 }} a {{ $documents->lastItem() ?? 0 }} sur {{ $documents->total() }} resultats
            </div>
            <div>{{ $documents->links() }}</div>
        </div>
    </section>
</div>
@endsection
