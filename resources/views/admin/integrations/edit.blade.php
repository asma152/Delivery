@extends('layouts.admin')

@section('title', 'Modifier une intégration')

@section('content')
    @include('admin.integrations._style')
    <div class="integration-page integration-page-builder">
        <section class="integration-launch">
            <div class="integration-launch-copy">
                <span class="integration-kicker">Configuration partenaire</span>
                <h1>Modifier l'intégration</h1>
                <p>Mettez à jour la configuration réelle du partenaire, ses accès techniques et les règles de traitement déjà en place.</p>

                <div class="integration-launch-pills">
                    <span class="integration-chip {{ ($integration->status ?? 'active') === 'active' ? 'ok' : 'warn' }}">
                        {{ ($integration->status ?? 'active') === 'active' ? 'Actif' : 'Inactif' }}
                    </span>
                    @if($integration->type)
                        <span class="integration-chip soft">{{ $integration->type }}</span>
                    @endif
                    <span class="integration-chip dark">{{ $depots->count() }} dépôts disponibles</span>
                </div>
            </div>

            <div class="integration-launch-metrics">
                <article class="integration-launch-card">
                    <span>Dépôts assignables</span>
                    <strong>{{ $depots->count() }}</strong>
                    <small>Couverture disponible</small>
                </article>

                <article class="integration-launch-card">
                    <span>Villes</span>
                    <strong>{{ count($cityOptions) }}</strong>
                    <small>Déclencheurs modifiables</small>
                </article>

                <article class="integration-launch-card">
                    <span>Logo</span>
                    <strong>{{ $integration->logo_path ? 'Oui' : 'Non' }}</strong>
                    <small>{{ $integration->logo_path ? 'Identité visuelle disponible' : 'Ajout optionnel' }}</small>
                </article>
            </div>
        </section>

        <div class="integration-builder">
            <div class="integration-builder-main">
                <form class="integration-builder-form" method="POST" action="{{ route('admin.integrations.update', $integration) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('admin.integrations._form', ['integrationUiContext' => 'page'])
                </form>
            </div>

            <aside class="integration-builder-side">
                <article class="integration-side-card">
                    <span class="integration-side-kicker">Conseil</span>
                    <h3>Avant de publier</h3>

                    <ul class="integration-side-list">
                        <li>Vérifier que les identifiants techniques sont encore valides.</li>
                        <li>Contrôler les dépôts actifs après tout changement de couverture.</li>
                        <li>Confirmer les statuts utilisés dans les flux d'exploitation.</li>
                        <li>Mettre à jour les tarifs avant les prochaines opérations.</li>
                    </ul>
                </article>

                <article class="integration-side-card accent">
                    <span class="integration-side-kicker">Impact</span>
                    <h3>Ce qui est piloté ici</h3>

                    <div class="integration-side-metrics">
                        <div>
                            <strong>Statuts</strong>
                            <span>Envoi, réception et confirmation paiement</span>
                        </div>

                        <div>
                            <strong>Accès</strong>
                            <span>Authentification et exigence code-barres</span>
                        </div>

                        <div>
                            <strong>Tarifs</strong>
                            <span>Livraison et retour du partenaire</span>
                        </div>
                    </div>
                </article>
            </aside>
        </div>
    </div>
@endsection
