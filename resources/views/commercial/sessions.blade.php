@extends('layouts.commercial')
@section('title','Historique des accès')
@section('page-title','Historique des accès')
@section('page-subtitle','Traçabilité complète des consultations et modifications des comptes expéditeurs.')

@push('styles')
<style>
:root{--cm:#6366f1}
.ses-filters{background:#fff;border:1px solid #e8edf5;border-radius:14px;padding:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end}
.ses-field{display:grid;gap:5px;min-width:130px}
.ses-field label{font-size:11px;font-weight:800;color:#64748b}
.ses-input,.ses-select{height:38px;padding:0 12px;border:1px solid #e2e8f0;border-radius:10px;font-size:12px;font-weight:700;color:#1e293b;background:#f8fafc;outline:none;font-family:inherit;width:100%;box-sizing:border-box}
.ses-input:focus,.ses-select:focus{border-color:var(--cm);background:#fff}
.ses-card{background:#fff;border:1px solid #e8edf5;border-radius:18px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.ses-card-head{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between}
.ses-card-head h3{font-size:15px;font-weight:800;color:#1e293b;margin:0}
.ses-table{width:100%;min-width:700px;border-collapse:collapse;font-size:12px}
.ses-table th{padding:10px 16px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.ses-table td{padding:13px 16px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.ses-table tr:last-child td{border-bottom:none}
.ses-table tr:hover td{background:#fafafe}
.ses-type{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:8px;font-size:11px;font-weight:800}
.t-view{background:#eef2ff;color:#4f46e5}
.t-edit{background:#fff7ed;color:#ea580c}
.t-accept{background:#f0fdf4;color:#16a34a}
.t-reject{background:#fef2f2;color:#dc2626}
.t-commercial{background:#f5f3ff;color:#7c3aed}
.ses-footer{padding:14px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:12px;font-weight:700;color:#64748b;border-top:1px solid #f1f5f9}
.ses-empty{padding:48px;text-align:center;color:#94a3b8;font-size:13px;font-weight:700}
.ses-empty i{font-size:40px;display:block;margin-bottom:10px;opacity:.4}
</style>
@endpush

@section('content')
@php
    $f = $filters ?? [];
    $typeConfig = [
        'shipper_view'     => ['label' => 'Consultation admin',   'cls' => 't-view',       'icon' => 'ti-eye'],
        'shipper_edit_view'=> ['label' => 'Ouverture édition',    'cls' => 't-edit',       'icon' => 'ti-edit'],
        'commercial_view'  => ['label' => 'Consultation commercial','cls'=> 't-commercial', 'icon' => 'ti-briefcase'],
        'commercial_accept'=> ['label' => 'Compte activé',        'cls' => 't-accept',     'icon' => 'ti-check'],
        'commercial_reject'=> ['label' => 'Demande refusée',      'cls' => 't-reject',     'icon' => 'ti-x'],
    ];
@endphp

{{-- Filtres --}}
<form method="GET" action="{{ route('commercial.sessions') }}" class="ses-filters">
    <div class="ses-field" style="flex:2;min-width:180px">
        <label>Recherche</label>
        <input type="text" name="search" value="{{ $f['search'] ?? '' }}" class="ses-input" placeholder="Nom expéditeur ou acteur...">
    </div>
    <div class="ses-field">
        <label>Type d'action</label>
        <select name="type" class="ses-select">
            <option value="">Toutes les actions</option>
            @foreach($typeConfig as $key => $cfg)
                <option value="{{ $key }}" {{ ($f['type'] ?? '') === $key ? 'selected' : '' }}>{{ $cfg['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="ses-field"><label>Du</label><input type="date" name="date_from" value="{{ $f['dateFrom'] ?? '' }}" class="ses-input"></div>
    <div class="ses-field"><label>Au</label><input type="date" name="date_to" value="{{ $f['dateTo'] ?? '' }}" class="ses-input"></div>
    <div style="display:flex;gap:8px;align-items:flex-end">
        <button type="submit" style="min-height:38px;padding:0 16px;border-radius:10px;border:none;background:var(--cm);color:#fff;font-size:12px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:6px">
            <i class="ti ti-filter"></i> Filtrer
        </button>
        @if(array_filter($f))
            <a href="{{ route('commercial.sessions') }}" style="min-height:38px;padding:0 14px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:12px;font-weight:800;display:flex;align-items:center;text-decoration:none"><i class="ti ti-x"></i></a>
        @endif
    </div>
</form>

{{-- Table --}}
<div class="ses-card">
    <div class="ses-card-head">
        <h3><i class="ti ti-history" style="color:var(--cm)"></i> Journal d'activité</h3>
        <span style="font-size:12px;font-weight:800;color:#94a3b8">{{ $logs->total() }} entrée(s)</span>
    </div>

    @if($logs->isNotEmpty())
        <div style="overflow-x:auto">
            <table class="ses-table">
                <thead>
                    <tr>
                        <th>Date / Heure</th>
                        <th>Action</th>
                        <th>Expéditeur concerné</th>
                        <th>Effectué par</th>
                        <th>Détail</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        @php
                            $cfg = $typeConfig[$log->type] ?? ['label' => $log->type, 'cls' => 't-view', 'icon' => 'ti-dot'];
                        @endphp
                        <tr>
                            <td style="white-space:nowrap;color:#64748b;font-size:11px;font-weight:700">
                                <strong style="display:block;font-size:12px;font-weight:800;color:#334155">{{ optional($log->created_at)->format('d/m/Y') }}</strong>
                                {{ optional($log->created_at)->format('H:i:s') }}
                            </td>
                            <td>
                                <span class="ses-type {{ $cfg['cls'] }}">
                                    <i class="ti {{ $cfg['icon'] }}"></i>
                                    {{ $cfg['label'] }}
                                </span>
                            </td>
                            <td>
                                @if($log->driver)
                                    <a href="{{ route('commercial.shippers.show', $log->driver_id) }}"
                                       style="font-weight:800;color:var(--cm);text-decoration:none">
                                        {{ $log->driver->name }}
                                    </a>
                                    <div style="font-size:11px;color:#94a3b8;font-weight:700">{{ $log->driver->email }}</div>
                                @else
                                    <span style="color:#94a3b8">—</span>
                                @endif
                            </td>
                            <td>
                                @if($log->actor)
                                    <strong style="font-weight:800;color:#1e293b">{{ $log->actor->name }}</strong>
                                    <div style="font-size:11px;color:#94a3b8;font-weight:700">{{ $log->actor->role }}</div>
                                @else
                                    <span style="color:#94a3b8">Système</span>
                                @endif
                            </td>
                            <td style="max-width:250px">
                                <span style="font-size:12px;font-weight:700;color:#475569">{{ $log->description }}</span>
                            </td>
                            <td style="font-size:11px;color:#94a3b8;font-weight:700">
                                {{ ($log->context['ip'] ?? '—') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="ses-footer">
            <span>{{ $logs->firstItem() }}–{{ $logs->lastItem() }} sur {{ $logs->total() }}</span>
            <div>{{ $logs->withQueryString()->links() }}</div>
        </div>
    @else
        <div class="ses-empty">
            <i class="ti ti-history"></i>
            <p>Aucun historique d'accès enregistré</p>
        </div>
    @endif
</div>

@endsection
