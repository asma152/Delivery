<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Compte en attente | {{ $appSettings['company_name'] ?? 'Wassili Route' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="margin:0;padding:0;background:linear-gradient(135deg,#f0f4ff 0%,#e8ecff 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:Inter,sans-serif">

@php $user = auth()->user(); @endphp

<div style="max-width:520px;width:100%;margin:24px;text-align:center">

    {{-- Logo --}}
    @if(!empty($appSettings['logo_url']))
        <img src="{{ $appSettings['logo_url'] }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}"
             style="height:48px;object-fit:contain;margin-bottom:32px">
    @else
        <div style="font-size:24px;font-weight:900;color:#6366f1;margin-bottom:32px">
            {{ $appSettings['company_name'] ?? 'Wassili Route' }}
        </div>
    @endif

    {{-- Card principale --}}
    <div style="background:#fff;border-radius:24px;padding:40px 36px;box-shadow:0 20px 60px rgba(99,102,241,.12);border:1px solid #e8edf5">

        {{-- Icône animée --}}
        <div style="width:88px;height:88px;border-radius:24px;background:linear-gradient(135deg,#fef3c7,#fde68a);display:flex;align-items:center;justify-content:center;margin:0 auto 24px;animation:pulse 2s infinite">
            <i class="ti ti-clock-hour-4" style="font-size:44px;color:#d97706"></i>
        </div>

        <h1 style="font-size:24px;font-weight:900;color:#1e293b;margin:0 0 10px;letter-spacing:-.03em">
            Votre compte est en attente
        </h1>
        <p style="font-size:15px;font-weight:600;color:#64748b;margin:0 0 28px;line-height:1.6">
            Bonjour <strong style="color:#1e293b">{{ $user?->name }}</strong>,<br>
            votre demande a bien été reçue. Notre équipe commerciale va examiner votre profil et vous contactera très prochainement.
        </p>

        {{-- Étapes --}}
        <div style="background:#f8fafc;border-radius:16px;padding:20px;margin-bottom:28px;text-align:left">
            <div style="font-size:11px;font-weight:900;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:14px">
                Prochaines étapes
            </div>
            @php
                $steps = [
                    ['icon' => 'ti-circle-check', 'color' => '#16a34a', 'bg' => '#f0fdf4', 'label' => 'Inscription envoyée', 'done' => true],
                    ['icon' => 'ti-eye', 'color' => '#6366f1', 'bg' => '#eef2ff', 'label' => 'Examen par notre équipe commerciale', 'done' => false],
                    ['icon' => 'ti-phone', 'color' => '#ea580c', 'bg' => '#fff7ed', 'label' => 'Contact par un commercial', 'done' => false],
                    ['icon' => 'ti-rocket', 'color' => '#0d9488', 'bg' => '#f0fdfa', 'label' => 'Activation de votre compte', 'done' => false],
                ];
            @endphp
            @foreach($steps as $step)
                <div style="display:flex;align-items:center;gap:12px;padding:8px 0;{{ !$loop->last ? 'border-bottom:1px solid #f1f5f9' : '' }}">
                    <div style="width:34px;height:34px;border-radius:10px;background:{{ $step['bg'] }};display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i class="ti {{ $step['icon'] }}" style="font-size:18px;color:{{ $step['color'] }}"></i>
                    </div>
                    <span style="font-size:13px;font-weight:{{ $step['done'] ? '800' : '700' }};color:{{ $step['done'] ? '#1e293b' : '#64748b' }}">
                        {{ $step['label'] }}
                    </span>
                    @if($step['done'])
                        <i class="ti ti-check" style="margin-left:auto;color:#16a34a;font-size:16px"></i>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Info contact --}}
        <div style="background:#eef2ff;border-radius:14px;padding:14px 18px;margin-bottom:24px;display:flex;align-items:center;gap:12px;text-align:left">
            <i class="ti ti-info-circle" style="font-size:22px;color:#6366f1;flex-shrink:0"></i>
            <div>
                <div style="font-size:12px;font-weight:800;color:#3730a3">Vous recevrez un email de confirmation</div>
                <div style="font-size:11px;font-weight:700;color:#6366f1;margin-top:2px">
                    à <strong>{{ $user?->email }}</strong> dès l'activation de votre compte.
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div style="display:flex;gap:10px;justify-content:center">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" style="min-height:42px;padding:0 20px;border-radius:12px;border:1px solid #e2e8f0;background:#fff;color:#334155;font-size:13px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:8px">
                    <i class="ti ti-logout"></i> Se déconnecter
                </button>
            </form>
            <button onclick="location.reload()" style="min-height:42px;padding:0 20px;border-radius:12px;border:none;background:#6366f1;color:#fff;font-size:13px;font-weight:800;cursor:pointer;font-family:inherit;display:flex;align-items:center;gap:8px">
                <i class="ti ti-refresh"></i> Vérifier le statut
            </button>
        </div>
    </div>

    <p style="margin-top:20px;font-size:12px;color:#94a3b8;font-weight:600">
        {{ $appSettings['company_name'] ?? 'Wassili Route' }} · Portail expéditeur
    </p>
</div>

<style>
@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(217,119,6,.3)}50%{box-shadow:0 0 0 14px rgba(217,119,6,0)}}
</style>
</body>
</html>
