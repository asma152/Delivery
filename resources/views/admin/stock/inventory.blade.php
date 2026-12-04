@extends($layoutName)
@section('title','Inventaire — Anomalies')
@section('page-title','Inventaire colis')
@section('page-subtitle','Marquage des anomalies : perdu, endommage, en investigation')
@section('content')

<style>
.inv-page{display:grid;gap:16px}
.inv-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden}
.inv-card-body{padding:20px}
.inv-scan-zone{border:2px dashed #c4b5fd;border-radius:14px;padding:24px;background:linear-gradient(135deg,#faf8ff,#f5f3ff);text-align:center}
.inv-scan-zone h3{font-size:16px;font-weight:900;color:#4c1d95;margin:0 0 4px}
.inv-scan-zone p{font-size:12px;color:#7c3aed;margin:0 0 16px;font-weight:600}
.inv-field{width:100%;min-height:44px;border:2px solid #c4b5fd;border-radius:10px;padding:0 14px;font-size:14px;font-weight:700;outline:none;transition:border .15s}
.inv-field:focus{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.12)}
.inv-select{width:100%;min-height:44px;border:1.5px solid #d1d5db;border-radius:10px;padding:0 12px;font-size:13px;font-weight:700;background:#fff;outline:none}
.inv-btn{min-height:44px;padding:0 20px;border-radius:10px;border:none;background:#6d28d9;color:#fff;font-size:13px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:7px}
.inv-btn:hover{background:#5b21b6}
.inv-btn.secondary{background:#f3f4f6;color:#374151;border:1.5px solid #d1d5db}
.inv-btn.secondary:hover{background:#e5e7eb}

.inv-status-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:900}
.inv-status-pill.reste_expedier{background:#fef3c7;color:#92400e;border:1px solid #f59e0b}
.inv-status-pill.perdu{background:#fee2e2;color:#7f1d1d}
.inv-status-pill.endommage{background:#fff7ed;color:#92400e}
.inv-status-pill.investigation{background:#fffbeb;color:#78350f}
.inv-status-pill.autre{background:#f3f4f6;color:#374151}

.inv-table{width:100%;border-collapse:collapse}
.inv-table th{background:#f8fafc;padding:10px 12px;border-bottom:1.5px solid #e2e8f0;font-size:11px;font-weight:900;text-align:left;color:#475569;text-transform:uppercase;letter-spacing:.05em}
.inv-table td{padding:12px;border-bottom:1px solid #f1f5f9;font-size:13px;font-weight:600;vertical-align:middle}
.inv-table tr:last-child td{border-bottom:none}
.inv-table tr:hover td{background:#faf9ff}
.inv-form-inline{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
</style>

<div class="inv-page">

    {{-- SESSION FLASH --}}
    @if(session('success'))
        <div style="padding:12px 16px;background:#d1fae5;border:1px solid #6ee7b7;border-radius:10px;color:#065f46;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px">
            <i class="ti ti-circle-check" style="font-size:18px"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="padding:12px 16px;background:#fee2e2;border:1px solid #fca5a5;border-radius:10px;color:#7f1d1d;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px">
            <i class="ti ti-alert-circle" style="font-size:18px"></i> {{ session('error') }}
        </div>
    @endif

    {{-- ZONE SCAN --}}
    <div class="inv-card"><div class="inv-card-body">
        <div class="inv-scan-zone">
            <i class="ti ti-scan" style="font-size:32px;color:#7c3aed;display:block;margin-bottom:8px"></i>
            <h3>Scanner un colis</h3>
            <p>Entrez le code barre ou l'ID de commande, puis selectionnez le type d'anomalie</p>
            <form method="POST" action="{{ route('admin.stock.inventory.scan') }}">
                @csrf
                <div class="inv-scan-grid">
                    <div>
                        <label style="font-size:11px;font-weight:800;color:#6d28d9;display:block;margin-bottom:4px">CODE COLIS / ID</label>
                        <div data-izo-scan-wrap style="display:flex;gap:6px;align-items:center">
                            <input class="inv-field" name="scanned_value" placeholder="Ex: 12345 ou barcode"
                                   autofocus required
                                   data-izo-scan
                                   data-izo-scan-autosubmit="false"
                                   data-izo-scan-refocus="false"
                                   style="flex:1">
                            {{-- Bouton caméra auto-injecté par IzoScan --}}
                        </div>
                    </div>
                    <div>
                        <label style="font-size:11px;font-weight:800;color:#6d28d9;display:block;margin-bottom:4px">TYPE ANOMALIE</label>
                        <select class="inv-select" name="inventory_status" required>
                            <option value="reste_expedier">🟡 Reste à expédier</option>
                            <option value="perdu">🔴 Perdu</option>
                            <option value="endommage">🟠 Endommagé</option>
                            <option value="investigation">🔍 En investigation</option>
                            <option value="autre">⚪ Autre</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:11px;font-weight:800;color:#6d28d9;display:block;margin-bottom:4px">NOTE (optionnel)</label>
                        <input class="inv-field" name="inventory_notes" placeholder="Contexte...">
                    </div>
                    <div style="display:flex;align-items:flex-end">
                        <button class="inv-btn" type="submit"><i class="ti ti-tag"></i> Marquer</button>
                    </div>
                </div>
            </form>
        </div>
    </div></div>

    {{-- FILTRES --}}
    <div class="inv-card"><div class="inv-card-body">
        <form class="inv-form-inline" method="GET" action="{{ route('admin.stock.inventory') }}">
            <input class="inv-field" style="max-width:260px" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Recherche client, code, ID...">
            @php
                $invFilterLabels = [
                    'reste_expedier' => '🟡 Reste à expédier',
                    'perdu'          => '🔴 Perdu',
                    'endommage'      => '🟠 Endommagé',
                    'investigation'  => '🔍 Investigation',
                    'autre'          => '⚪ Autre',
                ];
            @endphp
            <select class="inv-select" style="max-width:220px" name="inv_status">
                <option value="">Tous les statuts</option>
                @foreach($inventoryStatusOptions as $opt)
                    <option value="{{ $opt }}" @selected(($filters['inv_status'] ?? '') === $opt)>
                        {{ $invFilterLabels[$opt] ?? ucfirst($opt) }}
                    </option>
                @endforeach
            </select>
            <button class="inv-btn secondary" type="submit"><i class="ti ti-search"></i> Filtrer</button>
            <a href="{{ route('admin.stock.inventory') }}" class="inv-btn secondary" style="text-decoration:none"><i class="ti ti-x"></i> Reset</a>
            <span style="font-size:12px;color:#64748b;font-weight:700;margin-left:auto">{{ $anomalies->total() }} anomalie(s)</span>
        </form>
    </div></div>

    {{-- TABLEAU --}}
    <div class="inv-card">
        <div class="inv-table-wrap" style="overflow-x:auto;-webkit-overflow-scrolling:touch">
            <table class="inv-table" style="min-width:700px">
                <thead>
                    <tr>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Ville</th>
                        <th>Code barre</th>
                        <th>Statut anomalie</th>
                        <th>Note</th>
                        <th>Signale le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($anomalies as $order)
                    <tr>
                        <td><span style="font-weight:900;color:#4c1d95">#CMD-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</span></td>
                        <td>{{ $order->client_name }}</td>
                        <td>{{ $order->city }}</td>
                        <td><span style="font-family:monospace;font-size:12px">{{ $order->external_barcode ?: '-' }}</span></td>
                        <td>
                            @php
                                $invLabels = [
                                    'reste_expedier' => '🟡 Reste à expédier',
                                    'perdu'          => '🔴 Perdu',
                                    'endommage'      => '🟠 Endommagé',
                                    'investigation'  => '🔍 Investigation',
                                    'autre'          => '⚪ Autre',
                                ];
                            @endphp
                            <span class="inv-status-pill {{ $order->inventory_status }}">
                                {{ $invLabels[$order->inventory_status] ?? ucfirst($order->inventory_status ?? '—') }}
                            </span>
                        </td>
                        <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#6b7280">{{ $order->inventory_notes ?: '-' }}</td>
                        <td style="white-space:nowrap;color:#6b7280">{{ optional($order->inventory_updated_at)->format('d/m/Y H:i') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.stock.inventory.update') }}" style="display:flex;gap:6px;align-items:center">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                <select class="inv-select" name="inventory_status" style="min-height:32px;font-size:11px;max-width:150px">
                                    <option value="reste_expedier" @selected($order->inventory_status==='reste_expedier')>🟡 Reste à expédier</option>
                                    <option value="perdu" @selected($order->inventory_status==='perdu')>🔴 Perdu</option>
                                    <option value="endommage" @selected($order->inventory_status==='endommage')>🟠 Endommagé</option>
                                    <option value="investigation" @selected($order->inventory_status==='investigation')>🔍 Investigation</option>
                                    <option value="autre" @selected($order->inventory_status==='autre')>⚪ Autre</option>
                                    <option value="resolu">✅ Résolu</option>
                                </select>
                                <button class="inv-btn" style="min-height:32px;padding:0 10px;font-size:11px" type="submit">Mettre a jour</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="padding:28px;text-align:center;color:#9ca3af;font-size:13px;font-weight:700">
                        <i class="ti ti-package-off" style="font-size:24px;display:block;margin-bottom:6px"></i>
                        Aucune anomalie enregistree.
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:12px 16px">{{ $anomalies->links() }}</div>
    </div>

</div>
@endsection
