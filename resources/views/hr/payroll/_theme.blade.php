<style>
/* ═══════════════════════════════════════════════════════
   WASSILI ROUTE — Finance & Paie — Design System 2026
   Préfixe : fp-  (finance / payroll)
   ═══════════════════════════════════════════════════════ */

/* ── Shell & layout ── */
.fp-page{display:grid;gap:16px;min-width:0}

/* ── Topbar periode ── */
.fp-topbar{background:#fff;border:1px solid #edf2f7;border-radius:18px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.fp-topbar-left{display:flex;align-items:center;gap:14px;flex-wrap:wrap;flex:1}
.fp-topbar-title{font-size:16px;font-weight:900;color:#101828;letter-spacing:-.02em}
.fp-period-badge{display:inline-flex;align-items:center;gap:7px;padding:0 13px;min-height:34px;border-radius:12px;font-size:11px;font-weight:800}
.fp-period-badge.open{background:#ecfdf3;border:1px solid #bbf7d0;color:#16a34a}
.fp-period-badge.closed{background:#f1f5f9;border:1px solid #e2e8f0;color:#64748b}
.fp-period-badge i{font-size:14px}
.fp-topbar-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex-shrink:0}

/* ── Boutons ── */
.fp-btn,.fp-btn-sec,.fp-btn-ghost,.fp-btn-danger{min-height:36px;padding:0 14px;border-radius:11px;font-size:11px;font-weight:800;display:inline-flex;align-items:center;gap:7px;text-decoration:none;border:1px solid transparent;cursor:pointer;transition:all .14s;white-space:nowrap}
.fp-btn{background:linear-gradient(135deg,#5f38f5,#7b61ff);color:#fff;box-shadow:0 4px 16px rgba(95,56,245,.22)}
.fp-btn:hover{opacity:.9}
.fp-btn-sec{background:#fff;color:#344054;border-color:#e5e9f0}
.fp-btn-sec:hover{background:#f9fafb}
.fp-btn-ghost{background:transparent;color:#64748b;border-color:#e5e9f0}
.fp-btn-ghost:hover{background:#f8faff;color:#344054}
.fp-btn-danger{background:#fff1f2;color:#dc2626;border-color:#fecaca}
.fp-btn-danger:hover{background:#fee2e2}
.fp-btn-sm{min-height:28px;padding:0 10px;border-radius:8px;font-size:9.5px}

/* ── Tab navigation ── */
.fp-tabs{display:flex;align-items:center;gap:4px;background:#fff;border:1px solid #edf2f7;border-radius:16px;padding:6px 8px;overflow-x:auto}
.fp-tab{display:inline-flex;align-items:center;gap:7px;min-height:36px;padding:0 13px;border-radius:11px;font-size:11px;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap;transition:all .14s}
.fp-tab i{font-size:15px}
.fp-tab:hover{background:#f5f3ff;color:#5f38f5}
.fp-tab.active{background:#5f38f5;color:#fff;font-weight:900;box-shadow:0 4px 12px rgba(95,56,245,.25)}
.fp-tab.disabled{opacity:.45;pointer-events:none;cursor:default}

/* ── Filtres ── */
.fp-filters{background:#fff;border:1px solid #edf2f7;border-radius:16px;padding:12px 16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.fp-filter-group{display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex:1}
.fp-input,.fp-select{min-height:36px;padding:0 11px;border:1px solid #dde4ee;border-radius:10px;background:#fff;color:#101828;font-size:11px;font-weight:600;outline:0;transition:border-color .14s}
.fp-input:focus,.fp-select:focus{border-color:#6c4cff;box-shadow:0 0 0 3px rgba(108,76,255,.1)}
.fp-input[type="month"]{padding:0 8px;font-family:inherit}

/* ── KPI strip ── */
.fp-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}
.fp-kpi{background:#fff;border:1px solid #edf2f7;border-radius:16px;padding:13px 15px;display:flex;align-items:center;gap:12px;transition:box-shadow .14s}
.fp-kpi:hover{box-shadow:0 4px 20px rgba(15,23,42,.07)}
.fp-kpi-icon{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;font-size:17px;flex-shrink:0}
.fp-kpi-icon.violet{background:#efeaff;color:#6c4cff}
.fp-kpi-icon.green{background:#ecfdf3;color:#16a34a}
.fp-kpi-icon.amber{background:#fffbeb;color:#f59e0b}
.fp-kpi-icon.red{background:#fff1f2;color:#ef4444}
.fp-kpi-icon.blue{background:#eff6ff;color:#3b82f6}
.fp-kpi-icon.slate{background:#f8fafc;color:#64748b}
.fp-kpi-body span{display:block;font-size:9px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.08em}
.fp-kpi-body strong{display:block;font-size:18px;font-weight:950;color:#101828;letter-spacing:-.03em;line-height:1.1;margin-top:2px}
.fp-kpi-body small{display:block;font-size:9px;font-weight:600;color:#94a3b8;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

/* ── Cards ── */
.fp-card{background:#fff;border:1px solid #edf2f7;border-radius:18px;overflow:hidden}
.fp-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 18px;border-bottom:1px solid #f1f5f9}
.fp-card-head h3{font-size:13px;font-weight:900;color:#101828;letter-spacing:-.02em}
.fp-card-head p{font-size:10px;font-weight:600;color:#94a3b8;margin-top:2px}
.fp-card-head .fp-card-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
.fp-card-body{padding:16px 18px}

/* ── Tables ── */
.fp-table-wrap{overflow-x:auto}
.fp-table{width:100%;border-collapse:separate;border-spacing:0}
.fp-table th{padding:10px 14px;background:#f8fafc;border-bottom:1px solid #edf2f7;text-align:left;font-size:9px;font-weight:900;color:#94a3b8;letter-spacing:.1em;text-transform:uppercase;white-space:nowrap}
.fp-table td{padding:12px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:11px;font-weight:600;color:#344054}
.fp-table tr:last-child td{border-bottom:none}
.fp-table tr:hover td{background:#fafaff}

/* ── User cell ── */
.fp-user{display:flex;align-items:center;gap:10px;min-width:0}
.fp-av{width:32px;height:32px;border-radius:10px;background:#efeaff;color:#6c4cff;display:grid;place-items:center;font-size:11px;font-weight:900;flex-shrink:0;overflow:hidden}
.fp-av img{width:100%;height:100%;object-fit:cover}
.fp-uname{display:block;font-size:11px;font-weight:800;color:#101828;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fp-umeta{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:1px}

/* ── Status pills ── */
.fp-pill{display:inline-flex;align-items:center;min-height:22px;padding:0 9px;border-radius:999px;font-size:9px;font-weight:900;white-space:nowrap}
.fp-pill.draft{background:#f8fafc;color:#64748b}
.fp-pill.calculated,.fp-pill.processing{background:#eff6ff;color:#3b82f6}
.fp-pill.verified_hr,.fp-pill.warning{background:#fffbeb;color:#f59e0b}
.fp-pill.validated_direction,.fp-pill.validated,.fp-pill.success,.fp-pill.paid{background:#ecfdf3;color:#16a34a}
.fp-pill.archived,.fp-pill.neutral{background:#f8fafc;color:#64748b}
.fp-pill.missing,.fp-pill.pending{background:#fff7ed;color:#f97316}
.fp-pill.open{background:#ecfdf3;color:#16a34a}
.fp-pill.closed{background:#f1f5f9;color:#64748b}
.fp-pill.credit{background:#ecfdf3;color:#16a34a}
.fp-pill.debit{background:#fff1f2;color:#ef4444}

/* ── Money amounts ── */
.fp-money-pos{font-weight:900;color:#16a34a}
.fp-money-neg{font-weight:900;color:#ef4444}
.fp-money{font-weight:900;color:#101828}

/* ── Workflow actions ── */
.fp-actions{display:flex;align-items:center;gap:6px}
.fp-action{min-height:26px;padding:0 9px;border-radius:8px;font-size:9.5px;font-weight:800;display:inline-flex;align-items:center;gap:4px;border:1px solid transparent;cursor:pointer;transition:all .12s}
.fp-action.approve{background:#ecfdf3;border-color:#bbf7d0;color:#16a34a}
.fp-action.approve:hover{background:#dcfce7}
.fp-action.generate{background:#efeaff;border-color:#c4b5fd;color:#6c4cff}
.fp-action.generate:hover{background:#ede9ff}
.fp-action.pay{background:#fff7ed;border-color:#fed7aa;color:#f97316}
.fp-action.pay:hover{background:#ffedd5}
.fp-action.view{background:#f8fafc;border-color:#e5e9f0;color:#64748b}
.fp-action.view:hover{background:#f1f5f9}

/* ── Alert list ── */
.fp-alerts{display:grid;gap:8px}
.fp-alert{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 13px;border-radius:12px;border:1px solid #edf2f7;background:#fff}
.fp-alert.warning{border-color:#fde68a;background:#fffdf5}
.fp-alert.danger{border-color:#fecaca;background:#fff8f8}
.fp-alert.info{border-color:#bfdbfe;background:#f8fbff}
.fp-alert-body strong{display:block;font-size:10.8px;font-weight:800;color:#101828}
.fp-alert-body span{display:block;font-size:9.5px;font-weight:600;color:#94a3b8;margin-top:2px}
.fp-alert strong:last-child{font-size:15px;font-weight:950;color:#101828;flex-shrink:0}

/* ── Progress bar ── */
.fp-progress{height:8px;border-radius:99px;background:#f1f5f9;overflow:hidden;margin-top:8px}
.fp-progress-fill{height:100%;border-radius:99px;transition:width .4s}

/* ── Form grid ── */
.fp-form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.fp-form-grid.cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}
.fp-form-grid.cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}
.fp-field{display:grid;gap:5px}
.fp-label{font-size:10px;font-weight:800;color:#344054;letter-spacing:.02em}
.fp-textarea{min-height:72px;padding:8px 11px;border:1px solid #dde4ee;border-radius:10px;background:#fff;color:#101828;font-size:11px;font-weight:600;outline:0;resize:vertical;width:100%}
.fp-textarea:focus{border-color:#6c4cff;box-shadow:0 0 0 3px rgba(108,76,255,.1)}

/* ── Summary list (soft) ── */
.fp-summary-list{display:grid;gap:8px}
.fp-summary-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 12px;border-radius:11px;background:#f9fafb;border:1px solid #f1f5f9}
.fp-summary-row-label{font-size:10.5px;font-weight:700;color:#64748b}
.fp-summary-row-label small{display:block;font-size:9px;font-weight:600;color:#94a3b8;margin-top:1px}
.fp-summary-row-value{font-size:12px;font-weight:900;color:#101828;white-space:nowrap}
.fp-summary-row.highlight{background:#f5f3ff;border-color:#e0d9ff}
.fp-summary-row.highlight .fp-summary-row-label{color:#5f38f5;font-weight:800}
.fp-summary-row.highlight .fp-summary-row-value{color:#5f38f5;font-size:14px}
.fp-summary-row.debit .fp-summary-row-value{color:#ef4444}
.fp-summary-row.credit .fp-summary-row-value{color:#16a34a}

/* ── Pagination footer ── */
.fp-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 18px;border-top:1px solid #f1f5f9;font-size:10.5px;font-weight:700;color:#94a3b8}

/* ── Empty state ── */
.fp-empty{padding:32px;text-align:center;color:#94a3b8}
.fp-empty i{font-size:38px;color:#e5e9f0;display:block;margin-bottom:10px}
.fp-empty p{font-size:11px;font-weight:700}

/* ── Section label ── */
.fp-section-label{font-size:9.5px;font-weight:900;letter-spacing:.1em;text-transform:uppercase;color:#94a3b8;padding:0 2px}

/* ── Grid layouts ── */
.fp-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.fp-grid-sidebar{display:grid;grid-template-columns:1fr 320px;gap:16px;align-items:start}
.fp-stack{display:grid;gap:16px}

/* ── Divider ── */
.fp-divider{height:1px;background:#f1f5f9;margin:14px 0}

/* ── Toggle switch ── */
.fp-toggle{display:flex;align-items:center;gap:8px}
.fp-toggle input[type="checkbox"]{width:36px;height:20px;border-radius:99px;appearance:none;background:#e5e9f0;cursor:pointer;position:relative;transition:background .2s;flex-shrink:0}
.fp-toggle input[type="checkbox"]:checked{background:#5f38f5}
.fp-toggle input[type="checkbox"]::after{content:'';position:absolute;left:2px;top:2px;width:16px;height:16px;border-radius:99px;background:#fff;transition:left .2s;box-shadow:0 1px 3px rgba(0,0,0,.2)}
.fp-toggle input[type="checkbox"]:checked::after{left:18px}
.fp-toggle-label{font-size:11px;font-weight:700;color:#344054}

/* ── IRPP bracket table ── */
.fp-bracket-table{width:100%;border-collapse:collapse}
.fp-bracket-table th{padding:8px 10px;background:#f8fafc;border-bottom:1px solid #edf2f7;font-size:9.5px;font-weight:900;color:#94a3b8;text-align:left;letter-spacing:.06em;text-transform:uppercase}
.fp-bracket-table td{padding:9px 10px;border-bottom:1px solid #f1f5f9;font-size:11px;font-weight:700;color:#344054}
.fp-bracket-table tr:last-child td{border-bottom:none}

/* ── Responsive ── */
@media(max-width:1400px){.fp-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:1100px){.fp-grid-sidebar{grid-template-columns:1fr}.fp-grid-3{grid-template-columns:1fr 1fr}}
@media(max-width:760px){
    .fp-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
    .fp-grid-3{grid-template-columns:1fr}
    .fp-form-grid,.fp-form-grid.cols-2,.fp-form-grid.cols-4{grid-template-columns:1fr}
    .fp-topbar{flex-direction:column;align-items:flex-start}
}
</style>
