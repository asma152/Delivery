@extends('layouts.driver')

@php
    $runsheet = $activeRunsheet;

    $today = $todaySummary ?? $summary;

    $todayDeliveries = (int) ($today['delivered_orders'] ?? 0);
    $pendingOrders = (int) ($today['pending_orders'] ?? $today['remaining_orders'] ?? 0);
    $inDelivery = (int) ($today['active_orders'] ?? 0);
    $failed = (int) ($today['failed_orders'] ?? 0);

    $success = (float) ($today['success_rate'] ?? 0);
    $revenue = (float) ($today['delivered_amount'] ?? $today['orders_total_amount'] ?? 0);
    $returnedToday = (float) ($today['returned_amount'] ?? 0);

    $totalToday = (int) (
        $today['today_orders']
        ?? ($todayDeliveries + $pendingOrders + $inDelivery + $failed)
    );

    $runsheetTotal = (int) ($summary['total_orders'] ?? 0);
    $runsheetDeliveries = (int) ($summary['delivered_orders'] ?? 0);
    $runsheetPending = (int) ($summary['pending_orders'] ?? 0);
    $runsheetActive = (int) ($summary['active_orders'] ?? 0);

    $next = $nextOrder ?? null;

    $timelineItems = collect($dashboardTimeline ?? $timeline ?? []);
@endphp

@section('title', 'Tableau de bord Livreur')

@section('page-title', 'Bonjour, ' . auth()->user()->name . ' 👋')

@section(
    'page-subtitle',
    "Voici un aperçu réel de votre activité d'aujourd'hui."
)

