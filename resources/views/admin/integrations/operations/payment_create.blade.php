@extends('layouts.admin')

@section('title', 'Confirmation paiement')

@section('content')
@include('admin.integrations._style')

<style>
.pay-create-page{display:grid;gap:18px;max-width:100%;overflow:hidden}
.pay-create-hero{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;padding:22px;border:1px solid #e2e8f0;border-radius:26px;background:linear-gradient(135deg,#fff,#f8fafc);box-shadow:0 18px 42px rgba(15,23,42,.06)}
.pay-create-title{display:grid;gap:8px}
.pay-create-line{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.pay-create-badge{background:#0f172a;color:#fff;border-radius:999px;padding:8px 14px;font-size:12px;font-weight:950;text-transform:uppercase}
.pay-create-title h1{font-size:30px;font-weight:950;color:#020617;letter-spacing:-.04em;line-height:1.1}
.pay-create-title p{color:#64748b;font-size:13px;font-weight:800}
.pay-back{height:40px;padding:0 14px;border-radius:12px;border:1px solid #dbe4ef;background:#fff;color:#0f172a;text-decoration:none;display:inline-flex;align-items:center;font-weight:900}
.pay-kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.pay-kpi{background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:18px;box-shadow:0 12px 28px rgba(15,23,42,.04)}
.pay-kpi span{display:block;color:#64748b;font-size:13px;font-weight:900}
.pay-kpi strong{display:block;margin-top:10px;font-size:28px;font-weight:950;color:#020617}
.pay-upload-card{background:#fff;border:1px solid #e2e8f0;border-radius:22px;padding:18px;box-shadow:0 14px 34px rgba(15,23,42,.05)}
.pay-upload-grid{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:center}
.pay-upload-box{min-height:112px;border:2px dashed #cbd5e1;border-radius:18px;background:#fbfdff;display:flex;align-items:center;justify-content:center;text-align:center;padding:18px}
.pay-upload-box strong{display:block;color:#0f172a;font-size:15px;font-weight:950}
.pay-upload-box span{display:block;color:#64748b;font-size:12px;font-weight:800;margin-top:5px}
.pay-file{margin-top:12px;max-width:100%}
.pay-file::file-selector-button{height:38px;border:1px solid #dbe4ef;border-radius:11px;background:#fff;padding:0 14px;font-weight:900;cursor:pointer}
.pay-submit{height:44px;padding:0 18px;border:0;border-radius:14px;background:#0f172a;color:#fff;font-weight:950;cursor:pointer;white-space:nowrap}
.pay-orders-card{background:#fff;border:1px solid #e2e8f0;border-radius:22px;padding:18px;box-shadow:0 14px 34px rgba(15,23,42,.05);overflow:hidden}
.pay-section-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap;margin-bottom:14px}
.pay-section-head h2{font-size:24px;font-weight:950;color:#020617;letter-spacing:-.03em}
.pay-section-head p{margin-top:4px;color:#64748b;font-size:13px;font-weight:800}
.pay-count{background:#f4f0ff;color:#4c1d95;border-radius:999px;padding:8px 13px;font-size:12px;font-weight:950}
.pay-table-wrap{border:1px solid #e2e8f0;border-radius:16px;overflow:auto}
.pay-table{width:100%;min-width:980px;border-collapse:collapse;background:#fff}
.pay-table th{background:#f8fafc;color:#334155;text-align:left;font-size:12px;font-weight:950;padding:13px;border-bottom:1px solid #e2e8f0;white-space:nowrap}
.pay-table td{padding:14px 13px;border-bottom:1px solid #edf2f7;vertical-align:middle;font-size:13px}
.pay-table tr:last-child td{border-bottom:0}
.pay-id strong{display:block;color:#020617;font-size:14px;font-weight:950}
.pay-id span,.pay-client span,.pay-city span{display:block;color:#64748b;font-size:12px;font-weight:750;margin-top:3px}
.pay-client strong,.pay-city strong{display:block;color:#020617;font-weight:900}
.pay-chip{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:6px 11px;font-size:12px;font-weight:950;white-space:nowrap}
.pay-chip.ok{background:#dcfce7;color:#16a34a;border:1px solid #86efac}
.pay-chip.warn{background:#fff7ed;color:#f97316;border:1px solid #fed7aa}
.pay-tracking{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:999px;background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;margin-left:7px}
.pay-partner-wait{display:inline-flex;margin-top:6px;padding:4px 8px;border-radius:999px;background:#fff7ed;color:#ea580c;border:1px solid #fed7aa;font-size:11px;font-weight:950}
.pay-code strong{display:block;color:#2563eb;font-family:monospace;font-size:12px}
.pay-code span{display:block;color:#64748b;font-size:12px;margin-top:3px}
.pay-amount{font-weight:950;color:#020617;white-space:nowrap}
.pay-empty{text-align:center;padding:34px!important;color:#64748b;font-weight:900}
@media(max-width:900px){.pay-kpis,.pay-upload-grid{grid-template-columns:1fr}.pay-submit{width:100%}.pay-create-hero{display:grid}.pay-create-title h1{font-size:24px}}
</style>

<div class="pay-create-page">
    <div class="pay-create-hero">
        <div class="pay-create-title">
            <div class="pay-create-line">
                <span class="pay-create-badge">Paiement</span>
                <h1>Confirmation de paiement pour {{ \Illuminate\Support\Str::title($integration->name) }}</h1>
            </div>
            <p>Importer un fichier Excel/CSV reçu du partenaire et confirmer les paiements intégration.</p>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <form method="POST" action="{{ route('admin.integrations.operations.create', [$integration, 'payment']) }}">
                @csrf
                <button class="pay-back" type="submit">
                    Ouvrir un lot scan
                </button>
            </form>
            <a class="pay-back" href="{{ route('admin.integrations.operations', [$integration, 'payment']) }}">
                Retour
            </a>
        </div>
    </div>

    <div class="pay-kpis">
        <div class="pay-kpi">
            <span>Commandes éligibles</span>
            <strong>{{ $eligibleCount }}</strong>
        </div>

        <div class="pay-kpi">
            <span>Partenaire</span>
            <strong>{{ strtoupper($integration->short_name) }}</strong>
        </div>
    </div>

    <div class="pay-upload-card">
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.integrations.payment.import', $integration) }}">
            @csrf

            <div class="pay-upload-grid">
                <label class="pay-upload-box">
                    <div>
                        <strong>Fichier Excel / CSV</strong>
                        <span>Sélectionnez le fichier reçu du partenaire contenant les trackings payés.</span>
                        <input class="pay-file" type="file" name="payment_file" accept=".xlsx,.xls,.csv" required>
                    </div>
                </label>

                <button class="pay-submit" type="submit">
                    Importer et confirmer
                </button>
            </div>
        </form>
    </div>

    <div class="pay-orders-card">
        <div class="pay-section-head">
            <div>
                <h2>Toutes les commandes éligibles</h2>
                <p>Commandes livrees, encore non confirmees cote partenaire, pretes pour import ou scan.</p>
            </div>

            <span class="pay-count">{{ $eligibleOrders->count() }} commande(s)</span>
        </div>

        <div class="pay-table-wrap">
            <table class="pay-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Statut</th>
                        <th>Sous-statut</th>
                        <th>Paiement</th>
                        <th>Contenu</th>
                        <th>Tracking</th>
                        <th>Total</th>
                        <th>Ville</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($eligibleOrders as $order)
                        <tr>
                            <td class="pay-id">
                                <strong>#{{ $order->id }}</strong>
                                <span>{{ optional($order->updated_at)->format('d/m/Y H:i') }}</span>
                            </td>

                            <td class="pay-client">
                                <strong>{{ $order->client_name ?: '-' }}</strong>
                                <span>{{ $order->phone ?: '-' }}</span>
                            </td>

                            <td>
                                <span class="pay-chip ok">
                                    <i class="ti ti-check"></i>
                                    {{ $order->order_status ?: '-' }}
                                </span>

                                @if($order->tracking_enabled && $order->integration_barcode)
                                    <span class="pay-tracking" title="Tracking partenaire actif">
                                        <i class="ti ti-target-arrow"></i>
                                    </span>
                                @endif
                            </td>

                            <td>{{ $order->sub_status ?: '—' }}</td>

                            <td>
                                <span class="pay-chip warn">
                                    <i class="ti ti-clock"></i>
                                    {{ $order->payment_status ?: 'En attente' }}
                                </span>

                                <br>
                                <span class="pay-partner-wait">En attente paiement partenaire</span>
                            </td>

                            <td>{{ $order->content ?: '—' }}</td>

                            <td class="pay-code">
                                <strong>{{ $order->integration_barcode ?: '-' }}</strong>
                                <span>Ext: {{ $order->external_barcode ?: '-' }}</span>
                            </td>

                            <td class="pay-amount">{{ number_format((float) $order->total, 2) }} DT</td>

                            <td class="pay-city">
                                <strong>{{ $order->city ?: '-' }}</strong>
                                <span>{{ $order->address ?: '' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="pay-empty" colspan="9">
                                Aucune commande éligible au paiement intégration.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
