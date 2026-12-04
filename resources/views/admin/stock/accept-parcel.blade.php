@extends($layoutName)
@section('title','Accepter un colis au guichet')
@section('page-title','Accepter un colis')
@section('page-subtitle','Enregistrement d un colis depose physiquement au depot')
@section('content')

<style>
.ap-page{display:grid;gap:18px;max-width:760px}
.ap-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;overflow:hidden;box-shadow:0 2px 12px rgba(15,23,42,.05)}
.ap-card-header{padding:18px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:12px}
.ap-card-header-icon{width:40px;height:40px;border-radius:12px;background:#ede9fe;display:grid;place-items:center;color:#7c3aed;font-size:20px}
.ap-card-header h3{font-size:15px;font-weight:900;color:#1e293b;margin:0}
.ap-card-header p{font-size:12px;color:#64748b;margin:2px 0 0;font-weight:600}
.ap-card-body{padding:22px}
.ap-grid{display:grid;gap:16px}
.ap-grid-2{grid-template-columns:1fr 1fr}
.ap-label{font-size:12px;font-weight:800;color:#374151;display:block;margin-bottom:6px}
.ap-label span{color:#e11d48}
.ap-field{width:100%;min-height:44px;border:1.5px solid #d1d5db;border-radius:10px;padding:0 14px;font-size:14px;font-weight:600;background:#fff;outline:none;transition:border .15s,box-shadow .15s;color:#111}
.ap-field:focus{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.1)}
.ap-select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23555' stroke-width='2.5'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:32px}
.ap-btn-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:6px}
.ap-btn{min-height:46px;padding:0 24px;border-radius:12px;font-size:14px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:8px;border:none;text-decoration:none}
.ap-btn.primary{background:linear-gradient(135deg,#6d28d9,#4f46e5);color:#fff;box-shadow:0 4px 14px rgba(109,40,217,.3)}
.ap-btn.primary:hover{background:linear-gradient(135deg,#5b21b6,#3730a3)}
.ap-btn.secondary{background:#f3f4f6;color:#374151;border:1.5px solid #d1d5db}
.ap-alert-success{padding:14px 18px;background:#d1fae5;border:1px solid #6ee7b7;border-radius:12px;color:#065f46;font-size:13px;font-weight:800;display:flex;align-items:center;gap:10px}
.ap-divider{height:1px;background:#f1f5f9;margin:4px 0}
.ap-info-box{background:#f8faff;border:1px solid #dbeafe;border-radius:10px;padding:12px 14px;font-size:12px;font-weight:700;color:#1e40af;display:flex;gap:8px;align-items:flex-start}
@media(max-width:640px){
    .ap-page{max-width:100%}
    .ap-grid-2{grid-template-columns:1fr!important}
    .ap-card-body{padding:16px}
    .ap-card-header{padding:14px 16px}
    .ap-btn-row{flex-direction:column}
    .ap-btn{width:100%;justify-content:center;min-height:48px}
    .ap-field,.ap-field.ap-select{font-size:16px!important}
}
@media(max-width:480px){
    .ap-card-header h3{font-size:14px}
}
</style>

<div class="ap-page">
    @if(session('success'))
        <div class="ap-alert-success">
            <i class="ti ti-circle-check" style="font-size:20px"></i>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="padding:14px 18px;background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;color:#7f1d1d;font-size:13px;font-weight:700">
            <strong>Veuillez corriger les erreurs :</strong>
            <ul style="margin:6px 0 0 16px">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    {{-- Badge "Colis Passager" --}}
    <div style="background:linear-gradient(135deg,#fef3c7,#fde68a);border:1.5px solid #f59e0b;border-radius:14px;padding:14px 18px;display:flex;align-items:flex-start;gap:12px">
        <div style="width:40px;height:40px;border-radius:12px;background:#f59e0b;display:grid;place-items:center;color:#fff;font-size:20px;flex-shrink:0">
            <i class="ti ti-user-check"></i>
        </div>
        <div>
            <div style="font-size:13px;font-weight:900;color:#78350f;margin-bottom:3px">
                🏷️ Colis Passager (Client au Guichet)
            </div>
            <div style="font-size:12px;font-weight:700;color:#92400e;line-height:1.5">
                Ce colis est créé avec <strong>finance indépendante</strong> — il n'appartient à aucun expéditeur,
                le COD est directement encaissé par le dépôt et n'apparaît pas dans les paiements expéditeurs.
                Le livreur reverse ce montant à la caisse du dépôt.
            </div>
        </div>
    </div>

    <div class="ap-card">
        <div class="ap-card-header">
            <div class="ap-card-header-icon"><i class="ti ti-package-import"></i></div>
            <div>
                <h3>Informations du colis</h3>
                <p>Renseignez les informations du destinataire et du colis</p>
            </div>
        </div>
        <div class="ap-card-body">
            <form method="POST" action="{{ route('admin.stock.accept-parcel.store') }}">
                @csrf
                <div class="ap-grid">

                    <div class="ap-divider"></div>
                    <p style="font-size:12px;font-weight:900;color:#7c3aed;text-transform:uppercase;letter-spacing:.06em">👤 Informations destinataire</p>

                    <div class="ap-grid ap-grid-2">
                        <div>
                            <label class="ap-label">Nom du destinataire <span>*</span></label>
                            <input class="ap-field" name="client_name" value="{{ old('client_name') }}" placeholder="Mohammed Ben Ali" required>
                        </div>
                        <div>
                            <label class="ap-label">Telephone <span>*</span></label>
                            <input class="ap-field" name="phone" value="{{ old('phone') }}" placeholder="06 12 345 678" required>
                        </div>
                    </div>

                    <div class="ap-grid ap-grid-2">
                        <div>
                            <label class="ap-label">Ville / Gouvernorat <span>*</span></label>
                            <select class="ap-field ap-select" name="city" required>
                                <option value="">-- Selectionner --</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city }}" @selected(old('city') === $city)>{{ $city }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ap-label">Adresse complete <span>*</span></label>
                            <input class="ap-field" name="address" value="{{ old('address') }}" placeholder="Rue, quartier, code postal" required>
                        </div>
                    </div>

                    <div class="ap-divider"></div>
                    <p style="font-size:12px;font-weight:900;color:#7c3aed;text-transform:uppercase;letter-spacing:.06em">📦 Details du colis</p>

                    <div class="ap-grid ap-grid-2">
                        <div>
                            <label class="ap-label">Montant COD (TND) <span>*</span></label>
                            <input class="ap-field" type="number" name="total" value="{{ old('total', 0) }}" step="0.01" min="0" placeholder="0.00" required>
                        </div>
                        <div>
                            <label class="ap-label">Mode de paiement <span>*</span></label>
                            <select class="ap-field ap-select" name="payment_method" required>
                                <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                                <option value="check" @selected(old('payment_method') === 'check')>Cheque</option>
                                <option value="transfer" @selected(old('payment_method') === 'transfer')>Virement</option>
                            </select>
                        </div>
                        <div>
                            <label class="ap-label">Nombre de colis</label>
                            <input class="ap-field" type="number" name="package_count" value="{{ old('package_count', 1) }}" min="1" max="100">
                        </div>
                        <div>
                            <label class="ap-label">Expediteur (compte)</label>
                            <select class="ap-field ap-select" name="shipper_id">
                                <option value="">-- Client de passage --</option>
                                @foreach($shippers as $shipper)
                                    <option value="{{ $shipper->id }}" @selected(old('shipper_id') == $shipper->id)>{{ $shipper->name }}@if($shipper->phone) ({{ $shipper->phone }})@endif</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="ap-label">Contenu du colis</label>
                        <input class="ap-field" name="content" value="{{ old('content') }}" placeholder="Ex: Vetements, electronique, documents...">
                    </div>

                    <div>
                        <label class="ap-label">Note interne</label>
                        <input class="ap-field" name="notes" value="{{ old('notes') }}" placeholder="Remarques optionnelles sur le colis">
                    </div>

                    <div class="ap-divider"></div>

                    <div class="ap-btn-row">
                        <button class="ap-btn primary" type="submit">
                            <i class="ti ti-package-import"></i>
                            Enregistrer le colis
                        </button>
                        <a href="{{ route('admin.depot-dashboard') }}" class="ap-btn secondary">
                            <i class="ti ti-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="ap-info-box" style="background:#f0fdf4;border-color:#bbf7d0;color:#166534">
        <i class="ti ti-building-warehouse" style="font-size:18px;flex-shrink:0;color:#16a34a"></i>
        <div>
            Dépôt d'enregistrement : <strong>{{ $selectedDepot?->name ?? 'Dépôt non attribué' }}</strong>
            <span style="margin-left:8px;background:#dcfce7;color:#16a34a;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:900">
                🏷️ Colis Passager · Finance indépendante
            </span>
        </div>
    </div>
</div>
@endsection
