<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\DriverDocument;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollSlip;
use App\Models\User;
use App\Services\Hr\HrPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrPortalController extends Controller
{
    public function __construct(private readonly HrPortalService $portal)
    {
    }

    public function dashboard(): View
    {
        return view('hr.dashboard', $this->portal->dashboardData());
    }

    public function employees(Request $request): View
    {
        return view('hr.employees.index', $this->portal->employeesData(
            'all',
            trim((string) $request->string('q'))
        ));
    }

    public function drivers(Request $request): View
    {
        return view('hr.drivers.index', $this->portal->employeesData(
            'drivers',
            trim((string) $request->string('q'))
        ));
    }

    public function managers(Request $request): View
    {
        return view('hr.employees.index', $this->portal->employeesData(
            'managers',
            trim((string) $request->string('q'))
        ));
    }

    public function organigram(): View
    {
        return view('hr.organigram.index', $this->portal->organigramData());
    }

    public function contracts(Request $request): View
    {
        return view('hr.contracts.index', $this->portal->contractsData(
            trim((string) $request->string('status')),
            trim((string) $request->string('q'))
        ));
    }

    public function documents(Request $request): View
    {
        return view('hr.documents.index', $this->portal->documentsData(
            trim((string) $request->string('status', 'pending')),
            trim((string) $request->string('q'))
        ));
    }

    public function payroll(Request $request): View
    {
        return view('hr.payroll.monthly', $this->portal->payrollData(
            trim((string) $request->string('q')),
            $request->integer('employee_id') ?: null,
            trim((string) $request->string('period')),
            $request->integer('depot_id') ?: null
        ));
    }

    public function payrollEmployee(Request $request, User $employee): View
    {
        return view('hr.payroll.employee', $this->portal->payrollData(
            trim((string) $request->string('q')),
            $employee->id,
            trim((string) $request->string('period')),
            $request->integer('depot_id') ?: null
        ));
    }

    public function payrollSlips(Request $request): View
    {
        return view('hr.payroll.slips', $this->portal->payrollSlipsListingData(
            trim((string) $request->string('q')),
            trim((string) $request->string('period')),
            $request->integer('depot_id') ?: null,
            trim((string) $request->string('status'))
        ));
    }

    public function payrollAdjustments(Request $request): View
    {
        return view('hr.payroll.adjustments', $this->portal->payrollAdjustmentsListingData(
            trim((string) $request->string('q')),
            trim((string) $request->string('period')),
            $request->integer('depot_id') ?: null,
            trim((string) $request->string('type'))
        ));
    }

    public function payrollExports(Request $request): View
    {
        return view('hr.payroll.exports', $this->portal->payrollExportsData(
            trim((string) $request->string('period')),
            $request->integer('depot_id') ?: null
        ));
    }

    public function payrollLegal(Request $request): View
    {
        return view('hr.payroll.legal', $this->portal->payrollData(
            trim((string) $request->string('q')),
            $request->integer('employee_id') ?: null,
            trim((string) $request->string('period')),
            $request->integer('depot_id') ?: null
        ));
    }

    public function createLeave(): View
    {
        return view('hr.leaves.create', [
            'employeeOptions' => $this->portal->employeeOptions(),
            ...$this->portal->leaveCreateData(),
        ]);
    }

    public function leaves(Request $request): View
    {
        return view('hr.leaves.index', $this->portal->leavesData(
            trim((string) $request->string('status')),
            trim((string) $request->string('q')),
            trim((string) $request->string('type')),
            trim((string) $request->string('period')),
            $request->integer('employee_id') ?: null
        ));
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', Rule::in(['annual', 'sick', 'unpaid', 'exceptional', 'maternity', 'paternity', 'accident', 'recovery'])],
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'half_day' => ['nullable', 'boolean'],
            'replacement_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $this->portal->createLeaveRequest($validated);

        return redirect()
            ->route('hr.leaves.index')
            ->with('success', 'Demande de conge enregistree.');
    }

    public function approveLeave(HrLeaveRequest $leave): RedirectResponse
    {
        $this->portal->approveLeaveRequest($leave);

        return back()->with('success', 'Demande de conge approuvee.');
    }

    public function rejectLeave(Request $request, HrLeaveRequest $leave): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->portal->rejectLeaveRequest($leave, $validated['notes'] ?? null);

        return back()->with('success', 'Demande de conge refusee.');
    }

    public function updateDocumentStatus(Request $request, DriverDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'validated', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->portal->updateDriverDocumentStatus(
            $document,
            $validated['status'],
            $validated['notes'] ?? null
        );

        return back()->with('success', 'Statut du document RH mis a jour.');
    }

    public function updatePayrollProfile(Request $request, User $employee): RedirectResponse
    {
        $validated = $request->validate([
            'base_salary' => ['required', 'numeric', 'min:0'],
            'net_salary' => ['required', 'numeric', 'min:0'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'attendance_bonus' => ['nullable', 'numeric', 'min:0'],
            'meal_allowance' => ['nullable', 'numeric', 'min:0'],
            'phone_allowance' => ['nullable', 'numeric', 'min:0'],
            'performance_bonus' => ['nullable', 'numeric', 'min:0'],
            'monthly_leave_accrual_rate' => ['required', 'numeric', 'min:0', 'max:5'],
            'delivery_rate' => ['nullable', 'numeric', 'min:0'],
            'delivery_target' => ['nullable', 'integer', 'min:0'],
            'target_bonus' => ['nullable', 'numeric', 'min:0'],
            'fuel_allowance_per_km' => ['nullable', 'numeric', 'min:0'],
            'return_penalty_rate' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['required', Rule::in(['virement', 'especes', 'cheque', 'wallet'])],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'rib_number' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->portal->updatePayrollProfile($employee, [
            ...$validated,
            'transport_allowance' => $validated['transport_allowance'] ?? 0,
            'attendance_bonus' => $validated['attendance_bonus'] ?? 0,
            'meal_allowance' => $validated['meal_allowance'] ?? 0,
            'phone_allowance' => $validated['phone_allowance'] ?? 0,
            'performance_bonus' => $validated['performance_bonus'] ?? 0,
            'delivery_rate' => $validated['delivery_rate'] ?? 0,
            'delivery_target' => $validated['delivery_target'] ?? 0,
            'target_bonus' => $validated['target_bonus'] ?? 0,
            'fuel_allowance_per_km' => $validated['fuel_allowance_per_km'] ?? 0,
            'return_penalty_rate' => $validated['return_penalty_rate'] ?? 0,
        ]);

        return back()->with('success', 'Profil salaire mis a jour.');
    }

    public function storePayrollAdjustment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', Rule::in(['loan', 'advance', 'penalty', 'shortage', 'bonus', 'allowance', 'overtime', 'lateness'])],
            'label' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'monthly_deduction' => ['nullable', 'numeric', 'gt:0'],
            'effective_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->portal->storePayrollAdjustment($validated);

        return back()->with('success', 'Mouvement de paie enregistre.');
    }

    public function generatePayrollSlip(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'period_month' => ['required', 'regex:/^\\d{4}-\\d{2}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->portal->generatePayrollSlip($validated);

        return back()->with('success', 'Bulletin de salaire genere.');
    }

    public function generatePayrollMass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_month' => ['required', 'regex:/^\\d{4}-\\d{2}$/'],
            'depot_id' => ['nullable', 'integer', 'exists:depots,id'],
        ]);

        $generated = $this->portal->generatePayrollMass(
            $validated['period_month'],
            $request->integer('depot_id') ?: null
        );

        return back()->with('success', $generated . ' bulletin(s) ont ete generes.');
    }

    public function markPayrollSlipPaid(HrPayrollSlip $slip): RedirectResponse
    {
        $this->portal->transitionPayrollSlipStatus($slip, 'paid');

        return back()->with('success', 'Bulletin marque comme paye.');
    }

    public function updatePayrollSlipStatus(Request $request, HrPayrollSlip $slip): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'calculated', 'verified_hr', 'validated_direction', 'paid', 'archived'])],
        ]);

        $this->portal->transitionPayrollSlipStatus($slip, $validated['status']);

        return back()->with('success', 'Statut du bulletin mis a jour.');
    }

    public function updatePayrollPeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'cnss_employee_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'cnss_employer_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'professional_expense_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'professional_expense_cap_annual' => ['required', 'numeric', 'min:0'],
            'family_head_deduction_annual' => ['required', 'numeric', 'min:0'],
            'child_deduction_annual' => ['required', 'numeric', 'min:0'],
            'max_children_deduction' => ['required', 'integer', 'min:0', 'max:12'],
            'irpp_brackets_json' => ['required', 'string'],
            'monthly_cnss_ceiling' => ['nullable', 'numeric', 'min:0'],
            'annual_cnss_ceiling' => ['nullable', 'numeric', 'min:0'],
            'default_transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'default_attendance_bonus' => ['nullable', 'numeric', 'min:0'],
            'default_meal_allowance' => ['nullable', 'numeric', 'min:0'],
            'default_phone_allowance' => ['nullable', 'numeric', 'min:0'],
            'default_delivery_rate' => ['nullable', 'numeric', 'min:0'],
            'default_payment_mode' => ['nullable', Rule::in(['virement', 'especes', 'cheque', 'wallet'])],
            'currency' => ['nullable', 'string', 'max:40'],
            'decimal_format' => ['nullable', 'string', 'max:40'],
            'payroll_frequency' => ['nullable', 'string', 'max:40'],
            'week_start_day' => ['nullable', 'string', 'max:20'],
            'pay_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'rounding_mode' => ['nullable', Rule::in(['unite', 'dixieme', 'centime'])],
            'auto_overtime' => ['nullable', 'boolean'],
            'auto_absence_deduction' => ['nullable', 'boolean'],
            'auto_penalties' => ['nullable', 'boolean'],
            'pdf_signature_enabled' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->portal->updatePayrollPeriodSettings($validated);

        return back()->with('success', 'Parametres de paie mis a jour.');
    }

    public function closePayrollPeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->portal->closePayrollPeriod($validated['period_month'], $validated['notes'] ?? null);

        return back()->with('success', 'Periode de paie cloturee.');
    }

    public function reopenPayrollPeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->portal->reopenPayrollPeriod($validated['period_month'], $validated['notes'] ?? null);

        return back()->with('success', 'Periode de paie reouverte.');
    }
}
