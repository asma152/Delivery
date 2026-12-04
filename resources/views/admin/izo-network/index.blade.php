@extends('layouts.admin')

@section('title', 'Wassili Network')
@section('page-title', 'Wassili Network')
@section('page-subtitle', 'Publiez des messages internes : Aid Moubarak, Ramadan, jours feries, annonces...')

@section('content')
@php
    $livePosts = $livePosts ?? collect();
    $currentLivePost = $livePosts->first();
@endphp
<style>
/* ===============================
   WASSILI NETWORK - LIGHT PREMIUM 4D
================================ */

.izo-network-page{
    display:grid;
    gap:18px;
    animation:networkPageIn .45s ease both;
}

.izo-network-hero{
    position:relative;
    overflow:hidden;
    display:grid;
    grid-template-columns:minmax(0,1fr) 260px;
    gap:18px;
    align-items:center;
    padding:20px 24px;
    min-height:150px;
    border-radius:26px;
    color:#07142f;
    background:
        radial-gradient(circle at 10% 20%, rgba(255,122,47,.16), transparent 28%),
        radial-gradient(circle at 90% 15%, rgba(95,53,245,.14), transparent 30%),
        linear-gradient(135deg,#ffffff 0%,#fbf8ff 52%,#fff7f1 100%);
    border:1px solid #ece7ff;
    box-shadow:
        0 18px 40px rgba(46,33,97,.10),
        inset 0 1px 0 rgba(255,255,255,.95);
}

.izo-network-hero::before{
    content:"";
    position:absolute;
    width:150px;
    height:150px;
    right:-45px;
    top:-50px;
    border-radius:999px;
    background:linear-gradient(135deg,rgba(255,122,47,.22),rgba(95,53,245,.16));
    animation:networkFloat 5s ease-in-out infinite;
}

.izo-network-hero::after{
    content:"";
    position:absolute;
    width:90px;
    height:90px;
    left:45%;
    bottom:-42px;
    border-radius:999px;
    background:rgba(95,53,245,.08);
    animation:networkPulse 4s ease-in-out infinite;
}

.izo-network-badge{
    position:relative;
    z-index:2;
    display:inline-flex;
    align-items:center;
    gap:8px;
    width:max-content;
    min-height:30px;
    padding:0 12px;
    border-radius:999px;
    background:#fff;
    border:1px solid #eee7ff;
    color:#2e2161;
    font-size:11px;
    font-weight:950;
    box-shadow:0 8px 20px rgba(46,33,97,.08);
}

.izo-network-hero h2{
    position:relative;
    z-index:2;
    margin-top:12px;
    color:#07142f;
    font-size:26px;
    line-height:1.08;
    font-weight:950;
    letter-spacing:-.04em;
}

.izo-network-hero p{
    position:relative;
    z-index:2;
    margin-top:8px;
    max-width:620px;
    color:#64748b;
    font-size:13px;
    font-weight:750;
    line-height:1.6;
}

.izo-network-hero-preview{
    position:relative;
    z-index:2;
    overflow:hidden;
    display:grid;
    gap:8px;
    padding:16px;
    min-height:118px;
    border-radius:22px;
    background:rgba(255,255,255,.72);
    border:1px solid rgba(255,255,255,.9);
    backdrop-filter:blur(14px);
    box-shadow:
        0 20px 36px rgba(46,33,97,.12),
        inset 0 1px 0 rgba(255,255,255,.9);
    animation:networkCardIn .65s ease both;
}

.izo-network-hero-preview::before{
    content:"";
    position:absolute;
    right:-38px;
    top:-38px;
    width:100px;
    height:100px;
    border-radius:999px;
    background:linear-gradient(135deg,rgba(255,122,47,.18),rgba(95,53,245,.10));
    animation:networkRotate 8s linear infinite;
}

.izo-network-preview-label{
    position:relative;
    z-index:2;
    display:inline-flex;
    align-items:center;
    gap:7px;
    width:max-content;
    min-height:27px;
    padding:0 10px;
    border-radius:999px;
    background:#f2edff;
    color:#2e2161;
    font-size:10px;
    font-weight:950;
}

.izo-network-hero-preview strong{
    position:relative;
    z-index:2;
    color:#07142f;
    font-size:18px;
    font-weight:950;
    letter-spacing:-.03em;
}

.izo-network-hero-preview p{
    position:relative;
    z-index:2;
    margin:0;
    color:#475467;
    font-size:12px;
    font-weight:800;
    line-height:1.45;
}

.izo-network-hero-preview small{
    position:relative;
    z-index:2;
    display:inline-flex;
    width:max-content;
    min-height:26px;
    align-items:center;
    padding:0 10px;
    border-radius:999px;
    background:#fff4ed;
    color:#c2410c;
    font-size:10px;
    font-weight:950;
}

@keyframes networkPageIn{
    from{opacity:0;transform:translateY(10px)}
    to{opacity:1;transform:translateY(0)}
}

@keyframes networkCardIn{
    from{opacity:0;transform:translateY(16px) scale(.97)}
    to{opacity:1;transform:translateY(0) scale(1)}
}

@keyframes networkFloat{
    0%,100%{transform:translateY(0) rotate(0deg)}
    50%{transform:translateY(14px) rotate(8deg)}
}

@keyframes networkPulse{
    0%,100%{transform:scale(1);opacity:.55}
    50%{transform:scale(1.2);opacity:.9}
}

@keyframes networkRotate{
    from{transform:rotate(0deg)}
    to{transform:rotate(360deg)}
}

@media(max-width:900px){
    .izo-network-hero{
        grid-template-columns:1fr;
        padding:18px;
    }

    .izo-network-hero h2{
        font-size:23px;
    }
}
</style>
<div class="izo-network-page">
    <section class="izo-network-hero">
        <div>
            <span class="izo-network-badge">
                <i class="ti ti-speakerphone"></i>
                Communication interne
            </span>
            <h2>Publier un message dans Wassili Network</h2>
            <p>Ecrivez une phrase ou une annonce. Si elle est publiee, elle apparait dans le dashboard puis disparait automatiquement apres 24h.</p>
        </div>

        <div class="izo-network-hero-preview">
            <span class="izo-network-preview-label">
                <i class="ti ti-layout-dashboard"></i>
                Dashboard live
            </span>

            @if($currentLivePost)
                <strong>{{ $currentLivePost->title }}</strong>
                <p>{{ $currentLivePost->message }}</p>
                <small>Visible jusqu'au {{ optional($currentLivePost->expires_at)->format('d/m/Y H:i') }}</small>
            @else
                <strong>Aucune annonce active</strong>
                <p>Publiez un message et il sera visible pendant 24h sur le dashboard Wassili Network.</p>
                <small>Exemple: Aid Moubarak, Ramadan, horaire exceptionnel, felicitation.</small>
            @endif
        </div>
    </section>

    <section class="izo-network-grid">
        <form method="POST" action="{{ route('admin.izo-network.store') }}" class="izo-network-card">
            @csrf

            <h3>Nouveau message</h3>

            <label>Titre</label>
            <input name="title" value="{{ old('title') }}" placeholder="Ex: Aid Moubarak" required>

            <label>Message</label>
            <textarea name="message" rows="5" placeholder="Ex: Aid Moubarak a toute l'equipe Wassili Route..." required>{{ old('message') }}</textarea>

            <label>Categorie</label>
            <select name="category">
                <option value="general">General</option>
                <option value="aid">Aid</option>
                <option value="ramadan">Ramadan</option>
                <option value="jour_ferie">Jour ferie</option>
                <option value="motivation">Motivation</option>
            </select>

            <label class="izo-network-check">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published'))>
                Publier directement
            </label>

            <p class="izo-network-note">
                Une publication apparait tout de suite dans le dashboard et reste visible pendant 24h.
            </p>

            <button type="submit" class="izo-network-btn">
                <i class="ti ti-send"></i>
                Enregistrer
            </button>
        </form>

        <div class="izo-network-list">
            @forelse($posts as $post)
                @php
                    $statusLabel = ! $post->is_published ? 'Brouillon' : ($post->is_active ? 'En ligne 24h' : 'Expire');
                @endphp

                <article class="izo-network-post {{ $post->is_active ? 'active' : ($post->is_published ? 'expired' : '') }}">
                    <form method="POST" action="{{ route('admin.izo-network.update', $post) }}">
                        @csrf
                        @method('PUT')

                        <div class="izo-network-post-head">
                            <span>{{ strtoupper(str_replace('_', ' ', $post->category)) }}</span>
                            <strong>{{ $statusLabel }}</strong>
                        </div>

                        <input name="title" value="{{ $post->title }}" required>
                        <textarea name="message" rows="3" required>{{ $post->message }}</textarea>

                        <select name="category">
                            <option value="general" @selected($post->category === 'general')>General</option>
                            <option value="aid" @selected($post->category === 'aid')>Aid</option>
                            <option value="ramadan" @selected($post->category === 'ramadan')>Ramadan</option>
                            <option value="jour_ferie" @selected($post->category === 'jour_ferie')>Jour ferie</option>
                            <option value="motivation" @selected($post->category === 'motivation')>Motivation</option>
                        </select>

                        <label class="izo-network-check">
                            <input type="checkbox" name="is_published" value="1" @checked($post->is_published)>
                            Publie
                        </label>

                        <div class="izo-network-post-meta">
                            <span>
                                <i class="ti ti-user-circle"></i>
                                {{ $post->creator->name ?? 'Admin Wassili Route' }}
                            </span>

                            @if($post->published_at)
                                <span>
                                    <i class="ti ti-clock-hour-4"></i>
                                    Fin: {{ optional($post->expires_at)->format('d/m/Y H:i') }}
                                </span>
                            @endif
                        </div>

                        <div class="izo-network-actions">
                            <button type="submit" class="izo-network-btn small">
                                Modifier
                            </button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.izo-network.destroy', $post) }}">
                        @csrf
                        @method('DELETE')
                        <button class="izo-network-delete" onclick="return confirm('Supprimer ce message ?')">
                            <i class="ti ti-trash"></i>
                        </button>
                    </form>
                </article>
            @empty
                <div class="izo-network-empty">
                    Aucun message pour le moment.
                </div>
            @endforelse

            {{ $posts->links() }}
        </div>
    </section>
</div>

@endsection