@push('styles')
<style>
    /* ================================================================
       WASSILI ROUTE - VARIABLES
       Orange remplacé par #b79e4b
       ================================================================ */

    :root {
        --p-rgb: 46, 33, 97;

        /* ORANGE -> DORÉ */
        --o-rgb: 183, 158, 75;
        --o: #b79e4b;
        --o2: #f7f2df;
        --o3: #8f772f;

        --g-rgb: 5, 150, 105;
        --r-rgb: 225, 29, 72;

        --shadow-premium:
            0 12px 35px rgba(46, 33, 97, 0.05),
            0 4px 18px rgba(15, 23, 42, 0.02);

        --shadow-soft:
            0 6px 20px rgba(15, 23, 42, 0.04);
    }

    .empty-state-compact {
        padding: 24px;
        border-radius: 14px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        color: var(--muted);
        text-align: center;
        font-size: 12.5px;
        font-weight: 800;
        box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.02);
    }

    /* ================================================================
       LAYOUT
       ================================================================ */

    .driver-dashboard {
        display: grid;
        gap: 24px;
        max-width: 1400px;
        margin: 0 auto;
        width: 100%;
    }

    .dashboard-layout-cols {
        display: grid;
        grid-template-columns: 1.15fr 0.9fr 0.95fr;
        gap: 20px;
        align-items: start;
    }

    @media (max-width: 1200px) {
        .dashboard-layout-cols {
            grid-template-columns: 1fr 1fr;
        }

        .dashboard-layout-cols > article:last-child {
            grid-column: span 2;
        }
    }

    @media (max-width: 820px) {
        .dashboard-layout-cols {
            grid-template-columns: 1fr;
        }

        .dashboard-layout-cols > article:last-child {
            grid-column: span 1;
        }
    }

    /* ================================================================
       STATISTIQUES
       ================================================================ */

    .stat-row {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 16px;
        width: 100%;
        margin-bottom: 8px;
    }

    .stat-card {
        position: relative;
        background: #ffffff !important;
        border: 1px solid #edf2f7 !important;
        border-radius: 20px !important;
        padding: 20px !important;
        box-shadow: var(--shadow-premium) !important;
        transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1) !important;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        overflow: hidden;
        cursor: pointer;
        min-height: 110px;
    }

    .stat-card:hover {
        transform: translateY(-4px) !important;
        box-shadow:
            0 18px 38px rgba(46, 33, 97, 0.08) !important;
        border-color: var(--main) !important;
    }

    .stat-card::after {
        content: "";
        position: absolute;
        right: -30px;
        bottom: -30px;
        width: 110px;
        height: 110px;
        border-radius: 50%;
        background: var(--soft);
        opacity: 0.45;
        z-index: 1;
        transition: transform 0.3s ease;
    }

    .stat-card:hover::after {
        transform: scale(1.15);
    }

    .stat-info {
        position: relative;
        z-index: 2;
        display: grid;
        gap: 4px;
    }

    .stat-info span {
        font-size: 11px !important;
        font-weight: 800 !important;
        color: var(--muted) !important;
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    .stat-info strong {
        font-size: 26px !important;
        font-weight: 950 !important;
        color: var(--main) !important;
        line-height: 1.1;
    }

    .stat-info p {
        font-size: 11.5px !important;
        font-weight: 850 !important;
        color: var(--muted) !important;
        margin-top: 2px;
    }

    /* Couleurs des statuts */

    .stat-card[style*="--main: var(--g)"] .stat-info p {
        color: var(--g) !important;
    }

    .stat-card[style*="--main: var(--o)"] .stat-info p {
        color: var(--o) !important;
    }

    .stat-card[style*="--main: var(--y)"] .stat-info p {
        color: var(--y) !important;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: var(--soft) !important;
        color: var(--main) !important;
        display: grid;
        place-items: center;
        font-size: 22px !important;
        z-index: 2;
        flex-shrink: 0;
        box-shadow:
            inset 0 1px 0 rgba(255, 255, 255, 0.4);
        transition: transform 0.28s ease;
    }

    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(3deg);
    }

    @media (max-width: 1200px) {
        .stat-row {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 768px) {
        .stat-row {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 480px) {
        .stat-row {
            grid-template-columns: 1fr;
        }
    }

    /* ================================================================
       HERO
       ================================================================ */

    .izo-hero-delivery {
        position: relative !important;
        height: 250px !important;
        padding: 0 !important;
        border-radius: 24px !important;
        overflow: hidden !important;
        background:
            linear-gradient(
                135deg,
                #ffffff 0%,
                #faf8ff 100%
            ) !important;
        border: 1px solid #edf2f7 !important;
        box-shadow: var(--shadow-premium) !important;
        display: flex;
        align-items: center;
    }

    .izo-hero-bg {
        position: absolute !important;
        inset: 0 0 0 auto !important;
        width: 58% !important;
        height: 100% !important;
        object-fit: contain !important;
        object-position: center right !important;
        z-index: 1 !important;
        pointer-events: none;
        transition: transform 0.5s ease;
    }

    .izo-hero-delivery:hover .izo-hero-bg {
        transform: translateX(-5px) scale(1.02);
    }

    .izo-hero-content {
        position: relative !important;
        z-index: 2 !important;
        width: 50% !important;
        height: 100% !important;
        padding: 32px 0 32px 42px !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: center !important;

        background:
            linear-gradient(
                90deg,
                #ffffff 60%,
                rgba(255, 255, 255, 0.9) 75%,
                transparent 100%
            );
    }

    .izo-hero-content h2 {
        margin: 0 0 10px 0 !important;
        color: var(--p) !important;
        font-size: 26px !important;
        line-height: 1.15 !important;
        font-weight: 950 !important;
        letter-spacing: -0.03em !important;
    }

    /* Ancien doré déjà utilisé */
    .izo-hero-content h2 strong {
        color: #b79e4b !important;
    }

    .izo-hero-content p {
        color: var(--muted) !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        line-height: 1.6 !important;
        max-width: 320px;
        margin-bottom: 0 !important;
    }

    .izo-hero-actions {
        margin-top: 18px !important;
        display: flex !important;
        gap: 12px !important;
    }

    .izo-hero-actions .dash-btn {
        min-height: 38px !important;
        padding: 0 18px !important;
        border-radius: 12px !important;
        font-size: 12px !important;
        font-weight: 900 !important;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        transition: all 0.22s ease;
        cursor: pointer;
    }

    .izo-hero-actions .dash-btn.primary {
        background:
            linear-gradient(
                135deg,
                var(--p2),
                var(--p)
            );
        color: #ffffff;
        box-shadow:
            0 8px 20px rgba(46, 33, 97, 0.25);
    }

    .izo-hero-actions .dash-btn.primary:hover {
        transform: translateY(-2px);
        box-shadow:
            0 12px 25px rgba(46, 33, 97, 0.32);
    }

    .izo-hero-actions .dash-btn.light {
        background: #ffffff;
        color: var(--ink);
        border: 1px solid var(--line);
        box-shadow: var(--shadow-soft);
    }

    .izo-hero-actions .dash-btn.light:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        transform: translateY(-2px);
    }

    @media (max-width: 900px) {
        .izo-hero-delivery {
            height: auto !important;
            min-height: 280px !important;
        }

        .izo-hero-bg {
            width: 100% !important;
            opacity: 0.15 !important;
            object-fit: cover !important;
        }

        .izo-hero-content {
            width: 100% !important;
            background: transparent !important;
            padding: 24px !important;
        }

        .izo-hero-content p {
            max-width: 100%;
        }
    }

    /* ================================================================
       PANELS
       ================================================================ */

    .panel-card {
        background: #ffffff !important;
        border: 1px solid #edf2f7 !important;
        border-radius: 24px !important;
        padding: 22px !important;
        box-shadow: var(--shadow-premium) !important;
    }

    .panel-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
        margin-bottom: 20px;
    }

    .panel-head h3 {
        margin: 0;
        color: var(--ink);
        font-size: 16px;
        font-weight: 950;
        letter-spacing: -0.02em;
    }

    .panel-head p {
        margin-top: 4px;
        color: var(--muted);
        font-size: 12px;
        font-weight: 700;
    }

    /* ================================================================
       NEXT DELIVERY
       ================================================================ */

    .next-card {
        display: grid;
        gap: 14px;
    }

    .next-client {
        display: flex;
        gap: 14px;
        align-items: center;
        padding: 16px;
        border-radius: 18px;
        background:
            linear-gradient(
                180deg,
                #fbfcfe,
                #f8fafc
            );
        border: 1px solid #edf2f7;
    }

    .next-avatar {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        background:
            linear-gradient(
                135deg,
                var(--p3),
                #e2dbfc
            );
        color: var(--p);
        font-weight: 950;
        font-size: 18px;
        box-shadow: var(--shadow-soft);
    }

    .next-client strong {
        display: block;
        color: var(--ink);
        font-size: 14px;
        font-weight: 950;
    }

    .next-client span {
        display: block;
        margin-top: 2px;
        color: var(--muted);
        font-size: 11px;
        font-weight: 700;
    }

    .next-meta {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }

    .next-meta div {
        padding: 12px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid #edf2f7;
        box-shadow: var(--shadow-soft);
        display: grid;
        gap: 3px;
    }

    .next-meta i {
        color: var(--p);
        font-size: 16px;
        margin-bottom: 2px;
    }

    .next-meta small {
        display: block;
        color: var(--muted);
        font-size: 9px;
        font-weight: 800;
        text-transform: uppercase;
    }

    .next-meta strong {
        display: block;
        color: var(--ink);
        font-size: 12px;
        font-weight: 900;
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
    }

    .quick-btn {
        min-height: 38px;
        border-radius: 12px;
        border: 1px solid var(--line);
        background: #ffffff;
        color: var(--ink);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-size: 11.5px;
        font-weight: 900;
        transition: all 0.2s ease;
        box-shadow: var(--shadow-soft);
    }

    .quick-btn.primary {
        background:
            linear-gradient(
                135deg,
                var(--g),
                #047857
            ) !important;
        color: #ffffff !important;
        border: none !important;
        box-shadow:
            0 4px 12px rgba(5, 150, 105, 0.25) !important;
    }

    .quick-btn.primary:hover {
        box-shadow:
            0 6px 16px rgba(5, 150, 105, 0.35) !important;
        transform: translateY(-2px) !important;
    }

    .quick-btn:hover {
        transform: translateY(-2px);
        border-color: #cbd5e1;
        background: #f8fafc;
        box-shadow: var(--shadow-premium);
    }

    /* ================================================================
       RUNSHEET
       ================================================================ */

    .runsheet-box {
        padding: 18px;
        border-radius: 18px;
        background:
            linear-gradient(
                180deg,
                #fbfcfe,
                #f8fafc
            );
        border: 1px solid #edf2f7;
        display: grid;
        gap: 14px;
    }

    .runsheet-box strong {
        display: block;
        font-size: 16px;
        color: var(--ink);
        font-weight: 950;
    }

    .runsheet-box span {
        font-size: 11.5px;
        color: var(--muted);
    }

    .progress-line {
        height: 8px;
        border-radius: 999px;
        background: #eceef7;
        overflow: hidden;
    }

    .progress-line span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background:
            linear-gradient(
                90deg,
                var(--p),
                var(--g)
            );
        transition:
            width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .runsheet-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        text-align: center;
    }

    .runsheet-stats div {
        background: #ffffff;
        border: 1px solid #edf2f7;
        padding: 8px;
        border-radius: 12px;
        box-shadow: var(--shadow-soft);
    }

    .runsheet-stats strong {
        display: block;
        font-size: 16px;
        color: var(--ink);
        font-weight: 900;
    }

    .runsheet-stats span {
        display: block;
        color: var(--muted);
        font-size: 9px;
        font-weight: 800;
        text-transform: uppercase;
        margin-top: 2px;
    }

    /* ================================================================
       REVENUS
       ================================================================ */

    .money-list {
        display: grid;
        gap: 12px;
    }

    .money-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 10px;
        border-bottom: 1px solid #edf2f7;
        color: var(--ink2);
        font-size: 12.5px;
        font-weight: 750;
    }

    .money-row strong {
        color: var(--g);
        font-weight: 950;
        font-size: 14px;
    }

    .money-row.danger strong {
        color: var(--r);
    }

    .money-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 8px;
        color: var(--ink);
        font-size: 16px;
        font-weight: 950;
    }

    .money-total strong {
        color: var(--p);
        font-size: 18px;
    }

    /* ================================================================
       RUNSHEET BOARD
       ================================================================ */

    .driver-runsheet-hero {
        background:
            linear-gradient(
                135deg,
                var(--p2) 0%,
                var(--p) 100%
            ) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 24px !important;
        box-shadow:
            0 14px 40px rgba(46, 33, 97, 0.15) !important;
    }

    .driver-runsheet-hero * {
        color: #ffffff !important;
    }

    /* Orange -> #b79e4b */
    .driver-runsheet-hero .driver-kicker {
        color: #b79e4b !important;
    }

    .driver-runsheet-hero .driver-kicker i {
        color: #b79e4b !important;
    }

    .driver-mini-stat {
        background: rgba(255, 255, 255, 0.08) !important;
        border: 1px solid rgba(255, 255, 255, 0.12) !important;
        backdrop-filter: blur(8px);
        transition: all 0.22s ease;
    }

    .driver-mini-stat:hover {
        background: rgba(255, 255, 255, 0.14) !important;
        transform: translateY(-2px);
    }

    .driver-donut {
        --angle: calc(var(--pct, 0) * 3.6deg);
        box-shadow:
            0 10px 25px rgba(0, 0, 0, 0.12);
    }

    /* ================================================================
       STATUS PILLS
       ================================================================ */

    .driver-pill {
        min-height: 24px !important;
        padding: 0 12px !important;
        border-radius: 999px !important;
        font-size: 11px !important;
        font-weight: 900 !important;
        letter-spacing: 0.02em;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent !important;
        box-shadow:
            0 2px 8px rgba(0, 0, 0, 0.02);
    }

    .driver-pill.success {
        background: var(--g2) !important;
        color: var(--g) !important;
        border-color:
            rgba(5, 150, 105, 0.2) !important;
        box-shadow:
            0 3px 12px rgba(5, 150, 105, 0.1) !important;
    }

    .driver-pill.failed,
    .driver-pill.return {
        background: var(--r2) !important;
        color: var(--r) !important;
        border-color:
            rgba(225, 29, 72, 0.2) !important;
        box-shadow:
            0 3px 12px rgba(225, 29, 72, 0.1) !important;
    }

    .driver-pill.delivery,
    .driver-pill.open {
        background: var(--b2) !important;
        color: var(--b) !important;
        border-color:
            rgba(37, 99, 235, 0.2) !important;
        box-shadow:
            0 3px 12px rgba(37, 99, 235, 0.1) !important;
    }

    /* ================================================================
       ORDER CARD
       ================================================================ */

    .driver-order-card {
        background: #ffffff !important;
        border: 1px solid #edf2f7 !important;
        border-radius: 20px !important;
        box-shadow: var(--shadow-premium) !important;
        transition:
            all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }

    .driver-order-card:hover {
        transform: translateY(-2px) !important;
        border-color: #d1dbe5 !important;
        box-shadow:
            0 12px 30px rgba(46, 33, 97, 0.07) !important;
    }

    .driver-status-select,
    .driver-filter-input {
        min-height: 38px !important;
        border-radius: 12px !important;
        font-size: 12px !important;
        border: 1px solid #dbe4ef !important;
        font-weight: 800 !important;
        color: var(--ink) !important;
        outline: none !important;
        transition: all 0.2s ease !important;
        background: #ffffff !important;
    }

    .driver-status-select:focus,
    .driver-filter-input:focus {
        border-color: var(--p4) !important;
        box-shadow: var(--focus-ring) !important;
        background: #ffffff !important;
    }

    /* ================================================================
       CARTE / ITINÉRAIRE
       ================================================================ */

    .route-page {
        max-width: 1400px;
        margin: 0 auto;
        width: 100%;
    }

    .route-map {
        border-radius: 24px !important;
        border: 1px solid #edf2f7 !important;
        box-shadow: var(--shadow-premium) !important;
    }

    .route-stat {
        background: #ffffff !important;
        border: 1px solid #edf2f7 !important;
        border-radius: 18px !important;
        box-shadow: var(--shadow-soft) !important;
        transition: transform 0.22s ease !important;
    }

    .route-stat:hover {
        transform: translateY(-2px) !important;
        box-shadow: var(--shadow-premium) !important;
    }

    .route-timeline::before {
        background: #eceef7 !important;
    }

    .route-step-marker {
        background: var(--p) !important;
        font-family:
            "Inter",
            system-ui,
            sans-serif !important;
        font-weight: 900 !important;
        box-shadow:
            0 4px 12px rgba(46, 33, 97, 0.24) !important;
        border: 2px solid #ffffff !important;
    }

    .route-step-card {
        border: 1px solid #edf2f7 !important;
        border-radius: 20px !important;
        box-shadow: var(--shadow-premium) !important;
        transition: all 0.25s ease !important;
    }

    .route-step-card:hover {
        transform: translateX(4px) !important;
        border-color: #cbd5e1 !important;
    }

    .route-badge {
        border-radius: 999px !important;
        font-size: 10px !important;
        font-weight: 900 !important;
        letter-spacing: 0.02em;
        padding: 4px 10px !important;
    }

    .route-badge.delivered {
        background: var(--g2) !important;
        color: var(--g) !important;
    }

    .route-badge.returned {
        background: var(--r2) !important;
        color: var(--r) !important;
    }

    .route-badge.active {
        background: var(--p3) !important;
        color: var(--p) !important;
    }

    /* Orange -> Doré */
    .route-badge.pending {
        background: var(--o2) !important;
        color: var(--o) !important;
    }

    .route-icon-btn {
        width: 34px !important;
        height: 34px !important;
        border-radius: 12px !important;
        border: 1px solid #edf2f7 !important;
        color: var(--p) !important;
        box-shadow: var(--shadow-soft) !important;
    }

    .route-icon-btn:hover {
        background: var(--p3) !important;
        color: var(--p) !important;
        border-color: var(--p4) !important;
        transform: scale(1.05);
    }

    /* ================================================================
       HISTORY
       ================================================================ */

    .filter-card {
        background: #ffffff !important;
        border: 1px solid #edf2f7 !important;
        border-radius: 24px !important;
        box-shadow: var(--shadow-premium) !important;
    }

    .filter-input,
    .filter-select {
        min-height: 42px !important;
        border: 1px solid #dbe4ef !important;
        border-radius: 14px !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        color: var(--ink) !important;
        background: #ffffff !important;
        outline: none !important;
        transition: all 0.2s ease !important;
    }

    .filter-input:focus,
    .filter-select:focus {
        border-color: var(--p4) !important;
        box-shadow: var(--focus-ring) !important;
        background: #ffffff !important;
    }

    .table-container {
        border-radius: 20px !important;
        border: 1px solid #edf2f7 !important;
        box-shadow: var(--shadow-premium) !important;
        margin-top: 20px !important;
    }

    .history-table th {
        background: #f8fafc !important;
        border-bottom: 1px solid #edf2f7 !important;
        font-size: 10.5px !important;
        font-weight: 850 !important;
        color: var(--muted) !important;
        padding: 14px !important;
    }

    .history-table td {
        padding: 16px 14px !important;
        border-bottom: 1px solid #edf2f7 !important;
        font-size: 13px !important;
        font-weight: 750 !important;
    }

    .status-pill {
        min-height: 24px !important;
        padding: 0 12px !important;
        border-radius: 999px !important;
        font-size: 11px !important;
        font-weight: 900 !important;
        border: 1px solid transparent !important;
    }

    /* Orange -> Doré */
    .status-pill.open {
        background: var(--o2) !important;
        color: var(--o3) !important;
        border-color:
            rgba(183, 158, 75, 0.2) !important;
    }

    .status-pill.closed {
        background: #f1f5f9 !important;
        color: #475467 !important;
        border-color: #cbd5e1 !important;
    }

    .progress-bar-small {
        height: 6px !important;
        background: #eceef7 !important;
        border-radius: 999px !important;
    }

    /* Orange -> Doré */
    .progress-bar-small span {
        background:
            linear-gradient(
                90deg,
                var(--o),
                var(--g)
            ) !important;
    }

    /* ================================================================
       PROFILE
       ================================================================ */

    .profile-hero {
        border-radius: 28px !important;
        box-shadow:
            0 20px 48px rgba(46, 33, 97, 0.18) !important;
    }

    .profile-avatar {
        border-radius: 24px !important;
        box-shadow:
            0 10px 22px rgba(0, 0, 0, 0.15) !important;
    }

    .profile-card {
        border-radius: 24px !important;
        box-shadow: var(--shadow-premium) !important;
    }

    .profile-input,
    .profile-textarea {
        border-radius: 14px !important;
        border: 1px solid #dbe4ef !important;
        transition: all 0.2s ease !important;
    }

    .profile-input:focus,
    .profile-textarea:focus {
        border-color: var(--p4) !important;
        box-shadow: var(--focus-ring) !important;
    }

    .profile-stat {
        border-radius: 20px !important;
        box-shadow: var(--shadow-premium) !important;
    }

    .profile-depot-card {
        border-radius: 18px !important;
        border: 1px solid #edf2f7 !important;
        box-shadow: var(--shadow-soft) !important;
    }

    @media (max-width: 768px) {
        .driver-order-card {
            grid-template-columns: 1fr !important;
            gap: 12px !important;
        }
    }
