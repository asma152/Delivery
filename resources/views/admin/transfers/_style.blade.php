<style>
/* ================================================================
   WASSILI ROUTE — MODULE TRANSFERT — Design System v2
   ================================================================ */
:root {
    --t-hub: #2e2161;
    --t-hub2: #4f46e5;
    --t-ok: #059669;
    --t-ok2: #d1fae5;
    --t-warn: #d97706;
    --t-warn2: #fef3c7;
    --t-err: #dc2626;
    --t-err2: #fee2e2;
    --t-blue: #2563eb;
    --t-blue2: #dbeafe;
    --t-gray: #475569;
    --t-gray2: #f1f5f9;
    --t-border: #e2e8f0;
    --t-shadow: 0 2px 12px rgba(15,23,42,.06);
    --t-shadow-md: 0 8px 28px rgba(15,23,42,.10);
}

/* ——— Layout ——— */
.tf-page { display: grid; gap: 16px; width: 100%; }

/* ——— Cards ——— */
.tf-card {
    background: #fff;
    border: 1px solid var(--t-border);
    border-radius: 16px;
    box-shadow: var(--t-shadow);
    overflow: hidden;
}
.tf-card-head {
    padding: 16px 20px;
    border-bottom: 1px solid var(--t-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #fafbff;
}
.tf-card-head h3 { margin: 0; font-size: 15px; font-weight: 700; color: #1e293b; }
.tf-card-head p { margin: 2px 0 0; font-size: 12px; color: #64748b; font-weight: 500; }
.tf-card-body { padding: 20px; }

/* ——— Page header ——— */
.tf-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.tf-header-title h2 { margin: 0; font-size: 20px; font-weight: 800; color: #1e1545; }
.tf-header-title p { margin: 3px 0 0; font-size: 13px; color: #64748b; font-weight: 500; }
.tf-header-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }

/* ——— KPI Stats ——— */
.tf-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.tf-stat {
    background: #fff;
    border: 1px solid var(--t-border);
    border-radius: 14px;
    padding: 16px;
    box-shadow: var(--t-shadow);
}
.tf-stat-icon {
    width: 40px; height: 40px;
    border-radius: 12px;
    display: grid; place-items: center;
    font-size: 20px;
    margin-bottom: 12px;
}
.tf-stat-val { font-size: 28px; font-weight: 800; line-height: 1; color: #1e293b; }
.tf-stat-label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .05em; margin-top: 4px; }
.tf-stat-sub { font-size: 11px; color: #94a3b8; font-weight: 600; margin-top: 2px; }
.tf-stat.ok .tf-stat-icon { background: var(--t-ok2); color: var(--t-ok); }
.tf-stat.ok .tf-stat-val { color: var(--t-ok); }
.tf-stat.warn .tf-stat-icon { background: var(--t-warn2); color: var(--t-warn); }
.tf-stat.warn .tf-stat-val { color: var(--t-warn); }
.tf-stat.err .tf-stat-icon { background: var(--t-err2); color: var(--t-err); }
.tf-stat.err .tf-stat-val { color: var(--t-err); }
.tf-stat.blue .tf-stat-icon { background: var(--t-blue2); color: var(--t-blue); }
.tf-stat.blue .tf-stat-val { color: var(--t-blue); }
.tf-stat.hub .tf-stat-icon { background: #ede9fe; color: var(--t-hub); }
.tf-stat.hub .tf-stat-val { color: var(--t-hub); }

/* ——— Routing badge ——— */
.tf-route {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.tf-route.direct { background: var(--t-ok2); color: var(--t-ok); border: 1px solid #a7f3d0; }
.tf-route.via-hub { background: #ede9fe; color: var(--t-hub); border: 1px solid #c4b5fd; }
.tf-route i { font-size: 14px; }

/* ——— Boutons ——— */
.tf-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 40px;
    padding: 0 18px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    border: 1.5px solid var(--t-border);
    background: #fff;
    color: #374151;
    text-decoration: none;
    transition: all .18s ease;
    white-space: nowrap;
}
.tf-btn:hover { background: #f8fafc; border-color: #94a3b8; }
.tf-btn.primary {
    background: linear-gradient(135deg, var(--t-hub), var(--t-hub2));
    color: #fff;
    border-color: transparent;
    box-shadow: 0 4px 14px rgba(46,33,97,.25);
}
.tf-btn.primary:hover { box-shadow: 0 6px 20px rgba(46,33,97,.35); transform: translateY(-1px); }
.tf-btn.success { background: var(--t-ok); color: #fff; border-color: transparent; }
.tf-btn.danger { background: var(--t-err); color: #fff; border-color: transparent; }
.tf-btn.sm { min-height: 32px; padding: 0 12px; font-size: 12px; border-radius: 8px; }

/* ——— Inputs & Selects ——— */
.tf-field, .tf-select, .tf-textarea {
    width: 100%;
    min-height: 42px;
    border: 1.5px solid var(--t-border);
    border-radius: 10px;
    background: #fff;
    color: #1e293b;
    padding: 0 14px;
    font-size: 14px;
    font-weight: 500;
    outline: none;
    transition: border .15s, box-shadow .15s;
}
.tf-field:focus, .tf-select:focus, .tf-textarea:focus {
    border-color: var(--t-hub2);
    box-shadow: 0 0 0 3px rgba(79,70,229,.1);
}
.tf-textarea { padding: 10px 14px; min-height: 80px; resize: vertical; }
.tf-label { display: block; font-size: 12px; font-weight: 700; color: #374151; margin-bottom: 5px; text-transform: uppercase; letter-spacing: .04em; }

/* ——— Grilles ——— */
.tf-grid { display: grid; gap: 14px; }
.tf-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.tf-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.tf-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.tf-inline { display: flex; gap: 8px; align-items: flex-end; flex-wrap: wrap; }

/* ——— Tableaux ——— */
.tf-table-wrap { overflow-x: auto; }
.tf-table {
    width: 100%;
    min-width: 640px;
    border-collapse: collapse;
}
.tf-table thead th {
    background: #f8fafc;
    padding: 11px 14px;
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    text-align: left;
    text-transform: uppercase;
    letter-spacing: .05em;
    border-bottom: 2px solid var(--t-border);
    white-space: nowrap;
}
.tf-table tbody td {
    padding: 13px 14px;
    font-size: 13px;
    font-weight: 500;
    color: #334155;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}
.tf-table tbody tr:last-child td { border-bottom: none; }
.tf-table tbody tr:hover td { background: #faf8ff; }
.tf-table-empty { padding: 36px; text-align: center; color: #94a3b8; font-weight: 600; font-size: 13px; }

/* ——— Badges ——— */
.tf-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.tf-badge.ok { background: var(--t-ok2); color: var(--t-ok); }
.tf-badge.warn { background: var(--t-warn2); color: var(--t-warn); }
.tf-badge.err { background: var(--t-err2); color: var(--t-err); }
.tf-badge.blue { background: var(--t-blue2); color: var(--t-blue); }
.tf-badge.gray { background: var(--t-gray2); color: var(--t-gray); }
.tf-badge.hub { background: #ede9fe; color: var(--t-hub); }

/* ——— Alertes ——— */
.tf-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 14px 16px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
}
.tf-alert.ok { background: var(--t-ok2); border: 1px solid #a7f3d0; color: #065f46; }
.tf-alert.warn { background: var(--t-warn2); border: 1px solid #fde68a; color: #78350f; }
.tf-alert.err { background: var(--t-err2); border: 1px solid #fca5a5; color: #7f1d1d; }
.tf-alert.info { background: var(--t-blue2); border: 1px solid #93c5fd; color: #1e3a8a; }
.tf-alert.hub { background: #ede9fe; border: 1px solid #c4b5fd; color: #3730a3; }

/* ——— Zone scan ——— */
.tf-scan-zone {
    border: 2px dashed #c4b5fd;
    border-radius: 14px;
    background: linear-gradient(135deg, #faf8ff, #f5f3ff);
    padding: 24px;
    text-align: center;
    display: grid;
    gap: 10px;
}
.tf-scan-zone i { font-size: 36px; color: var(--t-hub2); }
.tf-scan-zone h3 { margin: 0; font-size: 16px; font-weight: 700; color: var(--t-hub); }
.tf-scan-zone p { margin: 0; font-size: 12px; color: #64748b; font-weight: 500; }

/* ——— Progress bar ——— */
.tf-progress-wrap { position: relative; }
.tf-progress {
    height: 8px;
    border-radius: 999px;
    background: #e2e8f0;
    overflow: hidden;
}
.tf-progress-bar {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--t-hub), var(--t-hub2));
    transition: width .4s ease;
}
.tf-progress-bar.ok { background: linear-gradient(90deg, var(--t-ok), #34d399); }
.tf-progress-label { display: flex; justify-content: space-between; font-size: 11px; font-weight: 700; color: #64748b; margin-top: 5px; }

/* ——— Timeline ——— */
.tf-timeline { position: relative; display: grid; gap: 0; margin-left: 8px; }
.tf-timeline::before { content: ''; position: absolute; left: 8px; top: 18px; bottom: 18px; width: 2px; background: #e2e8f0; }
.tf-tl-item { position: relative; padding: 0 0 16px 30px; }
.tf-tl-item:last-child { padding-bottom: 0; }
.tf-tl-dot { position: absolute; left: 2px; top: 3px; width: 14px; height: 14px; border-radius: 50%; background: #fff; border: 2.5px solid var(--t-hub2); }
.tf-tl-dot.ok { border-color: var(--t-ok); background: var(--t-ok2); }
.tf-tl-dot.err { border-color: var(--t-err); background: var(--t-err2); }
.tf-tl-title { font-size: 13px; font-weight: 700; color: #1e293b; }
.tf-tl-sub { font-size: 12px; color: #64748b; font-weight: 500; margin-top: 2px; }
.tf-tl-time { font-size: 10px; color: #94a3b8; font-weight: 600; }

/* ——— Numéro de référence ——— */
.tf-ref { font-size: 13px; font-weight: 800; color: var(--t-hub); font-family: 'JetBrains Mono', monospace; }

/* ——— Pagination ——— */
.tf-pagination { padding: 12px 16px; border-top: 1px solid var(--t-border); background: #fafbff; }

/* ——— Route diagram ——— */
.tf-route-diagram {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 14px 16px;
    background: #faf8ff;
    border: 1px solid #e0daff;
    border-radius: 12px;
    flex-wrap: wrap;
}
.tf-route-node {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
}
.tf-route-node-dot {
    width: 36px; height: 36px;
    border-radius: 50%;
    display: grid; place-items: center;
    font-size: 16px;
    border: 2px solid var(--t-hub);
    background: #fff;
    color: var(--t-hub);
}
.tf-route-node-dot.hub { background: var(--t-hub); color: #fff; }
.tf-route-node-dot.ok { background: var(--t-ok); color: #fff; border-color: var(--t-ok); }
.tf-route-node-label { font-size: 10px; font-weight: 700; color: #64748b; text-align: center; }
.tf-route-arrow { font-size: 18px; color: #94a3b8; flex-shrink: 0; }
.tf-route-arrow.current { color: var(--t-hub2); }

/* ——— Responsive ——— */
@media (max-width: 900px) {
    .tf-stats { grid-template-columns: repeat(2, 1fr); }
    .tf-grid-3, .tf-grid-4 { grid-template-columns: repeat(2, 1fr); }
    .tf-btn { min-height: 44px; }
    .tf-field, .tf-select { min-height: 44px; }
}
@media (max-width: 600px) {
    .tf-stats, .tf-grid-2, .tf-grid-3, .tf-grid-4 { grid-template-columns: 1fr; }
    .tf-card-body { padding: 14px; }
    .tf-card-head { padding: 12px 14px; flex-wrap: wrap; gap: 8px; }
    .tf-card-head h3 { font-size: 14px; }
    .tf-header { flex-direction: column; align-items: flex-start; gap: 8px; }
    .tf-header-title h2 { font-size: 17px; }
    .tf-header-actions { width: 100%; }
    .tf-header-actions .tf-btn { flex: 1; justify-content: center; }
    .tf-stat { padding: 12px; }
    .tf-stat-val { font-size: 22px; }
    .tf-scan-zone { padding: 16px; }
    .tf-scan-zone i { font-size: 28px; }
    .tf-scan-zone h3 { font-size: 14px; }
    .tf-btn.sm { min-height: 38px; }
    /* Tables : scroll horizontal */
    .tf-table-wrap { border-radius: 0; }
    /* Inline form : empile verticalement */
    .tf-inline { flex-direction: column; align-items: stretch; }
    .tf-inline .tf-btn { width: 100%; justify-content: center; }
    .tf-inline .tf-select { max-width: 100% !important; }
    /* Route diagram : compact */
    .tf-route-node-dot { width: 28px; height: 28px; font-size: 13px; }
    .tf-route-node-label { font-size: 9px; }
    .tf-route-arrow { font-size: 14px; }
    /* Pagination */
    .tf-pagination { padding: 10px 12px; }
}
@media (max-width: 400px) {
    .tf-stats { grid-template-columns: 1fr; }
}
</style>
