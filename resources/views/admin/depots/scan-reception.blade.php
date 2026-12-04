@extends($layoutName ?? 'layouts.admin')

@section('title', 'Scan réception dépôt')
@section('page-title', 'Scan réception dépôt')
@section('page-subtitle', 'Scanner les colis arrivés dans ce dépôt')

@section('content')
<style>
.scan-page{display:grid;gap:16px}
.scan-card{background:#fff;border:1px solid #e6edf5;border-radius:22px;box-shadow:0 16px 34px rgba(7,20,47,.05);overflow:hidden}
.scan-head{padding:18px 20px;border-bottom:1px solid #edf2f7}
.scan-head h2{font-size:22px;font-weight:950;color:#07142f;margin:0}
.scan-head p{margin-top:4px;color:#667085;font-size:13px;font-weight:700}
.scan-body{padding:20px;display:grid;gap:14px}
.scan-input{width:100%;height:58px;border:2px solid #dfe7f1;border-radius:16px;padding:0 16px;font-size:18px;font-weight:850;outline:none;background:#f8fafc}
.scan-input:focus{border-color:#0d9488;background:#fff;box-shadow:0 0 0 4px rgba(13,148,136,.12)}
.scan-btn{height:50px;border:0;border-radius:15px;background:#0f766e;color:#fff;font-size:15px;font-weight:950;cursor:pointer}
.scan-table{width:100%;border-collapse:collapse;min-width:760px}
.scan-table th{background:#f8fafc;color:#475467;font-size:11px;text-transform:uppercase;padding:11px;text-align:left}
.scan-table td{border-top:1px solid #edf2f7;padding:11px;color:#334155;font-size:12px}
.scan-alert{padding:12px 14px;border-radius:14px;font-size:13px;font-weight:850}
.scan-alert.ok{background:#ecfdf3;color:#166534;border:1px solid #86efac}
.scan-alert.err{background:#fff1f2;color:#be123c;border:1px solid #fecdd3}
</style>

<div class="scan-page">
    @if(session('success'))<div class="scan-alert ok">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="scan-alert err">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="scan-alert err">{{ $errors->first() }}</div>@endif

    <div class="scan-card">
        <div class="scan-head">
            <h2>Scan réception dépôt</h2>
            <p>Dépôt : {{ $selectedDepot?->name ?? 'Non attribué' }}</p>
        </div>
        <div class="scan-body">
            <form method="POST" action="{{ route('admin.depot.scan-reception.store', $selectedDepot?->id ? ['depot_id' => $selectedDepot->id] : []) }}" id="scanReceptionForm">
                @csrf
                <div data-izo-scan-wrap style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                    <input class="scan-input" name="scan_value" placeholder="Scanner ou saisir code-barres colis" autofocus autocomplete="off"
                        data-izo-scan data-izo-scan-autosubmit="true" data-izo-scan-refocus="true"
                        style="flex:1;min-width:0">
                    {{-- Bouton caméra injecté par IzoScan --}}
                </div>
                <button class="scan-btn" type="submit" style="margin-top:12px;width:100%">Valider réception</button>
            </form>
        </div>
    </div>

    <div class="scan-card">
        <div class="scan-head">
            <h2>Scans du jour</h2>
            <p>{{ $recentScans->count() }} colis scanné(s)</p>
        </div>
        <div style="overflow:auto">
            <table class="scan-table">
                <thead><tr><th>Heure</th><th>Commande</th><th>Client</th><th>Ville</th><th>Statut</th></tr></thead>
                <tbody>
                @forelse($recentScans as $scan)
                    <tr>
                        <td>{{ $scan->created_at?->format('H:i') }}</td>
                        <td>#CMD-{{ str_pad((string) $scan->order_id, 4, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $scan->order?->client_name ?? '-' }}</td>
                        <td>{{ $scan->order?->city ?? '-' }}</td>
                        <td>{{ $scan->order?->order_status ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Aucun scan aujourd'hui.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@include('admin.transfers._scan_sounds')
@endsection
