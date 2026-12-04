<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Wassili Route') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('shared.pwa')
    </head>
    <body class="izo-guest-body">
        <div class="izo-guest-brand">
            <a href="{{ url('/') }}" aria-label="Accueil Wassili Route">
                @if(file_exists(public_path('images/wassiliroute-logo.png')))
                    <img src="{{ asset('images/wassiliroute-logo.png') }}" alt="Wassili Route">
                @else
                    <span class="izo-guest-brand-fallback">IZ</span>
                @endif
            </a>
        </div>

        <div class="izo-guest-card">
            {{ $slot }}
        </div>
    </body>
</html>
