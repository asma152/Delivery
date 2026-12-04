<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte · Wassili Route</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('shared.pwa')
    <style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
body,input,button,select,textarea{font-family:'Inter',system-ui,sans-serif;-webkit-font-smoothing:antialiased}
.ti{font-family:'tabler-icons'!important;font-style:normal;font-weight:400;line-height:1;display:inline-block}

body{min-height:100vh;background:#F2F5FA;display:flex;align-items:stretch}

/* ── LAYOUT ── */
.rg-wrap{display:flex;width:100%;min-height:100vh}

/* ── CENTERED PANEL ── */
.rg-right{
    flex:1;background:transparent;
    overflow-y:auto;
    padding:56px 5% 64px;
    display:flex;justify-content:center;
}
.rg-card{width:100%;max-width:680px;background:#fff;border:1px solid #E7EEF6;border-radius:26px;padding:56px 50px;box-shadow:0 30px 80px rgba(15,36,68,.09)}
.rg-logo{display:flex;flex-direction:column;align-items:center;text-align:center;margin-bottom:30px}
.rg-logo img{height:100px;width:auto;object-fit:contain;margin-bottom:14px}
.rg-logo-n{font-family:'Inter',sans-serif;font-size:30px;font-weight:800;color:#0a0a1a;letter-spacing:-.02em}
.rg-logo-s{font-size:13px;font-weight:700;color:#A87A1E;letter-spacing:.08em;text-transform:uppercase;margin-top:4px}

/* header */
.rg-badge{
    display:flex;align-items:center;justify-content:center;gap:7px;
    background:#EEF3FA;border:1px solid #E7EEF6;border-radius:999px;
    padding:8px 18px;margin:0 auto 24px;width:fit-content;
    font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;
    color:#1E3F73;font-family:monospace;
}
.rg-title{font-size:40px;font-weight:900;color:#0a0a1a;letter-spacing:-.04em;margin-bottom:8px;text-align:center}
.rg-sub{font-size:16px;font-weight:500;color:#9ca3af;margin-bottom:30px;text-align:center}
.rg-sub a{color:#2C5AA0;font-weight:800;text-decoration:none}
.rg-sub a:hover{text-decoration:underline}

/* flash */
.rg-flash{
    padding:12px 14px;border-radius:12px;
    background:#fef2f2;border:1px solid #fecaca;color:#991b1b;
    font-size:12px;font-weight:700;margin-bottom:20px;
    display:flex;gap:8px;align-items:flex-start;
}
.rg-flash i{font-size:15px;flex-shrink:0;margin-top:1px}

/* sections */
.rg-sec{
    font-size:11.5px;font-weight:800;color:#9FB8DC;text-transform:uppercase;letter-spacing:.14em;
    padding:9px 0;border-bottom:1px solid #EEF3FA;
    display:flex;align-items:center;gap:7px;
    margin:26px 0 18px;font-family:monospace;
}
.rg-sec i{font-size:14px;color:#C7D6EA}

/* grid */
.rg-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px}
.rg-row.col1{grid-template-columns:1fr}
.rg-row.col3{grid-template-columns:1fr 1fr 1fr}

/* fields */
.rg-label{display:block;font-size:12.5px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#6b7280;margin-bottom:8px}
.rg-label .opt{font-weight:500;color:#d1d5db;text-transform:none;letter-spacing:0}
.rg-label .req{color:#2C5AA0}
.rg-wi{position:relative}
.rg-ico{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;color:#9FB8DC;pointer-events:none}
.rg-input,.rg-select{
    width:100%;height:50px;padding:0 14px 0 42px;
    border:1.5px solid #E7EEF6;border-radius:11px;
    background:#fafafe;font-size:14.5px;font-weight:600;color:#0a0a1a;
    outline:none;transition:.18s;
}
.rg-select{
    appearance:none;cursor:pointer;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23c4b5fd' stroke-width='2.5'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
    background-repeat:no-repeat;background-position:right 12px center;
    background-color:#fafafe;
}
.rg-input:focus,.rg-select:focus{background:#fff;border-color:#2C5AA0;box-shadow:0 0 0 4px rgba(44,90,160,.07)}
.rg-input.err,.rg-select.err{border-color:#ef4444}
.rg-err{font-size:12px;font-weight:700;color:#ef4444;margin-top:5px;display:flex;align-items:center;gap:3px}

/* shipper note */
.rg-note{
    display:none;background:#EEF3FA;border:1px solid #C7D6EA;border-radius:10px;
    padding:12px 15px;margin-top:7px;
    font-size:13px;font-weight:600;color:#163D73;
    flex-direction:column;gap:4px;
}
.rg-note.show{display:flex}
.rg-note strong{font-weight:800}

/* upload zones */
.up-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:9px}
.up-zone{
    border:1.5px dashed #C7D6EA;border-radius:12px;
    padding:20px 12px;text-align:center;cursor:pointer;
    transition:all .2s;background:#fafafe;position:relative;overflow:hidden;
}
.up-zone:hover,.up-zone.dragover{border-color:#2C5AA0;background:#EEF3FA}
.up-zone input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.up-zone-ico{width:42px;height:42px;border-radius:11px;display:grid;place-items:center;font-size:20px;margin:0 auto 11px}
.uz-cin-face .up-zone-ico{background:#FBF3E1;color:#B8862E}
.uz-cin-back .up-zone-ico{background:#f0fdf4;color:#16a34a}
.uz-patente .up-zone-ico{background:#FBF3E1;color:#C9972E}
.up-zone-lbl{font-size:13px;font-weight:800;color:#374151;margin-bottom:4px}
.up-zone-hint{font-size:10px;font-weight:600;color:#7FA3D1}
.up-zone-opt{
    position:absolute;top:7px;right:7px;
    background:#E7EEF6;color:#7FA3D1;
    font-size:9px;font-weight:700;padding:2px 6px;border-radius:5px;letter-spacing:.04em;text-transform:uppercase;
}
.up-zone-prev{display:none;margin-top:6px;font-size:10px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
.up-zone.has-file{border-color:#2C5AA0;border-style:solid;background:#EEF3FA}
.up-zone.has-file .up-zone-prev{display:block;color:#163D73}

/* password strength */
.pw-bars{display:flex;gap:3px;margin-top:7px}
.pw-bar{height:3px;flex:1;border-radius:2px;background:#f3f4f6;transition:.25s}

/* terms */
.rg-terms{
    display:flex;align-items:flex-start;gap:11px;
    background:#fafafe;border:1px solid #E7EEF6;border-radius:11px;
    padding:14px 16px;margin:18px 0 22px;cursor:pointer;
    font-size:13px;font-weight:600;color:#6b7280;line-height:1.6;
}
.rg-terms input{width:17px;height:17px;flex-shrink:0;margin-top:2px;accent-color:#2C5AA0;cursor:pointer}
.rg-terms a{color:#2C5AA0;font-weight:800;text-decoration:none}
.rg-terms a:hover{text-decoration:underline}

/* submit */
.rg-submit{
    width:100%;height:58px;border-radius:14px;border:none;cursor:pointer;
    background:linear-gradient(135deg,#14294D 0%,#1E3F73 50%,#2C5AA0 100%);
    background-size:200% 100%;background-position:0% 50%;
    color:#fff;font-size:16.5px;font-weight:800;font-family:'Inter',sans-serif;
    display:flex;align-items:center;justify-content:center;gap:10px;
    transition:.35s;box-shadow:0 4px 20px rgba(30,63,115,.28);
}
.rg-submit:hover{background-position:100% 50%;transform:translateY(-1px);box-shadow:0 8px 28px rgba(30,63,115,.38)}
.rg-submit .or-dot{
    width:28px;height:28px;border-radius:50%;
    background:rgba(255,255,255,.18);
    display:grid;place-items:center;font-size:13px;
}

/* responsive */
@media(max-width:900px){
    .rg-right{padding:32px 22px 52px}
    .rg-row.col3{grid-template-columns:1fr 1fr}
}
@media(max-width:560px){
    .rg-row,.rg-row.col3{grid-template-columns:1fr}
    .up-grid{grid-template-columns:1fr}
    .rg-card{padding:34px 24px;border-radius:20px}
    .rg-logo img{height:76px}
    .rg-logo-n{font-size:24px}
    .rg-title{font-size:30px}
}
    </style>
</head>
<body>
@php $appSettings = app(\App\Services\Settings\AppSettingsService::class)->all(); @endphp

<div class="rg-wrap">

    <!-- CENTERED CARD -->
    <main class="rg-right">
        <div class="rg-card">

            <div class="rg-logo">
                <img src="{{ asset('images/wassiliroute-icon.png') }}" alt="{{ $appSettings['company_name'] ?? 'Wassili Route' }}">
                <span class="rg-logo-n">{{ $appSettings['company_name'] ?? 'Wassili Route' }}</span>
                <span class="rg-logo-s">Logistique &amp; livraison</span>
            </div>

            <div class="rg-badge"><i class="ti ti-user-plus"></i> Nouveau compte</div>
            <h1 class="rg-title">Créer un compte</h1>
            <p class="rg-sub">Déjà inscrit ? <a href="{{ route('login') }}">Se connecter →</a></p>

            @if($errors->any())
                <div class="rg-flash">
                    <i class="ti ti-alert-circle"></i>
                    <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                @csrf

                <!-- Identité -->
                <div class="rg-sec"><i class="ti ti-user-circle"></i> Informations personnelles</div>
                <div class="rg-row">
                    <div>
                        <label class="rg-label">Nom <span class="req">*</span></label>
                        <div class="rg-wi">
                            <i class="ti ti-user rg-ico"></i>
                            <input class="rg-input {{ $errors->has('name') ? 'err' : '' }}" type="text" name="name" value="{{ old('name') }}" placeholder="Votre nom" required>
                        </div>
                        @error('name')<p class="rg-err"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="rg-label">Prénom <span class="opt">— optionnel</span></label>
                        <div class="rg-wi">
                            <i class="ti ti-user rg-ico"></i>
                            <input class="rg-input" type="text" name="prenom" value="{{ old('prenom') }}" placeholder="Votre prénom">
                        </div>
                    </div>
                </div>
                <div class="rg-row">
                    <div>
                        <label class="rg-label">Téléphone</label>
                        <div class="rg-wi">
                            <i class="ti ti-phone rg-ico"></i>
                            <input class="rg-input" type="text" name="phone" value="{{ old('phone') }}" placeholder="2X XXX XXX">
                        </div>
                    </div>
                    <div>
                        <label class="rg-label">Type de compte <span class="req">*</span></label>
                        <div class="rg-wi">
                            <i class="ti ti-id-badge rg-ico"></i>
                            <select class="rg-select {{ $errors->has('role') ? 'err' : '' }}" name="role" id="roleSelect" required onchange="handleRole(this.value)">
                                <option value="">Sélectionner...</option>
                                @foreach(($roleOptions ?? collect()) as $role)
                                    @if(!in_array($role['value'], ['commercial']))
                                        <option value="{{ $role['value'] }}" @selected(old('role') === $role['value'])>{{ $role['label'] }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        @error('role')<p class="rg-err"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="rg-row col1">
                    <div>
                        <label class="rg-label">Email <span class="req">*</span></label>
                        <div class="rg-wi">
                            <i class="ti ti-mail rg-ico"></i>
                            <input class="rg-input {{ $errors->has('email') ? 'err' : '' }}" type="email" name="email" value="{{ old('email') }}" placeholder="vous@exemple.com" required>
                        </div>
                        @error('email')<p class="rg-err"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="rg-note" id="shipperNote">
                    <strong><i class="ti ti-info-circle"></i> Compte soumis à validation</strong>
                    Votre compte sera examiné par notre équipe et activé sous 24h.
                </div>

                <!-- Entreprise -->
                <div class="rg-sec"><i class="ti ti-building"></i> Entreprise <span style="text-transform:none;letter-spacing:0;font-weight:500;color:#C7D6EA">— optionnel</span></div>
                <div class="rg-row">
                    <div>
                        <label class="rg-label">Nom de la société</label>
                        <div class="rg-wi">
                            <i class="ti ti-building rg-ico"></i>
                            <input class="rg-input" type="text" name="company" value="{{ old('company') }}" placeholder="Société SAR...">
                        </div>
                    </div>
                    <div>
                        <label class="rg-label">Matricule fiscal</label>
                        <div class="rg-wi">
                            <i class="ti ti-file-invoice rg-ico"></i>
                            <input class="rg-input" type="text" name="matricule_fiscale" value="{{ old('matricule_fiscale') }}" placeholder="7 chiffres">
                        </div>
                    </div>
                </div>

                <!-- Localisation -->
                <div class="rg-sec"><i class="ti ti-map-pin"></i> Localisation</div>
                <div class="rg-row col3">
                    <div>
                        <label class="rg-label">Gouvernorat</label>
                        <div class="rg-wi">
                            <i class="ti ti-map rg-ico"></i>
                            <select class="rg-select" name="ville" id="villeSelect" onchange="updateRegions()">
                                <option value="">Choisir...</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="rg-label">Région</label>
                        <div class="rg-wi">
                            <i class="ti ti-map-pin rg-ico"></i>
                            <select class="rg-select" name="region" id="regionSelect" onchange="updateLocalites()">
                                <option value="">—</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="rg-label">Localité</label>
                        <div class="rg-wi">
                            <i class="ti ti-map-pin rg-ico"></i>
                            <select class="rg-select" name="localite" id="localiteSelect">
                                <option value="">—</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="rg-row col1">
                    <div>
                        <label class="rg-label">Adresse complète</label>
                        <div class="rg-wi">
                            <i class="ti ti-home rg-ico"></i>
                            <input class="rg-input" type="text" name="adresse" value="{{ old('adresse') }}" placeholder="Rue, numéro, étage...">
                        </div>
                    </div>
                </div>

                <!-- Documents -->
                <div class="rg-sec"><i class="ti ti-id-badge-2"></i> Documents <span style="text-transform:none;letter-spacing:0;font-weight:500;color:#C7D6EA">— optionnel</span></div>
                <div class="up-grid">
                    <div class="up-zone uz-cin-face" id="uz-cin-face">
                        <span class="up-zone-opt">opt.</span>
                        <input type="file" name="cin_face_photo" accept="image/*,.pdf" onchange="handleUpload(this,'uz-cin-face','prev-cin-face')">
                        <div class="up-zone-ico"><i class="ti ti-id-badge"></i></div>
                        <div class="up-zone-lbl">CIN Recto</div>
                        <div class="up-zone-hint">Face avant</div>
                        <div class="up-zone-prev" id="prev-cin-face"></div>
                    </div>
                    <div class="up-zone uz-cin-back" id="uz-cin-back">
                        <span class="up-zone-opt">opt.</span>
                        <input type="file" name="cin_back_photo" accept="image/*,.pdf" onchange="handleUpload(this,'uz-cin-back','prev-cin-back')">
                        <div class="up-zone-ico"><i class="ti ti-id-badge-2"></i></div>
                        <div class="up-zone-lbl">CIN Verso</div>
                        <div class="up-zone-hint">Face arrière</div>
                        <div class="up-zone-prev" id="prev-cin-back"></div>
                    </div>
                    <div class="up-zone uz-patente" id="uz-patente">
                        <span class="up-zone-opt">opt.</span>
                        <input type="file" name="patente_photo" accept="image/*,.pdf" onchange="handleUpload(this,'uz-patente','prev-patente')">
                        <div class="up-zone-ico"><i class="ti ti-certificate"></i></div>
                        <div class="up-zone-lbl">Patente</div>
                        <div class="up-zone-hint">Registre commerce</div>
                        <div class="up-zone-prev" id="prev-patente"></div>
                    </div>
                </div>
                <p style="font-size:11px;font-weight:600;color:#7FA3D1;margin-bottom:4px">
                    <i class="ti ti-info-circle" style="vertical-align:middle"></i>
                    JPG · PNG · WEBP · PDF — Max 5 Mo par fichier
                </p>
                @error('cin_face_photo')<p class="rg-err" style="margin-bottom:5px"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror
                @error('cin_back_photo')<p class="rg-err" style="margin-bottom:5px"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror
                @error('patente_photo')<p class="rg-err" style="margin-bottom:5px"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror

                <!-- Sécurité -->
                <div class="rg-sec"><i class="ti ti-lock"></i> Sécurité</div>
                <div class="rg-row">
                    <div>
                        <label class="rg-label">Mot de passe <span class="req">*</span></label>
                        <div class="rg-wi">
                            <i class="ti ti-lock rg-ico"></i>
                            <input class="rg-input {{ $errors->has('password') ? 'err' : '' }}" type="password" name="password" id="pwInput" placeholder="8 caractères min." required oninput="checkPw(this.value)">
                        </div>
                        <div class="pw-bars">
                            <div class="pw-bar" id="b1"></div>
                            <div class="pw-bar" id="b2"></div>
                            <div class="pw-bar" id="b3"></div>
                            <div class="pw-bar" id="b4"></div>
                        </div>
                        @error('password')<p class="rg-err"><i class="ti ti-alert-circle"></i>{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="rg-label">Confirmer <span class="req">*</span></label>
                        <div class="rg-wi">
                            <i class="ti ti-lock-check rg-ico"></i>
                            <input class="rg-input" type="password" name="password_confirmation" placeholder="Répéter le mot de passe" required>
                        </div>
                    </div>
                </div>

                <label class="rg-terms">
                    <input type="checkbox" required>
                    <span>J'accepte les <a href="#">conditions d'utilisation</a> et la <a href="#">politique de confidentialité</a> de Wassili Route.</span>
                </label>

                <button type="submit" class="rg-submit">
                    <i class="ti ti-user-check"></i>
                    Créer mon compte
                    <span class="or-dot"><i class="ti ti-arrow-right"></i></span>
                </button>
            </form>
        </div>
    </main>
</div>

<script>
const GEO = {
    "Tunis":["Tunis Ville","La Marsa","Carthage","Le Kram","La Goulette","Sidi Bou Said","El Menzah","El Omrane","Bab Souika","Bab Bhar"],
    "Ariana":["Ariana Ville","La Soukra","Raoued","Kalaat El Andalous","Sidi Thabet","Ettadhamen","Mnihla"],
    "Ben Arous":["Ben Arous","Mourouj","Hammam Lif","Hammam Chott","Radès","Mégrine","Mohamedia","Fouchana","Mornag","Bou Mhel"],
    "Manouba":["Manouba","Den Den","Douar Hicher","Oued Ellil","Tebourba","Jedaida","Mornaguia","Borj El Amri"],
    "Nabeul":["Nabeul","Hammamet","Dar Chaabane","Béni Khiar","Korba","Menzel Temime","Kélibia","Soliman","Grombalia","El Haouaria"],
    "Zaghouan":["Zaghouan","Zriba","El Fahs","Bir Mcherga","Nadhour"],
    "Bizerte":["Bizerte","Menzel Bourguiba","Mateur","Ras Jebel","Ghar El Melh","Sejnane","Tinja"],
    "Béja":["Béja","Medjez El Bab","Téboursouk","Testour","Nefza","Amdoun","Goubellat"],
    "Jendouba":["Jendouba","Tabarka","Aïn Draham","Fernana","Bou Salem","Ghardimaou"],
    "Kef":["Le Kef","Dahmani","Tajerouine","Sakiet Sidi Youssef","Nebeur","Kalaat Senan"],
    "Siliana":["Siliana","Bou Arada","Gaâfour","Makthar","Rouhia","Bargou"],
    "Sousse":["Sousse","Hammam Sousse","Akouda","Kalaâ Kebira","Kalaâ Seghira","Msaken","Enfidha","Hergla"],
    "Monastir":["Monastir","Ksar Hellal","Moknine","Jemmal","Sahline","Téboulba","Bekalta","Bembla"],
    "Mahdia":["Mahdia","Ksour Essef","Chebba","El Jem","Bou Merdes"],
    "Sfax":["Sfax","Sakiet Ezzit","Sakiet Eddaier","Chihia","Gremda","Thyna","Agareb","Menzel Chaker","Kerkennah"],
    "Kairouan":["Kairouan","Chebika","Sbikha","Haffouz","Hajeb El Ayoun","Nasrallah"],
    "Kasserine":["Kasserine","Sbeitla","Fériana","Thala","Sbiba","Foussana"],
    "Sidi Bouzid":["Sidi Bouzid","Menzel Bouzaiane","Meknassy","Regueb","Bir El Hafey"],
    "Gabès":["Gabès","Mareth","El Hamma","Métouia","Matmata","Nouvelle Matmata"],
    "Médenine":["Médenine","Djerba Houmt Souk","Djerba Midoun","Djerba Ajim","Zarzis","Ben Gardane"],
    "Tataouine":["Tataouine","Ghomrassen","Remada","Bir Lahmar","Dhehiba"],
    "Gafsa":["Gafsa","Métlaoui","Redeyef","Moularès","El Ksar","Mdhilla"],
    "Tozeur":["Tozeur","Nefta","Degache","Hazoua"],
    "Kébili":["Kébili","Douz","Souk Lahad","El Faouar","Jemna"]
};
(function(){
    var sel = document.getElementById('villeSelect');
    Object.keys(GEO).forEach(function(v){ sel.innerHTML += '<option value="'+v+'">'+v+'</option>'; });
    var oldVille = @json(old('ville',''));
    if(oldVille){ sel.value = oldVille; updateRegions(); }
    var oldReg = @json(old('region',''));
    if(oldReg){ setTimeout(function(){ document.getElementById('regionSelect').value = oldReg; }, 30); }
})();
function updateRegions(){
    var v = document.getElementById('villeSelect').value;
    var r = document.getElementById('regionSelect');
    var l = document.getElementById('localiteSelect');
    r.innerHTML = '<option value="">Choisir...</option>';
    l.innerHTML = '<option value="">—</option>';
    if(v && GEO[v]) GEO[v].forEach(function(reg){ r.innerHTML += '<option value="'+reg+'">'+reg+'</option>'; });
}
function updateLocalites(){
    var reg = document.getElementById('regionSelect').value;
    var l = document.getElementById('localiteSelect');
    l.innerHTML = '<option value="">Choisir...</option>';
    if(reg)['Centre','Nord','Sud','Est','Ouest'].forEach(function(s){ l.innerHTML += '<option value="'+reg+' '+s+'">'+reg+' '+s+'</option>'; });
}
function handleRole(role){
    var isShipper = ['expediteur','shipper'].includes(role);
    document.getElementById('shipperNote').classList.toggle('show', isShipper);
}
function checkPw(v){
    var bars = ['b1','b2','b3','b4'].map(function(id){ return document.getElementById(id); });
    bars.forEach(function(b){ b.style.background = '#f3f4f6'; });
    var s = 0;
    if(v.length >= 8) s++;
    if(/[A-Z]/.test(v)) s++;
    if(/[0-9]/.test(v)) s++;
    if(/[^A-Za-z0-9]/.test(v)) s++;
    var c = ['#ef4444','#f59e0b','#3b82f6','#2C5AA0'];
    for(var i = 0; i < s; i++) bars[i].style.background = c[s-1];
}
function handleUpload(input, zoneId, prevId){
    var zone = document.getElementById(zoneId);
    var prev = document.getElementById(prevId);
    if(input.files && input.files[0]){
        zone.classList.add('has-file');
        prev.textContent = '✓ '+input.files[0].name;
    } else {
        zone.classList.remove('has-file');
        prev.textContent = '';
    }
}
document.querySelectorAll('.up-zone').forEach(function(z){
    z.addEventListener('dragover', function(e){ e.preventDefault(); z.classList.add('dragover'); });
    z.addEventListener('dragleave', function(){ z.classList.remove('dragover'); });
    z.addEventListener('drop', function(){ z.classList.remove('dragover'); });
});
(function(){ var r = document.getElementById('roleSelect'); if(r && r.value) handleRole(r.value); })();
</script>
</body>
</html>
