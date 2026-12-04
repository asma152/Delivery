@php
    $mode = $mode ?? 'create';
    $order = $order ?? null;
    $showAdminFields = $showAdminFields ?? false;
    $showQuantityFields = $showQuantityFields ?? false;

    $tunisiaLocalities = [
        'Tunis' => ['Bab Bhar', 'Bab Souika', 'Carthage', 'Cite El Khadra', 'El Kabaria', 'El Menzah', 'El Omrane', 'El Omrane Superieur', 'El Ouardia', 'Ettahrir', 'Ezzouhour', 'Hrairia', 'La Goulette', 'La Marsa', 'Le Bardo', 'Le Kram', 'Medina', 'Sidi El Bechir', 'Sidi Hassine', 'Sijoumi'],
        'Ariana' => ['Ariana Ville', 'Ettadhamen', 'Kalaat Landalous', 'La Soukra', 'Mnihla', 'Raoued', 'Sidi Thabet'],
        'Ben Arous' => ['Ben Arous', 'Bou Mhel El Bassatine', 'El Mourouj', 'Ezzahra', 'Fouchana', 'Hammam Chott', 'Hammam Lif', 'Megrine', 'Mohamedia', 'Mornag', 'Nouvelle Medina', 'Rades'],
        'Manouba' => ['Borj El Amri', 'Djedeida', 'Douar Hicher', 'El Battan', 'Mannouba', 'Mornaguia', 'Oued Ellil', 'Tebourba'],
        'Nabeul' => ['Beni Khalled', 'Beni Khiar', 'Bou Argoub', 'Dar Chaabane El Fehri', 'El Haouaria', 'El Mida', 'Grombalia', 'Hammam Ghezaz', 'Hammamet', 'Kelibia', 'Korba', 'Menzel Bouzelfa', 'Menzel Temime', 'Nabeul', 'Soliman', 'Takelsa'],
        'Zaghouan' => ['Bir Mcherga', 'El Fahs', 'Nadhour', 'Saouaf', 'Zaghouan', 'Zriba'],
        'Bizerte' => ['Bizerte Nord', 'Bizerte Sud', 'Djoumine', 'El Alia', 'Ghar El Melh', 'Ghezala', 'Joumine', 'Mateur', 'Menzel Bourguiba', 'Menzel Jemil', 'Ras Jebel', 'Sejnane', 'Tinja', 'Utique', 'Zarzouna'],
        'Beja' => ['Amdoun', 'Beja Nord', 'Beja Sud', 'Goubellat', 'Medjez El Bab', 'Nefza', 'Teboursouk', 'Testour', 'Thibar'],
        'Jendouba' => ['Ain Draham', 'Balta Bou Aouane', 'Bousalem', 'Fernana', 'Ghardimaou', 'Jendouba', 'Jendouba Nord', 'Oued Mliz', 'Tabarka'],
        'Kef' => ['Dahmani', 'Es Sers', 'Jerissa', 'Kalaa Khasba', 'Kalaat Senan', 'Kef Est', 'Kef Ouest', 'Ksour', 'Nebeur', 'Sakiet Sidi Youssef', 'Tajerouine'],
        'Siliana' => ['Bargou', 'Bouarada', 'El Aroussa', 'Gaafour', 'Kesra', 'Makthar', 'Rouhia', 'Sidi Bou Rouis', 'Siliana Nord', 'Siliana Sud'],
        'Sousse' => ['Akouda', 'Bouficha', 'Enfidha', 'Hammam Sousse', 'Hergla', 'Kalaa Kebira', 'Kalaa Sghira', 'Kondar', 'Msaken', 'Sidi Bou Ali', 'Sidi El Heni', 'Sousse Jawhara', 'Sousse Medina', 'Sousse Riadh', 'Sousse Sidi Abdelhamid'],
        'Monastir' => ['Bekalta', 'Bembla', 'Beni Hassen', 'Jemmal', 'Ksar Hellal', 'Ksibet El Mediouni', 'Moknine', 'Monastir', 'Ouerdanine', 'Sahline', 'Sayada Lamta Bou Hajar', 'Teboulba', 'Zeramdine'],
        'Mahdia' => ['Bou Merdes', 'Chorbane', 'El Jem', 'Essouassi', 'Hebira', 'Ksour Essef', 'Mahdia', 'Melloulech', 'Ouled Chamekh', 'Sidi Alouane'],
        'Sfax' => ['Agareb', 'Bir Ali Ben Khelifa', 'El Amra', 'El Hencha', 'Ghraiba', 'Jebiniana', 'Kerkennah', 'Mahres', 'Menzel Chaker', 'Sakiet Eddaier', 'Sakiet Ezzit', 'Sfax Est', 'Sfax Sud', 'Sfax Ville', 'Skhira', 'Thyna'],
        'Kairouan' => ['Bouhajla', 'Chebika', 'Chrarda', 'El Alaa', 'Haffouz', 'Hajeb El Ayoun', 'Kairouan Nord', 'Kairouan Sud', 'Nasrallah', 'Oueslatia', 'Sbikha'],
        'Kasserine' => ['El Ayoun', 'Ezzouhour', 'Feriana', 'Foussana', 'Haidra', 'Hassi El Ferid', 'Jediliane', 'Kasserine Nord', 'Kasserine Sud', 'Majel Bel Abbes', 'Sbeitla', 'Sbiba', 'Thala'],
        'Sidi Bouzid' => ['Bir El Hfay', 'Cebbala Ouled Asker', 'Jelma', 'Meknassy', 'Menzel Bouzaiene', 'Mezzouna', 'Ouled Haffouz', 'Regueb', 'Sidi Ali Ben Aoun', 'Sidi Bouzid Est', 'Sidi Bouzid Ouest', 'Souk Jedid'],
        'Gabes' => ['El Hamma', 'Gabes Medina', 'Gabes Ouest', 'Gabes Sud', 'Ghannouch', 'Mareth', 'Matmata', 'Menzel Habib', 'Metouia', 'Nouvelle Matmata'],
        'Medenine' => ['Ben Gardane', 'Beni Khedache', 'Djerba Ajim', 'Djerba Houmt Souk', 'Djerba Midoun', 'Medenine Nord', 'Medenine Sud', 'Sidi Makhlouf', 'Zarzis'],
        'Tataouine' => ['Bir Lahmar', 'Dhehiba', 'Ghomrassen', 'Remada', 'Smar', 'Tataouine Nord', 'Tataouine Sud'],
        'Gafsa' => ['Belkhir', 'El Guettar', 'El Ksar', 'Gafsa Nord', 'Gafsa Sud', 'Mdhilla', 'Metlaoui', 'Moulares', 'Redeyef', 'Sened', 'Sidi Aich'],
        'Tozeur' => ['Degache', 'Hazoua', 'Nefta', 'Tameghza', 'Tozeur'],
        'Kebili' => ['Douz Nord', 'Douz Sud', 'Faouar', 'Kebili Nord', 'Kebili Sud', 'Souk Lahad'],
    ];

    $packagePriceByType = ['Petit' => 7, 'Moyen' => 10, 'Grand' => 12];
