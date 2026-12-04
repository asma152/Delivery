<style>
.pay-shell{display:grid;gap:16px}
.pay-frame{background:#fff;border:1px solid #dde4ee;border-radius:26px;box-shadow:0 24px 60px rgba(15,23,42,.05);padding:18px}
.pay-breadcrumbs{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:11px;font-weight:800;color:#667085}
.pay-breadcrumbs strong{color:#111827}
.pay-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:12px}
.pay-head-title{display:grid;gap:5px}
.pay-head-title h2{margin:0;font-size:29px;font-weight:950;letter-spacing:-.05em;color:#101828}
.pay-head-title p{margin:0;font-size:11px;font-weight:800;color:#667085}
.pay-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.pay-btn,.pay-btn-light,.pay-btn-ghost{
    min-height:38px;padding:0 14px;border-radius:12px;font-size:10.8px;font-weight:900;
    display:inline-flex;align-items:center;gap:8px;text-decoration:none;cursor:pointer;
}
.pay-btn{border:0;background:linear-gradient(135deg,#5f38f5,#7b61ff);color:#fff;box-shadow:0 16px 30px rgba(95,56,245,.16)}
.pay-btn-light{border:1px solid #dbe4ef;background:#fff;color:#344054}
.pay-btn-ghost{border:0;background:#f5f3ff;color:#5b34ef}
.pay-subnav{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:18px;padding-top:14px;border-top:1px solid #eef2f7}
.pay-subnav a{
    min-height:34px;padding:0 12px;border-radius:11px;font-size:10.5px;font-weight:900;text-decoration:none;
    display:inline-flex;align-items:center;gap:7px;color:#475467;background:#fff;border:1px solid transparent;
}
.pay-subnav a.active{background:#f1edff;color:#5b34ef;border-color:#ded4ff}
.pay-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-top:16px}
.pay-kpi{padding:14px 15px;border-radius:18px;border:1px solid #e8edf4;background:#fff;display:grid;gap:10px}
.pay-kpi-top{display:flex;align-items:center;justify-content:space-between;gap:10px}
.pay-kpi-icon{width:36px;height:36px;border-radius:12px;display:grid;place-items:center;font-size:16px}
.pay-kpi-top span{font-size:10px;font-weight:900;color:#667085}
.pay-kpi strong{font-size:24px;font-weight:950;letter-spacing:-.04em;color:#111827;line-height:1}
.pay-kpi small{font-size:10px;font-weight:800;color:#667085}
.pay-grid{display:grid;gap:16px}
.pay-grid-monthly{grid-template-columns:1.55fr .9fr}
.pay-grid-employee{grid-template-columns:1.6fr .9fr}
.pay-card{padding:16px;border-radius:22px;border:1px solid #e8edf4;background:#fff;box-shadow:0 12px 30px rgba(15,23,42,.03)}
.pay-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.pay-card-head h3{margin:0;font-size:16px;font-weight:950;color:#101828}
.pay-card-head p{margin:4px 0 0;font-size:10.3px;font-weight:800;color:#667085}
.pay-panel{display:grid;gap:14px}
.pay-filter-row{display:grid;grid-template-columns:1.2fr .9fr .9fr .7fr .7fr;gap:10px}
.pay-input,.pay-select,.pay-textarea{
    width:100%;border:1px solid #dde4ee;border-radius:12px;background:#fff;color:#0f172a;font-size:10.8px;font-weight:700;
    outline:0;
}
.pay-input,.pay-select{min-height:38px;padding:0 12px}
.pay-textarea{min-height:82px;padding:10px 12px;resize:vertical}
.pay-label{display:block;margin-bottom:6px;font-size:9.8px;font-weight:900;text-transform:uppercase;letter-spacing:.08em;color:#667085}
.pay-inline-meta{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.pay-pill{display:inline-flex;align-items:center;min-height:24px;padding:0 10px;border-radius:999px;font-size:9px;font-weight:900}
.pay-pill.success{background:#ecfdf3;color:#16a34a}
.pay-pill.warning{background:#fff7e8;color:#f59e0b}
.pay-pill.info{background:#eef4ff;color:#2563eb}
.pay-pill.danger{background:#fff1f2;color:#ef4444}
.pay-table-wrap{overflow:auto}
.pay-table{width:100%;border-collapse:separate;border-spacing:0}
.pay-table thead th{
    padding:11px 10px;background:#f8fafc;border-bottom:1px solid #ebeff5;text-align:left;
    font-size:9.3px;font-weight:950;letter-spacing:.09em;color:#667085;text-transform:uppercase;
}
.pay-table tbody td{padding:13px 10px;border-bottom:1px solid #eef2f7;font-size:10.7px;font-weight:700;color:#344054;vertical-align:middle}
.pay-table tbody tr:last-child td{border-bottom:none}
.pay-table tbody tr:hover td{background:#fcfcff}
.pay-user{display:flex;align-items:center;gap:10px;min-width:0}
.pay-avatar,.pay-avatar img{width:30px;height:30px;border-radius:999px;object-fit:cover}
.pay-avatar{display:grid;place-items:center;background:#efeaff;color:#5b34ef;font-size:10px;font-weight:900;flex-shrink:0}
.pay-user-copy{min-width:0}
.pay-user-copy strong{display:block;font-size:11px;font-weight:900;color:#101828;line-height:1.35}
.pay-user-copy span{display:block;margin-top:3px;font-size:9.3px;font-weight:800;color:#667085}
.pay-mini{font-size:9.6px;font-weight:800;color:#667085}
.pay-money{font-size:11.2px;font-weight:950;color:#101828}
.pay-action-link{
    min-height:30px;padding:0 11px;border-radius:10px;border:1px solid #ded4ff;background:#f5f3ff;color:#5b34ef;
    text-decoration:none;font-size:10px;font-weight:900;display:inline-flex;align-items:center;gap:6px;
}
.pay-alert-list{display:grid;gap:10px}
.pay-alert{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:12px 13px;border-radius:16px;border:1px solid #e8edf4;background:#fff}
.pay-alert-left{display:flex;align-items:flex-start;gap:10px}
.pay-alert-icon{width:28px;height:28px;border-radius:10px;display:grid;place-items:center;font-size:14px}
.pay-alert-copy strong{display:block;font-size:10.7px;font-weight:900;color:#101828}
.pay-alert-copy span{display:block;margin-top:4px;font-size:9.5px;font-weight:800;color:#667085}
.pay-warning{background:#fff7e8;color:#f59e0b}
.pay-danger{background:#fff1f2;color:#ef4444}
.pay-info{background:#eef4ff;color:#2563eb}
.pay-chart-box{height:220px}
.pay-chart-box canvas{width:100% !important;height:220px !important}
.pay-dual{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.pay-result-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
.pay-result-card{padding:14px;border-radius:18px;border:1px solid #e8edf4;background:#fbfcff}
.pay-result-card span{display:block;font-size:9.8px;font-weight:900;color:#667085}
.pay-result-card strong{display:block;margin-top:6px;font-size:21px;font-weight:950;color:#101828}
.pay-employee-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}
.pay-employee-card{display:flex;align-items:center;gap:12px}
.pay-employee-avatar,.pay-employee-avatar img{width:46px;height:46px;border-radius:16px;object-fit:cover}
.pay-employee-avatar{display:grid;place-items:center;background:#efeaff;color:#5b34ef;font-size:16px;font-weight:950}
.pay-employee-copy h3{margin:0;font-size:21px;font-weight:950;color:#101828}
.pay-employee-copy p{margin:5px 0 0;font-size:10px;font-weight:800;color:#667085}
.pay-summary-badges{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.pay-badge-box{min-width:112px;padding:10px 12px;border-radius:14px;border:1px solid #e8edf4;background:#fff}
.pay-badge-box span{display:block;font-size:9px;font-weight:900;color:#667085}
.pay-badge-box strong{display:block;margin-top:4px;font-size:16px;font-weight:950;color:#111827}
.pay-tabs{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:10px 0;border-top:1px solid #eef2f7;border-bottom:1px solid #eef2f7}
.pay-tabs a{
    min-height:32px;padding:0 10px;border-radius:10px;background:#fff;border:1px solid transparent;color:#475467;
    font-size:10px;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;gap:6px;
}
.pay-tabs a.active{background:#f1edff;color:#5b34ef;border-color:#ded4ff}
.pay-section{display:grid;gap:14px}
.pay-lines{display:grid;gap:10px}
.pay-line{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #eef2f7}
.pay-line:last-child{border-bottom:none;padding-bottom:0}
.pay-line span{font-size:10px;font-weight:800;color:#667085}
.pay-line strong{font-size:10.8px;font-weight:900;color:#101828}
.pay-success-text{color:#16a34a}
.pay-danger-text{color:#ef4444}
.pay-workflow{display:grid;gap:12px}
.pay-step{display:grid;grid-template-columns:auto 1fr auto;gap:10px;align-items:start}
.pay-step-dot{width:12px;height:12px;border-radius:999px;background:#dbe4ee;margin-top:4px}
.pay-step-dot.done{background:#16a34a}
.pay-step-dot.current{background:#5b34ef}
.pay-step-copy strong{display:block;font-size:10.8px;font-weight:900;color:#101828}
.pay-step-copy span{display:block;margin-top:4px;font-size:9.4px;font-weight:800;color:#667085}
.pay-workflow-actions{display:grid;gap:8px}
.pay-form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.pay-form-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.pay-legal-tabs{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.pay-legal-tabs a{min-height:32px;padding:0 10px;border-radius:10px;background:#fff;border:1px solid #e8edf4;color:#667085;font-size:10px;font-weight:900;text-decoration:none;display:inline-flex;align-items:center}
.pay-legal-tabs a.active{background:#f1edff;border-color:#ded4ff;color:#5b34ef}
.pay-legal-grid{display:grid;grid-template-columns:1.05fr .95fr .95fr 1fr 1fr 1fr;gap:14px}
.pay-note-box{padding:12px;border-radius:16px;background:#f8faff;border:1px solid #e8edf4;color:#4f46e5;font-size:9.6px;font-weight:800;line-height:1.6}
.pay-toggle-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #eef2f7}
.pay-toggle-row:last-child{border-bottom:none;padding-bottom:0}
.pay-toggle{
    appearance:none;width:38px;height:22px;border-radius:999px;background:#d1d5db;position:relative;cursor:pointer;transition:.2s ease;
}
.pay-toggle::after{
    content:"";position:absolute;top:3px;left:3px;width:16px;height:16px;border-radius:999px;background:#fff;transition:.2s ease;
}
.pay-toggle:checked{background:#6d4cff}
.pay-toggle:checked::after{left:19px}
.pay-empty{padding:22px;border:1px dashed #d8e0eb;border-radius:18px;background:#fcfcff;text-align:center;color:#667085;font-size:10.8px;font-weight:800}
.pay-pager{margin-top:14px}
@media (max-width: 1360px){
    .pay-grid-monthly,.pay-grid-employee,.pay-dual,.pay-legal-grid{grid-template-columns:1fr}
    .pay-kpis,.pay-form-grid,.pay-form-grid-2,.pay-result-grid,.pay-filter-row{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width: 860px){
    .pay-frame{padding:14px}
    .pay-kpis,.pay-form-grid,.pay-form-grid-2,.pay-result-grid,.pay-filter-row{grid-template-columns:1fr}
    .pay-actions,.pay-subnav,.pay-tabs,.pay-summary-badges{width:100%}
}
</style>
