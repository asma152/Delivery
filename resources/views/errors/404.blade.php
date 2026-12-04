@extends('errors.layout')

@section('code', '404')
@section('title', 'Page introuvable')

@section('body')
    <div class="err-icon" style="background:#fef3c7;color:#d97706;">
        <i class="ti ti-map-search"></i>
    </div>

    <div class="err-code">404</div>
    <h1 class="err-title">Page introuvable</h1>
    <p class="err-msg">
        La page que vous cherchez n'existe pas ou a été déplacée.<br>
        Vérifiez l'adresse saisie ou retournez au tableau de bord.
    </p>

    <div class="err-actions">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard') }}"
           class="btn-secondary">
            <i class="ti ti-arrow-left"></i> Retour
        </a>
        <a href="{{ route('dashboard') }}" class="btn-primary">
            <i class="ti ti-home"></i> Tableau de bord
        </a>
    </div>
@endsection
