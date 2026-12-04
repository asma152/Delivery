{{--
    ═══════════════════════════════════════════════════════════════
    WASSILI ROUTE — Moteur de scan universel v2
    Compatible : Douchette USB/BT · Android Chrome · iOS Safari
    Inclure via : @include('shared.scan-engine')
    Utilisation  : new IzoScan(inputEl, options)
    ═══════════════════════════════════════════════════════════════
--}}

<style>
/* ─── Bouton caméra ───────────────────────────────────────────── */
.izo-cam-btn {
    min-height:40px; min-width:40px; padding:0 12px;
    border-radius:11px; border:1px solid #c4b5fd;
    background:#efeaff; color:#6c4cff;
    font-size:13px; font-weight:800;
    display:inline-flex; align-items:center; gap:6px;
    cursor:pointer; transition:all .15s; flex-shrink:0; white-space:nowrap;
}
.izo-cam-btn:hover  { background:#ede9ff; border-color:#a78bfa; }
.izo-cam-btn.scanning { background:#16a34a; border-color:#16a34a; color:#fff; }
.izo-cam-btn i { font-size:16px; }
.izo-cam-label { display:inline; }
@media(max-width:480px){ .izo-cam-label{ display:none; } }

/* ─── Modal plein écran ───────────────────────────────────────── */
#izoCamModal {
    display:none; position:fixed; inset:0; z-index:9999;
    background:rgba(0,0,0,.94);
    flex-direction:column; align-items:center; justify-content:center; gap:14px;
}
#izoCamModal.open { display:flex; }

/* ─── Cadre vidéo ─────────────────────────────────────────────── */
.izo-cam-frame {
    position:relative; width:min(96vw,460px);
    border-radius:18px; overflow:hidden; background:#111;
    box-shadow:0 0 0 3px #6c4cff, 0 24px 60px rgba(0,0,0,.8);
}
#izoCamVideo {
    width:100%; display:block; aspect-ratio:4/3; object-fit:cover;
    background:#000;
    /* Aide l'autofocus sur iOS/Android */
    -webkit-transform: translateZ(0);
    transform: translateZ(0);
}
.izo-cam-scan-line {
    position:absolute; left:4%; right:4%; height:4px; border-radius:99px;
    background:linear-gradient(90deg,transparent,#22d3ee,#6c4cff,#a78bfa,#6c4cff,#22d3ee,transparent);
    animation:izoCamScanLine 1.8s ease-in-out infinite;
    box-shadow:0 0 16px 5px rgba(108,76,255,.7); pointer-events:none;
    display:none; /* caché jusqu'à ce que la caméra stream */
}
.izo-cam-scan-line.active { display:block; }

/* Pastille "SCAN ACTIF" en haut du cadre */
.izo-cam-live-badge {
    position:absolute; top:10px; left:50%; transform:translateX(-50%);
    background:rgba(0,0,0,.55); border:1px solid rgba(108,76,255,.6);
    border-radius:20px; padding:3px 12px;
    font-size:11px; font-weight:800; color:#a78bfa; white-space:nowrap;
    display:none; pointer-events:none; letter-spacing:.06em;
}
.izo-cam-live-badge.show { display:flex; align-items:center; gap:5px; }
.izo-cam-live-dot {
    width:7px; height:7px; border-radius:50%; background:#22c55e;
    animation:izoPulse .9s ease-in-out infinite;
}
@keyframes izoCamScanLine {
    0%,100% { top:12%; opacity:1; }
    50%      { top:82%; opacity:1; }
}
/* Coins de visée */
.izo-cam-corners { position:absolute; inset:0; pointer-events:none; }
.izo-cam-corners::before,
.izo-cam-corners::after,
.izo-cam-corner-br,
.izo-cam-corner-bl {
    content:''; position:absolute; width:32px; height:32px;
    border-color:#a78bfa; border-style:solid; border-width:0;
}
.izo-cam-corners::before { top:12px; left:12px;  border-top-width:3px; border-left-width:3px;  border-radius:6px 0 0 0; }
.izo-cam-corners::after  { top:12px; right:12px; border-top-width:3px; border-right-width:3px; border-radius:0 6px 0 0; }
.izo-cam-corner-br { bottom:12px; right:12px; border-bottom-width:3px; border-right-width:3px; border-radius:0 0 6px 0; }
.izo-cam-corner-bl { bottom:12px; left:12px;  border-bottom-width:3px; border-left-width:3px;  border-radius:0 0 0 6px; }

/* ─── Statut texte ────────────────────────────────────────────── */
.izo-cam-status {
    color:#fff; font-size:13px; font-weight:700;
    text-align:center; min-height:20px; letter-spacing:.02em;
    max-width:min(88vw,400px); line-height:1.5;
    padding:0 8px;
}
/* Alerte permission — bloc spécial */
.izo-perm-guide {
    background:rgba(239,68,68,.12); border:1px solid rgba(239,68,68,.3);
    border-radius:12px; padding:12px 14px; max-width:min(88vw,380px);
    color:#fca5a5; font-size:12px; font-weight:700; line-height:1.6;
    text-align:left; display:none;
}
.izo-perm-guide.show { display:block; }
.izo-perm-guide strong { color:#fecaca; }

/* ─── Boutons actions ─────────────────────────────────────────── */
.izo-cam-actions {
    display:flex; gap:8px; flex-wrap:wrap; justify-content:center;
    max-width:min(92vw,440px);
}
.izo-cam-btn-action {
    min-height:42px; padding:0 18px; border-radius:12px;
    font-size:13px; font-weight:800; cursor:pointer;
    display:inline-flex; align-items:center; gap:8px;
    transition:background .15s; border:none;
}
.izo-cam-btn-action.ghost {
    background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.2); color:#fff;
}
.izo-cam-btn-action.ghost:hover { background:rgba(255,255,255,.18); }
.izo-cam-btn-action.violet {
    background:rgba(108,76,255,.25); border:1px solid rgba(108,76,255,.4); color:#c4b5fd;
}
.izo-cam-btn-action.violet:hover { background:rgba(108,76,255,.38); }
.izo-cam-btn-action.green {
    background:#16a34a; color:#fff;
}
.izo-cam-btn-action.green:hover { background:#15803d; }

/* ─── Feedback inline ─────────────────────────────────────────── */
.izo-scan-feedback {
    display:none; align-items:center; gap:7px;
    padding:7px 12px; border-radius:10px;
    font-size:11.5px; font-weight:800; margin-top:6px;
    animation:izoScanFbIn .2s ease;
}
@keyframes izoScanFbIn { from{opacity:0;transform:translateY(-4px)} to{opacity:1;transform:none} }
.izo-scan-feedback.ok  { background:#ecfdf3; border:1px solid #bbf7d0; color:#16a34a; }
.izo-scan-feedback.err { background:#fff1f2; border:1px solid #fecaca; color:#dc2626; }
.izo-scan-feedback i   { font-size:16px; flex-shrink:0; }

@keyframes spin { to { transform:rotate(360deg); } }
@keyframes izoPulse {
    0%,100%{ opacity:1; transform:scale(1); }
    50%    { opacity:.3; transform:scale(.8); }
}
</style>

{{-- ── Modal caméra ────────────────────────────────────────────── --}}
<div id="izoCamModal" role="dialog" aria-modal="true" aria-label="Scanner avec la caméra">

    {{-- Cadre vidéo --}}
    <div class="izo-cam-frame">
        <video id="izoCamVideo" playsinline autoplay muted></video>
        <div class="izo-cam-scan-line" id="izoCamScanLine"></div>
        <div class="izo-cam-corners">
            <div class="izo-cam-corner-br"></div>
            <div class="izo-cam-corner-bl"></div>
        </div>
        <div class="izo-cam-live-badge" id="izoCamLiveBadge">
            <span class="izo-cam-live-dot"></span> SCAN ACTIF
        </div>
    </div>

    {{-- Statut --}}
    <p class="izo-cam-status" id="izoCamStatus">
        <i class="ti ti-loader" style="animation:spin 1s linear infinite;margin-right:6px"></i>
        Initialisation…
    </p>

    {{-- Guide permission (affiché uniquement si refus) --}}
    <div class="izo-perm-guide" id="izoCamPermGuide">
        <strong>📵 Permission caméra refusée</strong><br>
        Pour l'activer sur Android Chrome :<br>
        1. Appuyez sur 🔒 à gauche de l'URL<br>
        2. → Paramètres du site<br>
        3. → Caméra → <strong>Autoriser</strong><br>
        4. Rechargez la page et réessayez.
    </div>

    {{-- Boutons --}}
    <div class="izo-cam-actions">
        <button type="button" class="izo-cam-btn-action violet" id="izoCamRetryBtn" style="display:none">
            <i class="ti ti-refresh"></i> Réessayer
        </button>
        <label class="izo-cam-btn-action violet" for="izoCamFileInput" id="izoCamPhotoLabel">
            <i class="ti ti-camera"></i> Photo (Android / iOS)
        </label>
        <input type="file" id="izoCamFileInput" accept="image/*" capture="environment" style="display:none">
        <button type="button" class="izo-cam-btn-action ghost" id="izoCamCloseBtn">
            <i class="ti ti-x"></i> Fermer
        </button>
    </div>
</div>

<script>
/* ═══════════════════════════════════════════════════════════════
   IzoScan v2 — Moteur de scan Wassili Route
   Stratégie :
     1. Douchette USB/BT  → keydown rapide → autosubmit
     2. Android Chrome    → getUserMedia + BarcodeDetector natif
     3. Android Chrome    → si BarcodeDetector absent → canvas + ZXing CDN
     4. iOS Safari        → input[capture=environment] → BarcodeDetector / ZXing
     5. Tout navigateur   → saisie manuelle
   ═══════════════════════════════════════════════════════════════ */
window.IzoScan = class IzoScan {

    constructor(input, opts = {}) {
        this.input   = input;
        this.form    = opts.form || input.closest('form');
        this.onFound = opts.onFound  || null;
        this.autoSub = opts.autoSubmit !== false;
        this.refocus = opts.refocus   !== false;
        this.fbEl    = opts.feedbackEl || this._createFeedback();
        this.speed   = opts.scannerSpeed || 80;

        this._ts           = [];
        this._stream       = null;
        this._rafId        = null;
        this._scanTimer    = null;   // setTimeout scan throttle (mobile)
        this._camOpen      = false;
        this._detector     = null;   // BarcodeDetector instance (si dispo)
        this._zxing        = null;   // ZXing reader instance (fallback)
        this._useZXingForQR = false; // true si BarcodeDetector ne supporte pas qr_code

        this._bind();
        this._preloadDecoder();  // charger BarcodeDetector ou ZXing en avance
    }

    /* ══════════════════════════════════════════════════════════
       PRÉ-CHARGEMENT DU DÉCODEUR
    ═══════════════════════════════════════════════════════════ */
    async _preloadDecoder() {
        if ('BarcodeDetector' in window) {
            try {
                // Vérifier les formats réellement supportés par l'appareil
                const wantedFormats = ['code_128','code_39','code_93','ean_13','ean_8',
                                       'itf','qr_code','data_matrix','pdf417','aztec'];
                let formats = wantedFormats;
                if (BarcodeDetector.getSupportedFormats) {
                    const supported = await BarcodeDetector.getSupportedFormats();
                    formats = wantedFormats.filter(f => supported.includes(f));
                    // Si qr_code non supporté nativement → utiliser ZXing pour QR
                    if (!supported.includes('qr_code')) {
                        this._useZXingForQR = true;
                    }
                }
                if (formats.length > 0) {
                    this._detector = new BarcodeDetector({ formats });
                }
            } catch {
                this._detector = null;
            }
        }
        // Si BarcodeDetector absent OU incomplet → charger ZXing (fallback CDN)
        if (!this._detector || this._useZXingForQR) {
            await this._loadZXing();
        }
    }

    /** Charge ZXing-js depuis jsDelivr (léger, < 150 KB gzip) */
    _loadZXing() {
        return new Promise(resolve => {
            if (window.ZXing || document.getElementById('zxing-cdn')) {
                resolve(); return;
            }
            const s = document.createElement('script');
            s.id  = 'zxing-cdn';
            s.src = 'https://cdn.jsdelivr.net/npm/@zxing/browser@0.1.4/umd/index.min.js';
            s.onload  = resolve;
            s.onerror = resolve; // continuer même si CDN fail
            document.head.appendChild(s);
        });
    }

    /** Crée un reader ZXing si la lib est disponible */
    _getZXingReader() {
        try {
            if (window.ZXingBrowser?.BrowserMultiFormatReader) {
                return new window.ZXingBrowser.BrowserMultiFormatReader();
            }
            if (window.ZXing?.BrowserMultiFormatReader) {
                return new window.ZXing.BrowserMultiFormatReader();
            }
        } catch {}
        return null;
    }

    /* ══════════════════════════════════════════════════════════
       FEEDBACK
    ═══════════════════════════════════════════════════════════ */
    _createFeedback() {
        const el = document.createElement('div');
        el.className = 'izo-scan-feedback';
        (this.input.closest('.scan-input-wrap,[data-izo-scan-wrap],form') || this.input.parentElement)
            ?.appendChild(el);
        return el;
    }
    showOk(msg, ms = 2000) { this._showFb('ok',  'ti-circle-check', msg, ms); }
    showErr(msg, ms = 3500) { this._showFb('err', 'ti-alert-circle', msg, ms); }
    _showFb(cls, icon, msg, ms) {
        if (!this.fbEl) return;
        clearTimeout(this._fbTimer);
        this.fbEl.className = `izo-scan-feedback ${cls}`;
        this.fbEl.innerHTML = `<i class="ti ${icon}"></i><span>${msg}</span>`;
        this.fbEl.style.display = 'flex';
        this._fbTimer = setTimeout(() => { if (this.fbEl) this.fbEl.style.display = 'none'; }, ms);
    }

    /* ══════════════════════════════════════════════════════════
       DOUCHETTE — DÉTECTION VITESSE FRAPPE
    ═══════════════════════════════════════════════════════════ */
    _fromScanner() {
        const ts = this._ts;
        if (ts.length < 3) return false;
        const slice = ts.slice(-Math.min(ts.length, 6));
        const gaps  = slice.reduce((a, v, i, arr) => i === 0 ? a : [...a, v - arr[i-1]], []);
        return gaps.length > 0 && gaps.every(g => g < this.speed);
    }

    /* ══════════════════════════════════════════════════════════
       DÉTECTION AZERTY — conversion automatique si layout erroné
    ═══════════════════════════════════════════════════════════ */
    _hasAzertyChars(v) {
        return /[àéèç"'()?]/u.test(v);
    }
    _decodeAzerty(v) {
        const map = {'à':'0','&':'1','é':'2','"':'3',"'":'4','(':'5','-':'6','è':'7','_':'8','ç':'9',')':'-','?':'M'};
        return v.replace(/[àéèç&"'()\-_?]/gu, c => map[c] ?? c);
    }

    /* ══════════════════════════════════════════════════════════
       SUBMIT
    ═══════════════════════════════════════════════════════════ */
    _submit(value) {
        // Corriger silencieusement si le layout clavier est AZERTY/QWERTY inversé
        if (this._hasAzertyChars(value)) {
            const decoded = this._decodeAzerty(value);
            this.input.value = decoded;
            this.showErr(`⚠️ Layout AZERTY détecté — converti : ${decoded}`, 4000);
            value = decoded;
        }

        if (this.onFound) {
            const res = this.onFound(value);
            if (res === false) return;
        }
        if (!this.autoSub || !this.form) return;
        const sub = this.form.requestSubmit
            ? () => this.form.requestSubmit()
            : () => this.form.submit();
        sub();
        if (this.refocus) setTimeout(() => this.input?.focus(), 350);
    }

    /* ══════════════════════════════════════════════════════════
       BINDING CLAVIER (douchette + saisie manuelle)
    ═══════════════════════════════════════════════════════════ */
    _bind() {
        const inp = this.input;
        inp.setAttribute('autofocus',     '');
        inp.setAttribute('autocomplete',  'off');
        inp.setAttribute('autocorrect',   'off');
        inp.setAttribute('autocapitalize','off');
        inp.setAttribute('spellcheck',    'false');
        inp.setAttribute('inputmode',     'text');
        inp.setAttribute('enterkeyhint',  'go');

        inp.addEventListener('keydown', e => {
            this._ts.push(Date.now());
            if (this._ts.length > 20) this._ts.shift();
            if (e.key === 'Enter' || e.key === 'Tab') {
                const val = inp.value.trim();
                if (!val) return;
                e.preventDefault();
                this._submit(val);
                this._ts = [];
            }
        });

        inp.addEventListener('blur', () => {
            if (this.refocus && !this._camOpen) {
                setTimeout(() => inp.focus(), 150);
            }
        });

        document.addEventListener('keydown', e => {
            if (this._camOpen) return;
            const active  = document.activeElement;
            const ignored = ['INPUT','SELECT','TEXTAREA','BUTTON'];
            if (!ignored.includes(active?.tagName) && e.key.length === 1) inp.focus();
        }, { passive: true });

        inp.focus();
    }

    /* ══════════════════════════════════════════════════════════
       BOUTON CAMÉRA
    ═══════════════════════════════════════════════════════════ */
    addCameraButton(container, label = 'Caméra') {
        const btn = document.createElement('button');
        btn.type      = 'button';
        btn.className = 'izo-cam-btn';

        // Détecter si on est dans un contexte sécurisé (HTTPS ou localhost)
        // getUserMedia est bloqué par Chrome Android sur HTTP non-localhost
        const secure = window.isSecureContext
            || location.hostname === 'localhost'
            || location.hostname === '127.0.0.1'
            || location.hostname === '::1';

        if (secure) {
            btn.innerHTML = `<i class="ti ti-camera"></i><span class="izo-cam-label">${label}</span>`;
            btn.title     = 'Scanner avec la caméra (scan direct)';
            btn.addEventListener('click', () => this.openCamera(btn));
        } else {
            // HTTP non-localhost → basculer sur capture native (appli caméra du téléphone)
            btn.innerHTML = `<i class="ti ti-camera"></i><span class="izo-cam-label">Photo</span>`;
            btn.title     = 'Scanner (photo caméra)';
            btn.addEventListener('click', () => this._triggerNativeCapture());
        }

        container.appendChild(btn);

        // Connecter le file input (utilisé par le bouton natif ET le fallback)
        const fileInput = document.getElementById('izoCamFileInput');
        if (fileInput) {
            fileInput.addEventListener('change', e => {
                const file = e.target.files?.[0];
                if (file) this._decodeImageFile(file);
                e.target.value = '';
            });
        }
        return btn;
    }

    /* ══════════════════════════════════════════════════════════
       CAPTURE NATIVE (HTTP — appli caméra du téléphone)
    ═══════════════════════════════════════════════════════════ */
    _triggerNativeCapture() {
        // Ouvrir directement l'appli caméra native via input[capture]
        // Fonctionne sur HTTP — le navigateur demande l'appli caméra, pas getUserMedia
        const fi = document.getElementById('izoCamFileInput');
        if (fi) {
            fi.accept   = 'image/*';
            fi.capture  = 'environment'; // caméra arrière
            fi.click();
        }
    }

    /* ══════════════════════════════════════════════════════════
       OUVRIR LA CAMÉRA LIVE
    ═══════════════════════════════════════════════════════════ */
    async openCamera(btn) {
        const modal      = document.getElementById('izoCamModal');
        const video      = document.getElementById('izoCamVideo');
        const status     = document.getElementById('izoCamStatus');
        const scanLine   = document.getElementById('izoCamScanLine');
        const liveBadge  = document.getElementById('izoCamLiveBadge');
        const closeBtn   = document.getElementById('izoCamCloseBtn');
        const retryBtn   = document.getElementById('izoCamRetryBtn');
        const permGuide  = document.getElementById('izoCamPermGuide');
        if (!modal || !video) return;

        this._camOpen = true;
        modal.classList.add('open');
        if (btn) btn.classList.add('scanning');

        // Reset UI
        status.innerHTML = '<i class="ti ti-loader" style="animation:spin 1s linear infinite;margin-right:6px"></i> Demande d\'accès caméra…';
        if (permGuide)  permGuide.classList.remove('show');
        if (retryBtn)   retryBtn.style.display = 'none';
        if (scanLine)   scanLine.classList.remove('active');
        if (liveBadge)  liveBadge.classList.remove('show');

        const closeCamera = () => {
            modal.classList.remove('open');
            this._camOpen = false;
            if (btn)        btn.classList.remove('scanning');
            if (scanLine)   scanLine.classList.remove('active');
            if (liveBadge)  liveBadge.classList.remove('show');
            // Stopper les boucles de scan (setTimeout + rAF)
            if (this._scanTimer) { clearTimeout(this._scanTimer); this._scanTimer = null; }
            if (this._rafId)     { cancelAnimationFrame(this._rafId); this._rafId = null; }
            if (this._stream) {
                this._stream.getTracks().forEach(t => t.stop());
                this._stream = null;
            }
            this.input.focus();
        };

        closeBtn.onclick = closeCamera;
        modal.addEventListener('click', e => { if (e.target === modal) closeCamera(); }, { once: true });
        if (retryBtn) retryBtn.onclick = () => { closeCamera(); setTimeout(() => this.openCamera(btn), 100); };

        /* ── ÉTAPE 1 : Obtenir le flux caméra (essais progressifs) ── */
        let stream = null;

        // Liste de contraintes : autofocus continu en priorité
        const constraintSets = [
            // Arrière HD + autofocus continu
            { video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 },
                       focusMode: { ideal: 'continuous' }, advanced: [{ focusMode: 'continuous' }] } },
            // Arrière HD sans advanced
            { video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } } },
            // Arrière simple
            { video: { facingMode: 'environment' } },
            // N'importe quelle caméra
            { video: true },
        ];

        let lastErr = null;
        for (const constraints of constraintSets) {
            try {
                stream = await navigator.mediaDevices.getUserMedia(constraints);
                break;
            } catch (e) {
                lastErr = e;
            }
        }

        // Gestion d'erreur avec message précis selon le type
        if (!stream) {
            const name = lastErr?.name || '';
            const isHttp = !window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1';

            if (isHttp) {
                // Cas le plus fréquent sur réseau local sans HTTPS
                status.innerHTML = '⚠️ Scan live indisponible (HTTP)';
                if (permGuide) {
                    permGuide.classList.add('show');
                    permGuide.innerHTML = `
                        <strong>📷 Mode photo automatique</strong><br>
                        Le scan live nécessite HTTPS. Sur ce réseau local :<br>
                        → Utilisez le bouton <strong style="color:#fecaca">Photo</strong> — l'appli caméra s'ouvre,<br>
                        prenez la photo et le code-barres sera lu automatiquement.<br>
                        <span style="opacity:.75;font-size:10px">Pour le scan live : accédez via HTTPS (ex: ngrok)</span>`;
                }
                // Auto-basculer sur capture native après 1.5s
                setTimeout(() => { closeCamera(); this._triggerNativeCapture(); }, 1500);
            } else if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                status.innerHTML = '❌ Permission caméra refusée';
                if (permGuide) {
                    permGuide.classList.add('show');
                    permGuide.innerHTML = `
                        <strong>📵 Permission caméra refusée</strong><br>
                        Pour l'activer sur Android Chrome :<br>
                        1. Appuyez sur 🔒 à gauche de l'URL<br>
                        2. → <strong>Paramètres du site</strong><br>
                        3. → Caméra → <strong style="color:#86efac">Autoriser</strong><br>
                        4. Rechargez la page et réessayez.<br><br>
                        <span style="color:#fde68a;font-size:11px">
                            ⏱️ Basculement automatique sur Photo dans <span id="izoPermCountdown">3</span>s…
                        </span>`;
                }
                // Compte à rebours + auto-basculement sur photo native
                let countdown = 3;
                const countEl = () => document.getElementById('izoPermCountdown');
                const countTimer = setInterval(() => {
                    countdown--;
                    if (countEl()) countEl().textContent = countdown;
                    if (countdown <= 0) {
                        clearInterval(countTimer);
                        closeCamera();
                        setTimeout(() => this._triggerNativeCapture(), 100);
                    }
                }, 1000);
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                status.innerHTML = '❌ Aucune caméra détectée sur cet appareil.';
            } else if (name === 'NotReadableError' || name === 'TrackStartError') {
                status.innerHTML = '❌ Caméra utilisée par une autre application. Fermez-la et réessayez.';
            } else if (name === 'OverconstrainedError') {
                status.innerHTML = '❌ Caméra incompatible avec ce navigateur.';
            } else {
                status.innerHTML = `❌ Caméra inaccessible (${name || 'erreur inconnue'}).`;
            }
            if (retryBtn) retryBtn.style.display = 'inline-flex';
            return;
        }

        /* ── ÉTAPE 2 : Brancher le stream sur la vidéo ── */
        this._stream = stream;
        video.srcObject = stream;

        try {
            await video.play();
        } catch {
            status.innerHTML = '❌ Impossible de lire le flux caméra.';
            if (retryBtn) retryBtn.style.display = 'inline-flex';
            return;
        }

        // Activer l'autofocus continu via ImageCapture si disponible
        try {
            const track = stream.getVideoTracks()[0];
            if (track && window.ImageCapture) {
                const ic = new ImageCapture(track);
                const caps = await ic.getPhotoCapabilities().catch(() => null);
                if (caps) {
                    await track.applyConstraints({
                        advanced: [{ focusMode: 'continuous' }]
                    }).catch(() => {});
                }
            }
        } catch {}

        if (scanLine) scanLine.classList.add('active');

        // Détecter iOS pour message adapté
        const isIOS = /iPhone|iPad|iPod/.test(navigator.userAgent);
        const hasNativeDetector = !!this._detector;
        status.innerHTML = hasNativeDetector
            ? '📷 <strong>Scan auto actif</strong> — pointez le code-barres…'
            : isIOS
                ? '📷 Scan en cours (ZXing) — restez immobile…'
                : '📷 Scan auto — pointez le code-barres dans le cadre…';

        /* ── ÉTAPE 3 : Attendre que la vidéo soit vraiment prête ── */
        await new Promise(resolve => {
            if (video.readyState >= 3) { resolve(); return; }
            const onReady = () => { video.removeEventListener('loadeddata', onReady); resolve(); };
            video.addEventListener('loadeddata', onReady);
            setTimeout(resolve, 2500); // fallback 2.5s
        });

        if (!this._camOpen) return; // annulé pendant l'attente
        if (liveBadge) liveBadge.classList.add('show');

        /* ── ÉTAPE 4 : Moteur de scan unifié — throttlé à ~100ms (mobile-safe) ──
           On préfère setTimeout à requestAnimationFrame : moins d'appels CPU,
           le décodeur a le temps de terminer avant le prochain frame.
        ─────────────────────────────────────────────────────────────────────── */
        const SCAN_MS  = 110; // ~9fps — suffisant pour codes-barres, safe sur mobile
        const canvas   = document.createElement('canvas');
        const ctx      = canvas.getContext('2d', { willReadFrequently: true });
        const zxReader = this._getZXingReader();
        let   frameW   = 0;

        const stopScan = () => {
            clearTimeout(this._scanTimer);
            this._scanTimer = null;
            if (this._rafId) { cancelAnimationFrame(this._rafId); this._rafId = null; }
        };

        const scheduleNext = () => {
            if (!this._camOpen) return;
            this._scanTimer = setTimeout(doScan, SCAN_MS);
        };

        const doScan = async () => {
            if (!this._camOpen) return;
            if (!video.videoWidth || video.readyState < 2) { scheduleNext(); return; }

            // Redimensionner le canvas seulement si la résolution change
            if (canvas.width !== video.videoWidth) {
                canvas.width  = video.videoWidth;
                canvas.height = video.videoHeight;
                frameW = video.videoWidth;
            }

            try {
                // ── Chemin 1 : BarcodeDetector natif (direct sur video, le plus rapide) ──
                if (this._detector) {
                    const barcodes = await this._detector.detect(video);
                    if (barcodes.length > 0 && this._camOpen) {
                        const val = barcodes[0].rawValue.trim();
                        stopScan(); closeCamera();
                        this._onScanSuccess(val);
                        return;
                    }
                    // Si BarcodeDetector seul et pas de QR concern → pas besoin ZXing
                    if (!this._useZXingForQR) { scheduleNext(); return; }
                }

                // ── Chemin 2 : ZXing sur canvas (Firefox, iOS, fallback complet) ──
                if (zxReader) {
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    let result = null;
                    try {
                        result = zxReader.decodeFromCanvas?.(canvas)
                              ?? await zxReader.decodeFromImageElement?.(canvas);
                    } catch {}
                    if (result?.getText() && this._camOpen) {
                        const val = result.getText().trim();
                        stopScan(); closeCamera();
                        this._onScanSuccess(val);
                        return;
                    }
                }

                // ── Chemin 3 : aucun décodeur disponible ──
                if (!this._detector && !zxReader) {
                    stopScan();
                    status.innerHTML = '📸 Scan auto indisponible sur ce navigateur.<br>'
                        + '<small style="color:#c4b5fd">Utilisez le bouton <strong>Photo</strong> ci-dessous.</small>';
                    return;
                }

            } catch {}

            scheduleNext();
        };

        // Légère pause initiale pour laisser l'autofocus se mettre en place
        this._scanTimer = setTimeout(doScan, 400);
        // stopScan() est appelé dans doScan() avant closeCamera() → pas de double stop
    }

    /* ══════════════════════════════════════════════════════════
       CALLBACK APRÈS SCAN RÉUSSI
    ═══════════════════════════════════════════════════════════ */
    _onScanSuccess(val) {
        this.input.value = val;
        this.input.dispatchEvent(new Event('input', { bubbles: true }));
        this.showOk(`✓ Scanné : ${val}`);
        this._submit(val);
    }

    /* ══════════════════════════════════════════════════════════
       TRAITEMENT PHOTO (capture native ou fallback)
       Décode automatiquement l'image sans action supplémentaire
    ═══════════════════════════════════════════════════════════ */
    async _decodeImageFile(file) {
        // Afficher un feedback "traitement en cours" immédiatement
        this.showOk('⏳ Analyse du code-barres…', 8000);

        const url = URL.createObjectURL(file);
        const img = new Image();
        img.src   = url;
        await new Promise(r => { img.onload = r; img.onerror = r; });

        let decoded = null;

        /* Essai 1 : BarcodeDetector (plus rapide, natif) */
        if (this._detector) {
            try {
                const barcodes = await this._detector.detect(img);
                if (barcodes.length > 0) decoded = barcodes[0].rawValue.trim();
            } catch {}
        }

        /* Essai 2 : ZXing sur canvas (fallback universel) */
        if (!decoded) {
            // S'assurer que ZXing est chargé (peut ne pas l'être si non sécurisé)
            if (!window.ZXing && !window.ZXingBrowser) {
                await this._loadZXing();
            }
            const reader = this._getZXingReader();
            if (reader) {
                try {
                    const canvas = document.createElement('canvas');
                    canvas.width  = img.naturalWidth;
                    canvas.height = img.naturalHeight;
                    canvas.getContext('2d', { willReadFrequently: true }).drawImage(img, 0, 0);
                    const result = reader.decodeFromCanvas?.(canvas)
                                || await reader.decodeFromImageElement?.(img);
                    if (result?.getText()) decoded = result.getText().trim();
                } catch {}
            }
        }

        URL.revokeObjectURL(url);

        /* Fermer le modal si ouvert */
        const modal = document.getElementById('izoCamModal');
        if (modal) modal.classList.remove('open');
        this._camOpen = false;

        if (decoded) {
            // Code trouvé → soumettre automatiquement sans étape manuelle
            this._onScanSuccess(decoded);
        } else {
            // Aucun code trouvé → saisie manuelle rapide
            this._showManualEntry(URL.createObjectURL(file));
        }
    }

    /* ── Saisie manuelle après photo non décodée ──────────────── */
    _showManualEntry(imgUrl) {
        const modal  = document.getElementById('izoCamModal');
        const status = document.getElementById('izoCamStatus');
        if (!modal || !status) return;

        modal.classList.add('open');
        this._camOpen = true;
        const inp = this.input;
        const uid = 'izoM_' + Math.random().toString(36).slice(2);

        status.innerHTML = `
            <div style="text-align:center">
                <img src="${imgUrl}" alt="photo"
                     style="max-height:160px;max-width:min(80vw,340px);border-radius:10px;
                            margin:0 auto 10px;display:block">
                <p style="font-size:12px;color:#c4b5fd;margin:0 0 8px;font-weight:700">
                    Code non détecté — saisissez-le manuellement
                </p>
                <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
                    <input id="${uid}" type="text" inputmode="text" autocomplete="off"
                           placeholder="Code-barres…"
                           style="padding:9px 14px;border-radius:10px;border:2px solid #a78bfa;
                                  font-size:15px;font-weight:800;min-width:150px;max-width:200px;
                                  color:#1e293b;background:#fff;outline:none">
                    <button type="button" id="${uid}_ok"
                            style="padding:9px 18px;border-radius:10px;background:#6c4cff;
                                   color:#fff;font-size:13px;font-weight:800;border:none;cursor:pointer">
                        Confirmer
                    </button>
                </div>
            </div>`;

        const doConfirm = () => {
            const val = document.getElementById(uid)?.value.trim();
            if (!val) return;
            URL.revokeObjectURL(imgUrl);
            modal.classList.remove('open');
            this._camOpen = false;
            this._onScanSuccess(val);
            inp.focus();
        };

        document.getElementById(`${uid}_ok`)?.addEventListener('click', doConfirm);
        document.getElementById(uid)?.addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); doConfirm(); }
        });
        setTimeout(() => document.getElementById(uid)?.focus(), 100);

        document.getElementById('izoCamCloseBtn').onclick = () => {
            URL.revokeObjectURL(imgUrl);
            modal.classList.remove('open');
            this._camOpen = false;
            inp.focus();
        };
    }
};

/* ── Auto-init sur [data-izo-scan] ─────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-izo-scan]').forEach(input => {
        const engine = new window.IzoScan(input, {
            autoSubmit: input.dataset.izoScanAutosubmit !== 'false',
            refocus:    input.dataset.izoScanRefocus    !== 'false',
        });
        const wrap = input.closest('[data-izo-scan-wrap]') || input.parentElement;
        if (wrap && input.dataset.izoScanCamera !== 'false') {
            engine.addCameraButton(wrap);
        }
    });
});
</script>
