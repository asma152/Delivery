<style>
.izo-dashboard-capture {
    display: grid;
    gap: 18px;
}

.quick-card,
.panel-card,
.stat-card {
    position: relative;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid #e4e9f0;
    border-radius: 20px;
    box-shadow: 0 4px 24px rgba(15, 23, 42, 0.05);
}

.quick-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 14px;
    padding: 22px 24px;
}

.quick-card::before,
.quick-card::after {
    content: "";
    position: absolute;
    border-radius: 999px;
    pointer-events: none;
}

.quick-card::before {
    top: -70px;
    right: -40px;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(46, 33, 97, 0.06), transparent 72%);
}

.quick-card::after {
    bottom: -100px;
    left: -40px;
    width: 180px;
    height: 180px;
    background: radial-gradient(circle, rgba(244, 115, 33, 0.05), transparent 72%);
}

.quick-copy {
    position: relative;
    z-index: 1;
}

.quick-kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 999px;
    background: var(--p3);
    color: var(--p);
    font-size: 15px;
    font-weight: 750;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

.quick-card h2 {
    margin: 6px 0 8px;
    color: #1e293b;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.02em;
}

.quick-copy p {
    max-width: 640px;
    color: #64748b;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.6;
}

.quick-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 18px;
}

.dash-btn {
    min-height: 44px;
    padding: 0 20px;
    border-radius: 14px;
    border: 1px solid transparent;
    text-decoration: none;
    font-size: 13px;
    font-weight: 850;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease, background 0.18s ease;
}

.dash-btn.primary {
    color: #ffffff;
    background: linear-gradient(135deg, #14294D, #1E3F73);
    box-shadow: 0 8px 20px rgba(20, 41, 77, 0.2);
}

.dash-btn.primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 12px 26px rgba(20, 41, 77, 0.24);
}

.dash-btn.light {
    color: var(--ink);
    background: #f8fafc;
    border-color: #e2e8f0;
}

.dash-btn.light:hover {
    transform: translateY(-1px);
    background: #ffffff;
    border-color: #cbd5e1;
}

.dashboard-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 16px;
    align-items: start;
}

.left-zone {
    min-width: 0;
}

.right-zone {
    display: grid;
    gap: 16px;
    align-content: start;
}
.left-zone,
.right-zone {
    display: grid;
    gap: 16px;
}

.stat-row {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.stat-card {
    min-height: 140px;
    padding: 18px;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 14px;
    text-decoration: none;
    color: inherit;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.stat-card::before,
.stat-card::after {
    content: "";
    position: absolute;
    pointer-events: none;
}

.stat-card::before {
    inset: 0;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.58), transparent 56%);
}

.stat-card::after {
    right: -24px;
    bottom: -48px;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: var(--soft);
    opacity: 0.56;
}

.stat-card:hover {
    transform: translateY(-2px);
    border-color: #d8dee8;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.07);
}

.stat-info,
.stat-icon {
    position: relative;
    z-index: 1;
}

.stat-info span {
    display: block;
    color: #4f6177;
    font-size: 12px;
    font-weight: 850;
    line-height: 1.35;
}

.stat-info strong {
    display: block;
    margin-top: 10px;
    color: var(--main);
    font-size: 34px;
    line-height: 1;
    font-weight: 950;
}

.stat-info p {
    margin-top: 10px;
    color: #6a7d91;
    font-size: 12px;
    font-weight: 800;
}

.stat-icon {
    width: 54px;
    height: 54px;
    border-radius: 18px;
    display: grid;
    place-items: center;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.84), var(--soft));
    border: 1px solid rgba(255, 255, 255, 0.68);
    color: var(--main);
    font-size: 28px;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.84);
}

.middle-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(260px, 0.75fr);
    gap: 16px;
}

.panel-card {
    padding: 20px;
}

.panel-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 14px;
    margin-bottom: 16px;
}

.panel-head h3 {
    margin: 0;
    color: var(--ink);
    font-size: 17px;
    font-weight: 900;
    letter-spacing: -0.02em;
}

.panel-head p {
    margin-top: 4px;
    color: var(--muted);
    font-size: 12px;
    font-weight: 700;
}

.canvas-shell {
    padding: 14px;
    border-radius: 20px;
    background: linear-gradient(180deg, #fbfcfe, #f5f8fb);
    border: 1px solid #edf2f6;
}

.chart-box {
    position: relative;
    height: 260px;
}

.status-list {
    display: grid;
    gap: 10px;
}

.status-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 12px 13px;
    border-radius: 16px;
    background: linear-gradient(180deg, #fbfcfe, #f6f8fb);
    border: 1px solid #e9eef4;
    transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}

.status-item:hover {
    transform: translateX(3px);
    border-color: #d9e3ec;
    box-shadow: 0 14px 24px rgba(33, 49, 68, 0.06);
}

.status-left {
    display: flex;
    align-items: center;
    gap: 10px;
}

.status-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: var(--dot);
    box-shadow: 0 0 0 4px rgba(46, 33, 97, 0.08);
}

.status-name {
    color: #2f4156;
    font-size: 13px;
    font-weight: 850;
}

.status-count {
    min-width: 38px;
    padding: 6px 10px;
    text-align: center;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #2b3d52;
    font-size: 12px;
    font-weight: 900;
}

.city-map-img {
    width: 100%;
    height: 160px;
    object-fit: contain;
    border-radius: 18px;
    margin-bottom: 12px;
    border: 1px solid #ebf0f4;
    filter: saturate(0.84) contrast(0.96) brightness(1.02);
}

