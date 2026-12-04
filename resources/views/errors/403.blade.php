@extends('errors.layout')

@section('code', '403')
@section('title', 'Accès refusé')

@section('body')
    <div class="err-icon" style="background:#fee2e2;color:#dc2626;">
        <i class="ti ti-lock"></i>
    </div>

    <div class="err-code">403</div>
    <h1 class="err-title">Accès refusé</h1>
    <p class="err-msg">
        {{ $exception?->getMessage() ?: "Vous n'avez pas les droits nécessaires pour accéder à cette section." }}<br>
        Contactez votre administrateur si vous pensez que c'est une erreur.
    </p>

    <div class="err-actions">
        <a href="{{ route('dashboard') }}" class="btn-primary">
            <i class="ti ti-home"></i> Mon tableau de bord
        </a>
        @auth
        <form method="POST" action="{{ route('logout') }}" style="display:inline">
            @csrf
            <button type="submit" class="btn-secondary">
                <i class="ti ti-logout"></i> Se déconnecter
            </button>
        </form>
        @endauth
    </div>
@endsection
