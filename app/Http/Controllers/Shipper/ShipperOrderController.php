<?php

namespace App\Http\Controllers\Shipper;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Shipper\ShipperPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use RuntimeException;

class ShipperOrderController extends Controller
{
    public function __construct(private readonly ShipperPortalService $portal)
    {
    }

    public function index(Request $request): View
    {
        return view('shipper.orders.index', $this->portal->ordersPageData($request->user(), $request->all()));
    }

    public function pending(Request $request): View
    {
        return view('shipper.orders.index', $this->portal->ordersPageData($request->user(), $request->all(), 'pending'));
    }

    public function toVerify(Request $request): View
    {
        return view('shipper.orders.index', $this->portal->ordersPageData($request->user(), $request->all(), 'to_verify'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateOrderPayload($request);

        try {
            $this->portal->createOrder($request->user(), $validated);
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('shipper.orders.index')
            ->with('success', 'Commande creee avec succes et envoyee a l administration.');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,xlsx,xls', 'max:5120'],
            'form_context' => ['nullable', 'string'],
        ]);

        try {
            $result = $this->portal->importOrders($request->user(), $request->file('file'));
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('shipper.orders.index')
            ->with('success', $this->buildImportSuccessMessage($result));
    }

    public function downloadImportTemplate(): StreamedResponse
    {
        $columns    = $this->portal->importTemplateColumns();
        $headers    = $this->portal->importTemplateHeaders();
        $exampleRow = $this->portal->importTemplateExampleRow();

        // ── Listes de référence ──────────────────────────────────────
        $gouvernorats = [
            'Tunis','Ariana','Ben Arous','Manouba','Nabeul','Zaghouan',
            'Bizerte','Beja','Jendouba','Kef','Siliana','Kairouan',
            'Kasserine','Sidi Bouzid','Sousse','Monastir','Mahdia','Sfax',
            'Gabes','Medenine','Tataouine','Gafsa','Tozeur','Kebili',
        ];

        $allLocalities = [
            'Tunis','La Marsa','Le Bardo','Ariana Ville','La Soukra','Carthage',
            'Sidi Bou Said','Megrine','Ezzahra','La Goulette',
            'Ariana','Ettadhamen','Mnihla','Raoued','Kalaat El Andalous',
            'Sidi Thabet','Sokra','Borj Louzir',
            'Ben Arous','Hammam Lif','Hammam Chott','Bou Mhel El Bassatine',
            'El Mourouj','Mornag','Mohamedia','Fouchana','Medina Jedida','Nouvelle Medina',
            'Manouba','Den Den','Oued Ellil','Tebourba','Douar Hicher',
            'Jedaida','Mornaguia','El Batan','Borj El Amri',
            'Nabeul','Hammamet','Kelibia','Korba','Menzel Temime',
            'Grombalia','Soliman','Bou Argoub','El Haouaria','Takelsa',
            'Zaghouan','Zriba','Nadhour','El Fahs','Bir Mcherga','Saouaf',
            'Bizerte','Menzel Bourguiba','Mateur','Tinja','Ghar El Melh',
            'Ras Jebel','Sejenane','Joumine',
            'Beja','Medjez El Bab','Testour','Teboursouk','Goubellat','Nefza','Amdoun','Thibar',
            'Jendouba','Tabarka','Ain Draham','Fernana','Ghardimao','Bou Salem','Oued Mellegue',
            'Kef','Sakiet Sidi Youssef','Dahmani','Sers','Nebeur','Tajerouine','Kalaat Senan',
            'Siliana','Bou Arada','Maktar','El Krib','Rohia','Kesra',
            'Kairouan','Haffouz','El Oueslatia','Hajeb El Ayoun','Nasrallah','Bou Hajla',
            'Kasserine','Sbeitla','Feriana','Foussana','Hidra','El Ayoun','Majel Bel Abbes',
            'Sidi Bouzid','Meknassy','Regueb','Menzel Bouzaiane','Bir El Hafey','Jelma',
            'Sousse','Hammam Sousse','Kalaa Kebira','Akouda','Msaken','Enfidha','Kondar','Sidi Bou Ali',
            'Monastir','Skanes','Ksar Hellal','Moknine','Jammel','Bembla','Bekalta',
            'Mahdia','Ksour Essef','El Jem','Chebba','Bou Merdes','Souassi','Hbira',
            'Sfax','Sakiet Eddaier','Gremda','El Ain','Menzel Chaker','Skhira','Graiba',
            'Gabes','El Hamma','Mareth','Matmata','Chenini Nahal','Nouvelle Matmata',
            'Medenine','Jerba Houmt Souk','Ben Gardane','Zarzis','Beni Khedache','El Jorf',
            'Tataouine','Ghomrassen','Remada','Dehiba','Bir Lahmar',
            'Gafsa','El Ksar','Metlaoui','Redeyef','Mdhilla','Sened','Belkhir',
            'Tozeur','Nefta','Degache','Hazoua',
            'Kebili','Douz','Souk Lahad','Faouar',
        ];

        $nGov = count($gouvernorats);
        $nLoc = count($allLocalities);

        return response()->streamDownload(function () use ($headers, $exampleRow, $columns, $gouvernorats, $allLocalities, $nGov, $nLoc): void {

            $spreadsheet = new Spreadsheet();
            $spreadsheet->getProperties()
                ->setTitle('Modèle import pickup Wassili Route')
                ->setCreator('Wassili Route');

            // ── Feuille "Listes" (cachée) : référentiels pour dropdowns ──
            $listsSheet = new Worksheet($spreadsheet, 'Listes');
            $spreadsheet->addSheet($listsSheet, 1);

            foreach ($gouvernorats as $i => $gov) {
                $listsSheet->setCellValue('A' . ($i + 1), $gov);
            }
            foreach ($allLocalities as $i => $loc) {
                $listsSheet->setCellValue('B' . ($i + 1), $loc);
            }
            $listsSheet->setCellValue('C1', 'Petit');
            $listsSheet->setCellValue('C2', 'Moyen');
            $listsSheet->setCellValue('C3', 'Grand');
            $listsSheet->setCellValue('D1', 'oui');
            $listsSheet->setCellValue('D2', 'non');

            $listsSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

            // ── Feuille principale ─────────────────────────────────────
            $sheet = $spreadsheet->getSheet(0);
            $sheet->setTitle('Import Colis');

            // En-têtes row 1
            foreach ($headers as $i => $hdr) {
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $isReq = $columns[$i]['required'] ?? false;
                $sheet->setCellValue($col . '1', $hdr . ($isReq ? ' *' : ''));
                $sheet->getColumnDimension($col)->setWidth(20);
            }

            $lastCol = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '2E2161']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '4C3A9E']]],
            ]);
            $sheet->getRowDimension(1)->setRowHeight(28);

            // Ligne exemple row 2
            foreach ($exampleRow as $i => $val) {
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue($col . '2', $val);
            }
            $sheet->getStyle('A2:' . $lastCol . '2')->applyFromArray([
                'font' => ['color' => ['rgb' => '4338CA'], 'italic' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EEF2FF']],
            ]);

            // Ligne d'aide (labels) row 3 — fond gris clair
            foreach ($columns as $i => $col) {
                $colLetter = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue($colLetter . '3', $col['help'] ?? '');
            }
            $sheet->getStyle('A3:' . $lastCol . '3')->applyFromArray([
                'font' => ['color' => ['rgb' => '94A3B8'], 'size' => 9, 'italic' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F8FAFC']],
            ]);

            // Lignes de données vides : zones saisie row 4 à 503
            $sheet->getStyle('A4:' . $lastCol . '503')->applyFromArray([
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFFFFF']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'E2E8F0']]],
            ]);

            // ── Données validation : ville (colonne D = index 3) ──────
            // Les colonnes (0-indexed): 0=nom_client, 1=telephone, 2=telephone_2, 3=ville, 4=localite,
            // 5=adresse, 6=type_de_colis, ..., 15=autoriser_ouverture, 16=fragile, 17=echange

            $villeCol = Coordinate::stringFromColumnIndex(4);   // D
            $locCol   = Coordinate::stringFromColumnIndex(5);   // E
            $typeCol  = Coordinate::stringFromColumnIndex(7);   // G
            $ouCol    = Coordinate::stringFromColumnIndex(16);  // P
            $fragCol  = Coordinate::stringFromColumnIndex(17);  // Q
            $exchCol  = Coordinate::stringFromColumnIndex(18);  // R

            // Ville → gouvernorat dropdown
            $vd = new DataValidation();
            $vd->setType(DataValidation::TYPE_LIST);
            $vd->setErrorStyle(DataValidation::STYLE_STOP);
            $vd->setAllowBlank(false);
            $vd->setShowDropDown(true);
            $vd->setShowInputMessage(true);
            $vd->setPromptTitle('Gouvernorat');
            $vd->setPrompt('Sélectionnez un gouvernorat dans la liste.');
            $vd->setShowErrorMessage(true);
            $vd->setErrorTitle('Gouvernorat invalide');
            $vd->setError('Veuillez choisir un gouvernorat valide dans la liste déroulante.');
            $vd->setFormula1('Listes!$A$1:$A$' . $nGov);
            $vd->setSqref($villeCol . '4:' . $villeCol . '503');
            $sheet->setDataValidation($villeCol . '4:' . $villeCol . '503', $vd);

            // Localité → localité dropdown
            $ld = new DataValidation();
            $ld->setType(DataValidation::TYPE_LIST);
            $ld->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $ld->setAllowBlank(true);
            $ld->setShowDropDown(true);
            $ld->setShowInputMessage(true);
            $ld->setPromptTitle('Localité / Zone');
            $ld->setPrompt('Sélectionnez une localité ou tapez librement.');
            $ld->setShowErrorMessage(false);
            $ld->setFormula1('Listes!$B$1:$B$' . $nLoc);
            $ld->setSqref($locCol . '4:' . $locCol . '503');
            $sheet->setDataValidation($locCol . '4:' . $locCol . '503', $ld);

            // Type de colis → dropdown
            $td = new DataValidation();
            $td->setType(DataValidation::TYPE_LIST);
            $td->setErrorStyle(DataValidation::STYLE_STOP);
            $td->setAllowBlank(false);
            $td->setShowDropDown(true);
            $td->setShowInputMessage(true);
            $td->setPromptTitle('Type de colis');
            $td->setPrompt('Sélectionnez : Petit, Moyen ou Grand');
            $td->setShowErrorMessage(true);
            $td->setErrorTitle('Type invalide');
            $td->setError('Valeurs acceptées : Petit, Moyen, Grand');
            $td->setFormula1('Listes!$C$1:$C$3');
            $td->setSqref($typeCol . '4:' . $typeCol . '503');
            $sheet->setDataValidation($typeCol . '4:' . $typeCol . '503', $td);

            // Oui/Non → dropdowns pour autoriser_ouverture, fragile, echange
            foreach ([$ouCol, $fragCol, $exchCol] as $yn) {
                $yd = new DataValidation();
                $yd->setType(DataValidation::TYPE_LIST);
                $yd->setErrorStyle(DataValidation::STYLE_INFORMATION);
                $yd->setAllowBlank(true);
                $yd->setShowDropDown(true);
                $yd->setShowErrorMessage(false);
                $yd->setFormula1('Listes!$D$1:$D$2');
                $yd->setSqref($yn . '4:' . $yn . '503');
                $sheet->setDataValidation($yn . '4:' . $yn . '503', $yd);
            }

            // Mise en avant des colonnes requises (fond légèrement orangé)
            foreach ($columns as $i => $col) {
                if ($col['required'] ?? false) {
                    $c = Coordinate::stringFromColumnIndex($i + 1);
                    $sheet->getStyle($c . '1')->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EA580C']],
                    ]);
                }
            }

            $sheet->freezePane('A4');
            $sheet->setAutoFilter('A1:' . $lastCol . '1');

            $spreadsheet->setActiveSheetIndex(0);

            $writer = new XlsxWriter($spreadsheet);
            $writer->save('php://output');

        }, sprintf('modele-import-pickup-%s.xlsx', now()->format('Y-m-d')), [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="modele-import-pickup-' . now()->format('Y-m-d') . '.xlsx"',
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $this->portal->assertOwnsOrder($request->user(), $order);
        $validated = $this->validatePriceUpdatePayload($request);

        try {
            $this->portal->updateOrder($request->user(), $order, $validated);
        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('shipper.orders.index', ['open_order' => $order->id])
            ->with('success', 'Montant mis a jour avec succes.');
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        $this->portal->assertOwnsOrder($request->user(), $order);

        try {
            $deleted = $this->portal->deleteOrder($request->user(), $order);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('shipper.orders.index')
            ->with('success', "Commande {$deleted['label']} ({$deleted['client']}) supprimee avec succes.");
    }

    private function validateOrderPayload(Request $request, ?Order $order = null): array
    {
        return $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'city' => ['required', 'string', Rule::in($this->portal->cityOptions())],
            'locality' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['required', 'integer', 'min:1'],
            'total' => ['required', 'numeric', 'min:0'],
            'package_count' => ['required', 'integer', 'min:1'],
            'items_count' => ['nullable', 'integer', 'min:1'],
            'content' => ['required', 'string', 'max:2000'],
            'package_type' => ['required', 'string', Rule::in($this->portal->packageTypeOptions())],
            'internal_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'private_note' => ['nullable', 'string', 'max:2000'],
            'external_barcode' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('orders', 'external_barcode')->ignore($order?->id),
            ],
            'allow_open' => ['nullable', 'boolean'],
            'fragile' => ['nullable', 'boolean'],
            'free_delivery' => ['nullable', 'boolean'],
            'multi_package' => ['nullable', 'boolean'],
        ]);
    }

    private function validatePriceUpdatePayload(Request $request): array
    {
        return $request->validate([
            'total' => ['required', 'numeric', 'min:0'],
        ]);
    }

    private function buildImportSuccessMessage(array $result): string
    {
        $message = sprintf(
            '%d commande(s) importee(s) avec succes.',
            (int) ($result['created_count'] ?? 0)
        );

        $skippedCount = (int) ($result['skipped_count'] ?? 0);

        if ($skippedCount <= 0) {
            return $message;
        }

        $rows = [];
        foreach (array_slice($result['skipped'] ?? [], 0, 5) as $item) {
            $row = (string) ($item['row'] ?? '');
            if ($row !== '') {
                $rows[] = $row;
            }
        }

        $message .= sprintf(' %d ligne(s) ignoree(s)', $skippedCount);

        if ($rows !== []) {
            $message .= ' : ' . implode(', ', $rows);

            if ($skippedCount > count($rows)) {
                $message .= '...';
            }
        }

        return $message . '.';
    }
}
