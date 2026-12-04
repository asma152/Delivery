@extends('errors.layout')

@section('code', '503')
@section('title', 'Maintenance en cours')

@push('extra-style')
<style>
.maintenance-badge {
    display: inline-flex; align-items: center; gap: 7px;
    background: #fef3c7; color: #92400e;
    border: 1px solid #fde68a;
    border-radius: 99px; padding: 5px 14px;
    font-size: 12px; font-weight: 800;
    margin-bottom: 18px;
}
.pulse-dot {
    width: 8px; height: 8px; border-radius: 50%; background: #f59e0b;
    animation: pulse 1.5s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: .5; transform: scale(1.4); }
}
</style>
@endpush

@section('body')
    <div class="err-icon" style="background:#d1fae5;color:#065f46;">
        <i class="ti ti-tools"></i>
    </div>

    <span class="maintenance-badge">
        <span class="pulse-dot"></span>
        Maintenance en cours
    </span>

    <div class="err-code">503</div>
    <h1 class="err-title">Plateforme en maintenance</h1>
    <p class="err-msg">
        Wassili Route est temporairement indisponible pour maintenance.<br>
        Nous serons de retour très bientôt. Merci pour votre patience.
    </p>

    <div class="err-actions">
        <a href="javascript:location.reload()" class="btn-primary">
            <i class="ti ti-refresh"></i> Vérifier si disponible
        </a>
    </div>
@endsection
