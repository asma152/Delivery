<style>
/* ==========================================================================
   WASSILI ROUTE - PORTAL LIVREUR PREMIUM CUSTOM DESIGN SYSTEM
   ========================================================================== */

:root {
    --p-rgb: 46, 33, 97;
    --o-rgb: 234, 88, 12;
    --g-rgb: 5, 150, 105;
    --r-rgb: 225, 29, 72;
    --shadow-premium: 0 12px 35px rgba(46, 33, 97, 0.05), 0 4px 18px rgba(15, 23, 42, 0.02);
    --shadow-soft: 0 6px 20px rgba(15, 23, 42, 0.04);
}

/* 1. LAYOUTS & ALIGNMENT */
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

/* 2. STATISTIC CARDS (.stat-row & .stat-card) */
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
    box-shadow: 0 18px 38px rgba(46, 33, 97, 0.08) !important;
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

/* Specific colors for dashboard count status values */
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
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.4);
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

/* 3. HERO BANNER REDESIGN (.izo-hero-delivery) */
.izo-hero-delivery {
    position: relative !important;
    height: 250px !important;
    padding: 0 !important;
    border-radius: 24px !important;
    overflow: hidden !important;
    background: linear-gradient(135deg, #ffffff 0%, #faf8ff 100%) !important;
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
    background: linear-gradient(90deg, #ffffff 60%, rgba(255, 255, 255, 0.9) 75%, transparent 100%);
}

.izo-hero-content h2 {
    margin: 0 0 10px 0 !important;
    color: var(--p) !important;
    font-size: 26px !important;
    line-height: 1.15 !important;
    font-weight: 950 !important;
    letter-spacing: -0.03em !important;
}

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
    background: linear-gradient(135deg, var(--p2), var(--p));
    color: #ffffff;
    box-shadow: 0 8px 20px rgba(46, 33, 97, 0.25);
}

.izo-hero-actions .dash-btn.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 25px rgba(46, 33, 97, 0.32);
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

/* 4. PREMIUM CARDS (.panel-card) */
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

/* 5. NEXT DELIVERY COMPANION CARD (.next-card) */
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
    background: linear-gradient(180deg, #fbfcfe, #f8fafc);
    border: 1px solid #edf2f7;
}

.next-avatar {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    background: linear-gradient(135deg, var(--p3), #e2dbfc);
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
    background: linear-gradient(135deg, var(--g), #047857) !important;
    color: #ffffff !important;
    border: none !important;
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25) !important;
}

.quick-btn.primary:hover {
    box-shadow: 0 6px 16px rgba(5, 150, 105, 0.35) !important;
    transform: translateY(-2px) !important;
}

.quick-btn:hover {
    transform: translateY(-2px);
    border-color: #cbd5e1;
    background: #f8fafc;
    box-shadow: var(--shadow-premium);
}

/* 6. RUNSHEET ACTIVE BLOCK */
.runsheet-box {
    padding: 18px;
    border-radius: 18px;
    background: linear-gradient(180deg, #fbfcfe, #f8fafc);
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
    background: linear-gradient(90deg, var(--p), var(--g));
    transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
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

/* 7. REVENUE LIST (.money-list) */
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

/* 8. RUNSHEET BOARD REDESIGN */
.driver-runsheet-hero {
    background: linear-gradient(135deg, var(--p2) 0%, var(--p) 100%) !important;
    color: #ffffff !important;
    border: none !important;
    border-radius: 24px !important;
    box-shadow: 0 14px 40px rgba(46, 33, 97, 0.15) !important;
}

.driver-runsheet-hero * {
    color: #ffffff !important;
}

.driver-runsheet-hero .driver-kicker {
    color: var(--o) !important;
}

.driver-runsheet-hero .driver-kicker i {
    color: var(--o) !important;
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
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
}

/* Glowing status pills for orders */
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
    box-shadow: 0 2px 8px rgba(0,0,0,0.02);
}

.driver-pill.success {
    background: var(--g2) !important;
    color: var(--g) !important;
    border-color: rgba(5, 150, 105, 0.2) !important;
    box-shadow: 0 3px 12px rgba(5, 150, 105, 0.1) !important;
}

.driver-pill.failed,
.driver-pill.return {
    background: var(--r2) !important;
    color: var(--r) !important;
    border-color: rgba(225, 29, 72, 0.2) !important;
    box-shadow: 0 3px 12px rgba(225, 29, 72, 0.1) !important;
}

.driver-pill.delivery,
.driver-pill.open {
    background: var(--b2) !important;
    color: var(--b) !important;
    border-color: rgba(37, 99, 235, 0.2) !important;
    box-shadow: 0 3px 12px rgba(37, 99, 235, 0.1) !important;
}

/* Order card design */
.driver-order-card {
    background: #ffffff !important;
    border: 1px solid #edf2f7 !important;
    border-radius: 20px !important;
    box-shadow: var(--shadow-premium) !important;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
}

.driver-order-card:hover {
    transform: translateY(-2px) !important;
    border-color: #d1dbe5 !important;
    box-shadow: 0 12px 30px rgba(46, 33, 97, 0.07) !important;
}

/* Professional select and text inputs inside order list */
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

/* 9. CARTE & ITINÉRAIRE (timeline logistique & map) */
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
    font-family: "Inter", system-ui, sans-serif !important;
    font-weight: 900 !important;
    box-shadow: 0 4px 12px rgba(46, 33, 97, 0.24) !important;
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

.route-badge.delivered { background: var(--g2) !important; color: var(--g) !important; }
.route-badge.returned { background: var(--r2) !important; color: var(--r) !important; }
.route-badge.active { background: var(--p3) !important; color: var(--p) !important; }
.route-badge.pending { background: var(--o2) !important; color: var(--o) !important; }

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

/* 10. RUNSHEETS HISTORY PAGE */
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

.status-pill.open {
    background: var(--o2) !important;
    color: var(--o3) !important;
    border-color: rgba(234, 88, 12, 0.2) !important;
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

.progress-bar-small span {
    background: linear-gradient(90deg, var(--o), var(--g)) !important;
}

/* 11. PROFILE / CONFIGURATION ENHANCEMENTS */
.profile-hero {
    border-radius: 28px !important;
    box-shadow: 0 20px 48px rgba(46, 33, 97, 0.18) !important;
}

.profile-avatar {
    border-radius: 24px !important;
    box-shadow: 0 10px 22px rgba(0, 0, 0, 0.15) !important;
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

/* Responsive adjustments for order cards grid */
@media (max-width: 768px) {
    .driver-order-card {
        grid-template-columns: 1fr !important;
        gap: 12px !important;
    }
}
</style>
