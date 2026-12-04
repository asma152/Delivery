<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Services\Hr\HrImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrImportController extends Controller
{
    public function __construct(private readonly HrImportService $importer)
    {
    }

    public function page(Request $request): View
    {
        return view('hr.payroll.import', [
            'period'          => $request->string('period', now()->format('Y-m'))->toString(),
            'depotId'         => $request->integer('depot_id') ?: null,
            'employeeId'      => null,
            'q'               => '',
            'selectedEmployee'=> null,
        ]);
    }

    public function downloadAdjustmentsTemplate(): StreamedResponse
    {
        return $this->importer->streamAdjustmentsTemplate();
    }

    public function downloadProfilesTemplate(): StreamedResponse
    {
        return $this->importer->streamProfilesTemplate();
    }

    public function importAdjustments(Request $request): RedirectResponse
    {
        $request->validate([
            'file'         => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $result = $this->importer->importAdjustments(
            $request->file('file'),
            $request->string('period_month')->toString()
        );

        return redirect()
            ->route('hr.payroll.import', ['period' => $request->string('period_month')->toString()])
            ->with('import_adj_result', $result);
    }

    public function importProfiles(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);

        $result = $this->importer->importProfiles($request->file('file'));

        return redirect()
            ->route('hr.payroll.import', ['period' => $request->string('period', now()->format('Y-m'))->toString()])
            ->with('import_prof_result', $result);
    }
}