</style>
@endpush

@section('content')

<div class="driver-dashboard">

    {{-- 1. Wassili Network Alert --}}
    @if($primaryIzoPost)

        <section class="izo-network-live" style="margin-bottom: 4px;">

            <div class="izo-network-live-shell">

                <div>

                    <span class="izo-network-kicker">
                        <i class="ti ti-broadcast"></i>
                        Wassili Network Live
                    </span>

                    <h2>
                        {{ $primaryIzoPost->title }}
                    </h2>

                    <p>
                        {{ $primaryIzoPost->message }}
                    </p>

                    <div class="izo-network-meta">

                        <span>
                            <i class="ti ti-user-circle"></i>
                            {{ $primaryIzoPost->creator->name ?? 'Admin Wassili Route' }}
                        </span>

                        <span>
                            <i class="ti ti-tag"></i>
                            {{ strtoupper(str_replace('_', ' ', $primaryIzoPost->category)) }}
                        </span>

                        <span>
                            <i class="ti ti-clock-hour-4"></i>
                            Jusqu'au
                            {{ optional($primaryIzoPost->expires_at)->format('d/m/Y H:i') }}
                        </span>

                    </div>

                </div>

                <div class="izo-network-badge">
                    <i class="ti ti-speakerphone"></i>
                </div>

            </div>

        </section>

    @endif

    {{-- 2. HERO --}}
    <section class="quick-card izo-hero-delivery">

        <img
            src="{{ asset('images/hero-dashboard.png') }}"
            alt="Wassili Route"
            class="izo-hero-bg"
        >

        <div class="izo-hero-content">

            <h2>
                Vos livraisons,<br>
                <strong>notre priorité.</strong>
            </h2>

            <p>
                Gérez, suivez et optimisez toutes vos livraisons
                en un seul endroit avec Wassili Route.
            </p>

            <div class="izo-hero-actions">

                <a
                    href="{{ route('driver.runsheets.current') }}"
                    class="dash-btn primary"
                >
                    <i class="ti ti-clipboard-list"></i>
                    Voir runsheet
                </a>

                <a
                    href="{{ route('driver.runsheets.history') }}"
                    class="dash-btn light"
                >
                    <i class="ti ti-history"></i>
                    Consulter historique
                </a>

            </div>

        </div>

    </section>

    {{-- 3. STATISTIQUES --}}
    <section class="stat-row">

        <div
            class="stat-card"
            style="--main: var(--p); --soft: var(--p3);"
        >
            <div class="stat-info">
                <span>Livraisons du jour</span>
                <strong>{{ $totalToday }}</strong>
                <p>
                    {{ number_format($revenue, 2, ',', ' ') }} DT
                </p>
            </div>

            <div class="stat-icon">
                <i class="ti ti-truck-delivery"></i>
            </div>
        </div>

        {{-- ORANGE -> DORÉ --}}
        <div
            class="stat-card"
            style="--main: var(--o); --soft: var(--o2);"
        >
            <div class="stat-info">
                <span>En attente</span>
                <strong>{{ $pendingOrders }}</strong>
                <p>Restantes à traiter</p>
            </div>

            <div class="stat-icon">
                <i class="ti ti-clock"></i>
            </div>
        </div>

        <div
            class="stat-card"
            style="--main: var(--y); --soft: var(--y2);"
        >
            <div class="stat-info">
                <span>En cours</span>
                <strong>{{ $inDelivery }}</strong>
                <p>En cours de livraison</p>
            </div>

            <div class="stat-icon">
                <i class="ti ti-bike"></i>
            </div>
        </div>

        <div
            class="stat-card"
            style="--main: var(--g); --soft: var(--g2);"
        >
            <div class="stat-info">
                <span>Livrées</span>
                <strong>{{ $todayDeliveries }}</strong>
                <p>Livraisons réussies</p>
            </div>

            <div class="stat-icon">
                <i class="ti ti-circle-check"></i>
            </div>
        </div>

        <div
            class="stat-card"
            style="--main: var(--p); --soft: var(--p3);"
        >
            <div class="stat-info">
                <span>Taux de réussite</span>
                <strong>{{ number_format($success, 0) }}%</strong>
                <p>Sur colis traités</p>
            </div>

            <div class="stat-icon">
                <i class="ti ti-target-arrow"></i>
            </div>
        </div>

    </section>

    {{-- 4. DETAILS --}}
    <section class="dashboard-layout-cols">

        {{-- Prochaine livraison --}}
        <article class="panel-card">

            <div class="panel-head">

                <div>
                    <h3>Prochaine livraison</h3>
                    <p>Actions rapides sur le client suivant.</p>
                </div>

                <a
                    href="{{ route('driver.runsheets.current') }}"
                    class="driver-link-mini"
                    style="
                        color: var(--p);
                        font-weight: 800;
                        font-size: 12px;
                        text-decoration: none;
                    "
                >
                    Voir la runsheet
                </a>

            </div>

            @if($next)

                <div class="next-card">

                    <div class="next-client">

                        <div class="next-avatar">
                            {{
                                strtoupper(
                                    mb_substr(
                                        $next['client_name'] ?? 'C',
                                        0,
                                        1
                                    )
                                )
                            }}
                        </div>

                        <div>

                            <strong>
                                {{ $next['client_name'] }}
                            </strong>

                            <span>
                                {{ $next['phone'] ?: '-' }}
                            </span>

                            <span style="display:block;margin-top:2px;">
                                {{ $next['address'] ?: $next['city'] }}
                            </span>

                        </div>

                    </div>

                    <div class="next-meta">

                        <div>
                            <i class="ti ti-map-pin"></i>
                            <small>Ville</small>
                            <strong>{{ $next['city'] }}</strong>
                        </div>

                        <div>
                            <i class="ti ti-cash"></i>
                            <small>Montant</small>
                            <strong>
                                {{
                                    number_format(
                                        (float) $next['total'],
                                        2,
                                        ',',
                                        ' '
                                    )
                                }}
                                DT
                            </strong>
                        </div>

                        <div>
                            <i class="ti ti-package"></i>
                            <small>Colis</small>
                            <strong>#{{ $next['id'] }}</strong>
                        </div>

                    </div>

                    <div class="quick-actions">

                        @php
                            $nextContactUrl = $runsheet
                                ? route(
                                    'driver.runsheets.orders.contact.store',
                                    [$runsheet, $next['id']]
                                )
                                : null;

                            $whatsappPhone = preg_replace(
                                '/\D+/',
                                '',
                                (string) ($next['phone'] ?? '')
                            );
                        @endphp

                        <a
                            class="quick-btn primary"
                            href="{{ $next['maps_url'] }}"
                            target="_blank"
                            rel="noopener"
                        >
                            <i class="ti ti-navigation"></i>
                            Itinéraire
                        </a>

                        <a
                            class="quick-btn"
                            href="tel:{{ $next['phone'] }}"
                            @if($nextContactUrl)
                                data-driver-contact-url="{{ $nextContactUrl }}"
                                data-driver-contact-channel="phone"
                            @endif
                        >
                            <i class="ti ti-phone"></i>
                            Appeler
                        </a>

                        <a
                            class="quick-btn"
                            href="https://wa.me/{{ $whatsappPhone }}"
                            target="_blank"
                            rel="noopener"
                            @if($nextContactUrl)
                                data-driver-contact-url="{{ $nextContactUrl }}"
                                data-driver-contact-channel="whatsapp"
                            @endif
                        >
                            <i class="ti ti-brand-whatsapp"></i>
                            WhatsApp
                        </a>

                    </div>

                </div>

            @else

                <div class="empty-state-compact">
                    Aucune livraison restante.
                </div>

            @endif

        </article>

        {{-- Runsheet --}}
        <article class="panel-card">

            <div class="panel-head">

                <div>
                    <h3>Runsheet en cours</h3>
                    <p>Statut global de la tournée.</p>
                </div>

                <span
                    style="
                        font-size:11px;
                        font-weight:900;
                        padding:4px 10px;
                        border-radius:999px;
                        background:
                            {{ $runsheet ? 'var(--g2)' : '#f1f5f9' }};
                        color:
                            {{ $runsheet ? 'var(--g)' : '#64748b' }};
                    "
                >
                    {{ $runsheet ? 'En cours' : 'Aucune' }}
                </span>

            </div>

            <div class="runsheet-box">

                <strong>
                    {{
                        $runsheet
                            ? 'Runsheet #' . $runsheet->id
                            : 'Aucune runsheet active'
                    }}
                </strong>

                <span>
                    {{
                        $runsheet
                            ? 'Ouverte à ' .
                                optional($runsheet->opened_at)->format('H:i')
                            : 'Tournée non initialisée'
                    }}
                </span>

                <div class="progress-line">
                    <span
                        style="
                            width:
                            {{
                                max(
                                    min(
                                        (float) (
                                            $summary['progress_rate'] ?? 0
                                        ),
                                        100
                                    ),
                                    0
                                )
                            }}%;
                        "
                    ></span>
                </div>

                <div class="runsheet-stats">

                    <div>
                        <strong>{{ $runsheetTotal }}</strong>
                        <span>Total</span>
                    </div>

                    <div>
                        <strong>{{ $runsheetDeliveries }}</strong>
                        <span>Livrés</span>
                    </div>

                    <div>
                        <strong>{{ $runsheetPending }}</strong>
                        <span>Attente</span>
                    </div>

                    <div>
                        <strong>{{ $runsheetActive }}</strong>
                        <span>Cours</span>
                    </div>

                </div>

                @if($runsheet)

                    <a
                        class="quick-btn primary"
                        style="width:100%;"
                        href="{{ route('driver.runsheets.current') }}"
                    >
                        Accéder à la runsheet
                    </a>

                @endif

            </div>

        </article>

        {{-- Revenus --}}
        <article class="panel-card">

            <div class="panel-head">

                <div>
                    <h3>Revenus de la journée</h3>
                    <p>Détail des gains réels perçus.</p>
                </div>

            </div>

            <div class="money-list">

                <div class="money-row">
                    <span>Livraisons encaissées</span>

                    <strong>
                        {{ number_format($revenue, 2, ',', ' ') }} DT
                    </strong>
                </div>

                <div class="money-row danger">
                    <span>Valeur des retours</span>

                    <strong>
                        -{{ number_format($returnedToday, 2, ',', ' ') }} DT
                    </strong>
                </div>

                <div class="money-row">
                    <span>Bonus terrain</span>

                    <strong>
                        {{
                            number_format(
                                (float) ($today['bonus_amount'] ?? 0),
                                2,
                                ',',
                                ' '
                            )
                        }}
                        DT
                    </strong>
                </div>

                <div class="money-total">
                    <span>Total encaissé</span>

                    <strong>
                        {{ number_format($revenue, 2, ',', ' ') }} DT
                    </strong>
                </div>

            </div>

        </article>

    </section>

</div>

@endsection