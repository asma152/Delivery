@extends($layoutName ?? 'layouts.depot')

@section('title', 'Scan retours livreurs')
@section('page-title', 'Scan retours livreurs')
@section('page-subtitle', 'Scanner et classer les colis retournés par les livreurs')

@section('content')
<style>
.ret-page{display:grid;gap:16px}
.ret-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;box-shadow:0 2px 16px rgba(0,0,0,.06);overflow:hidden}
.ret-head{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:8px}
.ret-head h2{font-size:16px;font-weight:800;color:#1e293b;margin:0}
.ret-head p{font-size:12px;color:#64748b;font-weight:600;margin:0}
.ret-body{padding:22px;display:grid;gap:14px}

/* Scan input */
.ret-scan-input{
    width:100%;height:60px;border:2px solid #e2e8f0;border-radius:14px;
    padding:0 16px;font-size:18px;font-weight:700;color:#1e293b;
    background:#f8fafc;font-family:inherit;
    transition:border-color .2s,box-shadow .2s;
}
.ret-scan-input:focus{outline:none;border-color:#f97316;background:#fff;box-shadow:0 0 0 4px rgba(249,115,22,.12)}

/* Type classification */
.ret-type-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
@media(max-width:500px){.ret-type-grid{grid-template-columns:1fr}}
.ret-type-btn{
    position:relative;cursor:pointer;
    border:2px solid #e2e8f0;border-radius:12px;
    padding:10px 12px;display:flex;align-items:center;gap:8px;
    font-size:12px;font-weight:800;color:#475569;
    background:#fff;transition:all .15s;
    user-select:none;
}
.ret-type-btn:has(input:checked){border-color:currentColor}
.ret-type-btn.depot:has(input:checked){background:#eff6ff;border-color:#3b82f6;color:#1d4ed8}
.ret-type-btn.final:has(input:checked){background:#fff1f2;border-color:#ef4444;color:#b91c1c}
.ret-type-btn.dated:has(input:checked){background:#fff7ed;border-color:#f97316;color:#c2410c}
.ret-type-btn input[type=radio]{position:absolute;opacity:0;width:0;height:0}
.ret-type-icon{font-size:18px;flex-shrink:0}

/* Date input */
.ret-date-wrap{display:none;animation:retFadeIn .2s ease}
.ret-date-wrap.show{display:block}
@keyframes retFadeIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:none}}
.ret-date-input{
    width:100%;height:44px;border:2px solid #f97316;border-radius:11px;
    padding:0 12px;font-size:14px;font-weight:700;color:#1e293b;
    background:#fff7ed;font-family:inherit;
}
.ret-date-input:focus{outline:none;box-shadow:0 0 0 3px rgba(249,115,22,.2)}

/* Submit button */
.ret-submit{
    width:100%;height:52px;border:none;border-radius:13px;
    background:linear-gradient(135deg,#f97316,#ea580c);
    color:#fff;font-size:15px;font-weight:800;cursor:pointer;
    display:flex;align-items:center;justify-content:center;gap:8px;
    font-family:inherit;transition:opacity .15s,transform .12s;
}
.ret-submit:hover{opacity:.92;transform:translateY(-1px)}
.ret-submit:active{transform:none}

/* Alerts */
.ret-alert{padding:12px 16px;border-radius:12px;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px}
.ret-alert.ok{background:#ecfdf3;border:1px solid #86efac;color:#166534}
.ret-alert.err{background:#fff1f2;border:1px solid #fecaca;color:#dc2626}

/* Table */
.ret-table-wrap{overflow-x:auto}
.ret-table{width:100%;border-collapse:collapse;font-size:12px}
.ret-table th{padding:9px 14px;text-align:left;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;background:#f8fafc;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.ret-table td{padding:11px 14px;border-bottom:1px solid #f8fafc;color:#334155;vertical-align:middle}
.ret-table tr:last-child td{border-bottom:none}
.ret-table tr:hover td{background:#fafbff}

/* Badges */
.ret-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:20px;font-size:10px;font-weight:800;white-space:nowrap}
.ret-badge.depot{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe}
.ret-badge.final{background:#fff1f2;color:#b91c1c;border:1px solid #fecaca}
.ret-badge.dated{background:#fff7ed;color:#c2410c;border:1px solid #fed7aa}
.ret-badge.received{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
</style>

<div class="ret-page">
    @if(session('success'))<div class="ret-alert ok"><i class="ti ti-circle-check"></i> {{ session('success') }}</div>@endif
    @if(session('error'))<div class="ret-alert err"><i class="ti ti-alert-circle"></i> {{ session('error') }}</div>@endif
    @if($errors->any())<div class="ret-alert err"><i class="ti ti-alert-circle"></i> {{ $errors->first() }}</div>@endif

    {{-- ── Formulaire scan + classification ─────────────────────────── --}}
    <div class="ret-card">
        <div class="ret-head">
            <div>
                <h2><i class="ti ti-scan" style="color:#f97316;margin-right:6px"></i>Scanner un retour</h2>
                <p>Dépôt : {{ $selectedDepot?->name ?? 'Non attribué' }}</p>
            </div>
            <span style="background:#fff7ed;border:1px solid #fed7aa;color:#c2410c;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:800">
                {{ $recentScans->count() }} aujourd'hui
            </span>
        </div>
        <div class="ret-body">
            <form method="POST"
                  action="{{ route('admin.depot.returns-driver-scan.store', $selectedDepot?->id ? ['depot_id' => $selectedDepot->id] : []) }}"
                  id="retScanForm" autocomplete="off">
                @csrf

                {{-- Scan code-barres --}}
                <div>
                    <label style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px">
                        Code-barres colis
                    </label>
                    <div data-izo-scan-wrap style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                        <input class="ret-scan-input" name="scan_value" id="retScanInput"
                            placeholder="Scanner ou saisir le code-barres..."
                            autofocus autocomplete="off"
                            data-izo-scan
                            data-izo-scan-autosubmit="false"
                            data-izo-scan-refocus="false"
                            style="flex:1;min-width:0">
                        {{-- Bouton caméra injecté par IzoScan --}}
                    </div>
                </div>

                {{-- Classification retour --}}
                <div>
                    <label style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:8px">
                        Type de retour
                    </label>
                    <div class="ret-type-grid">

                        <label class="ret-type-btn depot">
                            <input type="radio" name="return_type" value="depot" checked
                                   onchange="onReturnTypeChange(this.value)">
                            <span class="ret-type-icon">🔄</span>
                            <span>Retour dépôt<br><small style="font-weight:600;font-size:10px">Sera re-tenté</small></span>
                        </label>

                        <label class="ret-type-btn final">
                            <input type="radio" name="return_type" value="final"
                                   onchange="onReturnTypeChange(this.value)">
                            <span class="ret-type-icon">🔴</span>
                            <span>Retour définitif<br><small style="font-weight:600;font-size:10px">Classé final</small></span>
                        </label>

                        <label class="ret-type-btn dated">
                            <input type="radio" name="return_type" value="dated"
                                   onchange="onReturnTypeChange(this.value)">
                            <span class="ret-type-icon">📅</span>
                            <span>Retour daté<br><small style="font-weight:600;font-size:10px">Date fixée</small></span>
                        </label>

                    </div>
                </div>

                {{-- Date (visible uniquement si "dated") --}}
                <div class="ret-date-wrap" id="retDateWrap">
                    <label style="font-size:11px;font-weight:800;color:#c2410c;text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:6px">
                        Date de re-livraison prévue (max 7 jours)
                    </label>
                    <input type="date" name="return_date" id="retDateInput" class="ret-date-input"
                           min="{{ now()->toDateString() }}"
                           max="{{ now()->addWeek()->toDateString() }}"
                           placeholder="Sélectionner une date">
                </div>

                <button type="submit" class="ret-submit">
                    <i class="ti ti-check" style="font-size:18px"></i> Valider le retour
                </button>
            </form>
        </div>
    </div>

    {{-- ── Historique du jour ─────────────────────────────────────────── --}}
    <div class="ret-card">
        <div class="ret-head">
            <h2><i class="ti ti-history" style="color:#64748b;margin-right:6px"></i>Retours scannés aujourd'hui</h2>
            <p>{{ $recentScans->count() }} colis traité(s)</p>
        </div>

        @if($recentScans->isEmpty())
            <div style="padding:40px 24px;text-align:center;color:#94a3b8">
                <i class="ti ti-package-off" style="font-size:40px;display:block;margin-bottom:10px;opacity:.4"></i>
                <p style="font-size:13px;font-weight:700;margin:0">Aucun retour scanné aujourd'hui</p>
            </div>
        @else
            <div class="ret-table-wrap">
                <table class="ret-table">
                    <thead>
                        <tr>
                            <th>Heure</th>
                            <th>Commande</th>
                            <th>Client</th>
                            <th>Ville</th>
                            <th>Type retour</th>
                            <th>Détail</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($recentScans as $scan)
                        @php
                            $orderStatus = $scan->order?->order_status ?? '';
                            $subStatus   = $scan->order?->sub_status ?? '';
                            $isDefinitif = str_contains(mb_strtolower((string) $orderStatus), 'final')
                                        || str_contains(mb_strtolower((string) $subStatus), 'définitif');
                            $isDated     = str_contains(mb_strtolower((string) $subStatus), 'reporté daté')
                                        || str_contains(mb_strtolower((string) $subStatus), 'retour daté');
                            $badgeClass  = $isDefinitif ? 'final' : ($isDated ? 'dated' : 'depot');
                            $badgeLabel  = $isDefinitif ? 'Définitif' : ($isDated ? 'Daté' : 'Dépôt');
                            $badgeIcon   = $isDefinitif ? '🔴' : ($isDated ? '📅' : '🔄');
                        @endphp
                        <tr>
                            <td style="color:#94a3b8;font-size:11px">{{ $scan->created_at?->format('H:i') }}</td>
                            <td><strong style="color:#4f46e5">#CMD-{{ str_pad((string) $scan->order_id, 4, '0', STR_PAD_LEFT) }}</strong></td>
                            <td>{{ $scan->order?->client_name ?? '—' }}</td>
                            <td>{{ $scan->order?->city ?? '—' }}</td>
                            <td>
                                <span class="ret-badge {{ $badgeClass }}">
                                    {{ $badgeIcon }} {{ $badgeLabel }}
                                </span>
                            </td>
                            <td style="color:#64748b;font-size:11px;max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                {{ $subStatus ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;padding:20px;color:#94a3b8">Aucun retour.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<script>
function onReturnTypeChange(type) {
    const wrap  = document.getElementById('retDateWrap');
    const input = document.getElementById('retDateInput');
    if (!wrap || !input) return;
    const show = type === 'dated';
    wrap.classList.toggle('show', show);
    input.required = show;
    if (!show) input.value = '';
}
</script>
@include('admin.transfers._scan_sounds')
@endsection
