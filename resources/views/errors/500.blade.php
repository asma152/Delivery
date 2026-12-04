@extends('errors.layout')

@section('code', '500')
@section('title', 'Erreur serveur')

@section('body')
    <div class="err-icon" style="background:#fce7f3;color:#be185d;">
        <i class="ti ti-server-off"></i>
    </div>

    <div class="err-code">500</div>
    <h1 class="err-title">Erreur interne du serveur</h1>
    <p class="err-msg">
        Une erreur inattendue s'est produite sur le serveur.<br>
        L'équipe technique a été notifiée. Réessayez dans quelques instants.
    </p>

    <div class="err-actions">
        <a href="javascript:location.reload()" class="btn-secondary">
            <i class="ti ti-refresh"></i> Réessayer
        </a>
        <a href="{{ route('dashboard') }}" class="btn-primary">
            <i class="ti ti-home"></i> Tableau de bord
        </a>
    </div>
@endsection
