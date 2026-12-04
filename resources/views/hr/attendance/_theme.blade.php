<style>
.att-shell{display:grid;gap:18px}
.att-tabs{
    display:flex;
    gap:8px;
    padding:8px;
    border-radius:20px;
    border:1px solid rgba(220,226,239,.95);
    background:rgba(255,255,255,.86);
    overflow:auto;
}
.att-tab{
    min-height:40px;
    padding:0 14px;
    border-radius:14px;
    display:inline-flex;
    align-items:center;
    gap:8px;
    text-decoration:none;
    color:#667085;
    font-size:12px;
    font-weight:900;
}
.att-tab.active{
    color:#4c2ee8;
    background:linear-gradient(135deg,#f0ebff,#ffffff);
    box-shadow:0 10px 22px rgba(95,56,245,.10);
}
.att-card{
    background:linear-gradient(180deg,#ffffff 0%,#fbfcff 100%);
    border:1px solid rgba(223,228,239,.96);
    border-radius:24px;
    box-shadow:0 18px 44px rgba(15,23,42,.05);
    padding:18px;
}
.att-head{
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:14px;
    flex-wrap:wrap;
}
.att-head-copy{display:grid;gap:5px}
.att-breadcrumb{
    font-size:10px;
    font-weight:900;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:#7b61ff;
}
.att-title{
    font-size:26px;
    line-height:1.05;
    letter-spacing:-.05em;
    font-weight:950;
    color:#101828;
}
.att-subtitle{
    font-size:11px;
    font-weight:700;
    line-height:1.6;
    color:#667085;
}
.att-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.att-btn,
.att-btn-secondary{
    min-height:40px;
    padding:0 14px;
    border-radius:13px;
    border:1px solid transparent;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    font-size:11px;
    font-weight:900;
}
.att-btn{background:linear-gradient(135deg,#5f38f5,#7b61ff);color:#fff;box-shadow:0 16px 32px rgba(95,56,245,.2)}
.att-btn-secondary{background:#fff;color:#344054;border-color:#dbe4ef}
.att-grid{
    display:grid;
    grid-template-columns:repeat(6,minmax(0,1fr));
    gap:12px;
}
.att-stat{
    padding:14px;
    border-radius:18px;
    border:1px solid #edf2f7;
    background:#fff;
    display:grid;
    gap:8px;
}
.att-stat-top{display:flex;align-items:center;justify-content:space-between;gap:10px}
.att-stat-icon{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;font-size:17px}
.att-stat.present .att-stat-icon{background:#efeaff;color:#6c4cff}
.att-stat.late .att-stat-icon{background:#fff7ed;color:#f97316}
.att-stat.absent .att-stat-icon{background:#fff1f2;color:#ef4444}
.att-stat.mission .att-stat-icon{background:#eff6ff;color:#2563eb}
.att-stat.rest_day .att-stat-icon{background:#f5f3ff;color:#7c3aed}
.att-stat.half_day .att-stat-icon{background:#faf5ff;color:#9333ea}
.att-stat strong{font-size:24px;line-height:1;font-weight:950;color:#101828;letter-spacing:-.05em}
.att-stat small{font-size:11px;font-weight:800;color:#667085}
.att-filters{
    display:grid;
    grid-template-columns:repeat(5,minmax(0,1fr));
    gap:12px;
    margin-top:16px;
}
.att-input,
.att-select{
    min-height:44px;
    border-radius:14px;
    border:1px solid #dbe4ef;
    background:#fff;
    padding:0 14px;
    font-size:12px;
    font-weight:800;
}
.att-page-grid{
    display:grid;
    grid-template-columns:minmax(0,1.65fr) minmax(280px,.75fr);
    gap:16px;
}
.att-table-wrap{overflow:auto;border:1px solid #edf2f7;border-radius:20px;margin-top:14px}
.att-table{width:100%;min-width:980px;border-collapse:collapse}
.att-table th,.att-table td{padding:14px 16px;border-top:1px solid #edf2f7}
.att-table th{background:#fbfcff;color:#64748b;font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.06em;text-align:left}
.att-table td{background:#fff;vertical-align:middle}
.att-user{display:flex;align-items:center;gap:12px}
.att-avatar{width:40px;height:40px;border-radius:14px;overflow:hidden;background:#efeaff;color:#4338ca;display:grid;place-items:center;font-size:12px;font-weight:900}
.att-avatar img{width:100%;height:100%;object-fit:cover}
.att-user strong{display:block;color:#101828;font-size:13px;font-weight:900}
.att-user span{display:block;margin-top:2px;color:#667085;font-size:11px;font-weight:700}
.att-chip{
    display:inline-flex;
    align-items:center;
    min-height:28px;
    padding:0 10px;
    border-radius:999px;
    font-size:11px;
    font-weight:900;
}
.att-chip.present{background:#ecfdf3;color:#15803d}
.att-chip.late{background:#fff7ed;color:#ea580c}
.att-chip.absent{background:#fff1f2;color:#be123c}
.att-chip.mission{background:#eff6ff;color:#1d4ed8}
.att-chip.rest_day{background:#f5f3ff;color:#7c3aed}
.att-chip.half_day{background:#faf5ff;color:#9333ea}
.att-chip.draft{background:#eef2ff;color:#4338ca}
.att-chip.submitted{background:#fff7ed;color:#ea580c}
.att-chip.validated{background:#ecfdf3;color:#15803d}
.att-alert-list{display:grid;gap:10px;margin-top:14px}
.att-alert-item{
    padding:14px;
    border-radius:18px;
    border:1px solid #edf2f7;
    background:#fff;
    display:grid;
    gap:8px;
}
.att-alert-item strong{font-size:13px;font-weight:900;color:#101828}
.att-alert-item p{font-size:12px;font-weight:700;color:#667085;line-height:1.6}
.att-alert-item small{font-size:11px;font-weight:800;color:#98a2b3}
@media(max-width:1200px){
    .att-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
    .att-page-grid{grid-template-columns:1fr}
}
@media(max-width:860px){
    .att-filters{grid-template-columns:1fr}
    .att-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
</style>
