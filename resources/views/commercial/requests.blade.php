@extends('layouts.commercial')
@section('title','Demandes en attente')
@section('page-title','Demandes en attente')
@section('page-subtitle','Nouveaux expéditeurs à valider avant activation de leur compte.')

@push('styles')
<style>
:root{--cm:#6366f1}
.req-grid{display:grid;gap:14px}
.req-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.req-head{padding:18px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between}
.req-head h2{font-size:16px;font-weight:900;color:#1e293b;margin:0}
.req-count{background:#fef2f2;color:#dc2626;border-radius:8px;padding:3px 10px;font-size:12px;font-weight:900}
.req-item{padding:20px;border-bottom:1px solid #f8fafc}
.req-item:last-child{border-bottom:none}
.req-item-top{display:flex;align-items:flex-start;gap:16px;margin-bottom:14px}
.req-avatar{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#6366f1,#4f46e5);
    display:grid;place-items:center;color:#fff;font-size:18px;font-weight:900;flex-shrink:0}
.req-info h3{font-size:15px;font-weight:900;color:#1e293b;margin:0 0 4px}
.req-info p{font-size:12px;font-weight:700;color:#64748b;margin:0}
.req-meta{display:flex;gap:10px;flex-wrap:wrap;margin-top:8px}
.req-meta-tag{padding:3px 9px;border-radius:8px;background:#f8fafc;border:1px solid #f1f5f9;
    font-size:11px;font-weight:800;color:#475569;display:flex;align-items:center;gap:5px}
.req-form{background:#f8fafc;border-radius:14px;padding:16px;display:grid;gap:12px}
.req-form-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px}
.req-form-group{display:grid;gap:5px}
.req-form-group label{font-size:11px;font-weight:800;color:#475569}
.req-form-group label .req{color:#dc2626}
.req-form-input,.req-form-select{height:38px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;
    font-size:12px;font-weight:700;color:#1e293b;background:#fff;outline:none;font-family:inherit;width:100%;box-sizing:border-box}
.req-form-input:focus,.req-form-select:focus{border-color:var(--cm)}
.req-actions{display:flex;gap:8px;justify-content:flex-end;padding-top:12px}
.btn-accept{min-height:36px;padding:0 18px;border-radius:10px;border:none;background:#16a34a;color:#fff;
    font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:7px}
.btn-reject{min-height:36px;padding:0 14px;border-radius:10px;border:1px solid #fecaca;background:#fef2f2;color:#dc2626;
    font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:7px}
.req-empty{padding:60px 20px;text-align:center;color:#94a3b8}
.req-empty i{font-size:48px;display:block;margin-bottom:16px;opacity:.4}
.req-empty h3{font-size:16px;font-weight:800;color:#334155;margin:0 0 6px}
.req-empty p{font-size:13px;font-weight:700;margin:0}
</style>
@endpush

@section('content')

<div class="req-card">
    <div class="req-head">
        <h2><i class="ti ti-user-plus" style="color:#dc2626"></i> Demandes en attente</h2>
        <span class="req-count">{{ $pending->count() }}</span>
    </div>

    @if($pending->isNotEmpty())
        <div class="req-grid" style="gap:0">
            @foreach($pending as $user)
                <div class="req-item">
                    <div class="req-item-top">
                        <div class="req-avatar">
                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                        </div>
                        <div class="req-info" style="flex:1">
                            <h3>{{ $user->name }}</h3>
                            <p>{{ $user->email }}</p>
                            <div class="req-meta">
                                @if($user->phone)
                                    <span class="req-meta-tag"><i class="ti ti-phone"></i>{{ $user->phone }}</span>
                                @endif
                                @if($user->city)
                                    <span class="req-meta-tag"><i class="ti ti-map-pin"></i>{{ $user->city }}</span>
                                @endif
                                @if($user->vat_number)
                                    <span class="req-meta-tag"><i class="ti ti-building"></i>MF {{ $user->vat_number }}</span>
                                @endif
                                @if($user->notes)
                                    <span class="req-meta-tag"><i class="ti ti-note"></i>{{ Str::limit($user->notes, 40) }}</span>
                                @endif
                                <span class="req-meta-tag"><i class="ti ti-calendar"></i>Inscrit {{ optional($user->created_at)->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Formulaire d'activation --}}
                    <form method="POST" action="{{ route('commercial.requests.accept', $user) }}" class="req-form">
                        @csrf
                        <div style="font-size:11px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px">
                            Tarification à appliquer
                        </div>
                        <div class="req-form-row">
                            <div class="req-form-group">
                                <label>Frais livraison (DT) <span class="req">*</span></label>
                                <input type="number" name="delivered_rate" class="req-form-input"
                                       value="7" min="0" step="0.001" required placeholder="7.000">
                            </div>
                            <div class="req-form-group">
                                <label>Frais retour (DT) <span class="req">*</span></label>
                                <input type="number" name="returned_rate" class="req-form-input"
                                       value="4" min="0" step="0.001" required placeholder="4.000">
                            </div>
                            <div class="req-form-group">
                                <label>Retenue à la source (%)</label>
                                <input type="number" name="tax_rate" class="req-form-input"
                                       value="0" min="0" max="100" step="0.01" placeholder="0">
                            </div>
                        </div>
                        <div class="req-form-group">
                            <label>Notes internes</label>
                            <input type="text" name="notes" class="req-form-input"
                                   placeholder="Remarques sur cet expéditeur..." value="{{ $user->notes }}">
                        </div>
                        <div class="req-actions">
                            {{-- Bouton Refuser — form séparé EN DEHORS du form accept (pas de nesting) --}}
                            <button type="button" class="btn-reject"
                                onclick="if(confirm('Refuser et supprimer la demande de {{ addslashes($user->name) }} ?')) document.getElementById('reject-{{ $user->id }}').submit()">
                                <i class="ti ti-x"></i> Refuser
                            </button>
                            <button type="submit" class="btn-accept">
                                <i class="ti ti-check"></i> Activer le compte
                            </button>
                        </div>
                    </form>

                    {{-- Form reject isolé hors du form accept --}}
                    <form id="reject-{{ $user->id }}" method="POST"
                          action="{{ route('commercial.requests.reject', $user) }}" style="display:none">
                        @csrf @method('DELETE')
                    </form>
                </div>
            @endforeach
        </div>
    @else
        <div class="req-empty">
            <i class="ti ti-circle-check"></i>
            <h3>Aucune demande en attente</h3>
            <p>Tous les comptes expéditeurs ont été traités.</p>
        </div>
    @endif
</div>

@endsection
