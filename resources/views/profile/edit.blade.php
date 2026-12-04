@php
    $profileRole = (string) ($user->role ?? auth()->user()?->role ?? '');
    $profileIsDriver = in_array($profileRole, ['livreur', 'livreur_prive', 'driver'], true);
    $profileIsHr = in_array($profileRole, ['rh', 'financier'], true);
    $profileSection = (string) request()->query('section', '');

    $profileLayout = $profileIsDriver
        ? 'layouts.driver'
        : ($profileIsHr ? 'layouts.hr' : 'layouts.admin');

    $profilePageTitle = $profileIsDriver
        ? ($profileSection === 'configuration' ? 'Configuration' : 'Mon profil')
        : ($profileIsHr ? 'Profil RH' : 'Paramètres du profil');

    $profilePageSubtitle = 'Gérez vos informations, votre sécurité et vos accès depuis une page simple.';

    $safeAccountMeta = array_merge([
        'role_label' => ucfirst($profileRole ?: 'Utilisateur'),
        'type_label' => 'Compte plateforme',
        'status_tone' => 'success',
        'status_label' => 'Actif',
        'verification_tone' => 'neutral',
        'verification_label' => 'Standard',
        'member_since' => optional($user->created_at)->format('d/m/Y'),
        'last_login' => $user->last_login_at ? optional($user->last_login_at)->format('d/m/Y H:i') : 'Non disponible',
        'is_shipper' => $profileRole === 'expediteur',
        'is_driver' => in_array($profileRole, ['livreur', 'livreur_prive', 'driver'], true),
        'has_operational_pricing' => false,
    ], $accountMeta ?? []);

    $userInitials = collect(preg_split('/\s+/', trim((string) $user->name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    if ($userInitials === '') {
        $userInitials = strtoupper(mb_substr((string) $user->email, 0, 2));
    }

    $profilePhotoUrl = method_exists($user, 'profilePhotoUrl') ? $user->profilePhotoUrl() : null;

    $statusClass = ($safeAccountMeta['status_tone'] ?? 'success') === 'success' ? 'success' : 'danger';
    $verificationClass = match ($safeAccountMeta['verification_tone'] ?? 'neutral') {
        'success' => 'success',
        'warning' => 'warning',
        'danger' => 'danger',
        default => 'neutral',
    };
@endphp

@extends($profileLayout)

@section('title', $profilePageTitle)
@section('page-title', $profilePageTitle)
@section('page-subtitle', $profilePageSubtitle)

@section('content')
<style>
.profile-page-simple{
    --profile-ink:#172033;
    --profile-muted:#667085;
    --profile-line:#e6edf5;
    --profile-soft:#f8fafc;
    --profile-purple:#5b4db3;
    --profile-orange:#ff7a2f;
    display:grid;
    gap:14px;
    color:var(--profile-ink);
}

.profile-simple-hero{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:16px;
    flex-wrap:wrap;
    padding:18px 20px;
    border:1px solid var(--profile-line);
    border-radius:22px;
    background:
        radial-gradient(circle at 95% 10%, rgba(255,122,47,.10), transparent 24%),
        linear-gradient(135deg,#ffffff,#fbfdff);
    box-shadow:0 12px 30px rgba(15,23,42,.045);
}

.profile-simple-user{
    display:flex;
    align-items:center;
    gap:14px;
    min-width:0;
}

.profile-simple-avatar{
    width:70px;
    height:70px;
    flex:0 0 70px;
    border-radius:20px;
    overflow:hidden;
    display:grid;
    place-items:center;
    background:#eef2ff;
    color:var(--profile-purple);
    border:1px solid #dbe3ff;
    font-size:22px;
    font-weight:950;
}

.profile-simple-avatar img{
    width:100%;
    height:100%;
    object-fit:cover;
}

.profile-simple-title{
    display:grid;
    gap:5px;
    min-width:0;
}

.profile-simple-title small{
    color:var(--profile-orange);
    font-size:10px;
    font-weight:950;
    text-transform:uppercase;
    letter-spacing:.08em;
}

.profile-simple-title h1{
    margin:0;
    color:var(--profile-ink);
    font-size:24px;
    line-height:1.05;
    font-weight:950;
    letter-spacing:-.035em;
}

.profile-simple-title p{
    margin:0;
    max-width:680px;
    color:var(--profile-muted);
    font-size:12px;
    line-height:1.45;
    font-weight:700;
}

.profile-simple-pills,
.profile-simple-actions{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:wrap;
}

.profile-simple-pill{
    display:inline-flex;
    align-items:center;
    gap:7px;
    min-height:30px;
    padding:0 11px;
    border-radius:999px;
    background:#ffffff;
    border:1px solid var(--profile-line);
    color:#475467;
    font-size:11px;
    font-weight:850;
}

.profile-simple-pill.success{
    background:#ecfdf3;
    color:#15803d;
    border-color:#bbf7d0;
}

.profile-simple-pill.warning{
    background:#fff7ed;
    color:#c2410c;
    border-color:#fed7aa;
}

.profile-simple-pill.danger{
    background:#fff1f2;
    color:#be123c;
    border-color:#fecdd3;
}

.profile-simple-layout{
    display:grid;
    grid-template-columns:minmax(0,1.35fr) minmax(300px,.65fr);
    gap:14px;
    align-items:start;
}

.profile-simple-stack{
    display:grid;
    gap:14px;
}

.profile-simple-card{
    background:#ffffff;
    border:1px solid var(--profile-line);
    border-radius:22px;
    box-shadow:0 12px 30px rgba(15,23,42,.045);
    overflow:hidden;
}

.profile-simple-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    padding:16px 18px 0;
}

.profile-simple-head h2{
    margin:0;
    color:var(--profile-ink);
    font-size:18px;
    line-height:1.15;
    font-weight:950;
    letter-spacing:-.025em;
}

.profile-simple-head p{
    margin:4px 0 0;
    max-width:660px;
    color:var(--profile-muted);
    font-size:12px;
    line-height:1.45;
    font-weight:700;
}

.profile-simple-body{
    padding:16px 18px 18px;
    display:grid;
    gap:14px;
}

.profile-simple-grid{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:12px;
}

.profile-simple-field{
    display:grid;
    gap:6px;
}

.profile-simple-field.full{
    grid-column:1 / -1;
}

.profile-simple-field label{
    color:#344054;
    font-size:11px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.03em;
}

.profile-simple-input,
.profile-simple-textarea{
    width:100%;
    border:1px solid #dfe7f1;
    border-radius:14px;
    background:#ffffff;
    color:var(--profile-ink);
    font-size:13px;
    font-weight:700;
    outline:none;
    box-shadow:none;
    transition:border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
}

.profile-simple-input{
    min-height:44px;
    padding:0 12px;
}

.profile-simple-textarea{
    min-height:84px;
    padding:12px;
    resize:vertical;
}

.profile-simple-input:focus,
.profile-simple-textarea:focus{
    border-color:var(--profile-orange);
    box-shadow:0 0 0 4px rgba(255,122,47,.12);
}

.profile-simple-input[readonly]{
    background:#f8fafc;
    color:#667085;
}

.profile-simple-input[type="file"]{
    padding:7px 8px;
}

.profile-simple-input[type="file"]::file-selector-button{
    min-height:30px;
    margin-right:10px;
    padding:0 12px;
    border:0;
    border-radius:10px;
    background:var(--profile-orange);
    color:#ffffff;
    font-size:12px;
    font-weight:900;
    cursor:pointer;
}

.profile-simple-help{
    color:var(--profile-muted);
    font-size:11px;
    line-height:1.4;
    font-weight:700;
}

.profile-simple-error{
    color:#be123c;
    font-size:11px;
    font-weight:850;
}

.profile-simple-btn{
    min-height:40px;
    padding:0 14px;
    border-radius:13px;
    border:1px solid transparent;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    color:var(--profile-ink);
    background:#ffffff;
    font-size:12px;
    font-weight:950;
    text-decoration:none;
    cursor:pointer;
    transition:.18s ease;
}

.profile-simple-btn:hover{
    transform:translateY(-1px);
}

.profile-simple-btn.primary{
    background:var(--profile-orange);
    color:#ffffff;
    border-color:var(--profile-orange);
    box-shadow:0 10px 22px rgba(255,122,47,.20);
}

.profile-simple-btn.secondary{
    background:#ffffff;
    color:#344054;
    border-color:#dfe7f1;
}

.profile-simple-btn.danger{
    background:#fff1f2;
    color:#be123c;
    border-color:#fecdd3;
}

.profile-simple-save{
    display:flex;
    align-items:center;
    gap:10px;
    flex-wrap:wrap;
}

.profile-simple-success{
    color:#15803d;
    font-size:12px;
    font-weight:900;
}

.profile-simple-meta{
    display:grid;
    gap:8px;
}

.profile-simple-meta-row{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    padding:10px 0;
    border-bottom:1px solid #eef2f7;
}

.profile-simple-meta-row:last-child{
    border-bottom:0;
}

.profile-simple-meta-row span{
    color:var(--profile-muted);
    font-size:12px;
    font-weight:800;
}

.profile-simple-meta-row strong{
    color:var(--profile-ink);
    font-size:12px;
    font-weight:950;
    text-align:right;
}

.profile-simple-depots{
    display:grid;
    gap:8px;
}

.profile-simple-depot{
    padding:12px;
    border:1px solid var(--profile-line);
    border-radius:16px;
    background:#fbfdff;
}

.profile-simple-depot strong{
    display:block;
    color:var(--profile-ink);
    font-size:13px;
    font-weight:950;
}

.profile-simple-depot span{
    display:block;
    margin-top:3px;
    color:var(--profile-muted);
    font-size:11px;
    font-weight:750;
}

.profile-simple-danger{
    border-color:#fecdd3;
    background:linear-gradient(180deg,#ffffff,#fff7f8);
}

.profile-simple-password{
    position:relative;
}

.profile-simple-password .profile-simple-input{
    padding-right:42px;
}

.profile-password-toggle{
    position:absolute;
    right:8px;
    top:7px;
    width:30px;
    height:30px;
    border:0;
    border-radius:10px;
    background:#f8fafc;
    color:#667085;
    display:grid;
    place-items:center;
    cursor:pointer;
}

.profile-password-toggle:hover{
    color:var(--profile-orange);
    background:#fff4ed;
}

@media(max-width:1100px){
    .profile-simple-layout{
        grid-template-columns:1fr;
    }
}

@media(max-width:720px){
    .profile-simple-hero{
        padding:16px;
    }

    .profile-simple-user{
        align-items:flex-start;
    }

    .profile-simple-title h1{
        font-size:21px;
    }

    .profile-simple-grid{
        grid-template-columns:1fr;
    }

    .profile-simple-field.full{
        grid-column:auto;
    }
}
</style>

<div class="profile-page-simple">
    <section class="profile-simple-hero">
        <div class="profile-simple-user">
            <div class="profile-simple-avatar">
                @if($profilePhotoUrl)
                    <img src="{{ $profilePhotoUrl }}" alt="Photo de profil">
                @else
                    {{ $userInitials }}
                @endif
            </div>

            <div class="profile-simple-title">
                <small>Wassili Route · Compte</small>
                <h1>{{ $user->name }}</h1>
                <p>Page profil simplifiée : informations essentielles, sécurité et affectations logistiques.</p>

                <div class="profile-simple-pills">
                    <span class="profile-simple-pill {{ $statusClass }}"><i class="ti ti-circle-check"></i>{{ $safeAccountMeta['status_label'] }}</span>
                    <span class="profile-simple-pill"><i class="ti ti-shield"></i>{{ $safeAccountMeta['role_label'] }}</span>
                    <span class="profile-simple-pill"><i class="ti ti-mail"></i>{{ $user->email }}</span>
                    <span class="profile-simple-pill"><i class="ti ti-building-warehouse"></i>{{ $user->depots->count() }} dépôt(s)</span>
                </div>
            </div>
        </div>

        <div class="profile-simple-actions">
            <a href="#profileIdentity" class="profile-simple-btn secondary"><i class="ti ti-user-edit"></i> Profil</a>
            <a href="#profileSecurity" class="profile-simple-btn secondary"><i class="ti ti-lock"></i> Sécurité</a>
        </div>
    </section>

    <section class="profile-simple-layout">
        <div class="profile-simple-stack">
            <article class="profile-simple-card" id="profileIdentity">
                <div class="profile-simple-head">
                    <div>
                        <h2>Informations personnelles</h2>
                        <p>Modifiez seulement les informations utiles à votre compte et aux opérations.</p>
                    </div>

                    @if (session('status') === 'profile-updated')
                        <span class="profile-simple-pill success"><i class="ti ti-check"></i> Mis à jour</span>
                    @endif
                </div>

                <div class="profile-simple-body">
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="profile-simple-grid">
                        @csrf
                        @method('PATCH')

                        <div class="profile-simple-field">
                            <label for="profile_name">Nom complet</label>
                            <input id="profile_name" name="name" type="text" class="profile-simple-input" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
                            @error('name')
                                <div class="profile-simple-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="profile-simple-field">
                            <label for="profile_email">Adresse email</label>
                            <input id="profile_email" name="email" type="email" class="profile-simple-input" value="{{ old('email', $user->email) }}" required autocomplete="username">
                            @error('email')
                                <div class="profile-simple-error">{{ $message }}</div>
                            @enderror

                            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                                <div class="profile-simple-help">
                                    Email non vérifié.
                                    <button form="send-verification" class="profile-simple-btn secondary" type="submit" style="min-height:30px;margin-top:6px;">
                                        Renvoyer le lien
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="profile-simple-field">
                            <label for="profile_phone">Téléphone</label>
                            <input id="profile_phone" name="phone" type="text" class="profile-simple-input" value="{{ old('phone', $user->phone) }}" placeholder="+216 55 000 000">
                            @error('phone')
                                <div class="profile-simple-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="profile-simple-field">
                            <label for="profile_cin">CIN</label>
                            <input id="profile_cin" name="cin" type="text" class="profile-simple-input" value="{{ old('cin', $user->cin) }}" placeholder="12345678">
                            @error('cin')
                                <div class="profile-simple-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="profile-simple-field full">
                            <label for="profile_address">Adresse</label>
                            <textarea id="profile_address" name="address" class="profile-simple-textarea" placeholder="Adresse de contact">{{ old('address', $user->address) }}</textarea>
                            @error('address')
                                <div class="profile-simple-error">{{ $message }}</div>
                            @enderror
                        </div>

                        @if($safeAccountMeta['is_shipper'])
                            <div class="profile-simple-field">
                                <label for="profile_vat_number">Numéro TVA</label>
                                <input id="profile_vat_number" name="vat_number" type="text" class="profile-simple-input" value="{{ old('vat_number', $user->vat_number) }}">
                                @error('vat_number')
                                    <div class="profile-simple-error">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        @if($safeAccountMeta['is_driver'])
                            <div class="profile-simple-field">
                                <label for="profile_vehicle_registration">Véhicule</label>
                                <input id="profile_vehicle_registration" name="vehicle_registration" type="text" class="profile-simple-input" value="{{ old('vehicle_registration', $user->vehicle_registration) }}">
                                @error('vehicle_registration')
                                    <div class="profile-simple-error">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        <div class="profile-simple-field">
                            <label for="profile_user_id">ID utilisateur</label>
                            <input id="profile_user_id" type="text" class="profile-simple-input" value="#{{ $user->id }}" readonly>
                        </div>

                        <div class="profile-simple-field">
                            <label for="profile_photo">Photo de profil</label>
                            <input id="profile_photo" name="profile_photo" type="file" class="profile-simple-input" accept="image/*">
                            @error('profile_photo')
                                <div class="profile-simple-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="profile-simple-save full">
                            <button type="submit" class="profile-simple-btn primary">
                                <i class="ti ti-device-floppy"></i>
                                Enregistrer
                            </button>

                            @if (session('status') === 'profile-updated')
                                <span class="profile-simple-success">Profil enregistré.</span>
                            @endif
                        </div>
                    </form>
                </div>
            </article>

            <article class="profile-simple-card" id="profileSecurity">
                <div class="profile-simple-head">
                    <div>
                        <h2>Sécurité</h2>
                        <p>Changez votre mot de passe avec un formulaire court.</p>
                    </div>

                    @if (session('status') === 'password-updated')
                        <span class="profile-simple-pill success"><i class="ti ti-check"></i> Mot de passe mis à jour</span>
                    @endif
                </div>

                <div class="profile-simple-body">
                    <form method="POST" action="{{ route('password.update') }}" class="profile-simple-grid">
                        @csrf
                        @method('PUT')

                        <div class="profile-simple-field full">
                            <label for="update_password_current_password">Mot de passe actuel</label>
                            <div class="profile-simple-password">
                                <input id="update_password_current_password" name="current_password" type="password" class="profile-simple-input" autocomplete="current-password">
                                <button class="profile-password-toggle" type="button" data-password-toggle="update_password_current_password"><i class="ti ti-eye"></i></button>
                            </div>
                            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="profile-simple-error" />
                        </div>

                        <div class="profile-simple-field">
                            <label for="update_password_password">Nouveau mot de passe</label>
                            <div class="profile-simple-password">
                                <input id="update_password_password" name="password" type="password" class="profile-simple-input" autocomplete="new-password">
                                <button class="profile-password-toggle" type="button" data-password-toggle="update_password_password"><i class="ti ti-eye"></i></button>
                            </div>
                            <x-input-error :messages="$errors->updatePassword->get('password')" class="profile-simple-error" />
                        </div>

                        <div class="profile-simple-field">
                            <label for="update_password_password_confirmation">Confirmation</label>
                            <div class="profile-simple-password">
                                <input id="update_password_password_confirmation" name="password_confirmation" type="password" class="profile-simple-input" autocomplete="new-password">
                                <button class="profile-password-toggle" type="button" data-password-toggle="update_password_password_confirmation"><i class="ti ti-eye"></i></button>
                            </div>
                            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="profile-simple-error" />
                        </div>

                        <div class="profile-simple-save full">
                            <button type="submit" class="profile-simple-btn primary">
                                <i class="ti ti-lock-check"></i>
                                Mettre à jour
                            </button>

                            @if (session('status') === 'password-updated')
                                <span class="profile-simple-success">Mot de passe enregistré.</span>
                            @endif
                        </div>
                    </form>
                </div>
            </article>

            <article class="profile-simple-card profile-simple-danger">
                <div class="profile-simple-head">
                    <div>
                        <h2>Suppression du compte</h2>
                        <p>Zone sensible. Cette action est définitive.</p>
                    </div>
                </div>

                <div class="profile-simple-body">
                    <p class="profile-simple-help">
                        Une fois le compte supprimé, les données associées ne seront plus accessibles.
                    </p>

                    <button class="profile-simple-btn danger"
                            x-data=""
                            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
                        <i class="ti ti-trash"></i>
                        Supprimer le compte
                    </button>
                </div>
            </article>
        </div>

        <aside class="profile-simple-stack">
            <article class="profile-simple-card">
                <div class="profile-simple-head">
                    <div>
                        <h2>Statut du compte</h2>
                        <p>Résumé rapide.</p>
                    </div>
                </div>

                <div class="profile-simple-body">
                    <div class="profile-simple-meta">
                        <div class="profile-simple-meta-row">
                            <span>Rôle</span>
                            <strong>{{ $safeAccountMeta['role_label'] }}</strong>
                        </div>

                        <div class="profile-simple-meta-row">
                            <span>Statut</span>
                            <strong><span class="profile-simple-pill {{ $statusClass }}">{{ $safeAccountMeta['status_label'] }}</span></strong>
                        </div>

                        <div class="profile-simple-meta-row">
                            <span>Vérification</span>
                            <strong><span class="profile-simple-pill {{ $verificationClass }}">{{ $safeAccountMeta['verification_label'] }}</span></strong>
                        </div>

                        <div class="profile-simple-meta-row">
                            <span>Type</span>
                            <strong>{{ $safeAccountMeta['type_label'] }}</strong>
                        </div>

                        <div class="profile-simple-meta-row">
                            <span>Créé le</span>
                            <strong>{{ $safeAccountMeta['member_since'] ?: '-' }}</strong>
                        </div>

                        <div class="profile-simple-meta-row">
                            <span>Dernière connexion</span>
                            <strong>{{ $safeAccountMeta['last_login'] }}</strong>
                        </div>
                    </div>
                </div>
            </article>

            <article class="profile-simple-card">
                <div class="profile-simple-head">
                    <div>
                        <h2>Affectations</h2>
                        <p>Dépôts liés à ce compte.</p>
                    </div>
                </div>

                <div class="profile-simple-body">
                    <div class="profile-simple-depots">
                        @forelse($user->depots as $depot)
                            <div class="profile-simple-depot">
                                <strong>{{ $depot->name }}</strong>
                                <span>{{ $depot->code ?? 'Code non défini' }} @if($depot->location) · {{ $depot->location }} @endif</span>
                            </div>
                        @empty
                            <div class="profile-simple-depot">
                                <strong>Aucun dépôt affecté</strong>
                                <span>Contactez un administrateur pour l'affectation.</span>
                            </div>
                        @endforelse
                    </div>
                </div>
            </article>

            @if($safeAccountMeta['has_operational_pricing'])
                <article class="profile-simple-card">
                    <div class="profile-simple-head">
                        <div>
                            <h2>Tarifs</h2>
                            <p>Repères opérationnels.</p>
                        </div>
                    </div>

                    <div class="profile-simple-body">
                        <div class="profile-simple-meta">
                            <div class="profile-simple-meta-row">
                                <span>Livraison</span>
                                <strong>{{ number_format((float) ($user->delivered_rate ?? 0), 2, ',', ' ') }} DT</strong>
                            </div>

                            <div class="profile-simple-meta-row">
                                <span>Retour</span>
                                <strong>{{ number_format((float) ($user->returned_rate ?? 0), 2, ',', ' ') }} DT</strong>
                            </div>

                            <div class="profile-simple-meta-row">
                                <span>Retenue</span>
                                <strong>{{ number_format((float) ($user->tax_rate ?? 0), 2, ',', ' ') }}%</strong>
                            </div>
                        </div>
                    </div>
                </article>
            @endif
        </aside>
    </section>
</div>

<form id="send-verification" method="POST" action="{{ route('verification.send') }}">
    @csrf
</form>

<x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
    <form method="POST" action="{{ route('profile.destroy') }}" class="p-6">
        @csrf
        @method('DELETE')

        <h2 class="text-lg font-bold text-gray-900">
            Supprimer le compte ?
        </h2>

        <p class="mt-2 text-sm text-gray-600">
            Entrez votre mot de passe pour confirmer la suppression définitive.
        </p>

        <div class="mt-5">
            <x-input-label for="password" value="Mot de passe" class="sr-only" />

            <x-text-input
                id="password"
                name="password"
                type="password"
                class="mt-1 block w-full"
                placeholder="Mot de passe"
            />

            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <x-secondary-button x-on:click="$dispatch('close')">
                Annuler
            </x-secondary-button>

            <x-danger-button>
                Supprimer
            </x-danger-button>
        </div>
    </form>
</x-modal>

<script>
document.addEventListener('click', function (event) {
    const toggle = event.target.closest('[data-password-toggle]');

    if (!toggle) {
        return;
    }

    const input = document.getElementById(toggle.dataset.passwordToggle);

    if (!input) {
        return;
    }

    input.type = input.type === 'password' ? 'text' : 'password';
    toggle.innerHTML = input.type === 'password'
        ? '<i class="ti ti-eye"></i>'
        : '<i class="ti ti-eye-off"></i>';
});
</script>
@endsection