@endphp

@if($mode === 'price_only')
    <section class="orders-card">
        <h4>Montant modifiable</h4>
        <div class="orders-field">
            <label for="{{ $prefix }}total">Montant COD (DT) *</label>
            <input
                class="orders-input"
                id="{{ $prefix }}total"
                type="number"
                step="0.01"
                min="0"
                name="total"
                value="{{ old('total', data_get($order, 'total', 0)) }}"
                required
            >
        </div>
        <div class="orders-field">
            <label>Restriction</label>
            <div class="orders-check-card">
                Seul le prix peut etre modifie apres creation.
                <div>Le reste de la commande reste verrouille et toute modification de prix notifie automatiquement l administration.</div>
            </div>
        </div>
    </section>
@else
    <section class="orders-card">
        <h4>Echange</h4>
        <label class="orders-check-card">
            <input
                type="checkbox"
                id="{{ $prefix }}is_exchange"
                name="is_exchange"
                value="1"
                @checked(old('is_exchange', data_get($order, 'is_exchange')))
            >
            Echange
            <div>Si le numero telephone existe deja, les donnees client et commande se remplissent automatiquement.</div>
        </label>
    </section>

    <div class="orders-grid two">
        <section class="orders-card">
            <h4>Client & livraison</h4>
            <div class="orders-grid two">
                <div class="orders-field">
                    <label for="{{ $prefix }}client_name">Nom client *</label>
                    <input
                        class="orders-input"
                        id="{{ $prefix }}client_name"
                        name="client_name"
                        value="{{ old('client_name', data_get($order, 'client_name')) }}"
                        required
                    >
                </div>
                <div class="orders-field">
                    <label for="{{ $prefix }}phone">Telephone *</label>
                    <input
                        class="orders-input"
                        id="{{ $prefix }}phone"
                        name="phone"
                        value="{{ old('phone', data_get($order, 'phone')) }}"
                        required
                    >
                </div>
            </div>
            <div class="orders-grid two">
                <div class="orders-field">
                    <label for="{{ $prefix }}city">Gouvernorat *</label>
                    <select class="orders-select js-governorate" id="{{ $prefix }}city" name="city" data-prefix="{{ $prefix }}" required>
                        <option value="">Selectionner</option>
                        @foreach(array_keys($tunisiaLocalities) as $governorate)
                            <option value="{{ $governorate }}" @selected(old('city', data_get($order, 'city')) === $governorate)>{{ $governorate }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="orders-field">
                    <label for="{{ $prefix }}locality">Ville / zone *</label>
                    <select
                        class="orders-select js-locality"
                        id="{{ $prefix }}locality"
                        name="locality"
                        data-old="{{ old('locality', data_get($order, 'locality')) }}"
                    >
                        <option value="">Selectionner le gouvernorat d'abord</option>
                    </select>
                </div>
            </div>
            <div class="orders-field">
                <label for="{{ $prefix }}address">Adresse complete</label>
                <textarea class="orders-textarea" id="{{ $prefix }}address" name="address" placeholder="Rue, quartier, indication livreur">{{ old('address', data_get($order, 'address')) }}</textarea>
            </div>
        </section>

        <section class="orders-card package-amount-card">
            <h4>Colis & montant</h4>
            <div class="orders-grid three package-amount-grid">
                <div class="orders-field">
                    <label for="{{ $prefix }}package_type">Type colis *</label>
                    <select class="orders-select js-package-type" id="{{ $prefix }}package_type" name="package_type" data-prefix="{{ $prefix }}" required>
                        <option value="">Selectionner</option>
                        @foreach($packagePriceByType as $packageType => $defaultPrice)
                            <option
                                value="{{ $packageType }}"
                                data-price="{{ $defaultPrice }}"
                                @selected(old('package_type', data_get($order, 'package_type')) === $packageType)
                            >
                                {{ $packageType }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="orders-field">
                    <label for="{{ $prefix }}package_price">Prix colis (DT) *</label>
                    <input
                        class="orders-input"
                        id="{{ $prefix }}package_price"
                        type="number"
                        step="0.01"
                        min="0"
                        name="package_price"
                        value="{{ old('package_price', data_get($order, 'package_price')) }}"
                        placeholder="Ex: 7, 10, 12"
                        required
                    >
                </div>
                <div class="orders-field">
                    <label for="{{ $prefix }}total">Montant COD (DT) *</label>
                    <input
                        class="orders-input"
                        id="{{ $prefix }}total"
                        type="number"
                        step="0.01"
                        min="0"
                        name="total"
                        value="{{ old('total', data_get($order, 'total', 0)) }}"
                        required
                    >
                </div>
            </div>

            @if($showQuantityFields)
                <div class="orders-grid three package-amount-grid">
                    <div class="orders-field">
                        <label for="{{ $prefix }}quantity">Quantite *</label>
                        <input
                            class="orders-input"
                            id="{{ $prefix }}quantity"
                            type="number"
                            min="1"
                            name="quantity"
                            value="{{ old('quantity', data_get($order, 'quantity', 1)) }}"
                            required
                        >
                    </div>
                    <div class="orders-field">
                        <label for="{{ $prefix }}package_count">Nombre de colis *</label>
                        <input
                            class="orders-input"
                            id="{{ $prefix }}package_count"
                            type="number"
                            min="1"
                            name="package_count"
                            value="{{ old('package_count', data_get($order, 'package_count', 1)) }}"
                            required
                        >
                    </div>
                    <div class="orders-field">
                        <label for="{{ $prefix }}items_count">Nombre d'articles</label>
                        <input
                            class="orders-input"
                            id="{{ $prefix }}items_count"
                            type="number"
                            min="1"
                            name="items_count"
                            value="{{ old('items_count', data_get($order, 'items_count', 1)) }}"
                        >
                    </div>
                </div>
            @else
                <input type="hidden" id="{{ $prefix }}quantity" name="quantity" value="{{ old('quantity', data_get($order, 'quantity', 1)) }}">
                <input type="hidden" id="{{ $prefix }}package_count" name="package_count" value="{{ old('package_count', data_get($order, 'package_count', 1)) }}">
                <input type="hidden" id="{{ $prefix }}items_count" name="items_count" value="{{ old('items_count', data_get($order, 'items_count', 1)) }}">
            @endif
        </section>
    </div>

    <section class="orders-card">
        <h4>Details operationnels</h4>
        <div class="orders-grid two">
            <div class="orders-field">
                <label for="{{ $prefix }}content">Contenu du colis *</label>
                <textarea class="orders-textarea" id="{{ $prefix }}content" name="content" required placeholder="Ex: vetements, accessoires, cosmetique...">{{ old('content', data_get($order, 'content')) }}</textarea>
            </div>
            <div class="orders-field">
                <label for="{{ $prefix }}private_note">Note privee</label>
                <textarea class="orders-textarea" id="{{ $prefix }}private_note" name="private_note" placeholder="Note interne optionnelle">{{ old('private_note', data_get($order, 'private_note')) }}</textarea>
            </div>
        </div>

        @if($showAdminFields)
            <div class="orders-grid two">
                <div class="orders-field">
                    <label for="{{ $prefix }}internal_reference">Reference interne</label>
                    <input
                        class="orders-input"
                        id="{{ $prefix }}internal_reference"
                        name="internal_reference"
                        value="{{ old('internal_reference', data_get($order, 'internal_reference')) }}"
                        placeholder="Optionnel"
                    >
                </div>
                <div class="orders-field">
                    <label for="{{ $prefix }}external_barcode">Code-barres externe</label>
                    <input
                        class="orders-input"
                        id="{{ $prefix }}external_barcode"
                        name="external_barcode"
                        value="{{ old('external_barcode', data_get($order, 'external_barcode')) }}"
                        placeholder="Scanner ou saisir un code externe"
                    >
                </div>
            </div>
            <div class="orders-field">
                <label for="{{ $prefix }}notes">Instructions de livraison</label>
                <textarea class="orders-textarea" id="{{ $prefix }}notes" name="notes" placeholder="Instructions de livraison, etage, horaire, repere, remarque utile...">{{ old('notes', data_get($order, 'notes')) }}</textarea>
            </div>
        @endif

        <div class="orders-switch-row">
            <label class="orders-check-card">
                <input type="checkbox" id="{{ $prefix }}allow_open" name="allow_open" value="1" @checked(old('allow_open', data_get($order, 'allow_open')))>
                Ouverture colis
                <div>Afficher Oui / Non sur les impressions de livraison.</div>
            </label>
            <label class="orders-check-card">
                <input type="checkbox" id="{{ $prefix }}fragile" name="fragile" value="1" @checked(old('fragile', data_get($order, 'fragile')))>
                Fragile
                <div>Ajoute le marquage FRAGILE sur la fiche.</div>
            </label>
            @if($showAdminFields)
                <label class="orders-check-card">
                    <input type="checkbox" id="{{ $prefix }}free_delivery" name="free_delivery" value="1" @checked(old('free_delivery', data_get($order, 'free_delivery')))>
                    Livraison gratuite
                    <div>Commande marquee comme livraison offerte.</div>
                </label>
            @endif
        </div>
    </section>

    <script>
        window.tunisiaLocalities = @json($tunisiaLocalities);
    </script>
@endif
