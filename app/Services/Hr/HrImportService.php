<?php

namespace App\Services\Hr;

use App\Models\HrPayrollAdjustment;
use App\Models\HrPayrollProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrImportService
{
    private array $adjustmentTypes = [
        'loan'      => 'Prêt',
        'advance'   => 'Avance',
        'penalty'   => 'Pénalité',
        'shortage'  => 'Manque / Caisse',
        'bonus'     => 'Prime',
        'allowance' => 'Indemnité',
        'overtime'  => 'Heures supplémentaires',
        'lateness'  => 'Retard',
    ];

    private array $paymentModes = [
        'virement' => 'Virement bancaire',
        'especes'  => 'Espèces',
        'cheque'   => 'Chèque',
        'wallet'   => 'Wallet / Mobile',
    ];

    /* ──────────────────────────────────────────────
       TEMPLATE — Mouvements de paie
    ────────────────────────────────────────────── */

    public function streamAdjustmentsTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setTitle('Modèle mouvements de paie Wassili Route')
            ->setCreator('Wassili Route RH');

        /* ── Feuille principale ── */
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Mouvements');

        // En-têtes
        $headers = [
            'A' => 'Email employé *',
            'B' => 'Type *',
            'C' => 'Libellé *',
            'D' => 'Montant DT *',
            'E' => 'Mensualité DT',
            'F' => 'Date effet (jj/mm/aaaa) *',
            'G' => 'Description / notes',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}1", $label);
        }

        // Style en-tête
        $sheet->getStyle('A1:G1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '2E2161']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Lignes d'exemple
        $examples = [
            ['kamal@wassiliroute.example',    'advance',   'Avance salaire juin 2026',       500.00, 250.00, now()->format('d/m/Y'), 'Accordée sur demande orale'],
            ['livreur@wassiliroute.example',  'bonus',     'Prime performance juin 2026',    200.00, '',     now()->format('d/m/Y'), 'Dépassement objectif +20%'],
            ['gafsa@wassiliroute.example',    'penalty',   'Pénalité manque caisse 02/06',    50.00, '',     now()->format('d/m/Y'), 'Dépôt DEP005'],
            ['dali@wassiliroute.example',     'loan',      'Prêt personnel 3 mois',          900.00, 300.00, now()->format('d/m/Y'), 'Remboursement mensuel 300 DT'],
            ['admin@wassiliroute.example',    'allowance', 'Indemnité déplacement juin',     150.00, '',     now()->format('d/m/Y'), ''],
        ];

        foreach ($examples as $row => $data) {
            $rowNum = $row + 2;
            $cols   = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
            foreach ($data as $i => $value) {
                $sheet->setCellValue("{$cols[$i]}{$rowNum}", $value);
            }
            $bg = $row % 2 === 0 ? 'F8F6FF' : 'FFFFFF';
            $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bg);
        }

        // Format montant
        $sheet->getStyle('D2:E100')->getNumberFormat()->setFormatCode('#,##0.00');

        // Largeurs colonnes
        $widths = ['A' => 28, 'B' => 15, 'C' => 36, 'D' => 14, 'E' => 14, 'F' => 22, 'G' => 40];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Bordures données
        $sheet->getStyle('A1:G100')->getBorders()->getOutline()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E9F0');

        /* ── Feuille types valides ── */
        $infoSheet = new Worksheet($spreadsheet, 'Types & Règles');
        $spreadsheet->addSheet($infoSheet);
        $spreadsheet->setActiveSheetIndexByName('Mouvements');

        $infoSheet->setCellValue('A1', 'Types de mouvements valides')->getStyle('A1')
            ->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('2E2161');
        $infoSheet->setCellValue('B1', 'Libellé affiché');
        $infoSheet->getStyle('A1:B1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EDE9FF');

        $row = 2;
        foreach ($this->adjustmentTypes as $key => $label) {
            $infoSheet->setCellValue("A{$row}", $key);
            $infoSheet->setCellValue("B{$row}", $label);
            $row++;
        }

        $infoSheet->setCellValue('A12', 'RÈGLES IMPORTANTES')->getStyle('A12')
            ->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('EF4444');
        $rules = [
            '• La colonne "Email employé" doit correspondre exactement à l\'email dans le système.',
            '• Le type doit être l\'une des valeurs de la liste ci-dessus (colonne A).',
            '• Le montant doit être positif (> 0).',
            '• La mensualité est facultative — si vide, le mouvement est soldé en une fois.',
            '• La mensualité ne peut pas dépasser le montant total.',
            '• La date doit être au format jj/mm/aaaa (ex: 06/06/2026).',
            '• Les lignes vides sont ignorées automatiquement.',
        ];
        foreach ($rules as $i => $rule) {
            $infoSheet->setCellValue('A' . (13 + $i), $rule);
        }

        $infoSheet->getColumnDimension('A')->setWidth(65);
        $infoSheet->getColumnDimension('B')->setWidth(30);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);
            $writer->save('php://output');
        }, 'modele_mouvements_paie_izo.xlsx', [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="modele_mouvements_paie_izo.xlsx"',
        ]);
    }

    /* ──────────────────────────────────────────────
       IMPORT — Mouvements de paie
    ────────────────────────────────────────────── */

    public function importAdjustments(UploadedFile $file, string $periodMonth): array
    {
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = $sheet->toArray(null, true, true, true);

        $imported = 0;
        $errors   = [];
        $skipped  = 0;

        $defaultDate = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->toDateString();

        foreach ($rows as $rowNum => $row) {
            if ($rowNum === 1) {
                continue; // skip header
            }

            $email   = trim((string) ($row['A'] ?? ''));
            $type    = trim(strtolower((string) ($row['B'] ?? '')));
            $label   = trim((string) ($row['C'] ?? ''));
            $amount  = (float) str_replace(',', '.', str_replace(' ', '', (string) ($row['D'] ?? 0)));
            $monthly = filled($row['E']) ? (float) str_replace(',', '.', str_replace(' ', '', (string) $row['E'])) : null;
            $dateRaw = trim((string) ($row['F'] ?? ''));
            $desc    = trim((string) ($row['G'] ?? ''));

            // Skip vraiment vides
            if ($email === '' && $type === '' && $label === '') {
                $skipped++;
                continue;
            }

            // Validations
            if ($email === '') {
                $errors[] = ['row' => $rowNum, 'msg' => 'Email employé manquant'];
                continue;
            }
            if (!array_key_exists($type, $this->adjustmentTypes)) {
                $errors[] = ['row' => $rowNum, 'msg' => "Type « {$type} » invalide. Valides: " . implode(', ', array_keys($this->adjustmentTypes))];
                continue;
            }
            if ($label === '') {
                $errors[] = ['row' => $rowNum, 'msg' => 'Libellé manquant'];
                continue;
            }
            if ($amount <= 0) {
                $errors[] = ['row' => $rowNum, 'msg' => "Montant invalide ($amount) — doit être positif"];
                continue;
            }
            if ($monthly !== null && $monthly > $amount) {
                $errors[] = ['row' => $rowNum, 'msg' => "Mensualité ($monthly) supérieure au montant ($amount)"];
                continue;
            }

            // Parse date
            $date = $this->parseDate($dateRaw, $defaultDate);

            // Trouver l'employé
            $employee = User::where('email', $email)->first()
                ?? User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();

            if (!$employee) {
                $errors[] = ['row' => $rowNum, 'msg' => "Employé introuvable : « {$email} »"];
                continue;
            }

            // Créer le mouvement
            HrPayrollAdjustment::create([
                'user_id'          => $employee->id,
                'type'             => $type,
                'label'            => $label,
                'description'      => $desc ?: null,
                'amount'           => $amount,
                'remaining_amount' => $amount,
                'monthly_deduction'=> $monthly,
                'status'           => 'open',
                'effective_date'   => $date,
                'created_by'       => auth()->id(),
                'approved_by'      => auth()->id(),
                'approved_at'      => now(),
                'notes'            => null,
            ]);

            $imported++;
        }

        return [
            'imported' => $imported,
            'errors'   => $errors,
            'skipped'  => $skipped,
            'total'    => count($rows) - 1,
        ];
    }

    /* ──────────────────────────────────────────────
       TEMPLATE — Profils salaires
    ────────────────────────────────────────────── */

    public function streamProfilesTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setTitle('Modèle profils salaires Wassili Route')
            ->setCreator('Wassili Route RH');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Profils salaires');

        $headers = [
            'A' => 'Email employé *',
            'B' => 'Salaire base DT *',
            'C' => 'Net référence DT',
            'D' => 'Transport DT',
            'E' => 'Prime présence DT',
            'F' => 'Panier repas DT',
            'G' => 'Téléphone DT',
            'H' => 'Perf. bonus DT',
            'I' => 'Taux livraison DT/colis',
            'J' => 'Objectif (colis/mois)',
            'K' => 'Prime objectif DT',
            'L' => 'Pénalité retour (%)',
            'M' => 'Accrual congé (j/mois)',
            'N' => 'Mode paiement',
            'O' => 'Banque',
            'P' => 'RIB',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}1", $label);
        }

        $sheet->getStyle('A1:P1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '2E2161']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(40);

        // Exemples
        $examples = [
            ['kamal@wassiliroute.example',    1200, 1000, 150, 50, 30, 0,   0, 2.5, 200, 150, 0.5, 1.75, 'virement', 'BNA',    'TN12345'],
            ['livreur@wassiliroute.example',  800,  700,  100, 50, 30, 0,   0, 3.0, 250, 200, 0.5, 1.75, 'especes',  '',       ''],
            ['gafsa@wassiliroute.example',    1500, 1300, 150, 75, 0,  50,  0, 0,   0,   0,   0,   1.75, 'virement', 'BIAT',   'TN67890'],
        ];

        foreach ($examples as $i => $data) {
            $rowNum = $i + 2;
            $cols = range('A', 'P');
            foreach ($data as $j => $val) {
                $sheet->setCellValue("{$cols[$j]}{$rowNum}", $val);
            }
            $bg = $i % 2 === 0 ? 'F8F6FF' : 'FFFFFF';
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bg);
        }

        // Formats numériques
        foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'K'] as $col) {
            $sheet->getStyle("{$col}2:{$col}100")->getNumberFormat()->setFormatCode('#,##0.00');
        }

        // Largeurs
        foreach (range('A', 'P') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('A')->setWidth(28);

        /* ── Feuille modes paiement ── */
        $infoSheet = new Worksheet($spreadsheet, 'Modes & Règles');
        $spreadsheet->addSheet($infoSheet);
        $spreadsheet->setActiveSheetIndexByName('Profils salaires');

        $infoSheet->setCellValue('A1', 'Modes de paiement valides');
        $infoSheet->getStyle('A1')->getFont()->setBold(true)->setSize(11);
        $r = 2;
        foreach ($this->paymentModes as $k => $v) {
            $infoSheet->setCellValue("A{$r}", $k);
            $infoSheet->setCellValue("B{$r}", $v);
            $r++;
        }
        $infoSheet->setCellValue('A8', 'RÈGLES')->getStyle('A8')->getFont()->setBold(true)->getColor()->setRGB('EF4444');
        $rules = [
            '• Les profils existants seront mis à jour (UPSERT).',
            '• Un profil inexistant sera créé automatiquement.',
            '• Les colonnes facultatives peuvent rester vides (valeur = 0).',
            '• Le mode paiement doit être : virement | especes | cheque | wallet.',
            '• Accrual congé par défaut : 1,75 j/mois (21 j/an).',
        ];
        foreach ($rules as $i => $rule) {
            $infoSheet->setCellValue('A' . (9 + $i), $rule);
        }
        $infoSheet->getColumnDimension('A')->setWidth(70);
        $infoSheet->getColumnDimension('B')->setWidth(25);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new XlsxWriter($spreadsheet);
            $writer->save('php://output');
        }, 'modele_profils_salaires_izo.xlsx', [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="modele_profils_salaires_izo.xlsx"',
        ]);
    }

    /* ──────────────────────────────────────────────
       IMPORT — Profils salaires
    ────────────────────────────────────────────── */

    public function importProfiles(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = $sheet->toArray(null, true, true, true);

        $imported = 0;
        $updated  = 0;
        $errors   = [];
        $skipped  = 0;

        foreach ($rows as $rowNum => $row) {
            if ($rowNum === 1) {
                continue;
            }

            $email = trim((string) ($row['A'] ?? ''));

            if ($email === '') {
                $skipped++;
                continue;
            }

            $employee = User::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();

            if (!$employee) {
                $errors[] = ['row' => $rowNum, 'msg' => "Employé introuvable : « {$email} »"];
                continue;
            }

            $num = fn(string $col) => (float) str_replace(',', '.', str_replace(' ', '', (string) ($row[$col] ?? 0)));
            $int = fn(string $col) => (int) ($row[$col] ?? 0);
            $str = fn(string $col) => trim((string) ($row[$col] ?? ''));

            $baseSalary = $num('B');
            if ($baseSalary < 0) {
                $errors[] = ['row' => $rowNum, 'msg' => "Salaire de base invalide pour {$email}"];
                continue;
            }

            $paymentMode = $str('N') ?: 'virement';
            if (!array_key_exists($paymentMode, $this->paymentModes)) {
                $paymentMode = 'virement';
            }

            DB::transaction(function () use ($employee, $num, $int, $str, $paymentMode, $baseSalary, &$imported, &$updated) {
                $exists = HrPayrollProfile::where('user_id', $employee->id)->exists();

                HrPayrollProfile::updateOrCreate(
                    ['user_id' => $employee->id],
                    [
                        'base_salary'               => $baseSalary,
                        'transport_allowance'        => $num('D'),
                        'attendance_bonus'           => $num('E'),
                        'meal_allowance'             => $num('F'),
                        'phone_allowance'            => $num('G'),
                        'performance_bonus'          => $num('H'),
                        'delivery_rate'              => $num('I'),
                        'delivery_target'            => $int('J'),
                        'target_bonus'               => $num('K'),
                        'return_penalty_rate'        => $num('L'),
                        'monthly_leave_accrual_rate' => $num('M') ?: 1.75,
                        'payment_mode'               => $paymentMode,
                        'fuel_allowance_per_km'      => 0,
                        'created_by'                 => auth()->id(),
                        'updated_by'                 => auth()->id(),
                    ]
                );

                // Mise à jour banque sur User directement
                $bankName = $str('O');
                $rib      = $str('P');
                $netRef   = $num('C');
                if ($bankName !== '' || $rib !== '' || $netRef > 0) {
                    $employee->update(array_filter([
                        'net_salary'  => $netRef > 0 ? $netRef : null,
                        'bank_name'   => $bankName ?: null,
                        'rib_number'  => $rib ?: null,
                    ], fn($v) => $v !== null));
                }

                $exists ? $updated++ : $imported++;
            });
        }

        return [
            'imported' => $imported,
            'updated'  => $updated,
            'errors'   => $errors,
            'skipped'  => $skipped,
            'total'    => count($rows) - 1,
        ];
    }

    /* ──────────────────────────────────────────────
       HELPERS
    ────────────────────────────────────────────── */

    private function parseDate(string $raw, string $fallback): string
    {
        if ($raw === '') {
            return $fallback;
        }

        // Numérique Excel (serial date)
        if (is_numeric($raw)) {
            try {
                return XlsDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y', 'd/m/y', 'Y/m/d'] as $fmt) {
            $parsed = \DateTime::createFromFormat($fmt, $raw);
            if ($parsed && $parsed->format($fmt) === $raw) {
                return $parsed->format('Y-m-d');
            }
        }

        return $fallback;
    }
}
