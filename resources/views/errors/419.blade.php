@extends('errors.layout')

@section('code', '419')
@section('title', 'Session expirée')

@section('body')
    <div class="err-icon" style="background:#fef3c7;color:#b45309;">
        <i class="ti ti-clock-off"></i>
    </div>

    <div class="err-code">419</div>
    <h1 class="err-title">Session expirée</h1>
    <p class="err-msg">
        Votre session a expiré pour des raisons de sécurité.<br>
        Veuillez rafraîchir la page et recommencer l'action.
    </p>

    <div class="err-actions">
        <a href="javascript:location.reload()" class="btn-primary">
            <i class="ti ti-refresh"></i> Rafraîchir la page
        </a>
        <a href="{{ route('login') }}" class="btn-secondary">
            <i class="ti ti-login"></i> Se reconnecter
        </a>
    </div>
@endsection
