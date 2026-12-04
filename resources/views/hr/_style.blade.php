<style>
/* ══════════════════════════════════════════════════
   HR / FINANCE — Composants partagés (toutes pages)
   ══════════════════════════════════════════════════ */

/* ── Cartes de base ── */
.hr-card{background:#fff;border:1px solid rgba(221,228,238,.94);border-radius:20px;padding:18px;box-shadow:0 4px 24px rgba(15,23,42,.04)}
.hr-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.hr-card-head h3{font-size:13.5px;font-weight:800;color:#121826;letter-spacing:-.02em}
.hr-card-head p{font-size:10.5px;font-weight:600;color:#667085;margin-top:3px}
.hr-card-head a{font-size:10.5px;font-weight:700;color:#6c4cff;text-decoration:none;flex-shrink:0}
.hr-card-head a:hover{text-decoration:underline}

/* ── Table ── */
.hr-table-wrap{overflow-x:auto;border-radius:14px;border:1px solid #eef2f7}
.hr-table{width:100%;border-collapse:separate;border-spacing:0}
.hr-table th{padding:10px 12px;border-bottom:1px solid #eef2f7;background:#f8fafc;text-align:left;font-size:9.5px;font-weight:800;letter-spacing:.08em;color:#667085;text-transform:uppercase;white-space:nowrap}
.hr-table td{padding:12px 12px;border-bottom:1px solid #eef2f7;vertical-align:middle;font-size:10.8px;font-weight:600;color:#344054}
.hr-table tr:last-child td{border-bottom:none}
.hr-table tr:hover td{background:#fafbff}
.hr-table th:first-child{border-radius:14px 0 0 0}
.hr-table th:last-child{border-radius:0 14px 0 0}

/* ── Pills ── */
.hr-pill{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;font-size:9px;font-weight:800;white-space:nowrap}
.hr-pill.pending,.hr-pill.draft{background:#fff6e5;color:#f59e0b}
.hr-pill.validated,.hr-pill.active,.hr-pill.approved,.hr-pill.paid{background:#ecfdf3;color:#16a34a}
.hr-pill.rejected,.hr-pill.expired,.hr-pill.inactive{background:#fff1f2;color:#ef4444}
.hr-pill.expiring_soon,.hr-pill.calculated,.hr-pill.verified_hr{background:#eef4ff;color:#2563eb}
.hr-pill.archived{background:#f1f5f9;color:#64748b}
.hr-pill.validated_direction{background:#f0fdf4;color:#15803d}

/* ── User row ── */
.hr-user{display:flex;align-items:center;gap:10px;min-width:0}
.hr-avatar,.hr-avatar img{width:32px;height:32px;border-radius:10px;object-fit:cover}
.hr-avatar{display:grid;place-items:center;background:#efeaff;color:#6c4cff;font-size:11px;font-weight:800;flex-shrink:0}
.hr-user-copy strong{display:block;font-size:11px;font-weight:800;color:#101828;line-height:1.3}
.hr-user-copy span{display:block;font-size:9.5px;font-weight:600;color:#667085;margin-top:2px}

/* ── Formulaires ── */
.hr-input,.hr-select,.hr-textarea{width:100%;border:1px solid #dde4ee;border-radius:12px;background:#fff;color:#0f172a;font-size:11px;font-weight:600;outline:0;transition:border-color .15s,box-shadow .15s}
.hr-input,.hr-select{min-height:40px;padding:0 12px}
.hr-textarea{min-height:80px;padding:10px 12px;resize:vertical}
.hr-input:focus,.hr-select:focus,.hr-textarea:focus{border-color:#6c4cff;box-shadow:0 0 0 3px rgba(108,76,255,.12)}
.hr-form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.hr-form-label{display:block;font-size:10px;font-weight:800;color:#344054;margin-bottom:5px}

/* ── Boutons action ── */
.hr-btn,.hr-btn-secondary{min-height:38px;padding:0 14px;border-radius:12px;font-size:11px;font-weight:800;display:inline-flex;align-items:center;gap:7px;text-decoration:none;cursor:pointer;border:0}
.hr-btn{background:linear-gradient(135deg,#5f38f5,#7b61ff);color:#fff;box-shadow:0 6px 20px rgba(95,56,245,.20)}
.hr-btn:hover{opacity:.9}
.hr-btn-secondary{background:#fff;color:#344054;border:1px solid #dbe4ef}
.hr-btn-secondary:hover{background:#f8faff}
.hr-action-btn{min-height:34px;padding:0 11px;border-radius:10px;border:1px solid #dbe4ef;background:#fff;color:#344054;font-size:10px;font-weight:800;display:inline-flex;align-items:center;gap:6px;cursor:pointer}
.hr-action-btn:hover{background:#f8faff}
.hr-action-btn.danger,.hr-action-btn.danger:hover{background:#fff1f2;border-color:#fecaca;color:#dc2626}

/* ── Filters ── */
.hr-filters{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.hr-filter-form{display:flex;align-items:center;gap:10px;flex-wrap:wrap}

/* ── Empty state ── */
.hr-empty{padding:22px;text-align:center;border:1px dashed #dbe4ef;border-radius:16px;background:#fcfcff;color:#667085;font-size:11px;font-weight:700}

/* ── Pagination helper ── */
.hr-pagination{display:flex;justify-content:center;margin-top:16px}

/* ── Compat: shell & hero (pages autres que dashboard) ── */
.hr-shell{display:grid;gap:16px;min-width:0}
.hr-hero{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;padding:18px 20px;border-radius:22px;background:radial-gradient(circle at top left,rgba(108,76,255,.13),transparent 34%),linear-gradient(180deg,#ffffff,#fbfbff);border:1px solid rgba(221,228,238,.92);box-shadow:0 16px 40px rgba(15,23,42,.045)}
.hr-hero-copy{display:grid;gap:6px}
.hr-hero-copy h2{font-size:20px;font-weight:900;letter-spacing:-.04em;color:#15162b}
.hr-hero-copy p{font-size:11px;font-weight:600;color:#667085;line-height:1.6;max-width:760px}
.hr-hero-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;align-self:center}
/* ── Compat: KPI stats row ── */
.hr-stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.hr-stat-card{background:#fff;border:1px solid rgba(221,228,238,.94);border-radius:20px;padding:15px 16px;display:grid;gap:10px;box-shadow:0 4px 20px rgba(15,23,42,.04)}
.hr-stat-top{display:flex;justify-content:space-between;align-items:center;gap:10px}
.hr-stat-top span{font-size:9.5px;font-weight:800;color:#475467;text-transform:uppercase;letter-spacing:.06em}
.hr-stat-icon{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;font-size:17px;flex-shrink:0}
.hr-stat-card strong{font-size:22px;font-weight:950;letter-spacing:-.04em;color:#101828;line-height:1}
.hr-stat-card small{font-size:9.5px;font-weight:700;color:#94a3b8}
.hr-icon-purple{background:#efeaff;color:#6c4cff}
.hr-icon-green{background:#ecfdf3;color:#22a75a}
.hr-icon-blue{background:#eff6ff;color:#3b82f6}
.hr-icon-orange{background:#fff7ed;color:#f59e0b}
.hr-icon-red{background:#fff1f2;color:#ef4444}
/* ── Compat: mini stats ── */
.hr-mini-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.hr-mini-stat{padding:12px;border-radius:16px;background:#f9fafb;border:1px solid #edf2f7}
.hr-mini-stat strong{display:block;font-size:22px;font-weight:950;color:#101828}
.hr-mini-stat span{display:block;margin-top:4px;font-size:9.5px;font-weight:700;color:#94a3b8}
/* ── Compat: grids ── */
.hr-grid-3{display:grid;grid-template-columns:1.45fr 1.7fr 1.2fr;gap:16px}
.hr-grid-3-bottom{display:grid;grid-template-columns:1.55fr 1.1fr .9fr;gap:16px}
/* ── Compat: donut chart ── */
.hr-donut-wrap{display:grid;grid-template-columns:160px minmax(0,1fr);gap:14px;align-items:center}
.hr-donut-shell{position:relative;width:160px;height:160px;display:grid;place-items:center;margin:auto}
.hr-donut-shell canvas{width:160px !important;height:160px !important}
.hr-donut-center{position:absolute;text-align:center;pointer-events:none}
.hr-donut-center strong{display:block;font-size:21px;font-weight:950;color:#101828;line-height:1}
.hr-donut-center span{display:block;margin-top:3px;font-size:9.5px;font-weight:800;color:#94a3b8}
.hr-breakdown-list{display:grid;gap:8px}
.hr-breakdown-item{display:flex;justify-content:space-between;gap:8px;align-items:center}
.hr-breakdown-copy{display:flex;align-items:center;gap:8px;min-width:0}
.hr-breakdown-dot{width:9px;height:9px;border-radius:99px;flex-shrink:0}
.hr-breakdown-copy strong{font-size:10.5px;font-weight:700;color:#344054;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hr-breakdown-item>span{font-size:10px;font-weight:800;color:#94a3b8;flex-shrink:0}
/* ── Compat: chart box ── */
.hr-chart-box{height:240px;margin-top:8px}
.hr-chart-box canvas{width:100% !important;height:240px !important}
/* ── Compat: alert list ── */
.hr-alert-list{display:grid;gap:8px}
.hr-alert-item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 13px;border-radius:14px;border:1px solid #edf2f7;background:#fff;text-decoration:none;transition:background .12s}
.hr-alert-item:hover{background:#fafbff}
.hr-alert-copy strong{display:block;font-size:10.8px;font-weight:800;color:#101828}
.hr-alert-copy span{display:block;margin-top:3px;font-size:9.5px;font-weight:700;color:#94a3b8}
.hr-alert-item.warning{border-color:#fde68a;background:#fffdf5}
.hr-alert-item.danger{border-color:#fecaca;background:#fff8f8}
.hr-alert-item.info{border-color:#bfdbfe;background:#f8fbff}
/* ── Compat: list ── */
.hr-list{display:grid;gap:10px}
.hr-list-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 0;border-bottom:1px solid #eef2f7}
.hr-list-item:last-child{border-bottom:none;padding-bottom:0}
.hr-alert-copy{min-width:0}
/* ── Compat: card footer link ── */
.hr-card-footer-link{margin-top:14px;display:inline-flex;align-items:center;gap:7px;min-height:36px;padding:0 13px;border-radius:11px;background:#f8faff;border:1px solid #e7edf5;color:#344054;font-size:10.5px;font-weight:800;text-decoration:none;transition:background .12s}
.hr-card-footer-link:hover{background:#ede9ff;border-color:#c4b5fd;color:#5f38f5}
/* ── Compat: panel links ── */
.hr-panel-links{display:flex;gap:8px;flex-wrap:wrap}
/* ── Responsive compat ── */
@media(max-width:1300px){
    .hr-stats{grid-template-columns:repeat(3,minmax(0,1fr))}
    .hr-grid-3,.hr-grid-3-bottom{grid-template-columns:1fr}
    .hr-donut-wrap{grid-template-columns:1fr;justify-items:center}
}
@media(max-width:820px){
    .hr-stats,.hr-mini-stats,.hr-form-grid{grid-template-columns:1fr}
    .hr-filter-form{width:100%}
    .hr-filter-form>*{flex:1 1 100%}
}

/* ══════════════════════════════════════════════════
   DASHBOARD — composants spécifiques (hrd-*)
   ══════════════════════════════════════════════════ */

/* Hero */
.hrd-hero{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;padding:20px 22px;border-radius:22px;background:radial-gradient(circle at top left,rgba(108,76,255,.14),transparent 42%),linear-gradient(180deg,#ffffff 0%,#f8f8ff 100%);border:1px solid rgba(220,226,236,.9);box-shadow:0 16px 48px rgba(15,23,42,.05)}
.hrd-hero-copy{display:grid;gap:6px}
.hrd-hero-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;background:#efeaff;color:#6c4cff;font-size:10px;font-weight:800;margin-bottom:4px}
.hrd-hero-badge i{font-size:13px}
.hrd-hero-copy h2{font-size:22px;font-weight:900;letter-spacing:-.04em;color:#15162b}
.hrd-hero-copy p{font-size:11px;font-weight:600;color:#667085}
.hrd-hero-copy strong{color:#2e2161;font-weight:800}
.hrd-hero-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;align-self:center}
.hrd-btn-primary,.hrd-btn-secondary,.hrd-btn-ghost{min-height:40px;padding:0 16px;border-radius:13px;font-size:11px;font-weight:800;display:inline-flex;align-items:center;gap:8px;text-decoration:none;transition:opacity .15s,background .15s}
.hrd-btn-primary{background:linear-gradient(135deg,#5f38f5,#7b61ff);color:#fff;box-shadow:0 8px 24px rgba(95,56,245,.22)}
.hrd-btn-primary:hover{opacity:.88}
.hrd-btn-secondary{background:#fff;color:#2e2161;border:1px solid #dbe4ef;box-shadow:0 2px 8px rgba(15,23,42,.06)}
.hrd-btn-secondary:hover{background:#f5f3ff}
.hrd-btn-ghost{background:transparent;color:#475467;border:1px solid #edf2f7}
.hrd-btn-ghost:hover{background:#f8faff}

/* Section label */
.hrd-section-label{display:flex;align-items:center;gap:8px;font-size:10px;font-weight:900;letter-spacing:.1em;text-transform:uppercase;color:#667085;padding:0 2px}
.hrd-section-label i{font-size:14px}

/* KPI row */
.hrd-kpi-row{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.hrd-kpi{background:#fff;border:1px solid rgba(220,226,238,.94);border-radius:18px;padding:16px;display:grid;gap:8px;transition:box-shadow .15s;position:relative;overflow:hidden}
.hrd-kpi:hover{box-shadow:0 8px 32px rgba(15,23,42,.08)}
.hrd-kpi-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.hrd-kpi-top span{font-size:9.5px;font-weight:800;color:#667085;text-transform:uppercase;letter-spacing:.06em;line-height:1.4}
.hrd-kpi-icon{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;font-size:17px;flex-shrink:0}
.hrd-kpi strong{font-size:22px;font-weight:950;letter-spacing:-.04em;color:#101828;line-height:1;display:block}
.hrd-kpi small{font-size:9.5px;font-weight:700;color:#94a3b8;display:block}
.hrd-kpi-link{display:inline-flex;align-items:center;gap:4px;font-size:9.5px;font-weight:800;color:#6c4cff;text-decoration:none;margin-top:2px}
.hrd-kpi-link i{font-size:11px}
/* KPI color variants */
.hrd-kpi-purple .hrd-kpi-icon{background:#efeaff;color:#6c4cff}
.hrd-kpi-blue   .hrd-kpi-icon{background:#eff6ff;color:#3b82f6}
.hrd-kpi-amber  .hrd-kpi-icon{background:#fffbeb;color:#f59e0b}
.hrd-kpi-green  .hrd-kpi-icon{background:#ecfdf3;color:#22c55e}
.hrd-kpi-red    .hrd-kpi-icon{background:#fff1f2;color:#ef4444}
.hrd-kpi-teal   .hrd-kpi-icon{background:#f0fdfa;color:#14b8a6}
.hrd-kpi-indigo .hrd-kpi-icon{background:#eef2ff;color:#6366f1}
.hrd-kpi-orange .hrd-kpi-icon{background:#fff7ed;color:#f97316}
.hrd-kpi-violet .hrd-kpi-icon{background:#faf5ff;color:#a855f7}

/* Main grid */
.hrd-grid-main{display:grid;grid-template-columns:1.35fr 1.65fr 1.2fr;gap:16px}

/* Donut */
.hrd-donut-wrap{display:grid;grid-template-columns:150px minmax(0,1fr);gap:14px;align-items:center}
.hrd-donut-shell{position:relative;width:150px;height:150px;display:grid;place-items:center;flex-shrink:0}
.hrd-donut-shell canvas{width:150px !important;height:150px !important}
.hrd-donut-center{position:absolute;text-align:center;pointer-events:none}
.hrd-donut-center strong{display:block;font-size:20px;font-weight:950;color:#101828;line-height:1}
.hrd-donut-center span{display:block;margin-top:3px;font-size:9px;font-weight:800;color:#94a3b8}
.hrd-legend{display:grid;gap:8px}
.hrd-legend-item{display:flex;align-items:center;gap:8px}
.hrd-legend-dot{width:9px;height:9px;border-radius:99px;flex-shrink:0}
.hrd-legend-label{font-size:10.5px;font-weight:700;color:#344054;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.hrd-legend-val{font-size:10px;font-weight:800;color:#101828;flex-shrink:0}
.hrd-legend-val em{font-style:normal;color:#94a3b8;margin-left:3px}

/* Trend chart */
.hrd-chart-box{height:220px;margin-top:8px}
.hrd-chart-box canvas{width:100% !important;height:220px !important}

/* Alerts */
.hrd-alerts{display:grid;gap:8px}
.hrd-alert{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 13px;border-radius:14px;border:1px solid #edf2f7;background:#fff;text-decoration:none;transition:background .12s}
.hrd-alert:hover{background:#fafbff}
.hrd-alert.warning{border-color:#fde68a;background:#fffdf5}
.hrd-alert.danger{border-color:#fecaca;background:#fff8f8}
.hrd-alert.info{border-color:#bfdbfe;background:#f8fbff}
.hrd-alert-body strong{display:block;font-size:10.8px;font-weight:800;color:#101828}
.hrd-alert-body span{display:block;font-size:9.5px;font-weight:700;color:#94a3b8;margin-top:2px}
.hrd-alert-count{font-size:16px;font-weight:900;color:#101828;flex-shrink:0}

/* Bottom grid */
.hrd-grid-bottom{display:grid;grid-template-columns:1.5fr 1.1fr 1fr;gap:16px}

/* Mini KPIs */
.hrd-mini-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.hrd-mini-kpi{padding:11px;border-radius:14px;background:#f9fafb;border:1px solid #edf2f7;text-align:center}
.hrd-mini-kpi strong{display:block;font-size:20px;font-weight:950;color:#101828;line-height:1}
.hrd-mini-kpi span{display:block;font-size:9.5px;font-weight:700;color:#94a3b8;margin-top:4px}

/* List */
.hrd-list{display:grid;gap:10px}
.hrd-list-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid #eef2f7}
.hrd-list-item:last-child{border-bottom:none;padding-bottom:0}
.hrd-user{display:flex;align-items:center;gap:9px;min-width:0}
.hrd-user strong{display:block;font-size:10.8px;font-weight:800;color:#101828;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.hrd-user span{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:2px}
.hrd-avatar,.hrd-avatar img{width:32px;height:32px;border-radius:10px;object-fit:cover;flex-shrink:0}
.hrd-avatar{display:grid;place-items:center;background:#efeaff;color:#6c4cff;font-size:11px;font-weight:800}
.hrd-avatar-sm{width:28px;height:28px;border-radius:8px;font-size:10px}
.hrd-avatar-orange{background:#fff7ed;color:#f97316}
.hrd-avatar-red{background:#fff1f2;color:#ef4444}
.hrd-avatar-blue{background:#eff6ff;color:#3b82f6}

/* Payroll rows */
.hrd-payroll-rows{display:grid;gap:10px}
.hrd-payroll-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:12px;background:#f9fafb;border:1px solid #edf2f7}
.hrd-payrow-label{display:block;font-size:10.8px;font-weight:800;color:#344054}
.hrd-payrow-sub{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:2px}
.hrd-payroll-row strong{font-size:13px;font-weight:900;color:#101828;white-space:nowrap}
.hrd-debit{color:#dc2626 !important}

/* Progress bar */
.hrd-slip-progress{margin-top:14px;padding:12px 14px;border-radius:14px;background:#f8faff;border:1px solid #edf2f7}
.hrd-slip-progress-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
.hrd-slip-progress-head span{font-size:10px;font-weight:700;color:#667085}
.hrd-slip-progress-head strong{font-size:11px;font-weight:900;color:#101828}
.hrd-progress-bar{height:6px;border-radius:99px;background:#e5e9f0;overflow:hidden}
.hrd-progress-fill{height:100%;border-radius:99px;background:linear-gradient(90deg,#5f38f5,#7b61ff);transition:width .4s ease}

/* Subsection label */
.hrd-subsection-label{font-size:9px;font-weight:900;letter-spacing:.1em;text-transform:uppercase;color:#94a3b8;margin-bottom:8px}

/* Footer button */
.hrd-card-footer-btn{margin-top:14px;display:inline-flex;align-items:center;gap:7px;min-height:36px;padding:0 13px;border-radius:11px;background:#f5f3ff;border:1px solid #e5e0ff;color:#5f38f5;font-size:10.5px;font-weight:800;text-decoration:none;transition:background .12s}
.hrd-card-footer-btn:hover{background:#ede9ff}

/* Responsive */
@media(max-width:1400px){
    .hrd-kpi-row{grid-template-columns:repeat(3,minmax(0,1fr))}
    .hrd-grid-main{grid-template-columns:1fr 1fr}
    .hrd-grid-bottom{grid-template-columns:1fr 1fr}
}
@media(max-width:900px){
    .hrd-kpi-row{grid-template-columns:repeat(2,minmax(0,1fr))}
    .hrd-grid-main,.hrd-grid-bottom{grid-template-columns:1fr}
    .hrd-donut-wrap{grid-template-columns:1fr;justify-items:center}
    .hrd-hero{flex-direction:column}
    .hr-form-grid{grid-template-columns:1fr}
}
@media(max-width:600px){
    .hrd-kpi-row,.hrd-mini-kpis{grid-template-columns:1fr 1fr}
}
</style>
