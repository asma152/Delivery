@extends('errors.layout')

@section('code', '429')
@section('title', 'Trop de requêtes')

@section('body')
    <div class="err-icon" style="background:#ede9fe;color:#7c3aed;">
        <i class="ti ti-traffic-cone"></i>
    </div>

    <div class="err-code">429</div>
    <h1 class="err-title">Trop de requêtes</h1>
    <p class="err-msg">
        Vous avez effectué trop d'actions en peu de temps.<br>
        Attendez quelques secondes puis réessayez.
    </p>

    <div class="err-actions">
        <a href="javascript:history.back()" class="btn-secondary">
            <i class="ti ti-arrow-left"></i> Retour
        </a>
        <a href="{{ route('dashboard') }}" class="btn-primary">
            <i class="ti ti-home"></i> Tableau de bord
        </a>
    </div>
@endsection