.city-table,
.gov-table {
    width: 100%;
    border-collapse: collapse;
}

.city-table th,
.gov-table th {
    color: #7a8a9d;
    text-align: left;
    font-size: 15px;
    font-weight: 900;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

.city-table thead th {
    padding: 10px 0 12px;
}

.city-table td {
    padding: 12px 0;
    border-top: 1px solid #edf2f6;
    color: #2f4156;
    font-size: 13px;
    font-weight: 850;
}

.city-table td:last-child,
.city-table th:last-child {
    text-align: right;
}

.city-table tr:hover td {
    color: #223246;
}

.gov-table-wrap {
    overflow: auto;
    border: 1px solid #e8eef4;
    border-radius: 18px;
    background: linear-gradient(180deg, #fbfcfe, #ffffff);
}

.gov-table th {
    padding: 14px;
    background: #f7fafc;
}

.gov-table td {
    padding: 15px 14px;
    border-top: 1px solid #e8eef4;
    color: #233346;
    font-size: 13px;
    font-weight: 850;
    white-space: nowrap;
}

.gov-table tbody tr:hover {
    background: rgba(237, 244, 248, 0.42);
}

.blue-value {
    color: var(--p) !important;
    font-weight: 800;
}

.red-value {
    color: var(--r) !important;
    font-weight: 800;
}

.donut-box {
    width: 205px;
    height: 205px;
    margin: 0 auto;
    position: relative;
}

.donut-legend {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-top: 16px;
}

.legend-item {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 10px;
    border-radius: 999px;
    background: #f7fafc;
    border: 1px solid #e8eef4;
    color: #304257;
    font-size: 12px;
    font-weight: 800;
}

.legend-dot {
    width: 9px;
    height: 9px;
    border-radius: 999px;
    background: var(--legend);
}

.ops-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.ops-card {
    display: grid;
    gap: 8px;
    padding: 16px;
    border-radius: 18px;
    border: 1px solid #e8eef4;
    background: linear-gradient(180deg, #fbfcfe, #ffffff);
    color: inherit;
    text-decoration: none;
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
}

.ops-card:hover {
    transform: translateY(-2px);
    border-color: #d8e1eb;
    box-shadow: 0 14px 26px rgba(15, 23, 42, 0.06);
}

.ops-card span,
.shipper-row span,
.integration-strip span {
    color: #64748b;
    font-size: 12px;
    font-weight: 800;
}

.ops-card strong,
.integration-strip strong,
.shipper-row strong {
    color: var(--ink);
    font-weight: 900;
}

.ops-card strong {
    font-size: 28px;
    line-height: 1;
}

.ops-card p,
.shipper-row small {
    color: #6b7b8d;
    font-size: 12px;
    font-weight: 700;
}

.integration-strip {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.integration-strip div {
    padding: 14px;
    border-radius: 16px;
    border: 1px solid #e8eef4;
    background: linear-gradient(180deg, #fbfcfe, #ffffff);
}

.integration-strip strong {
    display: block;
    margin-top: 8px;
    font-size: 24px;
}

.shipper-list {
    display: grid;
    gap: 12px;
}

.shipper-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 13px 14px;
    border-radius: 16px;
    border: 1px solid #e8eef4;
    background: linear-gradient(180deg, #fbfcfe, #ffffff);
}

.shipper-row div:last-child {
    text-align: right;
}

@media (max-width: 1220px) {
    .dashboard-layout {
        grid-template-columns: 1fr;
    }

    .right-zone {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .ops-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 980px) {
    .stat-row,
    .middle-grid,
    .right-zone {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .integration-strip {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 760px) {
    .quick-card,
    .panel-card {
        padding: 18px;
    }

    .quick-actions {
        flex-direction: column;
    }

    .dash-btn {
        width: 100%;
    }

    .stat-row,
    .middle-grid,
    .right-zone {
        grid-template-columns: 1fr;
    }

    .ops-grid {
        grid-template-columns: 1fr;
    }

    .shipper-row {
        display: grid;
    }

    .city-map-img {
        height: 140px;
    }
}
/* ===== HERO DASHBOARD FINAL ===== */

.izo-hero-delivery {
    position: relative;
    height: 275px;
    padding: 0 !important;
    border-radius: 24px;
    overflow: hidden;
    background: linear-gradient(135deg, #EEF3FA 0%, #F4F8FC 100%) !important;
    border: 1px solid #E1E9F4;
    box-shadow: 0 18px 45px rgba(15, 36, 68, 0.06);
}

.izo-hero-graphic {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    pointer-events: none;
}

.izo-hero-graphic .hg-circle {
    position: absolute;
    top: 50%;
    right: 48px;
    transform: translateY(-50%);
    width: 168px;
    height: 168px;
    border-radius: 50%;
    background: rgba(201, 151, 46, 0.12);
    display: grid;
    place-items: center;
}

.izo-hero-graphic .hg-circle i {
    font-size: 68px;
    color: #C9972E;
}

.izo-hero-graphic .hg-badge {
    position: absolute;
    background: #ffffff;
    border: 1px solid #E1E9F4;
    border-radius: 12px;
    padding: 8px 12px;
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 15px;
    font-weight: 700;
    color: #1E3F73;
    box-shadow: 0 8px 20px rgba(15, 36, 68, 0.08);
}

.izo-hero-graphic .hg-badge i { font-size: 15px; color: #0F766E; }
.izo-hero-graphic .hg-badge.hg-b1 { top: 26px; right: 210px; }
.izo-hero-graphic .hg-badge.hg-b2 { bottom: 30px; right: 60px; }

.izo-hero-content {
    position: relative;
    z-index: 2;
    width: 42%;
    height: 100%;
    padding: 28px 0 28px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.izo-hero-content .quick-kicker {
    width: fit-content;
}

.izo-hero-content h2 {
    margin: 14px 0 10px;
    color: #0F2444;
    font-size: 30px;
    line-height: 1.05;
    font-weight: 950;
    letter-spacing: -0.04em;
}

.izo-hero-content h2 strong {
    color: #C9972E;
}

.izo-hero-content p {
    color: #64748b;
    font-size: 13px;
    font-weight: 750;
    line-height: 1.55;
}

.izo-hero-actions {
    margin-top: 24px;
    display: flex;
    gap: 16px;
}

.izo-hero-actions .dash-btn {
    min-height: 42px;
    padding: 0 22px;
    border-radius: 13px;
    font-size: 12px;
    font-weight: 900;
}

@media (max-width: 900px) {
    .izo-hero-delivery {
        height: 340px;
    }

    .izo-hero-bg {
        opacity: 0.35;
        object-fit: cover;
        object-position: center right;
    }

    .izo-hero-content {
        width: 100%;
        padding: 26px;
    }

    .izo-hero-actions {
        flex-wrap: wrap;
    }
}
.middle-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;
}

.middle-grid > .panel-card:nth-of-type(3),
.middle-grid > .panel-card:nth-of-type(4) {
    display: none;
}
/* ===== WASSILI NETWORK LIVE - SIMPLE LIGHT ANIMATED ===== */

.izo-network-live{
    position:relative;
    overflow:hidden;
    border-radius:22px;
    padding:18px 20px;
    background:
        radial-gradient(circle at 8% 20%, rgba(255,122,47,.10), transparent 28%),
        radial-gradient(circle at 92% 15%, rgba(95,53,245,.10), transparent 30%),
        linear-gradient(135deg,#ffffff 0%,#fbf8ff 55%,#fff7f1 100%);
    border:1px solid #ece7ff;
    box-shadow:0 16px 36px rgba(46,33,97,.08);
    animation:izoAnnounceIn .45s ease both;
}

.izo-network-live::before{
    content:"";
    position:absolute;
    top:-60px;
    right:-45px;
    width:150px;
    height:150px;
    border-radius:999px;
    background:linear-gradient(135deg,rgba(255,122,47,.16),rgba(95,53,245,.12));
    animation:izoAnnounceFloat 5s ease-in-out infinite;
}

.izo-network-live::after{
    content:"";
    position:absolute;
    left:22px;
    right:22px;
    bottom:0;
    height:3px;
    border-radius:999px;
    background:linear-gradient(90deg,#ff7a2f,#6d5cff,#38bdf8);
    animation:izoAnnounceLine 3.5s ease-in-out infinite;
}

.izo-network-live-shell{
    position:relative;
    z-index:2;
    display:grid;
    grid-template-columns:minmax(0,1fr) 54px;
    gap:16px;
    align-items:center;
}

.izo-network-kicker{
    display:inline-flex;
    align-items:center;
    gap:7px;
    width:max-content;
    min-height:28px;
    padding:0 11px;
    border-radius:999px;
    background:#EEF3FA;
    color:#1E3F73;
    border:1px solid #E1E9F4;
    font-size:10px;
    font-weight:950;
    text-transform:uppercase;
    letter-spacing:.08em;
}

.izo-network-live h2{
    margin:10px 0 5px;
    color:#07142f;
    font-size:24px;
    line-height:1.12;
    font-weight:950;
    letter-spacing:-.035em;
}

.izo-network-live p{
    max-width:850px;
    color:#64748b;
    font-size:13px;
    font-weight:750;
    line-height:1.55;
}

.izo-network-meta{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:wrap;
    margin-top:13px;
}

.izo-network-meta span{
    display:inline-flex;
    align-items:center;
    gap:6px;
    min-height:28px;
    padding:0 10px;
    border-radius:999px;
    background:#ffffff;
    border:1px solid #e8eef6;
    color:#475467;
    font-size:10.5px;
    font-weight:850;
}

.izo-network-badge{
    width:54px;
    height:54px;
    border-radius:18px;
    display:grid;
    place-items:center;
    background:#fff4ed;
    color:#ea580c;
    border:1px solid #fed7aa;
    box-shadow:0 12px 24px rgba(234,88,12,.12);
    animation:izoAnnounceIcon 3s ease-in-out infinite;
}

.izo-network-badge i{
    font-size:26px;
}

.izo-network-list{
    position:relative;
    z-index:2;
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(210px,1fr));
    gap:10px;
    margin-top:14px;
}

.izo-network-mini{
    padding:11px 13px;
    border-radius:16px;
    background:#ffffffcc;
    border:1px solid #ece7ff;
    box-shadow:0 10px 22px rgba(15,23,42,.04);
}

.izo-network-mini strong{
    display:block;
    color:#07142f;
    font-size:12px;
    font-weight:950;
}

.izo-network-mini small{
    display:block;
    margin-top:4px;
    color:#667085;
    font-size:10.5px;
    font-weight:750;
}

@keyframes izoAnnounceIn{
    from{
        opacity:0;
        transform:translateY(-10px);
    }
    to{
        opacity:1;
        transform:translateY(0);
    }
}

@keyframes izoAnnounceFloat{
    0%,100%{
        transform:translateY(0) scale(1);
    }
    50%{
        transform:translateY(14px) scale(1.06);
    }
}

@keyframes izoAnnounceIcon{
    0%,100%{
        transform:translateY(0) rotate(0deg);
    }
    50%{
        transform:translateY(-5px) rotate(-6deg);
    }
}

@keyframes izoAnnounceLine{
    0%,100%{
        opacity:.55;
        transform:scaleX(.35);
        transform-origin:left;
    }
    50%{
        opacity:1;
        transform:scaleX(1);
        transform-origin:left;
    }
}

@media(max-width:760px){
    .izo-network-live{
        padding:15px;
        border-radius:18px;
    }

    .izo-network-live-shell{
        grid-template-columns:1fr;
    }

    .izo-network-badge{
        display:none;
    }

    .izo-network-live h2{
        font-size:21px;
    }

    .izo-network-live p{
        font-size:12px;
    }
}






@keyframes izoBadgeFloat{
    0%,100%{transform:translate3d(0,0,0) rotateX(0deg) rotateY(0deg);}
    50%{transform:translate3d(0,-8px,0) rotateX(6deg) rotateY(-10deg);}
}
/* ===== RESPONSIVE PC + TABLETTE + TELEPHONE ===== */

@media (max-width: 1024px) {
    .dashboard-layout,
    .middle-grid,
    .right-zone {
        grid-template-columns: 1fr !important;
    }

    .stat-row {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
}

@media (max-width: 760px) {
    .izo-dashboard-capture {
        gap: 12px;
    }

    .quick-card,
    .panel-card,
    .izo-network-live {
        border-radius: 16px;
        padding: 2px !important;
    }

    .izo-network-live-shell {
        grid-template-columns: 1fr;
        padding: 14px;
        border-radius: 14px;
    }

    .izo-network-badge {
        display: none;
    }

    .izo-network-live h2 {
        font-size: 21px;
    }

    .izo-network-live p {
        font-size: 12px;
        line-height: 1.55;
    }

    .izo-hero-delivery {
        height: auto;
        min-height: 300px;
    }

    .izo-hero-bg {
        opacity: 0.22;
        object-fit: cover;
        object-position: center;
    }

    .izo-hero-content {
        width: 100%;
        padding: 20px !important;
    }

    .izo-hero-content h2 {
        font-size: 24px;
    }

    .izo-hero-content p br {
        display: none;
    }

    .izo-hero-actions {
        flex-direction: column;
        gap: 10px;
    }

    .izo-hero-actions .dash-btn,
    .dash-btn {
        width: 100%;
    }

    .stat-row,
    .ops-grid,
    .integration-strip {
        grid-template-columns: 1fr !important;
    }

    .stat-card {
        min-height: auto;
        padding: 14px;
        border-radius: 16px;
    }

    .stat-info strong {
        font-size: 26px;
    }

    .stat-icon {
        width: 44px;
        height: 44px;
        font-size: 22px;
        border-radius: 14px;
    }

    .panel-head {
        flex-direction: column;
        gap: 6px;
    }

    .chart-box {
        height: 220px;
    }

    .gov-table {
        min-width: 650px;
    }

    .gov-table th,
    .gov-table td {
        padding: 10px;
        font-size: 12px;
    }

    .status-item {
        padding: 10px;
    }

    .status-name {
        font-size: 12px;
    }

    .donut-box {
        width: 170px;
        height: 170px;
    }
}

</style>

<div class="izo-dashboard-capture">
    @if($primaryIzoPost)
    <section class="izo-network-live">
        <div class="izo-network-live-shell">
            <div>
                <span class="izo-network-kicker">
                    <i class="ti ti-broadcast"></i>
                    Wassili Network en direct
                </span>

                <h2>{{ $primaryIzoPost->title }}</h2>
                <p>{{ $primaryIzoPost->message }}</p>

                <div class="izo-network-meta">
                    <span>
                        <i class="ti ti-user-circle"></i>
                        {{ $primaryIzoPost->creator->name ?? 'Manager Wassili Route' }}
                    </span>

                    <span>
                        <i class="ti ti-tag"></i>
                        {{ strtoupper(str_replace('_', ' ', $primaryIzoPost->category)) }}
                    </span>

                    <span>
                        <i class="ti ti-clock-hour-4"></i>
                        Jusqu'au {{ optional($primaryIzoPost->expires_at)->format('d/m/Y H:i') }}
                    </span>
                </div>
            </div>

            <div class="izo-network-badge">
                <i class="ti ti-speakerphone"></i>
            </div>
        </div>

        @if($izoNetworkPosts->count() > 1)
            <div class="izo-network-list">
                @foreach($izoNetworkPosts->skip(1) as $post)
                    <article class="izo-network-mini">
                        <strong>{{ $post->title }}</strong>
                        <small>
                            {{ strtoupper(str_replace('_', ' ', $post->category)) }}
                            · Fin {{ optional($post->expires_at)->format('d/m/Y H:i') }}
                        </small>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endif
    
   <section class="quick-card izo-hero-delivery">
    <div class="izo-hero-graphic">
        <div class="hg-circle"><i class="ti ti-truck-delivery"></i></div>
        <div class="hg-badge hg-b1"><i class="ti ti-map-pin-check"></i> 24 gouvernorats</div>
        <div class="hg-badge hg-b2"><i class="ti ti-clock-bolt"></i> Livraison 24h</div>
    </div>

    <div class="izo-hero-content">


        <h2>
            Vos livraisons,<br>
            <strong>notre priorité.</strong>
        </h2>

        <p>{{ $heroSubtitle ?? 'Gérez, suivez et optimisez toutes vos livraisons en un seul endroit avec Wassili Route.' }}</p>

        <div class="izo-hero-actions">
            <a href="{{ $createOrderUrl }}" class="dash-btn primary">
                <i class="ti ti-plus"></i>
                Creer un pick up
            </a>

            <a href="{{ $ordersUrl }}" class="dash-btn light">
                <i class="ti ti-eye"></i>
                Voir mes pick up
            </a>
        </div>
    </div>
</section>
    {{--
    <section class="izo-network-widget">
        <div class="izo-network-widget-shell">
            <div class="izo-network-widget-copy">
                <span class="izo-network-widget-kicker">
                    <i class="ti ti-broadcast"></i>
                    Wassili Network
                </span>
                <h2>Message interne en direct</h2>
                <p>Nous avons le plaisir de vous accueillir sur votre espace Wassili Route. Retrouvez ici les annonces importantes, les felicitations, les horaires exceptionnels et les informations utiles liees a vos livraisons.</p>

                <div class="izo-network-widget-points">
                    <div class="izo-network-widget-point">
                        <i class="ti ti-checklist"></i>
                        <div>
                            <strong>Bonnes nouvelles et annonces rapides</strong>
                            <span>Le message publie par l'admin remonte ici automatiquement pour toute l'equipe.</span>
                        </div>
                    </div>

                    <div class="izo-network-widget-point">
                        <i class="ti ti-clock-hour-4"></i>
                        <div>
                            <strong>Visibilite limitee a 24h</strong>
                            <span>Chaque annonce reste visible pendant une journee, puis disparait sans action manuelle.</span>
                        </div>
                    </div>

                    <div class="izo-network-widget-point">
                        <i class="ti ti-users-group"></i>
                        <div>
                            <strong>Communication centralisee</strong>
                            <span>Ideal pour Aid Moubarak, Ramadan, horaires speciaux ou felicitations d'equipe.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="izo-network-widget-spotlight">
                @if($primaryIzoPost)
                    <span class="izo-network-widget-tag">{{ strtoupper(str_replace('_', ' ', $primaryIzoPost->category)) }}</span>
                    <h3>{{ $primaryIzoPost->title }}</h3>
                    <p>{{ $primaryIzoPost->message }}</p>

                    <div class="izo-network-widget-meta">
                        <span>
                            <i class="ti ti-user-circle"></i>
                            {{ $primaryIzoPost->creator->name ?? 'Admin Wassili Route' }}
                        </span>
                        <span>
                            <i class="ti ti-calendar-time"></i>
                            Jusqu'au {{ optional($primaryIzoPost->expires_at)->format('d/m/Y H:i') }}
                        </span>
                    </div>
                @else
                    <span class="izo-network-widget-tag muted">Dashboard</span>
                    <h3>Aucune annonce active</h3>
                    <p>Le prochain message publie par l'admin apparaitra ici immediatement, puis disparaitra automatiquement apres 24h.</p>
                @endif
            </div>
        </div>

        @if($izoNetworkPosts->count() > 1)
        <div class="izo-network-widget-list">
            @foreach($izoNetworkPosts->skip(1) as $post)
                <article>
                    <strong>{{ $post->title }}</strong>
                    <p>{{ \Illuminate\Support\Str::limit($post->message, 120) }}</p>
                    <small>{{ strtoupper(str_replace('_', ' ', $post->category)) }} · Fin {{ optional($post->expires_at)->format('d/m/Y H:i') }}</small>
                </article>
            @endforeach
        </div>
        @endif
    </section>
    --}}

    <style>
        /* Vue d'ensemble des statuts : une carte par statut, sans panneau redondant. */
        .izo-dashboard-capture .stat-row,
        .izo-dashboard-capture .status-panel {
            display: none !important;
        }

        .status-overview {
            display: grid;
            gap: 12px;
        }

        .status-overview h2 {
            margin: 0;
            color: #334155;
            font-size: 15px;
            font-weight: 900;
            letter-spacing: -.02em;
        }

        .status-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 9px;
        }

        .status-card {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
            min-height: 76px;
            padding: 12px 13px;
            border: 1px solid #edf2f7;
            border-radius: 12px;
            background: linear-gradient(135deg, #ffffff 0%, #fafcff 100%);
            box-shadow: 0 4px 14px rgba(15, 23, 42, .035);
            color: #334155;
            text-decoration: none;
            transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
        }

        .status-card:hover {
            transform: translateY(-1px);
            border-color: #dbe7f4;
            box-shadow: 0 9px 18px rgba(15, 23, 42, .07);
        }

        .status-card-icon {
            display: grid;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            place-items: center;
            border-radius: 13px;
            font-size: 20px;
        }

        .status-card-copy {
            display: grid;
            min-width: 0;
            gap: 3px;
        }

        .status-card-label {
            overflow: hidden;
            color: #64748b;
            font-size: 15px;
            font-weight: 850;
            line-height: 1.15;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .status-card-value {
            color: #263a55;
            font-size: 20px;
            font-weight: 950;
            line-height: 1;
        }

        .status-card-meta {
            color: #94a3b8;
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
        }

        .status-card--orange .status-card-icon { background: #fff4df; color: #f59e0b; }
        .status-card--purple .status-card-icon { background: #f3edff; color: #8b5cf6; }
        .status-card--yellow .status-card-icon { background: #fff6e4; color: #f59e0b; }
        .status-card--blue .status-card-icon { background: #edf5ff; color: #3b82f6; }
        .status-card--green .status-card-icon { background: #e8fbf1; color: #16a34a; }
        .status-card--red .status-card-icon { background: #fff0f1; color: #fb7185; }
        .status-card--rose .status-card-icon { background: #fff1f2; color: #f43f5e; }
        .status-card--teal .status-card-icon { background: #e8fbf4; color: #10b981; }
        .status-card--indigo .status-card-icon { background: #eef2ff; color: #6366f1; }
        .status-card--gray .status-card-icon { background: #f1f5f9; color: #64748b; }

        @media (max-width: 760px) {
            .status-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 7px; }
            .status-card { min-height: 70px; padding: 10px; }
            .status-card-label { font-size: 10px; }
        }
    </style>

    @php
        $statusOverviewCards = [
            ['label' => 'En attente', 'status' => 'En attente', 'icon' => 'ti-hourglass', 'tone' => 'orange'],
            ['label' => 'Au dépôt', 'status' => 'Au dépôt', 'icon' => 'ti-building-warehouse', 'tone' => 'purple'],
            ['label' => 'À vérifier', 'status' => 'À vérifier', 'icon' => 'ti-search', 'tone' => 'yellow'],
            ['label' => 'En livraison', 'status' => 'En livraison', 'icon' => 'ti-truck-delivery', 'tone' => 'blue'],
            ['label' => 'Livré', 'status' => 'Livré', 'icon' => 'ti-circle-check', 'tone' => 'green'],
            ['label' => 'Retour dépôt', 'status' => 'Retour dépôt', 'icon' => 'ti-corner-up-left', 'tone' => 'red'],
            ['label' => 'Retour', 'status' => 'Retour', 'icon' => 'ti-arrow-back-up', 'tone' => 'red'],
            ['label' => 'Retour final', 'status' => 'Retour final', 'icon' => 'ti-arrow-back-up', 'tone' => 'rose'],
            ['label' => 'Retour reçu', 'status' => 'Retour reçu', 'icon' => 'ti-package-export', 'tone' => 'teal'],
            ['label' => 'Inter-dépôt', 'status' => 'Inter-dépôt', 'icon' => 'ti-truck-loading', 'tone' => 'indigo'],
            ['label' => 'Inter-retour', 'status' => 'Inter-retour', 'icon' => 'ti-transfer', 'tone' => 'rose'],
            ['label' => 'Annulé', 'status' => 'Annulé', 'icon' => 'ti-circle-x', 'tone' => 'gray'],
        ];
    @endphp

    <section class="status-overview" aria-labelledby="statusOverviewTitle">
        <h2 id="statusOverviewTitle">Vue d'ensemble</h2>
        <div class="status-grid">
            @foreach($statusOverviewCards as $card)
                <a href="{{ route('admin.orders.index', ['status' => $card['status']]) }}" class="status-card status-card--{{ $card['tone'] }}">
                    <span class="status-card-icon"><i class="ti {{ $card['icon'] }}"></i></span>
                    <span class="status-card-copy">
                        <span class="status-card-label">{{ $card['label'] }}</span>
                        <strong class="status-card-value">{{ $statuses[$card['status']] ?? 0 }}</strong>
                        <span class="status-card-meta">pick up</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="dashboard-layout">
        <div class="left-zone">
            <div class="stat-row">
                <a href="{{ $dashboardOrderLinks['in_delivery'] }}" class="stat-card" style="--main:#2563eb;--soft:#dbeafe;">
                    <div class="stat-info">
                        <span>Pick up en cours</span>
                        <strong>{{ $summary['inDelivery'] ?? 0 }}</strong>
                        <p>{{ number_format($summary['inDeliveryTotal'] ?? 0, 2) }} DT</p>
                    </div>

                    <div class="stat-icon">
                        <i class="ti ti-truck-delivery"></i>
                    </div>
                </a>

                <a href="{{ $dashboardOrderLinks['received_depot'] }}" class="stat-card" style="--main:#ea580c;--soft:#ffedd5;">
                    <div class="stat-info">
                        <span>Pick up a l'entrepot</span>
                        <strong>{{ $summary['receivedDepot'] ?? 0 }}</strong>
                        <p>{{ number_format($summary['receivedDepotTotal'] ?? 0, 2) }} DT</p>
                    </div>

                    <div class="stat-icon">
                        <i class="ti ti-package"></i>
                    </div>
                </a>

                <a href="{{ $dashboardOrderLinks['received_shipper'] }}" class="stat-card" style="--main:#059669;--soft:#d1fae5;">
                    <div class="stat-info">
                        <span>{{ $receivedShipperLabel ?? "Pick up recus par l'expediteur" }}</span>
                        <strong>{{ $summary['receivedShipper'] ?? 0 }}</strong>
                        <p>{{ number_format($summary['receivedShipperTotal'] ?? 0, 2) }} DT</p>
                    </div>

                    <div class="stat-icon">
                        <i class="ti ti-package-import"></i>
                    </div>
                </a>

                <a href="{{ $dashboardOrderLinks['delivered_paid'] }}" class="stat-card" style="--main:#1E3F73;--soft:#EEF3FA;">
                    <div class="stat-info">
                        <span>Pick up livres</span>
                        <strong>{{ $summary['deliveredPaid'] ?? 0 }}</strong>
                        <p>{{ number_format($summary['deliveredPaidTotal'] ?? 0, 2) }} DT</p>
                    </div>

                    <div class="stat-icon">
                        <i class="ti ti-circle-check"></i>
                    </div>
                </a>

                <a href="{{ $dashboardOrderLinks['to_verify'] }}" class="stat-card" style="--main:#d97706;--soft:#fef3c7;">
                    <div class="stat-info">
                        <span>Pick up a verifier</span>
                        <strong>{{ $summary['toVerify'] ?? 0 }}</strong>
                        <p>{{ number_format($summary['toVerifyTotal'] ?? 0, 2) }} DT</p>
                    </div>

                    <div class="stat-icon">
                        <i class="ti ti-alert-circle"></i>
                    </div>
                </a>

                <a href="{{ $dashboardOrderLinks['returns'] }}" class="stat-card" style="--main:#e11d48;--soft:#ffe4e6;">
                    <div class="stat-info">
                        <span>Pick up retour</span>
                        <strong>{{ $summary['returns'] ?? 0 }}</strong>
                        <p>{{ number_format($summary['returnsTotal'] ?? 0, 2) }} DT</p>
                    </div>

                    <div class="stat-icon">
                        <i class="ti ti-arrow-back-up"></i>
                    </div>
                </a>

                <a href="{{ $dashboardOrderLinks['all_orders'] }}" class="stat-card" style="--main:#6d5cb8;--soft:#ede9fe;">
                    <div class="stat-info">
                        <span>Pick up total</span>
                        <strong>{{ $summary['totalOrders'] ?? 0 }}</strong>
                        <p>Tous les pick up</p>
                    </div>

                    <div class="stat-icon">
                        <i class="ti ti-list-numbers"></i>
                    </div>
                </a>
            </div>

            <div class="middle-grid">
                <article class="panel-card">
                    <div class="panel-head">
                        <div>
                            <h3>Performance des 7 derniers jours</h3>
                            <p>Nombre cree, nombre livre et tendance generale</p>
                        </div>

                        <span class="izo-plate-chip">Vue hebdo</span>
                    </div>

                    <div class="canvas-shell">
                        <div class="chart-box">
                            <canvas id="deliveryChart"></canvas>
                        </div>
                    </div>
                </article>

                

                @if(false)
                <article class="panel-card">
                    <div class="panel-head">
                        <div>
                            <h3>Top expediteurs</h3>
                            <p>Les expéditeurs les plus actifs sur le portefeuille actuel.</p>
                        </div>
                    </div>

                    <div class="shipper-list">
                        @forelse($topShippers as $shipper)
                            <div class="shipper-row">
                                <div>
                                    <strong>{{ $shipper->shipper_name }}</strong>
                                    <small>{{ number_format((int) $shipper->delivered_total, 0, ',', ' ') }} livrees</small>
                                </div>
                                <div>
                                    <strong>{{ number_format((int) $shipper->total_orders, 0, ',', ' ') }} cmd</strong>
                                    <small>{{ number_format((float) $shipper->total_amount, 2, '.', ' ') }} DT</small>
                                </div>
                            </div>
                        @empty
                            <div class="shipper-row">
                                <div>
                                    <strong>Aucun expediteur actif</strong>
                                    <small>Les volumes apparaitront ici des qu il y aura des commandes.</small>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </article>
                @endif
            </div>

           
            <article class="panel-card">
                <div class="panel-head">
                    <div>
                        <h3>Tableau par gouvernorat</h3>
                        <p>Colis crees, livres, retours et taux de retour</p>
                    </div>
                </div>

                <div class="gov-table-wrap">
                    <table class="gov-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Colis cree</th>
                                <th>Colis livre</th>
                                <th>Nombre retour</th>
                                <th>Taux retour</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($governorateStats as $row)
                                <tr>
                                    <td>{{ $row->governorate }}</td>
                                    <td class="blue-value">{{ $row->created_total }}</td>
                                    <td class="blue-value">{{ $row->delivered_total }}</td>
                                    <td class="blue-value">{{ $row->return_total }}</td>
                                    <td class="red-value">{{ $row->return_rate }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        </div>

        <aside class="right-zone">
            @if(isset($summary['cashTodayOrders']))
                <article class="panel-card">
                    <div class="panel-head">
                        <div>
                            <h3>Caisse du jour</h3>
                            <p>Historique des commandes livrees aujourd hui avec total brut puis net expediteur.</p>
                        </div>
                    </div>

                    <div style="display:grid;gap:10px;">
                        <div style="display:grid;gap:8px;">
                            @forelse(($summary['cashTodayHistory'] ?? []) as $cashRow)
                                <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid #e9eef4;border-radius:14px;background:linear-gradient(180deg,#fbfcfe,#f6f8fb);">
                                    <div style="min-width:0;">
                                        <strong style="display:block;font-size:12px;color:#172033;">{{ $cashRow['index'] }} - #{{ str_pad((string) $cashRow['order_id'], 7, '0', STR_PAD_LEFT) }}</strong>
                                        <span style="display:block;margin-top:4px;font-size:15px;color:#64748b;">{{ $cashRow['client_name'] }} • {{ $cashRow['city'] }}{{ !empty($cashRow['locality']) ? ' • ' . $cashRow['locality'] : '' }}</span>
                                        <span style="display:block;margin-top:3px;font-size:10px;color:#94a3b8;">{{ $cashRow['updated_at'] }}</span>
                                    </div>
                                    <div style="text-align:right;white-space:nowrap;">
                                        <strong style="display:block;font-size:13px;color:#172033;">{{ number_format((float) ($cashRow['amount'] ?? 0), 2, ',', ' ') }} DT</strong>
                                        <span style="display:block;margin-top:4px;font-size:10px;color:#16a34a;font-weight:800;">Net {{ number_format((float) ($cashRow['net_amount'] ?? 0), 2, ',', ' ') }} DT</span>
                                    </div>
                                </div>
                            @empty
                                <div class="ops-card">
                                    <span>Aucune livraison du jour</span>
                                    <strong>0</strong>
                                    <p>La caisse se remplit automatiquement avec les commandes livrees aujourd hui.</p>
                                </div>
                            @endforelse
                        </div>

                        <div class="ops-grid" style="grid-template-columns:repeat(2,minmax(0,1fr));">
                            <div class="ops-card">
                                <span>Total brut</span>
                                <strong>{{ number_format((float) ($summary['cashTodayTotal'] ?? 0), 2, ',', ' ') }} DT</strong>
                                <p>{{ number_format((int) ($summary['cashTodayOrders'] ?? 0), 0, ',', ' ') }} commande(s) livree(s) aujourd hui</p>
                            </div>
                            <div class="ops-card">
                                <span>Net total</span>
                                <strong>{{ number_format((float) ($summary['cashTodayNet'] ?? 0), 2, ',', ' ') }} DT</strong>
                                <p>Apres frais et taxe expediteur</p>
                            </div>
                        </div>
                    </div>
                </article>
            @endif

            <article class="panel-card status-panel">
                <div class="panel-head">
                    <div>
                        <h3>Statuts en direct</h3>
                        <p>Lecture immediate des etapes de livraison</p>
                    </div>
                </div>

                <div class="status-list">
                    @foreach($statuses as $label => $count)
                        @php
                            $statusKey = \Illuminate\Support\Str::of((string) $label)->lower()->ascii()->value();
                            $statusColor = match (true) {
                                str_contains($statusKey, 'livre') => '#059669',
                                str_contains($statusKey, 'livraison') => '#2563eb',
                                str_contains($statusKey, 'depot') => '#64748b',
                                str_contains($statusKey, 'verifier'), str_contains($statusKey, 'attente') => '#ea580c',
                                str_contains($statusKey, 'retour') => '#e11d48',
                                default => '#6d5cb8',
                            };
                        @endphp

                        <div class="status-item" style="--dot: {{ $statusColor }};">
                            <div class="status-left">
                                <span class="status-dot"></span>
                                <span class="status-name">{{ $label }}</span>
                            </div>

                            <span class="status-count">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="panel-card">
                <div class="panel-head">
                    <div>
                        <h3>Livraisons et retours</h3>
                        <p>Repartition globale du portefeuille</p>
                    </div>
                </div>

                <div class="donut-box">
                    <canvas id="returnChart"></canvas>
                </div>

                <div class="donut-legend">
                    @php
                        $returnColors = ['#059669', '#34d399', '#ea580c', '#e11d48', '#6d5cb8'];
                    @endphp

                    @foreach(array_keys($returnStats ?? []) as $index => $label)
                        <div class="legend-item">
                            <span class="legend-dot" style="--legend: {{ $returnColors[$index] ?? '#9eacba' }}"></span>
                            {{ $label }}
                        </div>
                    @endforeach
                </div>
            </article>
        </aside>
    </section>
</div>

<script>
const izoColors = {
    primary: '#2C5AA0',
    primaryDark: '#14294D',
    primaryLight: '#9FB8DC',
    accent: '#C9972E',
    accentSoft: 'rgba(201, 151, 46, 0.16)',
    success: '#059669',
    successLight: '#6ee7b7',
    danger: '#e11d48',
    neutral: '#94a3b8'
};

const baseChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: {
        duration: 800,
        easing: 'easeOutCubic'
    },
    plugins: {
            tooltip: {
            backgroundColor: '#1e293b',
            padding: 12,
            cornerRadius: 14,
            titleFont: { weight: '900' },
            bodyFont: { weight: '800' }
        },
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                boxWidth: 8,
                boxHeight: 8,
                color: '#64748b',
                font: { weight: '800', size: 12 },
                padding: 16
            }
        }
    }
};

new Chart(document.getElementById('deliveryChart'), {
    type: 'bar',
    data: {
        labels: @json($deliveryChart['labels'] ?? []),
        datasets: [
            {
                label: 'Nbre cree',
                data: @json($deliveryChart['created'] ?? []),
                backgroundColor: izoColors.primary,
                borderRadius: 12,
                borderSkipped: false,
                barThickness: 18
            },
            {
                label: 'Nbre livre',
                data: @json($deliveryChart['delivered'] ?? []),
                backgroundColor: izoColors.primaryLight,
                borderRadius: 12,
                borderSkipped: false,
                barThickness: 18
            },
            {
                label: 'Courbe livre',
                type: 'line',
                data: @json($deliveryChart['delivered'] ?? []),
                borderColor: izoColors.accent,
                backgroundColor: izoColors.accentSoft,
                borderWidth: 3,
                pointBackgroundColor: izoColors.accent,
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 4,
                tension: 0.4,
                fill: false
            }
        ]
    },
    options: {
        ...baseChartOptions,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0,
                    color: '#708296',
                    font: { weight: '800' }
                },
                grid: { color: '#ecf1f5' },
                border: { display: false }
            },
            x: {
                ticks: {
                    color: '#5f7288',
                    font: { weight: '900' }
                },
                grid: { display: false },
                border: { display: false }
            }
        }
    }
});

new Chart(document.getElementById('returnChart'), {
    type: 'doughnut',
    data: {
        labels: @json(array_keys($returnStats ?? [])),
        datasets: [{
            data: @json(array_values($returnStats ?? [])),
            backgroundColor: [
                izoColors.success,
                izoColors.successLight,
                izoColors.accent,
                izoColors.danger,
                izoColors.primary
            ],
            borderColor: '#f8fafc',
            borderWidth: 5,
            hoverOffset: 7
        }]
    },
    options: {
        ...baseChartOptions,
        cutout: '68%'
    }
});
</script>
