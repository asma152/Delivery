@extends('layouts.admin')

@section('title', 'Personnel')
@section('page-title', 'Personnel')
@section('page-subtitle', 'Comptes internes, rôles, accès et équipe terrain.')

@section('content')
<style>
:root{--sp:#2e2161;--sp2:#4f46e5;--sp3:#ede9fe}
.sp-page{display:grid;gap:14px;font-family:'Inter','Segoe UI',sans-serif}
.sp-card{background:#fff;border:1px solid #e6ebf2;border-radius:18px;box-shadow:0 4px 20px rgba(15,23,42,.04);padding:16px}
.sp-btn{min-height:34px;border-radius:10px;padding:0 14px;border:1px solid #dbe4ef;background:#fff;color:#101828;font-size:11.5px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;gap:6px;cursor:pointer;white-space:nowrap;text-decoration:none;transition:all .15s}
.sp-btn:hover{background:#f8fafc}
.sp-btn.primary{border:0;background:linear-gradient(135deg,var(--sp),var(--sp2));color:#fff;box-shadow:0 6px 18px rgba(46,33,97,.18)}
.sp-btn.primary:hover{opacity:.9}
.sp-btn.warn{background:#fff7ed;color:#c2410c;border-color:#fed7aa}
.sp-btn.danger{background:#fff1f2;color:#be123c;border-color:#fecdd3}
.sp-btn.soft{background:#f8fafc}

/* Stats */
.sp-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.sp-stat{padding:14px 16px;border-radius:16px;background:#fff;border:1px solid #e6ebf2;box-shadow:0 4px 14px rgba(15,23,42,.03);position:relative;overflow:hidden}
.sp-stat::after{content:'';position:absolute;right:-18px;bottom:-20px;width:72px;height:72px;border-radius:50%;background:var(--c);opacity:.12}
.sp-stat span{font-size:10px;font-weight:800;color:#667085;text-transform:uppercase;letter-spacing:.05em}
.sp-stat strong{display:block;font-size:26px;font-weight:900;color:var(--c);margin-top:6px;letter-spacing:-.02em;position:relative;z-index:1}
.sp-stat.a{--c:#4f46e5}.sp-stat.b{--c:#16a34a}.sp-stat.c{--c:#f97316}.sp-stat.d{--c:#dc2626}

/* Filtre */
.sp-filter-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.sp-input,.sp-select{min-height:36px;border:1px solid #dbe4ef;border-radius:10px;background:#fff;padding:0 12px;color:#101828;font-size:12px;font-weight:600;outline:0}
.sp-input:focus,.sp-select:focus{border-color:var(--sp2);box-shadow:0 0 0 3px rgba(79,70,229,.08)}

/* Tabs rôles */
.sp-role-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px}
.sp-role-tab{display:inline-flex;align-items:center;gap:6px;min-height:32px;padding:0 12px;border-radius:999px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;font-size:11px;font-weight:800;cursor:pointer;transition:all .15s}
.sp-role-tab:hover{border-color:#c7d2fe;background:#eef2ff;color:var(--sp2)}
.sp-role-tab.active{border-color:var(--sp2);background:var(--sp3);color:var(--sp)}
.sp-role-tab .sp-tab-count{min-width:18px;height:18px;border-radius:99px;background:#e0e7ff;color:var(--sp);font-size:9.5px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;padding:0 5px}
.sp-role-tab.active .sp-tab-count{background:var(--sp);color:#fff}

/* Portal section headers */
.sp-portal-section{margin-bottom:4px}
.sp-portal-header{display:flex;align-items:center;gap:8px;padding:6px 10px;border-radius:10px;background:#f8fafc;margin-bottom:8px;border-left:3px solid var(--sp2)}
.sp-portal-header span{font-size:10.5px;font-weight:800;color:#475569;text-transform:uppercase;letter-spacing:.06em}

/* Table */
.sp-table-wrap{overflow-x:auto}
.sp-table{width:100%;min-width:860px;border-collapse:separate;border-spacing:0}
.sp-table th{padding:9px 10px;background:#f8fafc;border-top:1px solid #e6ebf2;border-bottom:1px solid #e6ebf2;text-align:left;color:#475467;font-size:9.5px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap}
.sp-table td{padding:11px 10px;border-bottom:1px solid #edf2f7;vertical-align:middle;font-size:11px}
.sp-table tr:last-child td{border-bottom:0}
.sp-table tr:hover td{background:#fbfcff}

.sp-person{display:flex;gap:9px;align-items:center}
.sp-av{width:34px;height:34px;border-radius:12px;background:linear-gradient(135deg,var(--sp3),#f0eeff);color:var(--sp);font-size:12px;font-weight:900;display:grid;place-items:center;flex-shrink:0}
.sp-name{font-size:12.5px;font-weight:800;color:#101828}
.sp-sub{display:block;font-size:10px;font-weight:600;color:#667085;margin-top:2px;line-height:1.4}
.sp-badge{display:inline-flex;align-items:center;gap:5px;min-height:22px;padding:0 9px;border-radius:999px;font-size:9.5px;font-weight:800;border:1px solid transparent}
.sp-badge.active{background:#ecfdf3;color:#15803d;border-color:#bbf7d0}
.sp-badge.inactive{background:#fff7ed;color:#c2410c;border-color:#fed7aa}
.sp-badge.suspended{background:#fff1f2;color:#be123c;border-color:#fecdd3}
.sp-badge.role{background:#eef2ff;color:#4338ca;border-color:#c7d2fe}
.sp-chip{display:inline-flex;align-items:center;gap:4px;min-height:20px;padding:1px 7px;border-radius:999px;background:#f8fafc;border:1px solid #e6ebf2;color:#475467;font-size:9.5px;font-weight:800}
.sp-chips{display:flex;flex-wrap:wrap;gap:4px}
.sp-actions{display:flex;flex-wrap:wrap;gap:5px;align-items:center}
.sp-icon-btn{width:30px;height:30px;border-radius:9px;border:1px solid #dbe4ef;background:#fff;color:#475467;display:grid;place-items:center;cursor:pointer;transition:all .15s}
.sp-icon-btn:hover{background:var(--sp3);color:var(--sp);border-color:#c7bfff}
.sp-empty{padding:20px;text-align:center;color:#94a3b8;font-size:11px;font-weight:700;background:#f8fafc;border-radius:12px;border:1px dashed #dbe4ef}
.sp-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:12px;color:#667085;font-size:10.5px;font-weight:700;flex-wrap:wrap}
.sp-link{color:var(--sp2);font-size:9.5px;font-weight:800;text-decoration:none}
.sp-link:hover{text-decoration:underline}

/* Modal */
.sp-modal{position:fixed;inset:0;z-index:1200;display:grid;place-items:center;padding:16px;background:rgba(15,23,42,.45);backdrop-filter:blur(8px);opacity:0;visibility:hidden;pointer-events:none;transition:.2s ease}
.sp-modal.active{opacity:1;visibility:visible;pointer-events:auto}
.sp-modal-box{background:#fff;border-radius:20px;border:1px solid #e6ebf2;box-shadow:0 24px 60px rgba(15,23,42,.18);width:min(1060px,100%);max-height:calc(100vh - 32px);overflow:auto;padding:20px}
.sp-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:16px}
.sp-modal-head h3{margin:0;font-size:16px;font-weight:900;color:#101828}
.sp-modal-head p{margin:4px 0 0;font-size:11px;font-weight:600;color:#667085}

/* Form */
.sp-form-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}
.sp-field{display:grid;gap:5px;min-width:0}
.sp-field.full{grid-column:1/-1}
.sp-label{font-size:10.5px;font-weight:800;color:#344054}
.sp-help{font-size:9.5px;font-weight:600;color:#667085;line-height:1.45}

/* Scopes */
.sp-scopes-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:10px}
.sp-scope-card{padding:10px 12px;border-radius:14px;border:1.5px solid #e6ebf2;background:#fafbfe;cursor:pointer;transition:all .15s}
.sp-scope-card:has(input:checked){border-color:var(--sp2);background:#eef2ff}
.sp-scope-card label{display:flex;align-items:flex-start;gap:8px;cursor:pointer}
.sp-scope-card input{margin-top:2px;accent-color:var(--sp2);width:14px;height:14px;flex-shrink:0}
.sp-scope-card strong{display:block;font-size:11px;font-weight:800;color:#101828}
.sp-scope-card span{display:block;font-size:9.5px;font-weight:600;color:#667085;line-height:1.4;margin-top:2px}
.sp-scope-icon{font-size:16px;margin-top:1px;flex-shrink:0}

/* Directory modal - par rôle */
.sp-dir-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px}
.sp-dir-tab{display:inline-flex;align-items:center;gap:6px;min-height:30px;padding:0 11px;border-radius:999px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;font-size:10.5px;font-weight:800;cursor:pointer;transition:all .15s}
.sp-dir-tab:hover{border-color:#c7d2fe;background:#eef2ff;color:var(--sp2)}
.sp-dir-tab.active{background:var(--sp3);border-color:var(--sp2);color:var(--sp)}
.sp-dir-tab .cnt{min-width:16px;height:16px;border-radius:99px;background:#e0e7ff;color:var(--sp);font-size:9px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;padding:0 4px}
.sp-dir-tab.active .cnt{background:var(--sp);color:#fff}
.sp-dir-panel{display:none}.sp-dir-panel.active{display:block}
.sp-dir-table{width:100%;min-width:700px;border-collapse:collapse}
.sp-dir-table th{padding:8px 10px;background:#f8fafc;border-bottom:1px solid #e6ebf2;font-size:9px;font-weight:800;color:#475467;text-transform:uppercase;letter-spacing:.06em;text-align:left}
.sp-dir-table td{padding:10px 10px;border-bottom:1px solid #f1f5f9;font-size:10.5px;vertical-align:middle}
.sp-dir-table tr:last-child td{border-bottom:0}
.sp-dir-table tr:hover td{background:#fbfcff}
.sp-role-group-header{display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:12px;background:linear-gradient(135deg,#f8f7ff,#ede9fe);border:1px solid #ddd6fe;margin-bottom:12px}
.sp-role-group-header i{font-size:20px;color:var(--sp)}
.sp-role-group-header h4{margin:0;font-size:14px;font-weight:800;color:var(--sp)}
.sp-role-group-header span{font-size:11px;font-weight:700;color:#667085;margin-left:auto}

@media(max-width:1080px){.sp-stats{grid-template-columns:repeat(2,1fr)}.sp-scopes-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:720px){.sp-stats{grid-template-columns:repeat(2,1fr)}.sp-form-grid,.sp-scopes-grid{grid-template-columns:1fr}.sp-modal-box{padding:14px}.sp-filter-row{flex-direction:column;align-items:stretch}.sp-input,.sp-select{width:100%}}
</style>

@php
    $roleMeta       = collect($roleOptions)->keyBy('value');
    $roleLabel      = fn (?string $r) => $roleMeta->get((string)$r)['label'] ?? ucfirst(str_replace('_',' ',(string)$r));
    $rolePortal     = fn (?string $r) => $roleMeta->get((string)$r)['portal'] ?? null;
    $roleAdminScope = fn (?string $r) => (bool)($roleMeta->get((string)$r)['can_use_admin_scopes'] ?? false);
    $portalLabel    = fn (?string $r) => match($rolePortal($r)) {
        'driver'  => 'Portail livreur',
        'shipper' => 'Portail expéditeur',
        'hr'      => 'Portail RH / Finance',
        'commercial' => 'Portail commercial',
        default   => 'Portail admin',
    };
    $currentUserId      = (int) auth()->id();
    $managedDepotRoles  = collect($managedDepotRoles ?? [])->map(fn($r)=>(string)$r)->all();
    $driverRoles        = $roleMeta->filter(fn($r)=>($r['portal']??null)==='driver')->keys()->values()->all();
    $defaultCreateRole  = old('role', $roleOptions[0]['value'] ?? '');

    // Groupes pour les tabs de la table principale
    $portalGroups = [
        'all'        => ['label'=>'Tous','icon'=>'ti-users'],
        'admin'      => ['label'=>'Administration','icon'=>'ti-shield-check'],
        'hr'         => ['label'=>'RH / Finance','icon'=>'ti-id-badge'],
        'driver'     => ['label'=>'Livreurs','icon'=>'ti-bike'],
        'shipper'    => ['label'=>'Expéditeurs','icon'=>'ti-building-store'],
        'commercial' => ['label'=>'Commercial','icon'=>'ti-briefcase'],
    ];
    $activePortal = $filters['portal'] ?? '';
@endphp

<div class="sp-page">

    {{-- ── Hero ──────────────────────────────────────────────────────── --}}
    <div class="sp-card" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 18px">
        <div>
            <h2 style="margin:0;font-size:20px;font-weight:900;color:#101828">Gestion du personnel</h2>
            <p style="margin:4px 0 0;font-size:11px;font-weight:600;color:#667085">Créez et gérez les comptes internes — les accès sont pré-configurés par rôle et modifiables.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="sp-btn soft" data-open="dirModal">
                <i class="ti ti-users-group"></i> Annuaire par rôle
            </button>
            <button type="button" class="sp-btn primary" data-open="createModal">
                <i class="ti ti-user-plus"></i> Nouveau compte
            </button>
        </div>
    </div>

    {{-- ── Stats ─────────────────────────────────────────────────────── --}}
    <div class="sp-stats">
        <div class="sp-stat a"><span>Total comptes</span><strong>{{ $stats['total'] ?? 0 }}</strong></div>
        <div class="sp-stat b"><span>Actifs</span><strong>{{ $stats['active'] ?? 0 }}</strong></div>
        <div class="sp-stat c"><span>Inactifs</span><strong>{{ $stats['inactive'] ?? 0 }}</strong></div>
        <div class="sp-stat d"><span>Suspendus</span><strong>{{ $stats['suspended'] ?? 0 }}</strong></div>
    </div>

    {{-- ── Table principale ─────────────────────────────────────────── --}}
    <div class="sp-card">
        {{-- Tabs portail --}}
        <form method="GET" action="{{ route('admin.staff.index') }}" id="portalFilterForm">
            <input type="hidden" name="search" value="{{ $filters['search'] ?? '' }}">
            <div class="sp-role-tabs" style="margin-bottom:12px">
                @foreach($portalGroups as $pKey => $pMeta)
                    @php
                        $isActive = ($pKey === 'all' && $activePortal === '') || $pKey === $activePortal;
                    @endphp
                    <button
                        type="button"
                        class="sp-role-tab {{ $isActive ? 'active' : '' }}"
                        onclick="document.getElementById('portalHidden').value='{{ $pKey === 'all' ? '' : $pKey }}';document.getElementById('portalFilterForm').submit()"
                    >
                        <i class="ti {{ $pMeta['icon'] }}"></i>
                        {{ $pMeta['label'] }}
                    </button>
                @endforeach
                <input type="hidden" id="portalHidden" name="portal" value="{{ $activePortal }}">
            </div>

            {{-- Barre de recherche --}}
            <div class="sp-filter-row" style="margin-bottom:14px">
                <input type="text" name="search" class="sp-input" style="flex:1;min-width:200px"
                    value="{{ $filters['search'] ?? '' }}" placeholder="Rechercher par nom, email, téléphone, rôle…">
                <button type="submit" class="sp-btn primary"><i class="ti ti-search"></i> Rechercher</button>
                <a href="{{ route('admin.staff.index') }}" class="sp-btn"><i class="ti ti-refresh"></i></a>
            </div>
        </form>

        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
            <span style="font-size:13px;font-weight:800;color:#101828">
                {{ $staffMembers->total() }} compte(s)
                @if($activePortal) <span style="font-size:11px;color:#667085">— portail {{ $activePortal }}</span> @endif
            </span>
        </div>

        @if($staffMembers->isEmpty())
            <div class="sp-empty"><i class="ti ti-users" style="font-size:22px;display:block;margin-bottom:6px"></i>Aucun compte trouvé.</div>
        @else
            <div class="sp-table-wrap">
                <table class="sp-table">
                    <thead>
                        <tr>
                            <th style="width:28%">Utilisateur</th>
                            <th style="width:14%">Rôle</th>
                            <th style="width:13%">Dépôt</th>
                            <th style="width:10%">Statut</th>
                            <th style="width:22%">Accès</th>
                            <th style="width:13%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($staffMembers as $staff)
                            @php
                                $initials = collect(preg_split('/\s+/',trim((string)$staff->name))?:[])->filter()->take(2)->map(fn($p)=>strtoupper(mb_substr($p,0,1)))->implode('') ?: 'ST';
                                $resolvedScopes = $staff->resolvedAccessScopes();
                            @endphp
                            <tr>
                                <td>
                                    <div class="sp-person">
                                        <div class="sp-av">{{ $initials }}</div>
                                        <div>
                                            <div class="sp-name">{{ $staff->name }}</div>
                                            <span class="sp-sub">{{ $staff->email }}</span>
                                            @if($staff->phone)<span class="sp-sub">{{ $staff->phone }}</span>@endif
                                        </div>
                                    </div>
                                </td>
                                <td><span class="sp-badge role">{{ $roleLabel($staff->role) }}</span></td>
                                <td>
                                    <div class="sp-chips">
                                        @forelse($staff->depots as $depot)
                                            <span class="sp-chip">{{ $depot->code ?: $depot->name }}</span>
                                        @empty
                                            <span style="font-size:10px;color:#94a3b8">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    <span class="sp-badge {{ $staff->status }}">
                                        {{ $staff->status === 'active' ? 'Actif' : ($staff->status === 'suspended' ? 'Suspendu' : 'Inactif') }}
                                    </span>
                                </td>
                                <td>
                                    @if($roleAdminScope($staff->role))
                                        <div class="sp-chips">
                                            @forelse($resolvedScopes as $scope)
                                                <span class="sp-chip" title="{{ $accessDefinitions[$scope]['description'] ?? '' }}">
                                                    {{ $accessDefinitions[$scope]['label'] ?? ucfirst($scope) }}
                                                </span>
                                            @empty
                                                <span style="font-size:10px;color:#94a3b8">Aucun accès</span>
                                            @endforelse
                                        </div>
                                    @else
                                        <span class="sp-chip"><i class="ti ti-lock-open" style="font-size:11px"></i>{{ $portalLabel($staff->role) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="sp-actions">
                                        <button type="button" class="sp-icon-btn" data-open="editModal{{ $staff->id }}" title="Modifier">
                                            <i class="ti ti-edit" style="font-size:13px"></i>
                                        </button>
                                        @if($staff->id !== $currentUserId)
                                            <form method="POST" action="{{ route('admin.staff.status', $staff) }}" style="display:inline">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $staff->status==='active'?'inactive':'active' }}">
                                                <button type="submit" class="sp-btn {{ $staff->status==='active'?'warn':'' }}" style="min-height:28px;font-size:10px;padding:0 10px">
                                                    <i class="ti {{ $staff->status==='active'?'ti-lock':'ti-lock-open' }}" style="font-size:11px"></i>
                                                    {{ $staff->status==='active'?'Désactiver':'Activer' }}
                                                </button>
                                            </form>
                                            {{-- ── Reset mot de passe ── --}}
                                            <button type="button"
                                                class="sp-btn"
                                                style="min-height:28px;font-size:10px;padding:0 10px;background:#fafaf5;border-color:#e9e5c0;color:#854d0e"
                                                data-open="resetPwdConfirm{{ $staff->id }}"
                                                title="Générer un nouveau mot de passe temporaire"
                                            >
                                                <i class="ti ti-key" style="font-size:11px"></i> MDP
                                            </button>
                                            @if($roleAdminScope($staff->role) && !in_array((string)$staff->role,['admin','super_admin'],true))
                                                <form method="POST" action="{{ route('admin.staff.revoke-access', $staff) }}" style="display:inline">
                                                    @csrf
                                                    <button type="submit" class="sp-btn danger" style="min-height:28px;font-size:10px;padding:0 10px">
                                                        <i class="ti ti-shield-x" style="font-size:11px"></i> Retirer
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="sp-footer">
                <span>{{ $staffMembers->total() }} résultat(s)</span>
                {{ $staffMembers->links() }}
            </div>
        @endif
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════════
     MODAL — ANNUAIRE PAR RÔLE
════════════════════════════════════════════════════════════════ --}}
<div class="sp-modal" id="dirModal">
    <div class="sp-modal-box" style="max-width:1020px">
        <div class="sp-modal-head">
            <div>
                <h3>📋 Annuaire du personnel par rôle</h3>
                <p>Chaque rôle a son propre onglet. Seuls les rôles avec au moins un compte sont affichés.</p>
            </div>
            <button type="button" class="sp-btn" data-close>✕ Fermer</button>
        </div>

        {{-- Tabs par rôle --}}
        <div class="sp-dir-tabs" id="dirTabs">
            @foreach($employeeGroups as $gKey => $group)
                @if($group['count'] > 0)
                    <button type="button"
                        class="sp-dir-tab {{ $loop->first ? 'active' : '' }}"
                        data-dir="{{ $gKey }}"
                        style="--rc:{{ $group['color'] }}"
                    >
                        <i class="{{ $group['icon'] }}" style="font-size:13px;color:{{ $group['color'] }}"></i>
                        {{ $group['label'] }}
                        <span class="cnt">{{ $group['count'] }}</span>
                    </button>
                @endif
            @endforeach
        </div>

        {{-- Panels par rôle --}}
        @foreach($employeeGroups as $gKey => $group)
            @if($group['count'] > 0)
                <div class="sp-dir-panel {{ $loop->first ? 'active' : '' }}" data-dir-panel="{{ $gKey }}">

                    <div class="sp-role-group-header">
                        <i class="{{ $group['icon'] }}" style="font-size:22px;color:{{ $group['color'] }}"></i>
                        <div>
                            <h4 style="color:{{ $group['color'] }}">{{ $group['label'] }}</h4>
                            <span style="font-size:10px;color:#667085">Portail : {{ ucfirst($group['portal']) }}</span>
                        </div>
                        <span style="margin-left:auto;background:#f8fafc;border:1px solid #e6ebf2;border-radius:999px;padding:3px 12px;font-size:11px;font-weight:800;color:#475569">
                            {{ $group['count'] }} compte(s)
                        </span>
                    </div>

                    <div style="overflow-x:auto">
                        <table class="sp-dir-table">
                            <thead>
                                <tr>
                                    <th>Employé</th>
                                    <th>Dépôt</th>
                                    <th>Statut</th>
                                    <th>CIN</th>
                                    <th>Dernière connexion</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group['users'] as $emp)
                                    @php
                                        $ei = collect(preg_split('/\s+/',trim((string)$emp->name))?:[])->filter()->take(2)->map(fn($p)=>strtoupper(mb_substr($p,0,1)))->implode('') ?: 'EM';
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="sp-person">
                                                <div class="sp-av" style="background:{{ $group['color'] }}18;color:{{ $group['color'] }}">{{ $ei }}</div>
                                                <div>
                                                    <div class="sp-name">{{ $emp->name }}</div>
                                                    <span class="sp-sub">{{ $emp->email }}</span>
                                                    @if($emp->phone)<span class="sp-sub">{{ $emp->phone }}</span>@endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sp-chips">
                                                @forelse($emp->depots as $d)
                                                    <span class="sp-chip">{{ $d->code ?: $d->name }}</span>
                                                @empty <span style="color:#94a3b8;font-size:10px">—</span>
                                                @endforelse
                                            </div>
                                        </td>
                                        <td>
                                            <span class="sp-badge {{ $emp->status }}">
                                                {{ $emp->status==='active'?'Actif':($emp->status==='suspended'?'Suspendu':'Inactif') }}
                                            </span>
                                        </td>
                                        <td style="font-size:10px;color:#475569">
                                            {{ $emp->cin ?: '—' }}
                                            @if($emp->cin_document_path)
                                                <a href="{{ asset('storage/'.$emp->cin_document_path) }}" class="sp-link" target="_blank">📎 CIN</a>
                                            @endif
                                        </td>
                                        <td style="font-size:10px;color:#667085">
                                            {{ $emp->last_login_at ? \Carbon\Carbon::parse($emp->last_login_at)->diffForHumans() : 'Jamais' }}
                                        </td>
                                        <td>
                                            <div class="sp-actions">
                                                <button type="button" class="sp-btn soft" data-open="editModal{{ $emp->id }}" style="font-size:10px;min-height:28px;padding:0 10px">
                                                    <i class="ti ti-edit" style="font-size:11px"></i> Modifier
                                                </button>
                                                @if($emp->id !== $currentUserId)
                                                    @if(in_array((string)$emp->role, $driverRoles, true))
                                                        <a href="{{ route('admin.drivers.show', $emp) }}" class="sp-btn soft" style="font-size:10px;min-height:28px;padding:0 10px">
                                                            <i class="ti ti-eye" style="font-size:11px"></i> Profil
                                                        </a>
                                                    @else
                                                        <form method="POST" action="{{ route('admin.staff.status', $emp) }}" style="display:inline">
                                                            @csrf
                                                            <input type="hidden" name="status" value="{{ $emp->status==='active'?'inactive':'active' }}">
                                                            <button type="submit" class="sp-btn {{ $emp->status==='active'?'warn':'' }}" style="font-size:10px;min-height:28px;padding:0 10px">
                                                                {{ $emp->status==='active'?'Désactiver':'Activer' }}
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════════
     MODAL — CRÉER UN COMPTE
════════════════════════════════════════════════════════════════ --}}
<div class="sp-modal" id="createModal">
    <div class="sp-modal-box">
        <div class="sp-modal-head">
            <div>
                <h3>➕ Créer un compte personnel</h3>
                <p>Les accès sont pré-cochés selon le rôle — modifiables librement avant de sauvegarder.</p>
            </div>
            <button type="button" class="sp-btn" data-close>✕ Fermer</button>
        </div>

        <form method="POST" action="{{ route('admin.staff.store') }}" class="sp-form-grid" enctype="multipart/form-data">
            @csrf
            <div class="sp-field">
                <label class="sp-label" for="c_name">Nom complet *</label>
                <input class="sp-input" id="c_name" name="name" value="{{ old('name') }}" required style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label" for="c_email">Email *</label>
                <input class="sp-input" type="email" id="c_email" name="email" value="{{ old('email') }}" required style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label" for="c_phone">Téléphone</label>
                <input class="sp-input" id="c_phone" name="phone" value="{{ old('phone') }}" style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label" for="c_role">Rôle *</label>
                <select class="sp-select" id="c_role" name="role" required style="width:100%" data-staff-role>
                    @foreach($roleOptions as $role)
                        <option
                            value="{{ $role['value'] }}"
                            data-manages-depots="{{ $role['manages_depots']?'1':'0' }}"
                            data-can-use-admin-scopes="{{ $role['can_use_admin_scopes']?'1':'0' }}"
                            @selected($defaultCreateRole === $role['value'])
                        >{{ $role['label'] }} — {{ strtoupper($role['portal']) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp-field">
                <label class="sp-label" for="c_status">Statut *</label>
                <select class="sp-select" id="c_status" name="status" required style="width:100%">
                    @foreach($statusOptions as $s)
                        <option value="{{ $s['value'] }}" @selected(old('status','active')===$s['value'])>{{ $s['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp-field">
                <label class="sp-label" for="c_cin">CIN</label>
                <input class="sp-input" id="c_cin" name="cin" value="{{ old('cin') }}" maxlength="8" placeholder="8 chiffres" style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label" for="c_cin_doc">Photo CIN</label>
                <input class="sp-input" type="file" id="c_cin_doc" name="cin_document" accept=".jpg,.jpeg,.png,.webp" style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label" for="c_pwd">Mot de passe *</label>
                <input class="sp-input" type="password" id="c_pwd" name="password" required style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label" for="c_pwd2">Confirmation *</label>
                <input class="sp-input" type="password" id="c_pwd2" name="password_confirmation" required style="width:100%">
            </div>

            {{-- Dépôt --}}
            <div class="sp-field full" id="c_depot_block" style="{{ in_array(old('role'),$managedDepotRoles,true)?'':'display:none' }}">
                <label class="sp-label">Dépôt(s) à affecter</label>
                <div class="sp-help">Sélectionnez le ou les dépôts gérés par ce responsable.</div>
                <select class="sp-select" name="depot_ids[]" multiple size="5" style="width:100%;margin-top:6px;min-height:100px;padding:6px">
                    @foreach($depotOptions as $depot)
                        <option value="{{ $depot->id }}" @selected(in_array($depot->id,old('depot_ids',[]),true))>{{ $depot->code }} — {{ $depot->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Accès modules --}}
            <div class="sp-field full" id="c_scopes_block" style="{{ $roleAdminScope($defaultCreateRole)?'':'display:none' }}">
                <label class="sp-label">
                    Accès autorisés
                    <span style="font-weight:600;color:#667085;font-size:9.5px;margin-left:6px">Les cases sont pré-cochées selon le rôle — modifiables librement</span>
                </label>
                <div class="sp-scopes-grid">
                    @foreach($accessDefinitions as $scope => $def)
                        <div class="sp-scope-card">
                            <label>
                                <input type="checkbox" name="access_scopes[]" value="{{ $scope }}"
                                    id="c_scope_{{ $scope }}"
                                    @checked(in_array($scope, old('access_scopes',
                                        \App\Support\Admin\AdminAccessMatrix::defaultScopesForRole($defaultCreateRole)
                                    ), true))
                                >
                                <span>
                                    <i class="{{ $def['icon'] }} sp-scope-icon" style="color:{{ $def['color'] }}"></i>
                                </span>
                                <span>
                                    <strong>{{ $def['label'] }}</strong>
                                    <span>{{ $def['description'] }}</span>
                                </span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="sp-field full" style="display:flex;justify-content:flex-end;gap:8px;margin-top:4px">
                <button type="button" class="sp-btn" data-close>Annuler</button>
                <button type="submit" class="sp-btn primary"><i class="ti ti-device-floppy"></i> Créer le compte</button>
            </div>
        </form>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════════
     MODALS ÉDITION
════════════════════════════════════════════════════════════════ --}}
@foreach($staffMembers as $staff)
<div class="sp-modal" id="editModal{{ $staff->id }}">
    <div class="sp-modal-box">
        <div class="sp-modal-head">
            <div>
                <h3>✏️ Modifier — {{ $staff->name }}</h3>
                <p>{{ $roleLabel($staff->role) }} · {{ $staff->email }}</p>
            </div>
            <button type="button" class="sp-btn" data-close>✕ Fermer</button>
        </div>

        <form method="POST" action="{{ route('admin.staff.update', $staff) }}" class="sp-form-grid" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="sp-field">
                <label class="sp-label">Nom *</label>
                <input class="sp-input" name="name" value="{{ old('name',$staff->name) }}" required style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label">Email *</label>
                <input class="sp-input" type="email" name="email" value="{{ old('email',$staff->email) }}" required style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label">Téléphone</label>
                <input class="sp-input" name="phone" value="{{ old('phone',$staff->phone) }}" style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label">Rôle *</label>
                <select class="sp-select" name="role" required style="width:100%" data-staff-role data-staff-id="{{ $staff->id }}">
                    @foreach($roleOptions as $role)
                        <option value="{{ $role['value'] }}"
                            data-manages-depots="{{ $role['manages_depots']?'1':'0' }}"
                            data-can-use-admin-scopes="{{ $role['can_use_admin_scopes']?'1':'0' }}"
                            @selected(old('role',$staff->role)===$role['value'])
                        >{{ $role['label'] }} — {{ strtoupper($role['portal']) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp-field">
                <label class="sp-label">Statut *</label>
                <select class="sp-select" name="status" required style="width:100%">
                    @foreach($statusOptions as $s)
                        <option value="{{ $s['value'] }}" @selected(old('status',$staff->status)===$s['value'])>{{ $s['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp-field">
                <label class="sp-label">CIN</label>
                <input class="sp-input" name="cin" value="{{ old('cin',$staff->cin) }}" maxlength="8" style="width:100%">
            </div>
            <div class="sp-field">
                <label class="sp-label">Photo CIN</label>
                <input class="sp-input" type="file" name="cin_document" accept=".jpg,.jpeg,.png,.webp" style="width:100%">
                @if($staff->cin_document_path)
                    <a href="{{ asset('storage/'.$staff->cin_document_path) }}" class="sp-link" target="_blank">📎 Voir CIN actuel</a>
                @endif
            </div>
            {{-- ── Mot de passe actuel (déchiffré) ── --}}
            <div class="sp-field full">
                <label class="sp-label">
                    Mot de passe actuel
                    <span style="font-weight:600;color:#667085;font-size:9px;margin-left:5px">— visible uniquement par l'administrateur</span>
                </label>
                @php
                    $decryptedPwd = null;
                    try {
                        $decryptedPwd = $staff->password_plain_enc
                            ? \Illuminate\Support\Facades\Crypt::decryptString($staff->password_plain_enc)
                            : null;
                    } catch (\Exception $e) { $decryptedPwd = null; }
                @endphp
                @if($decryptedPwd)
                    <div style="display:flex;align-items:center;gap:8px;margin-top:4px">
                        <input
                            id="pwd_display_{{ $staff->id }}"
                            type="password"
                            value="{{ $decryptedPwd }}"
                            readonly
                            class="sp-input"
                            style="flex:1;font-family:'Courier New',monospace;font-size:13px;font-weight:800;letter-spacing:.06em;background:#f9fafb;color:#1e1b4b;cursor:default"
                            autocomplete="off"
                        >
                        <button type="button"
                            class="sp-btn"
                            style="min-height:36px;padding:0 12px;flex-shrink:0"
                            onclick="izoTogglePwd(this,'pwd_display_{{ $staff->id }}')"
                            title="Afficher / masquer"
                        ><i class="ti ti-eye" style="font-size:14px"></i></button>
                        <button type="button"
                            class="sp-btn"
                            style="min-height:36px;padding:0 12px;flex-shrink:0;background:#f0fdf4;border-color:#86efac;color:#166534"
                            onclick="izoMdpCopy(this,'pwd_display_{{ $staff->id }}_copy')"
                            title="Copier le mot de passe"
                        ><i class="ti ti-copy" style="font-size:13px"></i></button>
                        {{-- Span caché pour la copie (input type=password ne se copie pas toujours bien) --}}
                        <span id="pwd_display_{{ $staff->id }}_copy" style="position:absolute;opacity:0;pointer-events:none;font-size:0">{{ $decryptedPwd }}</span>
                    </div>
                @else
                    <div style="margin-top:4px;display:flex;align-items:center;gap:8px;padding:9px 12px;background:#f8fafc;border:1px dashed #dbe4ef;border-radius:10px;color:#94a3b8;font-size:11px;font-weight:700">
                        <i class="ti ti-info-circle" style="font-size:15px"></i>
                        Mot de passe non disponible — ce compte a été créé avant la mise à jour. Utilisez le bouton <strong style="color:#ca8a04">🔑 MDP</strong> pour en générer un nouveau.
                    </div>
                @endif
            </div>

            <div class="sp-field">
                <label class="sp-label">Changer le mot de passe</label>
                <input class="sp-input" type="password" name="password" style="width:100%" placeholder="Laisser vide = garder l'actuel">
            </div>
            <div class="sp-field">
                <label class="sp-label">Confirmation</label>
                <input class="sp-input" type="password" name="password_confirmation" style="width:100%">
            </div>

            <div class="sp-field full" id="e_depot_block_{{ $staff->id }}" style="{{ in_array((string)$staff->role,$managedDepotRoles,true)?'':'display:none' }}">
                <label class="sp-label">Dépôt(s)</label>
                <select class="sp-select" name="depot_ids[]" multiple size="5" style="width:100%;margin-top:6px;min-height:100px;padding:6px">
                    @foreach($depotOptions as $depot)
                        <option value="{{ $depot->id }}" @selected(in_array($depot->id,old('depot_ids',$staff->depots->pluck('id')->all()),true))>{{ $depot->code }} — {{ $depot->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sp-field full" id="e_scopes_block_{{ $staff->id }}" style="{{ $roleAdminScope(old('role',$staff->role))?'':'display:none' }}">
                <label class="sp-label">Accès autorisés</label>
                <div class="sp-scopes-grid">
                    @foreach($accessDefinitions as $scope => $def)
                        <div class="sp-scope-card">
                            <label>
                                <input type="checkbox" name="access_scopes[]" value="{{ $scope }}"
                                    id="e_scope_{{ $staff->id }}_{{ $scope }}"
                                    @checked(in_array($scope, old('access_scopes',$staff->resolvedAccessScopes()), true))
                                >
                                <span><i class="{{ $def['icon'] }} sp-scope-icon" style="color:{{ $def['color'] }}"></i></span>
                                <span>
                                    <strong>{{ $def['label'] }}</strong>
                                    <span>{{ $def['description'] }}</span>
                                </span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="sp-field full" style="display:flex;justify-content:flex-end;gap:8px;margin-top:4px">
                <button type="button" class="sp-btn" data-close>Annuler</button>
                <button type="submit" class="sp-btn primary"><i class="ti ti-device-floppy"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>
@endforeach

<script>
(() => {
// ── Données scopes par défaut (injectées PHP → JS) ────────────────────
const roleDefaultScopes = @json($roleDefaultScopesMap ?? []);

// ── Modals ────────────────────────────────────────────────────────────
const openModal  = id => { const m = document.getElementById(id); if(m) m.classList.add('active'); };
const closeModal = m => m?.classList.remove('active');

document.querySelectorAll('[data-open]').forEach(b => b.addEventListener('click', () => openModal(b.dataset.open)));
document.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => closeModal(b.closest('.sp-modal'))));
document.querySelectorAll('.sp-modal').forEach(m => m.addEventListener('click', e => { if(e.target===m) closeModal(m); }));

// ── Annuaire — tabs par rôle ──────────────────────────────────────────
const dirTabs   = document.querySelectorAll('[data-dir]');
const dirPanels = document.querySelectorAll('[data-dir-panel]');
dirTabs.forEach(tab => {
    tab.addEventListener('click', () => {
        const key = tab.dataset.dir;
        dirTabs.forEach(t => t.classList.toggle('active', t.dataset.dir===key));
        dirPanels.forEach(p => p.classList.toggle('active', p.dataset.dirPanel===key));
    });
});

// ── Sync role → dépôt + scopes + auto-check des défauts ──────────────
const syncRole = (select) => {
    const form  = select.closest('form');
    const opt   = select.options[select.selectedIndex];
    const role  = select.value;
    const managesDepots   = opt?.dataset.managesDepots === '1';
    const canUseScopes    = opt?.dataset.canUseAdminScopes === '1';
    const staffId         = select.dataset.staffId || 'c'; // 'c' = create form

    // Bloc dépôt
    const depotBlock = staffId === 'c'
        ? document.getElementById('c_depot_block')
        : document.getElementById(`e_depot_block_${staffId}`);
    if(depotBlock) depotBlock.style.display = managesDepots ? '' : 'none';

    // Bloc accès
    const scopeBlock = staffId === 'c'
        ? document.getElementById('c_scopes_block')
        : document.getElementById(`e_scopes_block_${staffId}`);
    if(scopeBlock) {
        scopeBlock.style.display = canUseScopes ? '' : 'none';

        // ── Auto-cocher les scopes par défaut du rôle ──────────────────
        // Seulement pour le formulaire de CRÉATION (staffId === 'c')
        // Pour l'édition, on garde les scopes actuels du compte
        if(staffId === 'c' && canUseScopes) {
            const defaults = roleDefaultScopes[role] || [];
            scopeBlock.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                cb.checked = defaults.includes(cb.value);
                cb.disabled = false;
            });
        }
    }
};

document.querySelectorAll('[data-staff-role]').forEach(sel => {
    sel.addEventListener('change', () => syncRole(sel));
    syncRole(sel); // init au chargement
});

// ── Ouvrir le bon modal si erreur de validation ───────────────────────
@if($errors->any())
    openModal('createModal');
@endif

// ── Auto-ouvrir le modal mot de passe réinitialisé (flash session) ───
@if(session('password_reset'))
    openModal('pwdResetResultModal');
@endif
})();

// ── Afficher / masquer le mot de passe ───────────────────────────────
function izoTogglePwd(btn, inputId) {
    const inp = document.getElementById(inputId);
    if(!inp) return;
    const shown = inp.type === 'text';
    inp.type = shown ? 'password' : 'text';
    btn.innerHTML = shown
        ? '<i class="ti ti-eye" style="font-size:14px"></i>'
        : '<i class="ti ti-eye-off" style="font-size:14px"></i>';
    btn.style.background = shown ? '' : '#eef2ff';
    btn.style.borderColor = shown ? '' : '#c7d2fe';
    btn.style.color = shown ? '' : '#4338ca';
}

// ── Copier dans le presse-papier ──────────────────────────────────────
function izoMdpCopy(btn, targetId) {
    const val = document.getElementById(targetId)?.textContent?.trim() || '';
    if(!val) return;
    navigator.clipboard?.writeText(val).then(() => {
        btn.innerHTML = '<i class="ti ti-check"></i> Copié !';
        btn.style.background = '#ecfdf3';
        btn.style.color = '#15803d';
        setTimeout(() => {
            btn.innerHTML = '<i class="ti ti-copy"></i> Copier';
            btn.style.background = '';
            btn.style.color = '';
        }, 2200);
    }).catch(() => {
        // fallback selection
        const el = document.getElementById(targetId);
        const range = document.createRange(); range.selectNode(el);
        window.getSelection().removeAllRanges(); window.getSelection().addRange(range);
        document.execCommand('copy');
        btn.textContent = 'Copié !';
    });
}
</script>

{{-- ════════════════════════════════════════════════════════════════
     MODALS CONFIRMATION + RÉSULTAT — RESET MOT DE PASSE
════════════════════════════════════════════════════════════════ --}}

{{-- Modale de confirmation par utilisateur --}}
@foreach($staffMembers as $staff)
    @if($staff->id !== $currentUserId)
    <div class="sp-modal" id="resetPwdConfirm{{ $staff->id }}">
        <div class="sp-modal-box" style="max-width:440px;text-align:center">
            <div style="margin-bottom:14px">
                <div style="width:52px;height:52px;border-radius:14px;background:#fefce8;border:2px solid #fde68a;display:inline-grid;place-items:center;margin-bottom:10px">
                    <i class="ti ti-key" style="font-size:26px;color:#ca8a04"></i>
                </div>
                <h3 style="margin:0;font-size:16px;font-weight:900;color:#101828">Réinitialiser le mot de passe ?</h3>
                <p style="margin:8px 0 0;font-size:12px;font-weight:600;color:#667085">
                    Un nouveau mot de passe temporaire sera généré pour <strong>{{ $staff->name }}</strong>.<br>
                    L'ancien mot de passe sera immédiatement remplacé.
                </p>
                <div style="margin:12px auto 0;padding:10px 14px;background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;font-size:10.5px;font-weight:700;color:#9a3412;max-width:360px">
                    ⚠️ Le mot de passe actuel de cet utilisateur sera perdu. Communiquez le nouveau mot de passe immédiatement.
                </div>
            </div>
            <div style="display:flex;gap:8px;justify-content:center">
                <button type="button" class="sp-btn" data-close>Annuler</button>
                <form method="POST" action="{{ route('admin.staff.reset-password', $staff) }}" style="display:inline">
                    @csrf
                    <button type="submit" class="sp-btn" style="background:#fefce8;border-color:#fde68a;color:#92400e;font-weight:800">
                        <i class="ti ti-key"></i> Oui, générer un nouveau mot de passe
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif
@endforeach

{{-- Modale résultat — s'ouvre automatiquement si session flash 'password_reset' --}}
@if(session('password_reset'))
@php $pr = session('password_reset'); @endphp
<div class="sp-modal active" id="pwdResetResultModal">
    <div class="sp-modal-box" style="max-width:460px;text-align:center">
        <div style="margin-bottom:6px">
            <div style="width:54px;height:54px;border-radius:14px;background:#ecfdf3;border:2px solid #bbf7d0;display:inline-grid;place-items:center;margin-bottom:10px">
                <i class="ti ti-lock-open" style="font-size:26px;color:#15803d"></i>
            </div>
            <h3 style="margin:0;font-size:16px;font-weight:900;color:#101828">Mot de passe réinitialisé ✓</h3>
            <p style="margin:6px 0 10px;font-size:11px;font-weight:600;color:#667085">
                Compte de <strong>{{ $pr['name'] }}</strong> — {{ $pr['email'] }}
            </p>
        </div>

        {{-- Affichage du mot de passe --}}
        <div style="background:#f0fdf4;border:2px solid #86efac;border-radius:14px;padding:16px;margin:0 0 14px">
            <div style="font-size:10px;font-weight:800;color:#166534;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px">
                🔑 Nouveau mot de passe temporaire
            </div>
            <div id="pwdResetValue" style="font-family:'Courier New',Courier,monospace;font-size:22px;font-weight:900;color:#14532d;letter-spacing:.12em;background:#fff;border:1.5px solid #bbf7d0;border-radius:10px;padding:10px 16px;display:inline-block;min-width:220px;user-select:all">{{ $pr['plain'] }}</div>
            <div style="margin-top:10px">
                <button type="button"
                    class="sp-btn"
                    style="background:#dcfce7;border-color:#86efac;color:#166534;font-size:11px"
                    onclick="izoMdpCopy(this,'pwdResetValue')"
                >
                    <i class="ti ti-copy"></i> Copier
                </button>
            </div>
        </div>

        <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:10px 14px;font-size:10.5px;font-weight:700;color:#92400e;margin-bottom:14px;text-align:left">
            📋 <strong>Instructions :</strong><br>
            1. Copiez ce mot de passe<br>
            2. Communiquez-le à <strong>{{ $pr['name'] }}</strong> par téléphone ou message sécurisé<br>
            3. Demandez-lui de le changer après sa prochaine connexion<br>
            <span style="color:#dc2626;font-size:9.5px">⚠️ Ce mot de passe ne sera plus affiché — fermez uniquement après avoir copié.</span>
        </div>

        <button type="button" class="sp-btn primary" style="width:100%" data-close>
            <i class="ti ti-check"></i> J'ai bien noté le mot de passe — Fermer
        </button>
    </div>
</div>
@endif

@endsection
