@extends('layouts.admin')

@section('title', 'Créer une intégration')

@section('content')
    @include('admin.integrations._style')
    @php($integrationUiMode = 'simple-create')

    <div class="integration-create-screen">
        <div class="integration-create-panel">
            <div class="integration-create-head">
                <div>
                    <div class="integration-create-title">
                        <h1>Créer une nouvelle intégration</h1>
                    </div>
                    <p>Configurez une intégration de livraison avec toutes les informations techniques nécessaires.</p>
                </div>

                <a class="integration-create-close" href="{{ route('admin.integrations.index') }}" aria-label="Fermer">×</a>
            </div>

            <form method="POST" action="{{ route('admin.integrations.store') }}" enctype="multipart/form-data">
                @csrf
                @include('admin.integrations._form', ['integrationUiMode' => $integrationUiMode, 'integrationUiContext' => 'page'])
            </form>
        </div>
    </div>
@endsection
