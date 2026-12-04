@extends('layouts.driver')

@section('title', 'Historique runsheets')
@section('page-title', 'Historique des runsheets')
@section('page-subtitle', 'Toutes vos tournées précédentes avec statistiques, filtres et détails.')

@push('styles')
    @include('driver.partials.styles')
    <style>
        :root {
            --izo-navy: #17134f;
            --izo-deep: #1a1033;
            --izo-purple: #6d4aff;
            --izo-purple-2: #8b5cf6;
            --izo-soft: #f4f1ff;
            --izo-green: #22c55e;
            --izo-orange: #f97316;
            --izo-red: #ef4444;
            --izo-line: #e9edf5;
            --izo-muted: #64748b;
            --izo-card: #ffffff;
            --izo-bg: #f6f8fc;
            --izo-shadow: 0 18px 45px rgba(15, 23, 42, .08);
        }

        .izo-history {
            display: grid;
            gap: 18px;
        }

        .izo-history-hero {
            position: relative;
            overflow: hidden;
            border-radius: 28px;
            padding: 24px;
            color: #fff;
            background:
                radial-gradient(circle at top right, rgba(139, 92, 246, .95), transparent 32%),
                linear-gradient(135deg, var(--izo-deep), var(--izo-purple));
            box-shadow: 0 22px 55px rgba(109, 74, 255, .22);
        }

        .izo-history-hero::after {
            content: "";
            position: absolute;
            right: -80px;
            bottom: -90px;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .12);
        }

        .izo-history-hero-content {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
        }

        .izo-history-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 13px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .14);
            border: 1px solid rgba(255, 255, 255, .18);
            font-size: 11px;
            font-weight: 950;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .izo-history-hero h2 {
            margin: 12px 0 7px;
            font-size: clamp(26px, 4vw, 42px);
            line-height: 1.05;
            font-weight: 950;
        }

        .izo-history-hero p {
            margin: 0;
            max-width: 620px;
            color: rgba(255, 255, 255, .78);
            font-size: 13px;
            font-weight: 750;
            line-height: 1.6;
        }

        .izo-history-export {
            min-height: 44px;
            padding: 0 18px;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #fff;
            color: var(--izo-purple);
            text-decoration: none;
            font-size: 13px;
            font-weight: 950;
            box-shadow: 0 14px 30px rgba(0, 0, 0, .14);
            white-space: nowrap;
        }

        .izo-history-stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
        }

        .izo-history-stat {
            position: relative;
            overflow: hidden;
            padding: 18px;
            border-radius: 24px;
            border: 1px solid var(--izo-line);
            background: var(--izo-card);
            box-shadow: var(--izo-shadow);
        }

        .izo-history-stat::before {
            content: "";
            position: absolute;
            inset: 0 0 auto;
            height: 4px;
            background: linear-gradient(90deg, var(--tone), transparent);
        }

        .izo-history-stat i {
            width: 42px;
            height: 42px;
            border-radius: 16px;
            display: inline-grid;
            place-items: center;
            color: var(--tone);
            background: color-mix(in srgb, var(--tone) 12%, white);
            font-size: 22px;
        }

        .izo-history-stat small {
            display: block;
            margin-top: 13px;
            color: var(--izo-muted);
            font-size: 11px;
            font-weight: 950;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        .izo-history-stat strong {
            display: block;
            margin-top: 6px;
            color: var(--izo-navy);
            font-size: 28px;
            font-weight: 950;
        }

        .izo-history-stat span {
            display: block;
            margin-top: 4px;
            color: var(--izo-muted);
            font-size: 12px;
            font-weight: 750;
        }

        .izo-history-panel {
            overflow: hidden;
            border: 1px solid var(--izo-line);
            border-radius: 28px;
            background: rgba(255, 255, 255, .92);
            box-shadow: var(--izo-shadow);
        }

        .izo-history-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding: 20px 22px;
            border-bottom: 1px solid var(--izo-line);
            background: linear-gradient(180deg, #fff, #fbfcff);
        }

        .izo-history-panel-head h3 {
            margin: 0;
            color: var(--izo-navy);
            font-size: 22px;
            font-weight: 950;
        }

        .izo-history-panel-head p {
            margin: 5px 0 0;
            color: var(--izo-muted);
            font-size: 13px;
            font-weight: 750;
        }

        .izo-history-body {
            padding: 18px;
        }

        .izo-history-filter {
            display: grid;
            grid-template-columns: minmax(220px, 1.4fr) repeat(4, minmax(150px, 1fr)) auto auto;
            gap: 10px;
            margin-bottom: 16px;
        }

        .izo-history-input,
        .izo-history-select {
            width: 100%;
            height: 44px;
            border: 1px solid #dbe4ef;
            border-radius: 15px;
            padding: 0 13px;
            background: #fff;
            color: var(--izo-navy);
            outline: none;
            font-size: 12px;
            font-weight: 850;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
        }

        .izo-history-input:focus,
        .izo-history-select:focus {
            border-color: var(--izo-purple);
            box-shadow: 0 0 0 4px rgba(109, 74, 255, .12);
        }

        .izo-history-btn {
            height: 44px;
            padding: 0 16px;
            border: 0;
            border-radius: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            font-size: 12px;
            font-weight: 950;
            color: var(--izo-navy);
            background: #f8fafc;
        }

        .izo-history-btn.primary {
            color: #fff;
            background: linear-gradient(135deg, var(--izo-deep), var(--izo-purple));
            box-shadow: 0 12px 24px rgba(109, 74, 255, .18);
        }

        .izo-history-table-wrap {
            overflow: auto;
            border: 1px solid var(--izo-line);
            border-radius: 22px;
        }

        .izo-history-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1020px;
        }

        .izo-history-table th {
            position: sticky;
            top: 0;
            z-index: 1;
            padding: 14px 13px;
            text-align: left;
            background: #f8fafc;
            color: var(--izo-muted);
            font-size: 11px;
            font-weight: 950;
            text-transform: uppercase;
            letter-spacing: .03em;
        }

        .izo-history-table td {
            padding: 15px 13px;
            border-top: 1px solid #edf2f7;
            color: #1e293b;
            font-size: 12px;
            font-weight: 850;
            white-space: nowrap;
        }

        .izo-history-table tbody tr {
            transition: background .2s ease, transform .2s ease;
        }

        .izo-history-table tbody tr:hover {
            background: #fbfaff;
        }

        .izo-runsheet-id {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--izo-navy);
            font-weight: 950;
        }

        .izo-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 950;
        }

        .izo-pill.open {
            color: #15803d;
            background: #dcfce7;
        }

        .izo-pill.closed {
            color: #475569;
            background: #e2e8f0;
        }

        .izo-rate strong {
            display: block;
            color: var(--izo-navy);
            font-size: 12px;
            font-weight: 950;
        }

        .izo-progress {
            width: 92px;
            height: 7px;
            margin-top: 6px;
            overflow: hidden;
            border-radius: 999px;
            background: #edf2f7;
        }

        .izo-progress span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--izo-green), var(--izo-purple));
        }

        .izo-history-action {
            width: 38px;
            height: 38px;
            border-radius: 14px;
            display: inline-grid;
            place-items: center;
            color: var(--izo-purple);
            background: var(--izo-soft);
            text-decoration: none;
        }

        .izo-history-mobile {
            display: none;
        }

        .izo-history-mobile-card {
            display: grid;
            gap: 10px;
            padding: 15px;
            border: 1px solid var(--izo-line);
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 10px 25px rgba(15, 23, 42, .05);
        }

        .izo-history-mobile-top,
        .izo-history-mobile-meta {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
        }

        .izo-history-mobile-top strong {
            color: var(--izo-navy);
            font-size: 14px;
            font-weight: 950;
        }

        .izo-history-mobile-meta {
            align-items: flex-start;
            color: var(--izo-muted);
            font-size: 12px;
            font-weight: 800;
            line-height: 1.5;
        }

        .izo-empty-state {
            padding: 34px 18px;
            border: 1px dashed #cbd5e1;
            border-radius: 22px;
            background: #f8fafc;
            color: var(--izo-muted);
            text-align: center;
            font-size: 13px;
            font-weight: 850;
        }

        .izo-pagination {
            margin-top: 16px;
        }

        @media (max-width: 1200px) {
            .izo-history-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .izo-history-filter {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 760px) {
            .izo-history-hero,
            .izo-history-body {
                padding: 15px;
            }

            .izo-history-hero-content,
            .izo-history-panel-head {
                display: grid;
            }

            .izo-history-export,
            .izo-history-btn {
                width: 100%;
            }

            .izo-history-stats,
            .izo-history-filter {
                grid-template-columns: 1fr;
            }

            .izo-history-table-wrap {
                display: none;
            }

            .izo-history-mobile {
                display: grid;
                gap: 12px;
            }
        }
    </style>
@endpush

@section('content')
<div class="izo-history">
    <section class="izo-history-hero">
        <div class="izo-history-hero-content">
            <div>
                <span class="izo-history-kicker"><i class="ti ti-history"></i> Wassili Route</span>
                <h2>Historique des runsheets</h2>
                <p>Consultez vos tournées précédentes, suivez le taux de réussite, les retours et les montants encaissés avec une interface claire et rapide.</p>
            </div>

            <a href="{{ route('driver.runsheets.history', array_merge(request()->query(), ['export' => 'csv'])) }}" class="izo-history-export">
                <i class="ti ti-download"></i> Exporter CSV
            </a>
        </div>
    </section>

    <section class="izo-history-stats">
        <article class="izo-history-stat" style="--tone: var(--izo-purple);">
            <i class="ti ti-file-stack"></i>
            <small>Total runsheets</small>
            <strong>{{ number_format((int) ($historyStats['total_runsheets'] ?? 0), 0, ',', ' ') }}</strong>
            <span>Tournées effectuées</span>
        </article>

        <article class="izo-history-stat" style="--tone: var(--izo-green);">
            <i class="ti ti-circle-check"></i>
            <small>Livrées</small>
            <strong>{{ number_format((int) ($historyStats['delivered_orders'] ?? 0), 0, ',', ' ') }}</strong>
            <span>Commandes livrées</span>
        </article>

        <article class="izo-history-stat" style="--tone: var(--izo-orange);">
            <i class="ti ti-alert-circle"></i>
            <small>Échouées</small>
            <strong>{{ number_format((int) ($historyStats['failed_orders'] ?? 0), 0, ',', ' ') }}</strong>
            <span>Commandes non livrées</span>
        </article>

        <article class="izo-history-stat" style="--tone: var(--izo-red);">
            <i class="ti ti-rotate-clockwise"></i>
            <small>Retours</small>
            <strong>{{ number_format((int) ($historyStats['returned_orders'] ?? 0), 0, ',', ' ') }}</strong>
            <span>Commandes en retour</span>
        </article>

        <article class="izo-history-stat" style="--tone: var(--izo-purple-2);">
            <i class="ti ti-chart-line"></i>
            <small>Taux de succès</small>
            <strong>{{ number_format((float) ($historyStats['success_rate'] ?? 0), 1, ',', ' ') }}%</strong>
            <span>Performance moyenne</span>
        </article>
    </section>

    <section class="izo-history-panel">
        <div class="izo-history-panel-head">
            <div>
                <h3>Liste des runsheets</h3>
                <p>Recherche rapide, filtres propres, tableau desktop et cartes mobile.</p>
            </div>
        </div>

        <div class="izo-history-body">
            <form method="GET" action="{{ route('driver.runsheets.history') }}" class="izo-history-filter">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Numéro, client, code-barre..." class="izo-history-input">
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="izo-history-input" title="Date de début">
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="izo-history-input" title="Date de fin">

                <select name="status" class="izo-history-select">
                    <option value="">Statut</option>
                    <option value="open" @selected(($filters['status'] ?? '') === 'open')>Ouverte</option>
                    <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Clôturée</option>
                </select>

                <select name="depot" class="izo-history-select">
                    <option value="">Dépôt</option>
                    @foreach($depotOptions as $option)
                        <option value="{{ $option['value'] }}" @selected(($filters['depot'] ?? '') === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </select>

                <button type="submit" class="izo-history-btn primary"><i class="ti ti-filter"></i> Filtrer</button>
                <a href="{{ route('driver.runsheets.history') }}" class="izo-history-btn"><i class="ti ti-refresh"></i> Reset</a>
            </form>

            @if($runsheets->count() > 0)
                <div class="izo-history-table-wrap">
                    <table class="izo-history-table">
                        <thead>
                            <tr>
                                <th>Runsheet</th>
                                <th>Date d'ouverture</th>
                                <th>Dépôt</th>
                                <th>Commandes</th>
                                <th>Livrées</th>
                                <th>Échouées</th>
                                <th>Retours</th>
                                <th>Taux</th>
                                <th>Statut</th>
                                <th>Montant total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($runsheets as $runsheet)
                                <tr>
                                    <td><span class="izo-runsheet-id"><i class="ti ti-route"></i> #{{ $runsheet->id }}</span></td>
                                    <td>{{ optional($runsheet->opened_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                    <td>{{ $runsheet->display_depot }}</td>
                                    <td>{{ number_format((int) $runsheet->orders_count, 0, ',', ' ') }}</td>
                                    <td>{{ number_format((int) $runsheet->delivered_orders_count, 0, ',', ' ') }}</td>
                                    <td>{{ number_format((int) $runsheet->failed_orders_count, 0, ',', ' ') }}</td>
                                    <td>{{ number_format((int) $runsheet->returned_orders_count, 0, ',', ' ') }}</td>
                                    <td>
                                        <div class="izo-rate">
                                            <strong>{{ number_format((float) $runsheet->success_rate, 1, ',', ' ') }}%</strong>
                                            <div class="izo-progress"><span style="width: {{ max(min((float) $runsheet->success_rate, 100), 0) }}%;"></span></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="izo-pill {{ $runsheet->status === 'open' ? 'open' : 'closed' }}">
                                            {{ $runsheet->status === 'open' ? 'Ouverte' : 'Clôturée' }}
                                        </span>
                                    </td>
                                    <td>{{ number_format((float) $runsheet->orders_total_amount, 2, ',', ' ') }} DT</td>
                                    <td>
                                        <a href="{{ route('driver.runsheets.show', $runsheet) }}" class="izo-history-action" title="Voir détail">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="izo-history-mobile">
                    @foreach($runsheets as $runsheet)
                        <article class="izo-history-mobile-card">
                            <div class="izo-history-mobile-top">
                                <strong>Runsheet #{{ $runsheet->id }}</strong>
                                <span class="izo-pill {{ $runsheet->status === 'open' ? 'open' : 'closed' }}">
                                    {{ $runsheet->status === 'open' ? 'Ouverte' : 'Clôturée' }}
                                </span>
                            </div>

                            <div class="izo-history-mobile-meta">
                                <span>{{ optional($runsheet->opened_at)->format('d/m/Y H:i') ?: '-' }}<br>{{ $runsheet->display_depot }}</span>
                                <strong>{{ number_format((float) $runsheet->orders_total_amount, 2, ',', ' ') }} DT</strong>
                            </div>

                            <div>
                                <div class="izo-rate">
                                    <strong>{{ number_format((float) $runsheet->success_rate, 1, ',', ' ') }}% succès</strong>
                                    <div class="izo-progress" style="width: 100%;"><span style="width: {{ max(min((float) $runsheet->success_rate, 100), 0) }}%;"></span></div>
                                </div>
                            </div>

                            <div class="izo-history-mobile-meta">
                                <span>{{ number_format((int) $runsheet->orders_count, 0, ',', ' ') }} commandes</span>
                                <span>{{ number_format((int) $runsheet->delivered_orders_count, 0, ',', ' ') }} livrées · {{ number_format((int) $runsheet->returned_orders_count, 0, ',', ' ') }} retours</span>
                            </div>

                            <a href="{{ route('driver.runsheets.show', $runsheet) }}" class="izo-history-btn primary">
                                <i class="ti ti-eye"></i> Voir le détail
                            </a>
                        </article>
                    @endforeach
                </div>

                <div class="izo-pagination">
                    {{ $runsheets->links() }}
                </div>
            @else
                <div class="izo-empty-state">
                    <i class="ti ti-folder-search" style="display:block;font-size:28px;margin-bottom:8px;color:var(--izo-purple);"></i>
                    Aucune runsheet ne correspond à vos filtres actuels.
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
