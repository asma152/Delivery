@extends('layouts.hr')

@section('title', 'Organigramme')
@section('page-title', 'Organigramme RH')
@section('page-subtitle', 'Repartition des equipes par famille de roles et rattachement depot.')

@section('content')
@include('hr._style')

<div class="hr-shell">
    <section class="hr-hero">
        <div class="hr-hero-copy">
            <h2>Organigramme interne</h2>
            <p>Lecture rapide des poles de la societe: exploitation, depot, service client, finance et terrain.</p>
        </div>
    </section>

    <section class="hr-stats">
        <article class="hr-stat-card">
            <div class="hr-stat-top"><span>Collaborateurs</span><div class="hr-stat-icon hr-icon-purple"><i class="ti ti-users"></i></div></div>
            <strong>{{ number_format($total, 0, ',', ' ') }}</strong>
            <small>Total comptes internes</small>
        </article>
        <article class="hr-stat-card">
            <div class="hr-stat-top"><span>Groupes</span><div class="hr-stat-icon hr-icon-blue"><i class="ti ti-sitemap"></i></div></div>
            <strong>{{ number_format($groups->count(), 0, ',', ' ') }}</strong>
            <small>Blocs organigramme</small>
        </article>
    </section>

    <div class="hr-grid-3-bottom" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        @foreach($groups as $group)
            <section class="hr-card">
                <div class="hr-card-head">
                    <div>
                        <h3>{{ $group['label'] }}</h3>
                        <p>{{ $group['count'] }} membre(s)</p>
                    </div>
                </div>

                <div class="hr-list">
                    @foreach($group['users'] as $user)
                        <div class="hr-list-item">
                            <div class="hr-user">
                                <div class="hr-avatar">
                                    @if($user->profile_photo_path)
                                        <img src="{{ asset('storage/' . $user->profile_photo_path) }}" alt="{{ $user->name }}">
                                    @else
                                        {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                    @endif
                                </div>
                                <div class="hr-user-copy">
                                    <strong>{{ $user->name }}</strong>
                                    <span>{{ $user->email ?: $user->phone }}</span>
                                </div>
                            </div>
                            <span class="hr-pill {{ $user->status === 'active' ? 'active' : 'inactive' }}">
                                {{ $user->status === 'active' ? 'Actif' : 'Inactif' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection
