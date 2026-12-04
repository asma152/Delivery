<style>
    .integration-page{
        display:grid;
        gap:18px;
        min-width:0;
    }

    .integration-hero{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:18px;
        flex-wrap:wrap;
    }

    .integration-title h1{
        font-size:30px;
        font-weight:950;
        color:var(--ink);
        letter-spacing:-.03em;
    }

    .integration-title p,
    .integration-muted{
        color:var(--muted);
        font-weight:700;
        margin-top:6px;
    }

    .integration-grid{
        display:grid;
        grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));
        gap:16px;
    }

    .integration-card,
    .integration-panel{
        background:#fff;
        border:1px solid var(--line);
        border-radius:16px;
        padding:16px;
        box-shadow:0 10px 24px rgba(15,23,42,.04);
    }

    .integration-card .label{
        color:var(--muted);
        font-size:13px;
        font-weight:700;
    }

    .integration-card .value{
        margin-top:10px;
        font-size:24px;
        font-weight:800;
        color:var(--ink);
    }

    .integration-card .value.orange{color:var(--o);}
    .integration-card .value.purple{color:var(--p);}
    .integration-card .value.green{color:var(--g);}
    .integration-card .value.red{color:var(--r);}

    .integration-actions{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
    }

    .integration-partner-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:14px;
    }

    .integration-partner-card{
        position:relative;
        display:grid;
        gap:16px;
        padding:18px;
        border:1px solid var(--line);
        border-radius:26px;
        background:
            radial-gradient(circle at 92% 8%, rgba(46,33,97,.10), transparent 28%),
            linear-gradient(135deg,#fff,#fbfdff);
        box-shadow:0 18px 42px rgba(15,23,42,.06);
        overflow:hidden;
        transition:.25s ease;
    }

    .integration-partner-card:hover{
        transform:translateY(-4px);
        box-shadow:0 26px 62px rgba(15,23,42,.10);
    }

    .integration-partner-head,
    .integration-partner-brand,
    .integration-partner-actions{
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
    }

    .integration-partner-head{
        justify-content:space-between;
    }

    .integration-partner-brand > span{
        width:58px;
        height:42px;
        display:grid;
        place-items:center;
        border-radius:16px;
        background:linear-gradient(135deg,var(--p),var(--p4));
        color:#fff;
        font-size:13px;
        font-weight:950;
        box-shadow:0 14px 28px rgba(46,33,97,.18);
    }

    .integration-partner-brand strong{
        display:block;
        color:var(--ink);
        font-size:18px;
        font-weight:950;
    }

    .integration-partner-brand small{
        color:var(--muted);
        font-size:12px;
        font-weight:850;
    }

    .integration-partner-info{
        display:grid;
        grid-template-columns:repeat(3,minmax(0,1fr));
        gap:10px;
    }

    .integration-partner-info div{
        min-height:74px;
        padding:12px;
        border:1px solid #edf2f7;
        border-radius:18px;
        background:#f8fafc;
        display:grid;
        align-content:center;
        gap:5px;
    }

    .integration-partner-info span{
        color:var(--muted);
        font-size:11px;
        font-weight:900;
        text-transform:uppercase;
        letter-spacing:.04em;
    }

    .integration-partner-info strong{
        color:var(--ink);
        font-size:13px;
        font-weight:900;
        line-height:1.4;
    }

    .integration-partner-actions{
        justify-content:flex-end;
        padding-top:4px;
    }

    .integration-mini-modal{
        position:fixed;
        inset:0;
        z-index:10060;
        display:none;
        place-items:center;
        padding:18px;
        background:rgba(15,23,42,.45);
        backdrop-filter:blur(8px);
    }

    .integration-mini-modal.active{
        display:grid;
    }

    .integration-mini-panel{
        width:min(760px,94vw);
        max-height:calc(100vh - 36px);
        overflow:auto;
        border-radius:24px;
        background:#fff;
        border:1px solid var(--line);
        box-shadow:0 28px 80px rgba(15,23,42,.22);
    }

    .integration-mini-head{
        position:sticky;
        top:0;
        z-index:5;
        display:flex;
        justify-content:space-between;
        gap:14px;
        padding:20px 22px 16px;
        background:rgba(255,255,255,.96);
        border-bottom:1px solid #edf2f7;
    }

    .integration-mini-head h3{
        margin:0;
        color:var(--ink);
        font-size:22px;
        font-weight:800;
        letter-spacing:-.03em;
    }

    .integration-mini-head p{
        margin:5px 0 0;
        color:var(--muted);
        font-size:13px;
        font-weight:700;
    }

    .integration-mini-close{
        width:38px;
        height:38px;
        border:0;
        border-radius:13px;
        background:#f8fafc;
        color:#475467;
        font-size:22px;
        cursor:pointer;
    }

    .integration-mini-close:hover{
        background:#fff1f2;
        color:#dc2626;
    }

    .integration-mini-body{
        display:grid;
        gap:14px;
        padding:20px 22px 22px;
    }

    .integration-mini-grid{
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:12px;
    }

    .integration-mini-card{
        display:grid;
        gap:12px;
        padding:16px;
        border-radius:18px;
        border:1px solid var(--line);
        background:#fbfdff;
    }

    .integration-mini-card.full{
        grid-column:1 / -1;
    }

    .integration-mini-actions{
        display:flex;
        justify-content:flex-end;
        gap:10px;
        flex-wrap:wrap;
    }

    .integration-mini-modal .integration-field{
        display:grid;
        gap:6px;
    }

    .integration-mini-modal .integration-label{
        color:#1e293b;
        font-size:12px;
        font-weight:600;
        letter-spacing:0;
        text-transform:uppercase;
    }

    .integration-mini-modal .input-field,
    .integration-mini-modal .select-field,
    .integration-mini-modal .textarea-field{
        width:100%;
        border-radius:13px;
        border:1px solid #dbe4ef;
        background:#fff;
        color:var(--ink);
        font-size:13px;
        font-weight:500;
        outline:none;
        transition:.18s ease;
        box-shadow:none;
    }

    .integration-mini-modal .input-field,
    .integration-mini-modal .select-field{
        min-height:42px;
        padding:0 12px;
    }

    .integration-mini-modal .textarea-field{
        min-height:86px;
        padding:12px;
        resize:vertical;
    }

    .integration-mini-modal .input-field:focus,
    .integration-mini-modal .select-field:focus,
    .integration-mini-modal .textarea-field:focus{
        border-color:var(--p4);
        box-shadow:0 0 0 4px rgba(46,33,97,.08);
    }

    .integration-mini-body .integration-form-shell-simple,
    .integration-mini-body .integration-form-shell-premium{
        padding:0;
    }

    .integration-chip{
        display:inline-flex;
        align-items:center;
        min-height:30px;
        padding:0 12px;
        border-radius:999px;
        font-size:12px;
        font-weight:900;
    }

    .integration-chip.dark{background:var(--ink);color:#fff;}
    .integration-chip.ok{background:#dcfce7;color:#15803d;}
    .integration-chip.warn{background:#fff7ed;color:#ea580c;}
    .integration-chip.soft{background:#f4f0ff;color:var(--p);}

    .integration-form-grid{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:16px;
    }

    .integration-form-shell{
        padding:24px;
        display:grid;
        gap:22px;
    }

    .integration-form-section{
        display:grid;
        gap:18px;
    }

    .integration-section-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
    }

    .integration-section-head h3,
    .integration-subpanel-head h3{
        color:var(--ink);
        font-size:24px;
        font-weight:800;
        letter-spacing:-.02em;
    }

    .integration-section-head p,
    .integration-subpanel-head p,
    .integration-help{
        color:var(--muted);
        font-size:13px;
        line-height:1.6;
        font-weight:700;
    }

    .integration-section-badges{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
    }

    .integration-logo-preview{
        display:flex;
        align-items:center;
        gap:10px;
        padding:12px 14px;
        border-radius:18px;
        background:#f8fbff;
        border:1px solid #e2e8f0;
        color:#475569;
        font-size:12px;
        font-weight:800;
    }

    .integration-form-grid-tight{
        gap:14px;
    }

    .integration-form-grid-advanced{
        align-items:start;
    }

    .integration-toggle-card{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:16px;
        padding:18px 20px;
        border-radius:22px;
        border:1px solid #e2e8f0;
        background:linear-gradient(135deg, rgba(248,250,252,.98), rgba(255,255,255,1));
        box-shadow:0 12px 26px rgba(15,23,42,.05);
    }

    .integration-toggle-copy{
        display:grid;
        gap:4px;
    }

    .integration-toggle-copy strong{
        color:var(--ink);
        font-size:16px;
        font-weight:950;
    }

    .integration-toggle-copy span{
        color:var(--muted);
        font-size:13px;
        font-weight:700;
    }

    .integration-switch{
        position:relative;
        width:64px;
        height:36px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        cursor:pointer;
        flex-shrink:0;
    }

    .integration-switch-input{
        position:absolute;
        inset:0;
        opacity:0;
        cursor:pointer;
        z-index:3;
        margin:0;
    }

    .integration-switch-track{
        position:absolute;
        inset:0;
        border-radius:999px;
        background:#cbd5e1;
        transition:.25s ease;
        box-shadow:inset 0 0 0 1px rgba(148,163,184,.18);
    }

    .integration-switch-knob{
        position:absolute;
        top:4px;
        left:4px;
        width:28px;
        height:28px;
        border-radius:50%;
        background:#fff;
        box-shadow:0 8px 18px rgba(15,23,42,.18);
        transition:.25s ease;
    }

    .integration-switch-input:checked ~ .integration-switch-track{
        background:linear-gradient(135deg, var(--p), var(--p4));
    }

    .integration-switch-input:checked ~ .integration-switch-knob{
        transform:translateX(28px);
    }

    .integration-section{
        border-top:1px solid var(--line);
        margin-top:18px;
        padding-top:18px;
    }

    .integration-depots{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:12px;
        margin-top:12px;
    }

    .integration-depots-wide{
        grid-template-columns:repeat(3, minmax(0, 1fr));
    }

    .integration-depot-tile{
        position:relative;
        display:flex;
        align-items:center;
        gap:10px;
        padding:14px;
        border:1px solid var(--line);
        border-radius:18px;
        background:#fafcff;
        font-weight:600;
        color:var(--ink);
        transition:.25s ease;
        cursor:pointer;
    }

    .integration-depot-tile span{
        color:var(--muted);
        font-size:12px;
        font-weight:500;
    }

    .integration-depot-input{
        position:absolute;
        inset:0;
        opacity:0;
        cursor:pointer;
    }

    .integration-depot-marker{
        width:18px;
        height:18px;
        border-radius:6px;
        border:2px solid #cbd5e1;
        background:#fff;
        flex-shrink:0;
        transition:.25s ease;
    }

    .integration-depot-copy{
        display:grid;
        gap:4px;
    }

    .integration-depot-copy strong{
        color:var(--ink);
        font-size:15px;
        font-weight:700;
    }

    .integration-depot-tile:has(.integration-depot-input:checked){
        border-color:rgba(46,33,97,.26);
        background:linear-gradient(135deg, rgba(46,33,97,.10), rgba(255,255,255,.98));
        box-shadow:0 14px 26px rgba(46,33,97,.10);
        transform:translateY(-2px);
    }

    .integration-depot-input:checked + .integration-depot-marker{
        border-color:var(--p);
        background:linear-gradient(135deg, var(--p), var(--p4));
        box-shadow:0 0 0 4px rgba(46,33,97,.12);
    }

    .integration-city-card,
    .integration-subpanel{
        border:1px solid #e2e8f0;
        border-radius:24px;
        background:#fbfdff;
        padding:20px;
        box-shadow:0 12px 28px rgba(15,23,42,.04);
    }

    .integration-city-head,
    .integration-subpanel-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
        margin-bottom:14px;
    }

    .integration-city-head strong{
        display:block;
        color:var(--ink);
        font-size:18px;
        font-weight:950;
    }

    .integration-city-head span{
        color:var(--muted);
        font-size:13px;
        font-weight:700;
    }

    .integration-multi-select{
        min-height:220px;
        padding:14px;
        line-height:1.55;
    }

    .integration-multi-select option{
        padding:8px 10px;
        border-radius:10px;
        font-weight:500;
    }

    .integration-field-stack{
        display:grid;
        gap:14px;
    }

    .integration-checkbox-line{
        display:flex;
        align-items:center;
        gap:10px;
        min-height:52px;
        padding:0 14px;
        border:1px solid #e2e8f0;
        border-radius:16px;
        background:#fff;
        color:var(--ink);
        font-weight:850;
    }

    .integration-checkbox-line input{
        width:18px;
        height:18px;
        accent-color:var(--p);
    }

    .integration-form-actions{
        justify-content:flex-end;
        margin-top:4px;
    }

    .integration-mini-logo{
        width:58px;
        height:38px;
        object-fit:contain;
        border:1px solid var(--line);
        border-radius:12px;
        background:#fff;
        padding:4px;
    }

    .integration-page-builder{
        gap:22px;
    }

    .integration-builder{
        display:grid;
        grid-template-columns:minmax(0, 1.45fr) minmax(290px, .55fr);
        gap:18px;
        align-items:start;
    }

    .integration-builder-main,
    .integration-builder-form{
        min-width:0;
    }

    .integration-builder-side{
        position:sticky;
        top:86px;
        display:grid;
        gap:16px;
    }

    .integration-launch{
        position:relative;
        overflow:hidden;
        display:grid;
        grid-template-columns:minmax(0, 1.25fr) minmax(320px, .75fr);
        gap:18px;
        padding:24px 24px 22px;
        border:1px solid rgba(226,232,240,.9);
        border-radius:30px;
        background:
            radial-gradient(circle at top right, rgba(255,122,47,.14), transparent 22%),
            radial-gradient(circle at left center, rgba(46,33,97,.12), transparent 28%),
            linear-gradient(135deg, rgba(255,255,255,.96), rgba(248,250,255,.98));
        box-shadow:0 24px 60px rgba(15,23,42,.08);
    }

    .integration-launch::after{
        content:"";
        position:absolute;
        right:-48px;
        bottom:-58px;
        width:220px;
        height:220px;
        border-radius:50%;
        background:radial-gradient(circle, rgba(46,33,97,.18), transparent 68%);
        pointer-events:none;
    }

    .integration-launch-copy{
        position:relative;
        z-index:1;
        display:grid;
        gap:14px;
        align-content:start;
    }

    .integration-kicker,
    .integration-section-kicker,
    .integration-inline-kicker,
    .integration-side-kicker{
        display:inline-flex;
        align-items:center;
        gap:8px;
        width:fit-content;
        min-height:30px;
        padding:0 12px;
        border-radius:999px;
        background:rgba(46,33,97,.08);
        color:#4c1d95;
        font-size:11px;
        font-weight:950;
        letter-spacing:.08em;
        text-transform:uppercase;
    }

    .integration-launch-copy h1{
        font-size:clamp(34px, 4vw, 48px);
        line-height:1.02;
        letter-spacing:-.04em;
        color:var(--ink);
        font-weight:980;
        max-width:12ch;
    }

    .integration-launch-copy p{
        max-width:720px;
        color:#56657f;
        font-size:15px;
        line-height:1.7;
        font-weight:700;
    }

    .integration-launch-pills{
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
    }

    .integration-launch-metrics{
        position:relative;
        z-index:1;
        display:grid;
        gap:12px;
    }

    .integration-launch-card,
    .integration-side-card{
        position:relative;
        overflow:hidden;
        display:grid;
        gap:8px;
        padding:18px;
        border-radius:24px;
        border:1px solid rgba(226,232,240,.9);
        background:rgba(255,255,255,.82);
        box-shadow:0 18px 42px rgba(15,23,42,.06);
    }

    .integration-launch-card::after,
    .integration-side-card::after{
        content:"";
        position:absolute;
        inset:auto -30px -36px auto;
        width:120px;
        height:120px;
        border-radius:50%;
        background:radial-gradient(circle, rgba(46,33,97,.10), transparent 72%);
        pointer-events:none;
    }

    .integration-launch-card span{
        color:var(--muted);
        font-size:12px;
        font-weight:900;
        text-transform:uppercase;
        letter-spacing:.06em;
    }

    .integration-launch-card strong{
        font-size:34px;
        line-height:1;
        color:var(--ink);
        font-weight:980;
        letter-spacing:-.04em;
    }

    .integration-launch-card small{
        color:var(--muted);
        font-size:13px;
        font-weight:750;
        line-height:1.5;
    }

    .integration-side-card.accent{
        background:
            radial-gradient(circle at top right, rgba(255,122,47,.18), transparent 26%),
            linear-gradient(135deg, rgba(46,33,97,.96), rgba(46,33,97,.94));
        border-color:transparent;
        box-shadow:0 24px 50px rgba(46,33,97,.22);
    }

    .integration-side-card h3{
        color:var(--ink);
        font-size:22px;
        font-weight:960;
        letter-spacing:-.03em;
    }

    .integration-side-card.accent .integration-side-kicker{
        background:rgba(255,255,255,.14);
        color:#fff;
    }

    .integration-side-card.accent h3,
    .integration-side-card.accent strong,
    .integration-side-card.accent span{
        color:#fff;
    }

    .integration-side-list{
        list-style:none;
        display:grid;
        gap:12px;
    }

    .integration-side-list li{
        position:relative;
        padding-left:18px;
        color:#4b5a73;
        font-size:14px;
        line-height:1.6;
        font-weight:750;
    }

    .integration-side-list li::before{
        content:"";
        position:absolute;
        left:0;
        top:8px;
        width:8px;
        height:8px;
        border-radius:50%;
        background:linear-gradient(135deg,#ff7a2f,var(--p4));
        box-shadow:0 0 0 4px rgba(46,33,97,.08);
    }

    .integration-side-metrics{
        display:grid;
        gap:12px;
    }

    .integration-side-metrics div{
        display:grid;
        gap:4px;
        padding:12px 14px;
        border-radius:16px;
        background:rgba(255,255,255,.10);
        backdrop-filter:blur(10px);
    }

    .integration-side-metrics strong{
        font-size:18px;
        font-weight:950;
        letter-spacing:-.02em;
    }

    .integration-side-metrics span{
        color:rgba(255,255,255,.82);
        font-size:12px;
        line-height:1.5;
        font-weight:700;
    }

    .integration-form-shell-premium{
        padding:26px;
        border-radius:30px;
        background:
            radial-gradient(circle at top left, rgba(46,33,97,.08), transparent 24%),
            linear-gradient(180deg, rgba(255,255,255,.98), rgba(250,252,255,.98));
        box-shadow:0 24px 60px rgba(15,23,42,.07);
    }

    .integration-form-block{
        gap:16px;
    }

    .integration-section-head-premium{
        align-items:flex-start;
        gap:18px;
    }

    .integration-form-shell-premium .integration-section-head h3,
    .integration-form-shell-premium .integration-subpanel-head h3{
        font-size:28px;
        letter-spacing:-.035em;
    }

    .integration-field{
        display:grid;
        gap:8px;
    }

    .integration-label{
        color:#0f172a;
        font-size:12px;
        font-weight:950;
        text-transform:uppercase;
        letter-spacing:.08em;
    }

    .integration-field-note{
        color:var(--muted);
        font-size:12px;
        line-height:1.5;
        font-weight:700;
    }

    .integration-form-shell-premium .input-field,
    .integration-form-shell-premium .select-field,
    .integration-form-shell-premium .textarea-field{
        width:100%;
        min-height:54px;
        padding:0 16px;
        border:1px solid #dbe4ef;
        border-radius:18px;
        background:rgba(255,255,255,.92);
        color:var(--ink);
        font-size:14px;
        font-weight:780;
        outline:none;
        transition:border-color .22s ease, box-shadow .22s ease, transform .22s ease, background-color .22s ease;
        box-shadow:0 10px 24px rgba(15,23,42,.03);
    }

    .integration-form-shell-premium .textarea-field{
        min-height:126px;
        padding:14px 16px;
        resize:vertical;
    }

    .integration-form-shell-premium .select-field{
        appearance:none;
        background-image:
            linear-gradient(45deg, transparent 50%, var(--muted) 50%),
            linear-gradient(135deg, var(--muted) 50%, transparent 50%);
        background-position:
            calc(100% - 22px) calc(50% - 3px),
            calc(100% - 16px) calc(50% - 3px);
        background-size:6px 6px, 6px 6px;
        background-repeat:no-repeat;
        padding-right:42px;
    }

    .integration-form-shell-premium select[multiple].select-field{
        background-image:none;
        padding-right:16px;
    }

    .integration-form-shell-premium .input-field:focus,
    .integration-form-shell-premium .select-field:focus,
    .integration-form-shell-premium .textarea-field:focus{
        border-color:rgba(46,33,97,.55);
        background:#fff;
        box-shadow:0 0 0 5px rgba(46,33,97,.12), 0 16px 30px rgba(15,23,42,.08);
        transform:translateY(-1px);
    }

    .integration-form-shell-premium .input-field::placeholder,
    .integration-form-shell-premium .textarea-field::placeholder{
        color:#94a3b8;
        font-weight:700;
    }

    .integration-form-shell-premium input[type="file"].input-field{
        padding:7px 8px;
        line-height:1.4;
    }

    .integration-form-shell-premium input[type="file"].input-field::file-selector-button{
        margin-right:12px;
        min-height:38px;
        padding:0 14px;
        border:none;
        border-radius:12px;
        background:linear-gradient(135deg,var(--p),var(--p4));
        color:#fff;
        font-size:12px;
        font-weight:900;
        cursor:pointer;
        box-shadow:0 10px 22px rgba(46,33,97,.20);
    }

    .integration-toggle-card-premium{
        margin-top:4px;
        padding:20px 22px;
        border-radius:24px;
        background:
            radial-gradient(circle at right top, rgba(46,33,97,.12), transparent 22%),
            linear-gradient(135deg, rgba(248,250,252,.98), rgba(255,255,255,1));
    }

    .integration-toggle-card-premium .integration-toggle-copy{
        gap:6px;
    }

    .integration-toggle-card-premium .integration-toggle-copy strong{
        font-size:18px;
    }

    .integration-subpanel-premium,
    .integration-city-card{
        background:
            radial-gradient(circle at top right, rgba(46,33,97,.06), transparent 24%),
            linear-gradient(180deg, rgba(255,255,255,.98), rgba(249,251,255,.98));
    }

    .integration-form-actions-premium{
        align-items:center;
        justify-content:space-between;
        gap:14px;
        padding-top:8px;
    }

    .integration-actions-note{
        max-width:560px;
        color:var(--muted);
        font-size:13px;
        line-height:1.6;
        font-weight:750;
    }

    .integration-actions-buttons{
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
    }

    .integration-create-screen{
        display:grid;
        gap:18px;
        max-width:1100px;
        margin:0 auto;
    }

    .integration-create-panel{
        width:min(1100px, 100%);
        margin:0 auto;
        border-radius:26px;
        background:#fff;
        border:1px solid rgba(230,237,245,.9);
        box-shadow:0 28px 80px rgba(15,23,42,.10);
        overflow:hidden;
    }

    .integration-create-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:14px;
        padding:20px 22px 16px;
        border-bottom:1px solid #edf2f7;
        background:rgba(255,255,255,.98);
    }

    .integration-create-title{
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
    }

    .integration-create-title h1{
        font-size:23px;
        font-weight:950;
        color:var(--ink);
        letter-spacing:-.03em;
    }

    .integration-create-head p{
        margin-top:5px;
        color:var(--muted);
        font-size:12px;
        font-weight:700;
    }

    .integration-create-close{
        width:36px;
        height:36px;
        display:grid;
        place-items:center;
        border-radius:12px;
        background:#f8fafc;
        color:#475467;
        font-size:20px;
        line-height:1;
        text-decoration:none;
        transition:all .2s ease;
    }

    .integration-create-close:hover{
        background:#fff1f2;
        color:#dc2626;
        transform:translateY(-2px);
    }

    .integration-form-shell-simple{
        display:grid;
        grid-template-columns:repeat(2, minmax(0, 1fr));
        gap:14px;
        padding:18px;
        background:transparent;
        border:none;
        box-shadow:none;
        align-items:start;
    }

    .integration-form-shell-simple .integration-form-card-simple{
        padding:16px;
        border:1px solid var(--line);
        border-radius:18px;
        background:#ffffff;
        box-shadow:0 10px 26px rgba(15, 23, 42, .04);
    }

    .integration-form-shell-simple .integration-section{
        margin-top:0;
        padding-top:0;
        border-top:none;
    }

    .integration-form-shell-simple .integration-section-head-premium{
        margin-bottom:0;
        gap:12px;
    }

    .integration-form-shell-simple .integration-form-block{
        gap:12px;
    }

    .integration-form-shell-simple .integration-form-actions-simple{
        grid-column:1 / -1;
        justify-content:flex-end;
        padding-top:0;
        margin-top:0;
    }

    .integration-form-shell-simple .integration-subpanel-premium,
    .integration-form-shell-simple .integration-city-card{
        background:#fff;
    }

    .integration-form-shell-simple .integration-toggle-card-premium{
        background:#fff;
        box-shadow:none;
    }

    .integration-form-shell-simple .integration-section-kicker{
        min-height:24px;
        padding:0 9px;
        border-radius:999px;
        background:#f2edff;
        color:var(--p);
        font-size:10px;
        font-weight:950;
        letter-spacing:.04em;
    }

    .integration-form-shell-simple .integration-section-head h3,
    .integration-form-shell-simple .integration-subpanel-head h3{
        font-size:18px;
        line-height:1.2;
        letter-spacing:-.02em;
        font-weight:950;
    }

    .integration-form-shell-simple .integration-section-head p,
    .integration-form-shell-simple .integration-subpanel-head p,
    .integration-form-shell-simple .integration-help{
        font-size:12px;
        line-height:1.45;
        color:#667085;
        font-weight:700;
    }

    .integration-form-shell-simple .integration-field{
        gap:6px;
    }

    .integration-form-shell-simple .integration-label{
        color:#1e293b;
        font-size:12px;
        font-weight:850;
        letter-spacing:0;
        text-transform:uppercase;
    }

    .integration-form-shell-simple .integration-field-note{
        color:#94a3b8;
        font-size:11px;
        line-height:1.35;
        font-weight:800;
    }

    .integration-form-shell-simple .input-field,
    .integration-form-shell-simple .select-field,
    .integration-form-shell-simple .textarea-field{
        border-radius:13px;
        border:1px solid #dbe4ef;
        background:#ffffff;
        color:var(--ink);
        font-size:13px;
        font-weight:700;
        transition:.18s ease;
        box-shadow:none;
    }

    .integration-form-shell-simple .input-field,
    .integration-form-shell-simple .select-field{
        min-height:42px;
        padding:0 12px;
    }

    .integration-form-shell-simple .textarea-field{
        min-height:86px;
        padding:12px;
    }

    .integration-form-shell-simple .input-field:focus,
    .integration-form-shell-simple .select-field:focus,
    .integration-form-shell-simple .textarea-field:focus{
        border-color:var(--p4);
        background:#ffffff;
        box-shadow:0 0 0 4px rgba(46,33,97,.08);
        transform:none;
    }

    .integration-form-shell-simple .integration-toggle-card{
        padding:12px 14px;
        border-radius:16px;
        border:1px solid #e2e8f0;
    }

    .integration-form-shell-simple .integration-toggle-copy strong{
        font-size:14px;
        font-weight:900;
    }

    .integration-form-shell-simple .integration-toggle-copy span{
        font-size:12px;
        line-height:1.4;
    }

    .integration-form-shell-simple .integration-switch{
        width:54px;
        height:30px;
    }

    .integration-form-shell-simple .integration-switch-knob{
        top:3px;
        left:3px;
        width:24px;
        height:24px;
    }

    .integration-form-shell-simple .integration-switch-input:checked ~ .integration-switch-knob{
        transform:translateX(24px);
    }

    .integration-form-shell-simple .integration-chip{
        min-height:24px;
        padding:0 10px;
        font-size:10px;
        font-weight:950;
    }

    .integration-form-shell-simple .integration-section-badges{
        gap:6px;
    }

    .integration-form-shell-simple .integration-depots{
        gap:10px;
        margin-top:6px;
    }

    .integration-form-shell-simple .integration-depots-wide{
        grid-template-columns:repeat(3, minmax(0, 1fr));
    }

    .integration-form-shell-simple .integration-depot-tile{
        gap:10px;
        padding:12px 14px;
        border-radius:16px;
        background:#fbfdff;
    }

    .integration-form-shell-simple .integration-depot-copy strong{
        font-size:14px;
        line-height:1.2;
    }

    .integration-form-shell-simple .integration-depot-copy span{
        font-size:11px;
        line-height:1.35;
    }

    .integration-form-shell-simple .integration-city-card,
    .integration-form-shell-simple .integration-subpanel{
        padding:16px;
        border-radius:18px;
        background:#ffffff;
        border:1px solid var(--line);
        box-shadow:none;
    }

    .integration-form-shell-simple .integration-city-head,
    .integration-form-shell-simple .integration-subpanel-head{
        gap:10px;
        margin-bottom:12px;
    }

    .integration-form-shell-simple .integration-city-head strong{
        font-size:16px;
        line-height:1.2;
    }

    .integration-form-shell-simple .integration-city-head span{
        font-size:12px;
        line-height:1.4;
    }

    .integration-form-shell-simple .integration-inline-kicker{
        min-height:24px;
        padding:0 9px;
        font-size:10px;
        letter-spacing:.04em;
    }

    .integration-form-shell-simple .integration-multi-select{
        min-height:180px;
        padding:10px;
    }

    .integration-form-shell-simple .integration-multi-select option{
        padding:7px 8px;
        font-size:12px;
    }

    .integration-form-shell-simple .integration-checkbox-line{
        min-height:44px;
        padding:0 12px;
        border-radius:14px;
        font-size:12px;
        font-weight:800;
    }

    .integration-form-shell-simple .integration-form-grid-tight,
    .integration-form-shell-simple .integration-form-grid-advanced,
    .integration-form-shell-simple .integration-form-grid{
        gap:12px;
    }

    .integration-form-shell-simple .integration-actions-buttons .action-btn{
        min-height:42px;
        padding:0 16px;
        border-radius:13px;
        font-size:13px;
    }

    .integration-ops-stats{
        display:grid;
        grid-template-columns:repeat(3, minmax(0, 1fr));
        gap:16px;
    }

    .integration-ops-stat{
        text-align:center;
    }

    .integration-ops-stat strong{
        display:block;
        margin-top:8px;
        font-size:22px;
        color:var(--ink);
    }

    .integration-scan-box{
        background:#fff;
        border:1px solid var(--line);
        border-radius:16px;
        padding:18px 20px;
        box-shadow:0 10px 24px rgba(15,23,42,.04);
    }

    .integration-scan-form{
        display:flex;
        gap:10px;
        margin-top:18px;
    }

    .integration-scan-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
    }

    .integration-scan-head div{
        display:grid;
        gap:5px;
    }

    .integration-scan-head strong{
        color:var(--ink);
        font-size:16px;
        font-weight:800;
    }

    .integration-scan-head span:not(.integration-chip){
        color:var(--muted);
        font-size:13px;
        font-weight:600;
    }

    .integration-scan-input{
        flex:1;
        border:2px solid #cbd5e1;
        border-radius:12px;
        padding:12px 14px;
        font-weight:700;
        font-size:14px;
        outline:none;
        transition:.2s ease;
    }

    .integration-scan-input:focus{
        border-color:#ff7a2f;
        box-shadow:0 0 0 4px rgba(255,122,47,.12);
    }

    .integration-empty{
        text-align:center;
        padding:54px 20px;
        color:var(--muted);
        font-weight:700;
    }

    .integration-workspace{
        gap:16px;
    }

    .integration-premium-hero{
        position:relative;
        padding:22px;
        border:1px solid rgba(226,232,240,.95);
        border-radius:30px;
        background:
            radial-gradient(circle at 92% 15%, rgba(255,122,47,.14), transparent 30%),
            radial-gradient(circle at 8% 20%, rgba(46,33,97,.13), transparent 28%),
            linear-gradient(135deg, rgba(255,255,255,.98), rgba(248,251,255,.96));
        box-shadow:0 24px 60px rgba(15,23,42,.08);
        overflow:hidden;
    }

    .integration-premium-hero::after{
        content:'';
        position:absolute;
        right:-90px;
        bottom:-120px;
        width:260px;
        height:260px;
        border-radius:50%;
        background:rgba(46,33,97,.08);
        filter:blur(4px);
    }

    .integration-premium-hero > *{
        position:relative;
        z-index:2;
    }

    .integration-flow-badge{
        display:inline-flex;
        align-items:center;
        min-height:30px;
        padding:0 12px;
        border-radius:999px;
        background:var(--ink);
        color:#fff;
        font-size:12px;
        font-weight:950;
        letter-spacing:.04em;
        text-transform:uppercase;
        box-shadow:0 14px 28px rgba(15,23,42,.16);
    }

    .integration-flow-kpis{
        display:grid;
        grid-template-columns:repeat(3,minmax(0,1fr));
        gap:14px;
    }

    .integration-flow-kpis article{
        position:relative;
        overflow:hidden;
        min-height:112px;
        padding:18px;
        border-radius:24px;
        border:1px solid var(--line);
        background:linear-gradient(135deg,#fff,#f9fbff);
        box-shadow:0 16px 34px rgba(15,23,42,.055);
        animation:integrationFadeUp .45s ease both;
    }

    .integration-flow-kpis article::after{
        content:'';
        position:absolute;
        right:-38px;
        top:-42px;
        width:120px;
        height:120px;
        border-radius:50%;
        background:linear-gradient(135deg, rgba(46,33,97,.14), rgba(255,122,47,.12));
    }

    .integration-flow-kpis span,
    .integration-flow-kpis small{
        position:relative;
        z-index:2;
        display:block;
        color:var(--muted);
        font-size:12px;
        font-weight:850;
    }

    .integration-flow-kpis strong{
        position:relative;
        z-index:2;
        display:block;
        margin:10px 0 6px;
        color:var(--ink);
        font-size:30px;
        line-height:1;
        font-weight:950;
    }

    .integration-breadcrumb{
        display:flex;
        align-items:center;
        gap:9px;
        color:var(--muted);
        font-size:13px;
        font-weight:800;
    }

    .integration-breadcrumb a{
        color:var(--muted);
        text-decoration:none;
    }

    .integration-breadcrumb a:hover{
        color:var(--p);
    }

    .integration-title-line{
        display:flex;
        align-items:center;
        gap:12px;
        flex-wrap:wrap;
    }

    .integration-title-logo{
        width:72px;
        height:38px;
        object-fit:contain;
        border:1px solid #e2e8f0;
        border-radius:8px;
        background:#fff;
        padding:4px;
        box-shadow:0 8px 18px rgba(15,23,42,.06);
    }

    .integration-main-action{
        min-height:44px;
        display:inline-flex;
        align-items:center;
        gap:10px;
        background:var(--ink)!important;
        color:#fff!important;
    }

    .integration-main-action:disabled{
        opacity:.48;
        cursor:not-allowed;
        filter:grayscale(.25);
    }

    .integration-toolbar{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:10px;
        flex-wrap:wrap;
    }

    .integration-search-wrap{
        display:flex;
        align-items:center;
        gap:8px;
        flex:1;
        min-width:280px;
        max-width:560px;
    }

    .integration-toolbar-select{
        width:180px;
    }

    .integration-data-shell{
        display:grid;
        gap:10px;
    }

    .integration-table-meta{
        display:flex;
        justify-content:space-between;
        gap:12px;
        color:var(--muted);
        font-size:13px;
        font-weight:800;
        flex-wrap:wrap;
    }

    .integration-operation-list{
        display:grid;
        gap:10px;
    }

    .integration-operation-card{
        position:relative;
        display:grid;
        gap:10px;
        padding:12px 14px;
        border:1px solid var(--line);
        border-radius:18px;
        background:
            linear-gradient(135deg, rgba(255,255,255,.98), rgba(250,252,255,.98));
        box-shadow:0 16px 34px rgba(15,23,42,.055);
        transition:.25s ease;
        animation:integrationFadeUp .35s ease both;
    }

    .integration-operation-card:hover{
        transform:translateY(-2px);
        box-shadow:0 18px 42px rgba(15,23,42,.085);
        border-color:rgba(46,33,97,.20);
    }

    .integration-operation-main,
    .integration-operation-footer{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
    }

    .integration-operation-metrics{
        display:grid;
        grid-template-columns:1.25fr .8fr .95fr .95fr;
        gap:8px;
    }

    .integration-operation-metrics div{
        min-height:58px;
        padding:9px 10px;
        border-radius:14px;
        background:#f8fafc;
        border:1px solid #edf2f7;
        display:grid;
        align-content:center;
        gap:4px;
    }

    .integration-operation-metrics span,
    .integration-operation-metrics small,
    .integration-operation-footer span{
        color:var(--muted);
        font-size:11px;
        font-weight:800;
    }

    .integration-operation-metrics strong{
        color:var(--ink);
        font-size:14px;
        font-weight:950;
    }

    .integration-order-id-cloud{
        display:flex;
        flex-wrap:wrap;
        gap:5px;
        margin-top:6px;
        max-height:58px;
        overflow:auto;
        padding-right:2px;
    }

    .integration-order-id-cloud a,
    .integration-order-id-cloud span{
        display:inline-flex;
        align-items:center;
        min-height:22px;
        padding:0 8px;
        border-radius:999px;
        background:#dcfce7;
        color:#15803d;
        border:1px solid rgba(34,197,94,.22);
        text-decoration:none;
        font-size:11px;
        font-weight:900;
    }

    .integration-id-link{
        color:var(--ink);
        text-decoration:none;
        font-weight:950;
    }

    .integration-id-link:hover{
        color:var(--p);
    }

    .integration-muted-line{
        display:block;
        color:var(--muted);
        font-size:12px;
        font-weight:750;
        margin-top:4px;
    }

    .integration-icon-actions{
        display:flex;
        align-items:center;
        gap:10px;
    }

    .integration-icon-actions a{
        min-width:34px;
        height:30px;
        padding:0 9px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        border-radius:8px;
        text-decoration:none;
        color:var(--ink);
        background:#f8fafc;
        border:1px solid #e2e8f0;
        font-size:11px;
        font-weight:950;
        transition:.2s ease;
    }

    .integration-icon-actions a:hover{
        color:#fff;
        background:var(--p);
        border-color:var(--p);
        transform:translateY(-2px);
    }

    .integration-pagination{
        display:flex;
        justify-content:flex-end;
    }

    .integration-scan-premium{
        border-radius:26px;
        padding:20px;
        background:
            radial-gradient(circle at 96% 8%, rgba(255,122,47,.12), transparent 34%),
            #fff;
    }

    .integration-compact-stats{
        grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));
        gap:12px;
    }

    .integration-compact-stats .integration-card{
        border-radius:8px;
        padding:14px;
    }

    .integration-compact-stats .value{
        font-size:22px;
        margin-top:8px;
    }

    .integration-info-strip{
        display:grid;
        grid-template-columns:repeat(auto-fit, minmax(250px, 1fr));
        gap:12px;
    }

    .integration-info-strip > div{
        background:#fff;
        border:1px solid var(--line);
        border-radius:8px;
        padding:14px;
        display:grid;
        gap:5px;
    }

    .integration-info-strip span,
    .integration-info-strip small{
        color:var(--muted);
        font-size:12px;
        font-weight:800;
    }

    .integration-info-strip strong{
        color:var(--ink);
        font-size:15px;
        font-weight:950;
    }

    .integration-orders-block{
        background:#fff;
        border:1px solid var(--line);
        border-radius:8px;
        padding:16px;
        box-shadow:0 12px 28px rgba(15,23,42,.045);
    }

    .integration-orders-head{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:12px;
        margin-bottom:14px;
        flex-wrap:wrap;
    }

    .integration-orders-head h2{
        color:var(--ink);
        font-size:22px;
        font-weight:950;
    }

    .integration-orders-head p{
        color:var(--muted);
        font-size:13px;
        font-weight:750;
        margin-top:4px;
    }

    .integration-orders-list{
        display:grid;
        gap:8px;
    }

    .integration-order-row{
        display:grid;
        grid-template-columns:110px minmax(180px, 1.25fr) minmax(150px, .9fr) minmax(140px, .8fr) minmax(210px, 1fr) 34px;
        align-items:center;
        gap:12px;
        padding:12px;
        border:1px solid var(--line);
        border-radius:8px;
        background:#fff;
    }

    .integration-order-row:nth-child(even){
        background:#fffaf6;
    }

    .integration-order-id,
    .integration-order-client,
    .integration-order-stack,
    .integration-order-details{
        display:grid;
        gap:4px;
        min-width:0;
    }

    .integration-order-id strong,
    .integration-order-client strong,
    .integration-order-details strong{
        color:var(--ink);
        font-weight:950;
        overflow-wrap:anywhere;
    }

    .integration-order-id span,
    .integration-order-client span,
    .integration-order-client small,
    .integration-order-stack span:not(.integration-chip),
    .integration-order-details span{
        color:var(--muted);
        font-size:12px;
        font-weight:750;
        overflow-wrap:anywhere;
    }

    .integration-row-remove{
        width:30px;
        height:30px;
        border:none;
        border-radius:8px;
        background:#fff1f2;
        color:#dc2626;
        font-size:18px;
        font-weight:900;
        cursor:pointer;
    }

    .integration-empty.compact{
        border:1px dashed #dbe4ef;
        border-radius:8px;
        padding:24px;
    }

    .integration-full-table-block{
        border-radius:22px;
        padding:18px;
        min-width:0;
        overflow:hidden;
    }

    .integration-table-scroll{
        width:100%;
        overflow:auto;
        border:1px solid var(--line);
        border-radius:16px;
    }

    .integration-detail-table{
        width:100%;
        min-width:1180px;
        border-collapse:collapse;
        background:#fff;
    }

    .integration-detail-table th{
        position:sticky;
        top:0;
        z-index:1;
        background:#f8fafc;
        color:#334155;
        text-align:left;
        font-size:11px;
        font-weight:950;
        text-transform:uppercase;
        letter-spacing:.03em;
        padding:12px 10px;
        border-bottom:1px solid #e2e8f0;
        white-space:nowrap;
    }

    .integration-detail-table td{
        padding:12px 10px;
        border-bottom:1px solid #edf2f7;
        color:var(--ink);
        font-size:12px;
        font-weight:750;
        vertical-align:middle;
    }

    .integration-detail-table tr:nth-child(even) td{
        background:#fffaf6;
    }

    .integration-detail-table td:nth-child(5),
    .integration-detail-table td:nth-child(11){
        max-width:220px;
        white-space:normal;
        line-height:1.45;
    }

    @keyframes integrationFadeUp{
        from{
            opacity:0;
            transform:translateY(10px);
        }
        to{
            opacity:1;
            transform:translateY(0);
        }
    }

    @media(max-width:1100px){
        .integration-grid,
        .integration-form-grid,
        .integration-ops-stats,
        .integration-depots-wide{
            grid-template-columns:repeat(2, minmax(0, 1fr));
        }

        .integration-launch,
        .integration-builder{
            grid-template-columns:1fr;
        }

        .integration-builder-side{
            position:static;
        }

        .integration-launch-copy h1{
            max-width:none;
        }

        .integration-order-row{
            grid-template-columns:1fr 1fr;
            align-items:start;
        }

        .integration-info-strip{
            grid-template-columns:1fr;
        }

        .integration-flow-kpis,
        .integration-operation-metrics,
        .integration-partner-grid,
        .integration-partner-info{
            grid-template-columns:1fr;
        }
    }

    @media(max-width:760px){
        .integration-mini-grid{
            grid-template-columns:1fr;
        }

        .integration-mini-card.full{
            grid-column:auto;
        }

        .integration-mini-actions .action-btn{
            width:100%;
        }

        .integration-mini-body .integration-form-shell-simple,
        .integration-mini-body .integration-form-shell-premium{
            grid-template-columns:1fr;
        }
    }

    @media(max-width:820px){
        .integration-grid,
        .integration-form-grid,
        .integration-depots,
        .integration-depots-wide,
        .integration-ops-stats{
            grid-template-columns:1fr;
        }

        .integration-form-shell-simple{
            grid-template-columns:1fr;
            padding:16px;
        }

        .integration-create-head{
            padding:18px 18px 16px;
        }

        .integration-launch{
            padding:20px;
        }

        .integration-form-shell-premium{
            padding:20px;
        }

        .integration-scan-form{
            flex-direction:column;
        }

        .integration-toolbar,
        .integration-search-wrap{
            align-items:stretch;
            max-width:none;
            width:100%;
        }

        .integration-toolbar-select{
            width:100%;
        }

        .integration-order-row{
            grid-template-columns:1fr;
        }

        .integration-toggle-card,
        .integration-section-head,
        .integration-city-head,
        .integration-subpanel-head{
            align-items:flex-start;
        }

        .integration-form-actions-premium{
            align-items:flex-start;
        }

        .integration-actions-buttons{
            width:100%;
        }
    }
    /* Table Styles for Operations */
    .int-table-container {
        overflow-x: auto;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        margin-top: 20px;
    }

    .int-table {
        width: 100%;
        min-width: 900px;
        border-collapse: collapse;
    }

    .int-table th {
        background: #f8fafc;
        padding: 12px 16px;
        text-align: left;
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .int-table th i {
        margin-left: 4px;
        color: #94a3b8;
        font-size: 14px;
    }

    .int-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .int-table tbody tr:hover {
        background: #f8fafc;
    }

    .int-table td strong {
        font-weight: 700;
        color: #1e293b;
    }

    .int-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 4px 12px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        background: #fff;
    }

    .int-cmd-wrap {
        position: relative;
        display: inline-block;
    }

    .int-cmd-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 999px;
        border: 1px solid #86efac;
        color: #16a34a;
        font-weight: 600;
        font-size: 13px;
        background: #fff;
        cursor: pointer;
        transition: all 0.2s;
    }

    .int-cmd-pill:hover {
        background: #f0fdf4;
    }

    .int-cmd-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        margin-top: 8px;
        width: 320px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        z-index: 50;
        display: none;
        flex-direction: column;
    }

    .int-cmd-wrap:hover .int-cmd-dropdown {
        display: flex;
    }

    .int-cmd-dropdown-header {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 14px;
        font-weight: 600;
        color: #1e293b;
    }

    .int-cmd-dropdown-body {
        padding: 12px 16px;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        max-height: 200px;
        overflow-y: auto;
    }

    .int-cmd-tag {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid #86efac;
        color: #16a34a;
        font-size: 12px;
        font-weight: 600;
        background: #fff;
    }

    .int-date-cell {
        font-size: 13px;
        color: #64748b;
        line-height: 1.4;
    }

    .int-date-cell small {
        color: #94a3b8;
    }

    .int-date-cell strong {
        color: #e11d48; /* Red for the name */
        font-weight: 600;
    }

    .int-notes {
        color: #94a3b8;
    }

    .int-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .int-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        color: #475569;
        transition: all 0.2s;
        text-decoration: none;
        font-size: 18px;
    }

    .int-action-btn:hover {
        background: #f1f5f9;
        color: #1e293b;
    }

    .int-action-btn.green {
        color: #10b981;
    }

    .int-action-btn.green:hover {
        background: #ecfdf5;
    }

    .int-action-btn.primary {
        color: #3b82f6;
    }

    .int-action-btn.primary:hover {
        background: #eff6ff;
    }
    .integration-status-line{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:wrap;
}

.integration-chip i{
    font-size:13px;
    margin-right:4px;
}

.tracking-dot{
    width:24px;
    height:24px;
    border-radius:999px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:#eff6ff;
    color:#2563eb;
    border:1px solid #bfdbfe;
    font-size:14px;
    box-shadow:0 6px 14px rgba(37,99,235,.12);
}

.tracking-dot i{
    margin:0;
}

.payment-waiting-partner{
    display:inline-flex;
    align-items:center;
    width:max-content;
    padding:4px 8px;
    border-radius:999px;
    background:#fff7ed;
    color:#ea580c!important;
    border:1px solid #fed7aa;
    font-size:11px!important;
    font-weight:900!important;
}

.integration-order-details b{
    color:#2563eb;
    font-weight:950;
}
.tracking-dot{
    width:24px;
    height:24px;
    border-radius:999px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:#eff6ff;
    color:#2563eb;
    border:1px solid #bfdbfe;
    font-size:14px;
    box-shadow:0 6px 14px rgba(37,99,235,.12);
}

.tracking-dot i{
    margin:0;
}
/* =========================================================
   Wassili Integration Operations Premium Compact
========================================================= */

.integration-breadcrumb,
.integration-title p,
.integration-table-meta span,
.integration-empty,
.integration-modal-meta,
.chart-label {
    display: none !important;
}

.integration-premium-hero,
.integration-modal-head {
    padding: 22px 26px !important;
    border-radius: 26px !important;
    background: linear-gradient(135deg, #ffffff, #f8fafc) !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 18px 42px rgba(15, 23, 42, .07) !important;
}

.integration-title-line h1,
.integration-modal-title h1 {
    font-size: 32px !important;
    font-weight: 950 !important;
    letter-spacing: -.045em !important;
    color: #07142f !important;
}

.integration-flow-badge,
.integration-chip {
    border-radius: 999px !important;
    background: #1e1545 !important;
    color: #fff !important;
    padding: 8px 14px !important;
    font-size: 12px !important;
    font-weight: 950 !important;
}

.integration-flow-kpis,
.integration-compact-stats {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    gap: 14px !important;
}

.integration-flow-kpis article,
.integration-card {
    min-height: 92px !important;
    padding: 16px 18px !important;
    border-radius: 18px !important;
    background: linear-gradient(135deg, #dbeafe 0%, #7c6ee6 100%) !important;
    border: 1px solid rgba(255,255,255,.65) !important;
    box-shadow: 0 16px 34px rgba(15,23,42,.08) !important;
}

.integration-flow-kpis article:nth-child(2),
.integration-compact-stats .integration-card:nth-child(2) {
    background: linear-gradient(135deg, #dcfce7 0%, #7dd3b0 100%) !important;
}

.integration-flow-kpis article:nth-child(3),
.integration-compact-stats .integration-card:nth-child(3) {
    background: linear-gradient(135deg, #ffedd5 0%, #f4c46f 100%) !important;
}

.integration-flow-kpis strong,
.integration-card .value {
    color: #07142f !important;
    font-size: 28px !important;
    font-weight: 950 !important;
}

.integration-flow-kpis span,
.integration-flow-kpis small,
.integration-card .label {
    color: #1e293b !important;
    font-size: 12px !important;
    font-weight: 850 !important;
}

.integration-toolbar,
.integration-data-shell,
.integration-scan-box,
.integration-modal-card,
.integration-chart-card,
.clean-table-wrap {
    border-radius: 24px !important;
    background: rgba(255,255,255,.96) !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 18px 40px rgba(15,23,42,.07) !important;
}

.input-field,
.select-field,
.integration-scan-input,
.order-filter {
    min-height: 44px !important;
    background: #f8fafc !important;
    border: 1px solid #dbe4ef !important;
    border-radius: 15px !important;
    padding: 0 14px !important;
}

.action-btn.primary,
.integration-main-action,
.calc-btn,
.view-btn {
    position: relative !important;
    overflow: hidden !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 10px !important;
    min-height: 46px !important;
    padding: 0 22px !important;
    border: none !important;
    border-radius: 16px !important;
    background: linear-gradient(135deg, #1d1240 0%, #2e2161 100%) !important;
    color: #ffffff !important;
    font-size: 13px !important;
    font-weight: 900 !important;
    text-decoration: none !important;
    cursor: pointer !important;
    box-shadow:
        0 14px 26px rgba(46,33,97,.28),
        inset 0 1px 0 rgba(255,255,255,.12) !important;
}

.action-btn.secondary,
.integration-print-link {
    min-height: 44px !important;
    padding: 0 18px !important;
    border-radius: 15px !important;
    background: #ffffff !important;
    border: 1px solid #dbe4ef !important;
    color: #475569 !important;
    font-size: 13px !important;
    font-weight: 900 !important;
    text-decoration: none !important;
}

.int-table th,
.clean-table th {
    background: #f8fafc !important;
    color: #334155 !important;
    font-size: 11px !important;
    font-weight: 950 !important;
}

.int-table td,
.clean-table td {
    background: #ffffff !important;
    border-bottom: 1px solid #edf2f7 !important;
}

.int-status-pill,
.int-cmd-pill,
.badge,
.soft-pill {
    border-radius: 999px !important;
    font-weight: 900 !important;
}

.int-action-btn {
    width: 34px !important;
    height: 34px !important;
    border-radius: 12px !important;
    background: #f8fafc !important;
}

.integration-scan-head span {
    display: none !important;
}

.integration-scan-head strong,
.orders-top h2 {
    font-size: 22px !important;
    font-weight: 950 !important;
    color: #07142f !important;
}

@media(max-width: 1000px) {
    .integration-flow-kpis,
    .integration-compact-stats,
    .integration-stats-grid {
        grid-template-columns: 1fr !important;
    }

    .integration-title-line h1,
    .integration-modal-title h1 {
        font-size: 24px !important;
    }
}
/* =========================================================
   Wassili Integration Toolbar Fix
========================================================= */

.integration-toolbar {
    display: grid !important;
    grid-template-columns: minmax(260px, 1fr) 180px 190px !important;
    gap: 12px !important;
    align-items: center !important;
    padding: 14px !important;
    margin-top: 14px !important;
}

.integration-search-wrap {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) auto !important;
    gap: 10px !important;
    align-items: center !important;
}

.integration-search-wrap .input-field {
    width: 100% !important;
}

.integration-toolbar-select {
    width: 100% !important;
}

.integration-table-meta {
    padding: 14px 4px 10px !important;
}

.integration-table-meta strong {
    color: #64748b !important;
    font-size: 13px !important;
    font-weight: 900 !important;
}

@media(max-width: 900px) {
    .integration-toolbar,
    .integration-search-wrap {
        grid-template-columns: 1fr !important;
    }
}

/* ======================================================
   WASSILI ROUTE - FORMULAIRE INTÉGRATION SIMPLE & CLAIR
   À placer à la fin de admin.integrations._style
   Objectif : modal plus simple, mauve moins foncé, design plus léger
====================================================== */

.integration-mini-modal{
    background:rgba(15,23,42,.38) !important;
    backdrop-filter:blur(5px) !important;
}

.integration-mini-panel{
    width:min(820px,94vw) !important;
    border-radius:24px !important;
    background:#ffffff !important;
    border:1px solid #e8edf5 !important;
    box-shadow:0 24px 70px rgba(15,23,42,.20) !important;
}

.integration-mini-head{
    padding:20px 24px 16px !important;
    background:#ffffff !important;
    border-bottom:1px solid #eef2f7 !important;
}

.integration-mini-head h3{
    color:#172033 !important;
    font-size:22px !important;
    font-weight:950 !important;
    letter-spacing:-.03em !important;
}

.integration-mini-head p{
    color:#667085 !important;
    font-size:13px !important;
    font-weight:700 !important;
}

.integration-mini-close,
.integration-create-close{
    width:38px !important;
    height:38px !important;
    border-radius:14px !important;
    background:#f8fafc !important;
    color:#475467 !important;
    border:1px solid #edf2f7 !important;
    box-shadow:none !important;
}

.integration-mini-close:hover,
.integration-create-close:hover{
    background:#fff4ed !important;
    color:#ff7a2f !important;
    transform:none !important;
}

.integration-mini-body{
    padding:18px 22px 22px !important;
    background:#ffffff !important;
}

/* Layout simple du formulaire */
.integration-form-shell-simple{
    grid-template-columns:repeat(2,minmax(0,1fr)) !important;
    gap:12px !important;
    padding:0 !important;
    background:#ffffff !important;
}

.integration-form-shell-simple .integration-form-card-simple,
.integration-form-shell-simple .integration-subpanel,
.integration-form-shell-simple .integration-city-card{
    padding:16px !important;
    border-radius:20px !important;
    background:#ffffff !important;
    border:1px solid #e8edf5 !important;
    box-shadow:0 10px 26px rgba(15,23,42,.045) !important;
}

/* Badges plus doux */
.integration-kicker,
.integration-section-kicker,
.integration-inline-kicker,
.integration-side-kicker,
.integration-form-shell-simple .integration-section-kicker,
.integration-form-shell-simple .integration-inline-kicker{
    min-height:24px !important;
    padding:0 10px !important;
    border-radius:999px !important;
    background:#eef2ff !important;
    color:#6366f1 !important;
    font-size:10px !important;
    font-weight:950 !important;
    letter-spacing:.05em !important;
}

.integration-chip,
.integration-chip.soft,
.integration-chip.dark,
.integration-chip.ok,
.integration-chip.warn{
    min-height:25px !important;
    padding:0 10px !important;
    border-radius:999px !important;
    font-size:10px !important;
    font-weight:950 !important;
    border:1px solid transparent !important;
    box-shadow:none !important;
}

.integration-chip.dark,
.integration-chip.soft{
    background:#eef2ff !important;
    color:#6366f1 !important;
    border-color:#dbe3ff !important;
}

.integration-chip.ok{
    background:#ecfdf3 !important;
    color:#16a34a !important;
    border-color:#bbf7d0 !important;
}

.integration-chip.warn{
    background:#fff7ed !important;
    color:#f97316 !important;
    border-color:#fed7aa !important;
}

/* Titres et textes */
.integration-form-shell-simple .integration-section-head-premium{
    gap:10px !important;
    margin-bottom:2px !important;
}

.integration-form-shell-simple .integration-section-head h3,
.integration-form-shell-simple .integration-subpanel-head h3,
.integration-form-shell-simple .integration-city-head strong{
    color:#172033 !important;
    font-size:18px !important;
    line-height:1.15 !important;
    font-weight:950 !important;
    letter-spacing:-.025em !important;
}

.integration-form-shell-simple .integration-section-head p,
.integration-form-shell-simple .integration-subpanel-head p,
.integration-form-shell-simple .integration-city-head span,
.integration-form-shell-simple .integration-help{
    color:#667085 !important;
    font-size:12px !important;
    line-height:1.45 !important;
    font-weight:700 !important;
}

/* Champs plus propres */
.integration-form-shell-simple .integration-form-grid,
.integration-form-shell-simple .integration-form-grid-tight,
.integration-form-shell-simple .integration-form-grid-advanced{
    gap:12px !important;
}

.integration-form-shell-simple .integration-label,
.integration-mini-modal .integration-label{
    color:#344054 !important;
    font-size:11px !important;
    font-weight:900 !important;
    letter-spacing:.02em !important;
    text-transform:uppercase !important;
}

.integration-form-shell-simple .input-field,
.integration-form-shell-simple .select-field,
.integration-form-shell-simple .textarea-field,
.integration-mini-modal .input-field,
.integration-mini-modal .select-field,
.integration-mini-modal .textarea-field{
    border-radius:14px !important;
    border:1px solid #dfe7f1 !important;
    background:#ffffff !important;
    color:#172033 !important;
    font-size:13px !important;
    font-weight:700 !important;
    box-shadow:none !important;
    transition:border-color .18s ease, box-shadow .18s ease, background-color .18s ease !important;
}

.integration-form-shell-simple .input-field,
.integration-form-shell-simple .select-field,
.integration-mini-modal .input-field,
.integration-mini-modal .select-field{
    min-height:44px !important;
    padding:0 12px !important;
}

.integration-form-shell-simple .textarea-field,
.integration-mini-modal .textarea-field{
    min-height:86px !important;
    padding:12px !important;
}

.integration-form-shell-simple .input-field:focus,
.integration-form-shell-simple .select-field:focus,
.integration-form-shell-simple .textarea-field:focus,
.integration-mini-modal .input-field:focus,
.integration-mini-modal .select-field:focus,
.integration-mini-modal .textarea-field:focus{
    border-color:#ff7a2f !important;
    box-shadow:0 0 0 4px rgba(255,122,47,.12) !important;
    transform:none !important;
}

/* Fichier logo */
.integration-form-shell-simple input[type="file"].input-field,
.integration-mini-modal input[type="file"].input-field{
    padding:7px 8px !important;
}

.integration-form-shell-simple input[type="file"].input-field::file-selector-button,
.integration-mini-modal input[type="file"].input-field::file-selector-button{
    min-height:30px !important;
    margin-right:10px !important;
    padding:0 12px !important;
    border:none !important;
    border-radius:10px !important;
    background:#ff7a2f !important;
    color:#fff !important;
    font-size:12px !important;
    font-weight:900 !important;
    cursor:pointer !important;
    box-shadow:none !important;
}

/* Toggle simple orange */
.integration-form-shell-simple .integration-toggle-card,
.integration-toggle-card{
    padding:12px 14px !important;
    border-radius:18px !important;
    background:#fff8f2 !important;
    border:1px solid #ffdcc6 !important;
    box-shadow:none !important;
}

.integration-toggle-copy strong{
    color:#172033 !important;
    font-size:14px !important;
    font-weight:950 !important;
}

.integration-toggle-copy span{
    color:#667085 !important;
    font-size:12px !important;
    line-height:1.4 !important;
}

.integration-switch{
    width:54px !important;
    height:30px !important;
}

.integration-switch-track{
    background:#dfe7f1 !important;
    box-shadow:inset 0 0 0 1px rgba(148,163,184,.18) !important;
}

.integration-switch-knob{
    top:3px !important;
    left:3px !important;
    width:24px !important;
    height:24px !important;
}

.integration-switch-input:checked ~ .integration-switch-track,
.integration-switch-input:checked + .integration-switch-track{
    background:#ff7a2f !important;
}

.integration-switch-input:checked ~ .integration-switch-knob,
.integration-switch-input:checked + .integration-switch-track + .integration-switch-knob{
    transform:translateX(24px) !important;
}

/* Dépôts plus simples */
.integration-form-shell-simple .integration-depots{
    gap:10px !important;
    margin-top:6px !important;
}

.integration-form-shell-simple .integration-depots-wide{
    grid-template-columns:repeat(2,minmax(0,1fr)) !important;
}

.integration-form-shell-simple .integration-depot-tile,
.integration-depot-tile{
    min-height:78px !important;
    padding:12px !important;
    border-radius:16px !important;
    background:#fbfdff !important;
    border:1px solid #e6edf5 !important;
    box-shadow:none !important;
    transform:none !important;
}

.integration-depot-tile:hover{
    border-color:#ff7a2f !important;
    background:#fff8f2 !important;
    transform:none !important;
    box-shadow:none !important;
}

.integration-depot-tile:has(.integration-depot-input:checked){
    border-color:#ff7a2f !important;
    background:#fff8f2 !important;
    box-shadow:none !important;
    transform:none !important;
}

.integration-depot-marker{
    width:18px !important;
    height:18px !important;
    border-radius:6px !important;
    border:2px solid #cbd5e1 !important;
    background:#fff !important;
}

.integration-depot-input:checked + .integration-depot-marker{
    border-color:#ff7a2f !important;
    background:#ff7a2f !important;
    box-shadow:0 0 0 4px rgba(255,122,47,.12) !important;
}

.integration-form-shell-simple .integration-depot-copy strong{
    color:#172033 !important;
    font-size:14px !important;
    font-weight:900 !important;
    line-height:1.2 !important;
}

.integration-form-shell-simple .integration-depot-copy span{
    color:#667085 !important;
    font-size:11px !important;
    line-height:1.35 !important;
}

/* Multi select villes */
.integration-form-shell-simple .integration-multi-select{
    min-height:155px !important;
    padding:10px !important;
}

.integration-form-shell-simple .integration-multi-select option{
    padding:7px 8px !important;
    border-radius:10px !important;
    font-size:12px !important;
}

/* Checkbox et actions */
.integration-checkbox-line{
    min-height:44px !important;
    padding:0 12px !important;
    border-radius:14px !important;
    background:#ffffff !important;
    border:1px solid #e6edf5 !important;
    color:#344054 !important;
    font-size:12px !important;
    font-weight:850 !important;
}

.integration-checkbox-line input{
    accent-color:#ff7a2f !important;
}

.integration-form-actions-simple{
    grid-column:1 / -1 !important;
    padding-top:0 !important;
    margin-top:0 !important;
}

.integration-form-actions-simple .action-btn,
.integration-actions-buttons .action-btn{
    min-height:42px !important;
    padding:0 16px !important;
    border-radius:14px !important;
    font-size:13px !important;
    font-weight:950 !important;
}

.integration-form-actions-simple .action-btn.primary,
.integration-actions-buttons .action-btn.primary{
    background:#ff7a2f !important;
    color:#ffffff !important;
    border-color:#ff7a2f !important;
    box-shadow:0 10px 22px rgba(255,122,47,.18) !important;
}

.integration-form-actions-simple .action-btn.secondary,
.integration-actions-buttons .action-btn.secondary{
    background:#ffffff !important;
    color:#344054 !important;
    border:1px solid #dfe7f1 !important;
    box-shadow:none !important;
}

/* Réduction du bruit visuel dans les cartes partenaires */
.integration-partner-brand > span{
    background:#eef2ff !important;
    color:#6366f1 !important;
    box-shadow:none !important;
}

.integration-partner-card{
    background:linear-gradient(135deg,#ffffff,#fbfdff) !important;
    box-shadow:0 14px 34px rgba(15,23,42,.055) !important;
}

.integration-partner-card:hover{
    transform:translateY(-2px) !important;
    box-shadow:0 18px 44px rgba(15,23,42,.08) !important;
}

/* Responsive */
@media (max-width: 920px){
    .integration-form-shell-simple{
        grid-template-columns:1fr !important;
    }

    .integration-form-shell-simple .integration-depots-wide{
        grid-template-columns:1fr !important;
    }

    .integration-mini-panel{
        width:96vw !important;
    }
}

</style>

