@extends('layouts.admin')

@section('title', 'Gestion API')
@section('page-title', 'API Wassili Route')
@section('page-subtitle', 'Monitoring des accès API, gestion des clés expéditeurs et journal des appels')

@section('content')
<style>
.adm-api-page{display:grid;gap:16px}
.adm-api-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.adm-kpi{background:#fff;border:1px solid #edf2f7;border-radius:16px;padding:14px 16px;display:flex;align-items:center;gap:12px}
.adm-kpi-icon{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;font-size:18px;flex-shrink:0}
.adm-kpi-icon.violet{background:#efeaff;color:#6c4cff}
.adm-kpi-icon.green{background:#ecfdf3;color:#16a34a}
.adm-kpi-icon.amber{background:#fffbeb;color:#f59e0b}
.adm-kpi-icon.red{background:#fff1f2;color:#ef4444}
.adm-kpi-icon.blue{background:#eff6ff;color:#3b82f6}
.adm-kpi-body span{display:block;font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em}
.adm-kpi-body strong{display:block;font-size:20px;font-weight:950;color:#101828;margin-top:2px;letter-spacing:-.03em}

.adm-api-grid{display:grid;grid-template-columns:1fr 340px;gap:16px;align-items:start}
.adm-card{background:#fff;border:1px solid #edf2f7;border-radius:18px;overflow:hidden}
.adm-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 18px;border-bottom:1px solid #f1f5f9}
.adm-card-head h3{font-size:13px;font-weight:900;color:#101828;letter-spacing:-.02em}
.adm-card-head p{font-size:10px;font-weight:600;color:#94a3b8;margin-top:2px}
.adm-card-body{padding:16px 18px}
.adm-filters{display:flex;gap:8px;flex-wrap:wrap;padding:12px 16px;border-bottom:1px solid #f1f5f9;background:#fafbfc}
.adm-input,.adm-select{min-height:34px;padding:0 10px;border:1px solid #e5e9f0;border-radius:9px;background:#fff;color:#101828;font-size:10.5px;font-weight:600;outline:0}
.adm-btn{min-height:34px;padding:0 12px;border-radius:9px;font-size:10.5px;font-weight:800;display:inline-flex;align-items:center;gap:6px;border:0;cursor:pointer}
.adm-btn.primary{background:#5f38f5;color:#fff}
.adm-btn.primary:hover{opacity:.9}
.adm-btn.sec{background:#fff;color:#344054;border:1px solid #e5e9f0}
.adm-btn.sec:hover{background:#f5f3ff}
.adm-btn.danger{background:#fff1f2;color:#dc2626;border:1px solid #fecaca}
.adm-btn.danger:hover{background:#fee2e2}
.adm-btn.sm{min-height:28px;padding:0 9px;font-size:9.5px;border-radius:7px}

/* Tables */
.adm-table-wrap{overflow-x:auto}
.adm-table{width:100%;border-collapse:separate;border-spacing:0}
.adm-table th{padding:9px 14px;background:#f8fafc;border-bottom:1px solid #edf2f7;text-align:left;font-size:9px;font-weight:900;color:#94a3b8;letter-spacing:.1em;text-transform:uppercase;white-space:nowrap}
.adm-table td{padding:11px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:10.8px;font-weight:600;color:#344054}
.adm-table tr:last-child td{border-bottom:none}
.adm-table tr:hover td{background:#fafaff}

/* Pills */
.adm-pill{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;font-size:9px;font-weight:900}
.adm-pill.active{background:#ecfdf3;color:#16a34a}
.adm-pill.inactive{background:#fff1f2;color:#ef4444}
.adm-pill.ok{background:#ecfdf3;color:#16a34a}
.adm-pill.err{background:#fff1f2;color:#ef4444}
.adm-pill.warn{background:#fffbeb;color:#f59e0b}

/* Shipper list */
.adm-shipper-row{display:flex;align-items:center;gap:10px;padding:11px 14px;border-bottom:1px solid #f1f5f9}
.adm-shipper-row:last-child{border-bottom:none}
.adm-shipper-av{width:34px;height:34px;border-radius:11px;background:#efeaff;color:#6c4cff;display:grid;place-items:center;font-size:12px;font-weight:900;flex-shrink:0}
.adm-shipper-name{font-size:11px;font-weight:800;color:#101828}
.adm-shipper-email{font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:1px}
.adm-shipper-actions{display:flex;gap:6px;flex-shrink:0;flex-wrap:wrap;margin-left:auto}

/* Key display */
.adm-key-display{font-family:ui-monospace,monospace;font-size:9.5px;color:#6c4cff;background:#efeaff;padding:3px 8px;border-radius:6px;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block}

/* Footer */
.adm-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 16px;border-top:1px solid #f1f5f9;font-size:10.5px;font-weight:700;color:#94a3b8}

@media(max-width:1200px){.adm-api-grid{grid-template-columns:1fr}.adm-api-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>

<div class="adm-api-page">

    {{-- Flash --}}
    @if(session('success'))
        <div style="padding:11px 15px;border-radius:13px;background:#ecfdf3;border:1px solid #bbf7d0;color:#16a34a;font-size:11px;font-weight:700;display:flex;align-items:center;gap:8px">
            <i class="ti ti-circle-check" style="font-size:16px"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="padding:11px 15px;border-radius:13px;background:#fff1f2;border:1px solid #fecaca;color:#dc2626;font-size:11px;font-weight:700;display:flex;align-items:center;gap:8px">
            <i class="ti ti-alert-circle" style="font-size:16px"></i>{{ session('error') }}
        </div>
    @endif

    {{-- KPIs --}}
    <div class="adm-api-kpis">
        <div class="adm-kpi">
            <div class="adm-kpi-icon violet"><i class="ti ti-api"></i></div>
            <div class="adm-kpi-body"><span>Appels total</span><strong>{{ number_format($stats['total_calls'],0,',',' ') }}</strong></div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon blue"><i class="ti ti-calendar-today"></i></div>
            <div class="adm-kpi-body"><span>Aujourd'hui</span><strong>{{ number_format($stats['today'],0,',',' ') }}</strong></div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon green"><i class="ti ti-users"></i></div>
            <div class="adm-kpi-body"><span>Expéditeurs actifs</span><strong>{{ $stats['active_shippers'] }}</strong></div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon amber"><i class="ti ti-calendar-stats"></i></div>
            <div class="adm-kpi-body"><span>Ce mois</span><strong>{{ number_format($stats['this_month'],0,',',' ') }}</strong></div>
        </div>
        <div class="adm-kpi">
            <div class="adm-kpi-icon red"><i class="ti ti-alert-triangle"></i></div>
            <div class="adm-kpi-body"><span>Erreurs</span><strong>{{ number_format($stats['errors'],0,',',' ') }}</strong></div>
        </div>
    </div>

    <div class="adm-api-grid">

        {{-- Journal des appels --}}
        <div>
            {{-- Filtres --}}
            <div class="adm-card">
                <div class="adm-filters">
                    <form method="GET" action="{{ route('admin.api.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;width:100%">
                        <input type="text" name="q" class="adm-input" value="{{ $q }}" placeholder="Endpoint, IP, expéditeur…" style="flex:1;min-width:140px">
                        <select name="shipper_id" class="adm-select" style="min-width:160px">
                            <option value="">Tous les expéditeurs</option>
                            @foreach($shippers as $s)
                                <option value="{{ $s->id }}" @selected($shipperId === $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                        <select name="status_code" class="adm-select">
                            <option value="">Tous statuts</option>
                            <option value="200" @selected($statusCode===200)>200 OK</option>
                            <option value="201" @selected($statusCode===201)>201 Created</option>
                            <option value="401" @selected($statusCode===401)>401 Unauthorized</option>
                            <option value="403" @selected($statusCode===403)>403 Forbidden</option>
                            <option value="404" @selected($statusCode===404)>404 Not Found</option>
                            <option value="422" @selected($statusCode===422)>422 Invalid</option>
                            <option value="500" @selected($statusCode===500)>500 Error</option>
                        </select>
                        <button class="adm-btn primary" type="submit"><i class="ti ti-filter"></i> Filtrer</button>
                        @if($q || $shipperId || $statusCode)
                            <a href="{{ route('admin.api.index') }}" class="adm-btn sec"><i class="ti ti-x"></i></a>
                        @endif
                    </form>
                </div>

                <div class="adm-card-head" style="border-top:1px solid #f1f5f9;border-bottom:1px solid #f1f5f9">
                    <div><h3>Journal des appels API</h3><p>{{ $logs->total() }} entrée(s)</p></div>
                </div>

                <div class="adm-table-wrap">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>Expéditeur</th>
                                <th>Endpoint</th>
                                <th>Statut</th>
                                <th>Durée</th>
                                <th>IP</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                <tr>
                                    <td>
                                        <div style="font-size:11px;font-weight:800;color:#101828">
                                            {{ $log->shipper?->name ?? ($log->user_id === 0 ? '⚠ Non authentifié' : 'ID '.$log->user_id) }}
                                        </div>
                                        @if($log->shipper?->email)
                                            <div style="font-size:9.5px;color:#94a3b8">{{ $log->shipper->email }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <code style="font-family:ui-monospace,monospace;font-size:9.5px;color:#6c4cff;background:#f5f3ff;padding:2px 6px;border-radius:5px">
                                            {{ Str::limit($log->endpoint, 35) }}
                                        </code>
                                    </td>
                                    <td>
                                        <span class="adm-pill {{ $log->status_code < 300 ? 'ok' : ($log->status_code < 500 ? 'warn' : 'err') }}">
                                            {{ $log->status_code }}
                                        </span>
                                    </td>
                                    <td>
                                        <span style="font-size:10px;color:#94a3b8">{{ $log->response_time_ms ? $log->response_time_ms.'ms' : '—' }}</span>
                                    </td>
                                    <td><span style="font-size:10px;font-family:ui-monospace,monospace;color:#64748b">{{ $log->ip_address ?? '—' }}</span></td>
                                    <td><span style="font-size:10px;color:#94a3b8;white-space:nowrap">{{ optional($log->created_at)->format('d/m/Y H:i:s') }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6">
                                    <div style="padding:28px;text-align:center;color:#94a3b8;font-size:11px;font-weight:700">
                                        <i class="ti ti-history" style="font-size:32px;color:#e5e9f0;display:block;margin-bottom:8px"></i>
                                        Aucun appel API enregistré.
                                    </div>
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="adm-footer">
                    <span>{{ $logs->firstItem()??0 }}–{{ $logs->lastItem()??0 }} sur {{ $logs->total() }}</span>
                    <div>{{ $logs->links() }}</div>
                </div>
            </div>
        </div>

        {{-- Expéditeurs API --}}
        <div>
            <div class="adm-card">
                <div class="adm-card-head">
                    <div><h3>Expéditeurs & clés API</h3><p>Gestion des accès par compte</p></div>
                </div>

                @if($shippers->isEmpty())
                    <div style="padding:24px;text-align:center;color:#94a3b8;font-size:11px;font-weight:700">Aucun expéditeur enregistré.</div>
                @else
                    @foreach($shippers as $s)
                        <div class="adm-shipper-row">
                            <div class="adm-shipper-av">{{ strtoupper(mb_substr($s->name,0,1)) }}</div>
                            <div style="min-width:0;flex:1">
                                <div class="adm-shipper-name">{{ $s->name }}</div>
                                <div class="adm-shipper-email">{{ $s->email }}</div>
                                <div style="margin-top:4px;display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                                    @if($s->api_key)
                                        <span class="adm-pill {{ $s->api_enabled ? 'active' : 'inactive' }}">
                                            {{ $s->api_enabled ? 'API active' : 'API off' }}
                                        </span>
                                        <span class="adm-key-display" title="{{ $s->api_key }}">
                                            {{ substr($s->api_key,0,10) }}…
                                        </span>
                                    @else
                                        <span class="adm-pill inactive">Pas de clé</span>
                                    @endif
                                    <span style="font-size:9px;color:#94a3b8">{{ $s->total_calls ?? 0 }} appels</span>
                                </div>
                            </div>
                            <div class="adm-shipper-actions">
                                {{-- Generate / Revoke --}}
                                <form method="POST" action="{{ route('admin.api.shippers.generate', $s) }}" style="margin:0">
                                    @csrf
                                    <button class="adm-btn sec sm" type="submit" title="{{ $s->api_key ? 'Régénérer' : 'Générer' }}">
                                        <i class="ti ti-refresh"></i>
                                    </button>
                                </form>
                                {{-- Toggle --}}
                                @if($s->api_key)
                                    <form method="POST" action="{{ route('admin.api.shippers.toggle', $s) }}" style="margin:0">
                                        @csrf
                                        <button class="adm-btn sm {{ $s->api_enabled ? 'danger' : 'sec' }}" type="submit"
                                                title="{{ $s->api_enabled ? 'Désactiver' : 'Activer' }}">
                                            <i class="ti {{ $s->api_enabled ? 'ti-player-pause' : 'ti-player-play' }}"></i>
                                        </button>
                                    </form>
                                    {{-- Revoke --}}
                                    <form method="POST" action="{{ route('admin.api.shippers.revoke', $s) }}" style="margin:0">
                                        @csrf
                                        <button class="adm-btn danger sm" type="submit" title="Révoquer la clé">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- Base URL info --}}
            <div class="adm-card">
                <div class="adm-card-head"><div><h3>Endpoints disponibles</h3></div></div>
                <div class="adm-card-body">
                    <div style="display:grid;gap:6px">
                        @foreach([
                            ['POST', '/api/v1/pickups', 'Créer un pickup'],
                            ['POST', '/api/v1/pickups/{t}/status', 'Statut d\'un pickup'],
                            ['POST', '/api/v1/pickups/statuses', 'Statuts en masse'],
                            ['POST', '/api/v1/track', 'Suivi public'],
                            ['GET',  '/api/v1/zones', 'Zones disponibles'],
                            ['POST', '/api/v1/profile', 'Profil expéditeur'],
                        ] as [$m, $path, $desc])
                            <div style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:9px;background:#f9fafb;border:1px solid #f1f5f9">
                                <span style="display:inline-flex;align-items:center;min-height:20px;padding:0 7px;border-radius:5px;font-size:8.5px;font-weight:900;font-family:ui-monospace,monospace;background:{{ $m==='GET'?'#ecfdf3':'#eff6ff' }};color:{{ $m==='GET'?'#16a34a':'#3b82f6' }};flex-shrink:0">{{ $m }}</span>
                                <code style="font-family:ui-monospace,monospace;font-size:9.5px;color:#6c4cff;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $path }}</code>
                                <span style="font-size:9.5px;font-weight:600;color:#94a3b8;white-space:nowrap">{{ $desc }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
