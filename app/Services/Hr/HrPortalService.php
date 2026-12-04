<?php

namespace App\Services\Hr;

use App\Models\DriverDocument;
use App\Models\Depot;
use App\Models\HrEmployeeContract;
use App\Models\HrLeaveBalance;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollAdjustment;
use App\Models\HrPayrollPeriod;
use App\Models\HrPayrollProfile;
use App\Models\HrPayrollSlip;
use App\Models\Order;
use App\Models\PaymentOperation;
use App\Models\Runsheet;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Integrations\IntegrationCatalogService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HrPortalService
{
    private array $employeeRoles = [
        'admin',
        'rh',
        'financier',
        'manager',
        'chef_stock',
        'agent_stock',
        'service_client',
        'livreur',
        'livreur_prive',
        'driver',
    ];

    private array $driverRoles = ['livreur', 'livreur_prive', 'driver'];

    private array $managerRoles = ['admin', 'manager', 'chef_stock'];

    public function dashboardData(): array
    {
        $employeesQuery = $this->employeesBaseQuery();
        $payrollPeriod  = $this->resolvePayrollPeriod();
        $payrollStats   = $this->companyPayrollStats($payrollPeriod['start'], $payrollPeriod['end']);

        $totalEmployees      = (clone $employeesQuery)->count();
        $activeDrivers       = (clone $this->driversQuery())->where('status', 'active')->count();
        $managers            = (clone $employeesQuery)->whereIn('role', $this->managerRoles)->count();
        $activeContracts     = HrEmployeeContract::where('status', 'active')->count();
        $documentsToValidate = DriverDocument::where('status', 'pending')->count();
        $pendingLeaves       = HrLeaveRequest::where('status', 'pending')->count();

        return [
            'stats' => [
                'total_employees'      => $totalEmployees,
                'active_drivers'       => $activeDrivers,
                'managers'             => $managers,
                'active_contracts'     => $activeContracts,
                'documents_to_validate'=> $documentsToValidate,
                'pending_leaves'       => $pendingLeaves,
            ],
            'financeOverview'    => $this->financeOverview($payrollPeriod['start'], $payrollPeriod['end']),
            'employeeBreakdown'  => $this->employeeBreakdown($totalEmployees),
            'contractBreakdown'  => $this->contractBreakdown(),
            'employeeTrend'      => $this->employeeTrend(),
            'documentsToValidate'=> DriverDocument::with('driver:id,name,role,phone,profile_photo_path')
                ->where('status', 'pending')
                ->latest()
                ->limit(6)
                ->get(),
            'leaveSummary'   => $this->leaveSummary(),
            'upcomingLeaves' => HrLeaveRequest::with('employee:id,name,role,profile_photo_path')
                ->whereIn('status', ['pending', 'approved'])
                ->whereDate('end_date', '>=', today())
                ->orderBy('start_date')
                ->limit(6)
                ->get(),
            'birthdays'     => $this->monthBirthdays(),
            'alerts'        => $this->alerts(),
            'advancedStats' => $this->advancedDashboardStats(),
            'contractAlerts'=> $this->contractAlerts(),
            'payrollOverview'=> $payrollStats,
            'leaveCalendar' => $this->leaveCalendar(),
            'recentSlips'   => HrPayrollSlip::with('employee:id,name,role')
                ->latest('period_month')
                ->latest('id')
                ->limit(8)
                ->get(),
            'periodLabel'   => $payrollPeriod['label'],
        ];
    }

    private function financeOverview(Carbon $periodStart, Carbon $periodEnd): array
    {
        $monthStart = $periodStart->toDateString();
        $monthEnd   = $periodEnd->toDateString();

        $closedOps = DB::table('payment_operations')
            ->whereNotNull('closed_at')
            ->where('status', 'closed')
            ->whereBetween(DB::raw('DATE(closed_at)'), [$monthStart, $monthEnd])
            ->selectRaw('
                COALESCE(SUM(total_amount), 0)      AS cod_total,
                COALESCE(SUM(delivery_fees), 0)     AS delivery_fees,
                COALESCE(SUM(return_fees), 0)       AS return_fees,
                COALESCE(SUM(shipper_payment), 0)   AS shipper_payment,
                COUNT(*)                             AS ops_count
            ')
            ->first();

        $openOps = DB::table('payment_operations')
            ->where('status', 'open')
            ->selectRaw('COUNT(*) AS count, COALESCE(SUM(total_amount), 0) AS total')
            ->first();

        $periodSlips = HrPayrollSlip::whereDate('period_month', $monthStart)
            ->selectRaw('
                COALESCE(SUM(net_salary), 0)  AS total_net,
                COALESCE(SUM(gross_salary), 0) AS total_gross,
                COUNT(*) AS slips_count,
                SUM(CASE WHEN status = \'paid\' THEN 1 ELSE 0 END) AS paid_count
            ')
            ->first();

        $pendingSlips = HrPayrollSlip::whereDate('period_month', $monthStart)
            ->whereNotIn('status', ['paid', 'archived'])
            ->count();

        return [
            'cod_collected'       => (float) ($closedOps->cod_total    ?? 0),
            'delivery_fees'       => (float) ($closedOps->delivery_fees ?? 0),
            'return_fees'         => (float) ($closedOps->return_fees   ?? 0),
            'shipper_payment'     => (float) ($closedOps->shipper_payment ?? 0),
            'closed_ops_count'    => (int)   ($closedOps->ops_count     ?? 0),
            'open_ops_count'      => (int)   ($openOps->count           ?? 0),
            'open_ops_total'      => (float) ($openOps->total           ?? 0),
            'payroll_net_total'   => (float) ($periodSlips->total_net   ?? 0),
            'payroll_gross_total' => (float) ($periodSlips->total_gross ?? 0),
            'slips_count'         => (int)   ($periodSlips->slips_count ?? 0),
            'slips_paid_count'    => (int)   ($periodSlips->paid_count  ?? 0),
            'slips_pending_count' => $pendingSlips,
        ];
    }

    public function employeesData(string $scope = 'all', string $q = ''): array
    {
        $query = match ($scope) {
            'drivers' => $this->driversQuery(),
            'managers' => $this->employeesBaseQuery()->whereIn('role', $this->managerRoles),
            default => $this->employeesBaseQuery(),
        };

        $this->applyUserSearch($query, $q);

        return [
            'scope' => $scope,
            'q' => $q,
            'employees' => $query
                ->with([
                    'depots',
                    'hrContracts' => fn ($builder) => $builder->latest('start_date')->limit(1),
                    'driverDocuments',
                    'hrLeaveRequests' => fn ($builder) => $builder->latest('start_date')->limit(3),
                    'hrPayrollProfile',
                ])
                ->withCount(['assignedRunsheets'])
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'stats' => [
                'all' => $this->employeesBaseQuery()->count(),
                'drivers' => $this->driversQuery()->count(),
                'managers' => $this->employeesBaseQuery()->whereIn('role', $this->managerRoles)->count(),
                'active' => $this->employeesBaseQuery()->where('status', 'active')->count(),
            ],
        ];
    }

    public function organigramData(): array
    {
        $users = $this->employeesBaseQuery()
            ->select(['id', 'name', 'email', 'phone', 'role', 'status', 'profile_photo_path', 'created_by'])
            ->with('depots:id,name,code')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return [
            'groups' => $users->groupBy(fn (User $user) => $this->roleLabel($user->role))
                ->map(fn (Collection $items, string $label) => [
                    'label' => $label,
                    'count' => $items->count(),
                    'users' => $items,
                ])
                ->values(),
            'total' => $users->count(),
        ];
    }

    public function contractsData(string $status = '', string $q = ''): array
    {
        $query = HrEmployeeContract::query()
            ->with('employee:id,name,email,phone,role,status,profile_photo_path');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->whereHas('employee', function (Builder $employeeQuery) use ($q) {
                $employeeQuery
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        return [
            'status' => $status,
            'q' => $q,
            'contracts' => $query
                ->latest('start_date')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'stats' => [
                'active' => HrEmployeeContract::where('status', 'active')->count(),
                'expiring_soon' => HrEmployeeContract::where('status', 'expiring_soon')->count(),
                'expired' => HrEmployeeContract::where('status', 'expired')->count(),
            ],
        ];
    }

    public function documentsData(string $status = 'pending', string $q = ''): array
    {
        $query = DriverDocument::query()
            ->with('driver:id,name,email,phone,role,status,profile_photo_path');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('type', 'like', "%{$q}%")
                    ->orWhere('original_name', 'like', "%{$q}%")
                    ->orWhereHas('driver', function (Builder $driverQuery) use ($q) {
                        $driverQuery
                            ->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        return [
            'status' => $status,
            'q' => $q,
            'documents' => $query
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'stats' => [
                'pending' => DriverDocument::where('status', 'pending')->count(),
                'validated' => DriverDocument::where('status', 'validated')->count(),
                'rejected' => DriverDocument::where('status', 'rejected')->count(),
            ],
        ];
    }

    public function payrollData(string $q = '', ?int $employeeId = null, string $period = '', ?int $depotId = null): array
    {
        $periodMeta = $this->resolvePayrollPeriod($period);
        $periodModel = $this->ensurePayrollPeriod($periodMeta['start']);
        $periodRules = $this->payrollRules($periodModel);

        $employeesQuery = $this->employeesBaseQuery()
            ->select([
                'id',
                'name',
                'email',
                'phone',
                'role',
                'status',
                'net_salary',
                'delivered_rate',
                'bank_name',
                'rib_number',
                'bank_account_number',
                'profile_photo_path',
            ]);

        if ($depotId) {
            $employeesQuery->whereHas('depots', fn (Builder $builder) => $builder->where('depots.id', $depotId));
        }

        $this->applyUserSearch($employeesQuery, $q);

        $employees = $employeesQuery
            ->with([
                'hrPayrollProfile',
                'hrPayrollSlips' => fn ($builder) => $builder
                    ->whereDate('period_month', $periodMeta['start']->toDateString())
                    ->latest('id'),
                'hrContracts' => fn ($builder) => $builder->latest('start_date')->limit(1),
                'depots:id,name,code',
            ])
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $selectedEmployee = $this->resolveSelectedEmployee($employeeId, $depotId);
        $selectedProfile = null;
        $preview = null;
        $selectedBalance = null;
        $selectedAdjustments = collect();
        $selectedSlips = collect();
        $adjustmentSummary = [
            'loan' => 0.0,
            'advance' => 0.0,
            'penalty' => 0.0,
            'shortage' => 0.0,
            'bonus' => 0.0,
            'allowance' => 0.0,
        ];

        if ($selectedEmployee instanceof User) {
            $selectedEmployee->load([
                'depots:id,name,code',
                'hrContracts' => fn ($builder) => $builder->latest('start_date')->limit(1),
                'hrPayrollProfile',
            ]);

            $selectedProfile = $this->ensurePayrollProfile($selectedEmployee, $periodRules);
            $preview = $this->previewPayrollSlip($selectedEmployee, $periodMeta['start'], $periodModel, $periodRules);
            $selectedBalance = $this->leaveBalanceSnapshot($selectedEmployee, (int) $periodMeta['start']->year);
            $selectedAdjustments = $selectedEmployee->hrPayrollAdjustments()
                ->latest('effective_date')
                ->latest('id')
                ->limit(12)
                ->get();
            $selectedSlips = $selectedEmployee->hrPayrollSlips()
                ->latest('period_month')
                ->latest('id')
                ->limit(12)
                ->get();
            $adjustmentSummary = $this->adjustmentSummaryFor($selectedEmployee);
        }

        return [
            'q' => $q,
            'period' => $periodMeta['start']->format('Y-m'),
            'periodLabel' => $periodMeta['label'],
            'depotId' => $depotId,
            'depotOptions' => $this->depotOptions(),
            'employeeId' => $selectedEmployee?->id ?? $employeeId,
            'employeeOptions' => $this->employeeOptions($depotId),
            'selectedEmployee' => $selectedEmployee,
            'selectedProfile' => $selectedProfile,
            'selectedBalance' => $selectedBalance,
            'preview' => $preview,
            'adjustmentSummary' => $adjustmentSummary,
            'adjustments' => $selectedAdjustments,
            'slips' => $selectedSlips,
            'employees' => $employees,
            'typeLabels' => $this->adjustmentTypeLabels(),
            'typeDirections' => $this->adjustmentTypeDirections(),
            'adjustmentStatusLabels' => $this->adjustmentStatusLabels(),
            'payrollStatusLabels' => $this->payrollStatusLabels(),
            'paymentModeLabels' => $this->paymentModeLabels(),
            'stats' => $this->companyPayrollStats($periodMeta['start'], $periodMeta['end']),
            'payrollSummary' => $this->payrollStatusSummary($periodMeta['start'], $depotId),
            'payrollAlerts' => $this->payrollAlerts($periodMeta['start'], $periodMeta['end'], $depotId),
            'periodRecord' => $periodModel,
            'periodRules' => $periodRules,
            'periodRulesJson' => json_encode($periodRules['irpp_brackets'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'recentSlips' => HrPayrollSlip::with('employee:id,name,role')
                ->latest('period_month')
                ->latest('id')
                ->limit(10)
                ->get(),
        ];
    }

    public function payrollSlipsListingData(
        string $q = '',
        string $period = '',
        ?int $depotId = null,
        string $status = ''
    ): array {
        $periodMeta = $this->resolvePayrollPeriod($period);
        $periodModel = $this->ensurePayrollPeriod($periodMeta['start']);
        $query = HrPayrollSlip::query()
            ->with([
                'employee:id,name,email,phone,role,status,profile_photo_path',
                'employee.depots:id,code,name',
            ])
            ->whereDate('period_month', $periodMeta['start']->toDateString());

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->whereHas('employee', function (Builder $builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($depotId) {
            $query->whereHas('employee.depots', fn (Builder $builder) => $builder->where('depots.id', $depotId));
        }

        return [
            'q' => $q,
            'status' => $status,
            'period' => $periodMeta['start']->format('Y-m'),
            'periodLabel' => $periodMeta['label'],
            'depotId' => $depotId,
            'depotOptions' => $this->depotOptions(),
            'payrollStatusLabels' => $this->payrollStatusLabels(),
            'periodRecord' => $periodModel,
            'payrollSummary' => $this->payrollStatusSummary($periodMeta['start'], $depotId),
            'payrollAlerts' => $this->payrollAlerts($periodMeta['start'], $periodMeta['end'], $depotId),
            'slips' => $query->latest('net_salary')->latest('id')->paginate(15)->withQueryString(),
        ];
    }

    public function payrollAdjustmentsListingData(
        string $q = '',
        string $period = '',
        ?int $depotId = null,
        string $type = ''
    ): array {
        $periodMeta = $this->resolvePayrollPeriod($period);
        $query = HrPayrollAdjustment::query()
            ->with([
                'employee:id,name,email,phone,role,status,profile_photo_path',
                'employee.depots:id,code,name',
                'creator:id,name',
            ])
            ->whereDate('effective_date', '>=', $periodMeta['start']->toDateString())
            ->whereDate('effective_date', '<=', $periodMeta['end']->toDateString());

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($q !== '') {
            $query->whereHas('employee', function (Builder $builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($depotId) {
            $query->whereHas('employee.depots', fn (Builder $builder) => $builder->where('depots.id', $depotId));
        }

        return [
            'q' => $q,
            'type' => $type,
            'period' => $periodMeta['start']->format('Y-m'),
            'periodLabel' => $periodMeta['label'],
            'depotId' => $depotId,
            'depotOptions' => $this->depotOptions(),
            'typeLabels' => $this->adjustmentTypeLabels(),
            'typeDirections' => $this->adjustmentTypeDirections(),
            'adjustmentStatusLabels' => $this->adjustmentStatusLabels(),
            'payrollAlerts' => $this->payrollAlerts($periodMeta['start'], $periodMeta['end'], $depotId),
            'adjustments' => $query->latest('effective_date')->latest('id')->paginate(18)->withQueryString(),
        ];
    }

    public function payrollExportsData(string $period = '', ?int $depotId = null): array
    {
        $periodMeta = $this->resolvePayrollPeriod($period);

        return [
            'period' => $periodMeta['start']->format('Y-m'),
            'periodLabel' => $periodMeta['label'],
            'depotId' => $depotId,
            'depotOptions' => $this->depotOptions(),
            'stats' => $this->companyPayrollStats($periodMeta['start'], $periodMeta['end']),
            'payrollSummary' => $this->payrollStatusSummary($periodMeta['start'], $depotId),
            'payrollAlerts' => $this->payrollAlerts($periodMeta['start'], $periodMeta['end'], $depotId),
            'recentSlips' => HrPayrollSlip::with('employee:id,name,role')
                ->whereDate('period_month', $periodMeta['start']->toDateString())
                ->latest('net_salary')
                ->limit(10)
                ->get(),
        ];
    }

    public function leaveCreateData(): array
    {
        $employees = $this->employeesBaseQuery()
            ->select([
                'id',
                'name',
                'email',
                'phone',
                'role',
                'status',
                'profile_photo_path',
                'activated_at',
                'created_at',
            ])
            ->with([
                'depots:id,name,code',
                'hrContracts' => fn ($builder) => $builder->latest('start_date')->limit(1),
                'hrPayrollProfile',
            ])
            ->orderBy('name')
            ->get();

        $snapshots = $employees->mapWithKeys(function (User $employee) {
            $balance = $this->leaveBalanceSnapshot($employee, now()->year);
            $latestContract = $employee->hrContracts->first();

            return [
                $employee->id => [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'role_label' => $this->roleLabel($employee->role),
                    'depot_label' => $employee->depots->pluck('code')->filter()->join(' / ') ?: 'Aucune affectation',
                    'hire_date' => optional($latestContract?->start_date ?? $employee->activated_at ?? $employee->created_at)->format('d/m/Y'),
                    'balance' => $balance,
                    'monthly_rate' => $balance['monthly_rate'],
                ],
            ];
        });

        return [
            'summary' => [
                'average_balance' => round((float) HrLeaveBalance::where('year', now()->year)->avg('remaining_days'), 2) ?: 0,
                'used_this_year' => round((float) HrLeaveRequest::whereYear('start_date', now()->year)
                    ->where('status', 'approved')
                    ->sum('deducted_days_count'), 2),
                'monthly_accrual' => 1.75,
                'on_leave_today' => HrLeaveRequest::where('status', 'approved')
                    ->whereDate('start_date', '<=', today())
                    ->whereDate('end_date', '>=', today())
                    ->count(),
            ],
            'employeeSnapshots' => $snapshots,
            'policy' => [
                'weekend_rule' => 'Le dimanche n est pas deduit.',
                'medical_rule' => 'Justificatif recommande pour maladie ou accident.',
                'annual_rule' => 'Le conge annuel consomme le solde acquis mois par mois.',
            ],
            'typeLabels' => $this->leaveTypeLabels(),
            'statusLabels' => $this->leaveStatusLabels(),
        ];
    }

    public function leavesData(
        string $status = '',
        string $q = '',
        string $type = '',
        string $period = '',
        ?int $employeeId = null
    ): array {
        $query = HrLeaveRequest::query()
            ->with([
                'employee:id,name,email,phone,role,status,profile_photo_path',
                'replacement:id,name,email,role,profile_photo_path',
                'approver:id,name',
                'creator:id,name',
            ]);

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        if ($employeeId) {
            $query->where('user_id', $employeeId);
        }

        if ($period === 'today') {
            $query->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today());
        }

        if ($period === 'month') {
            $query->whereMonth('start_date', now()->month)
                ->whereYear('start_date', now()->year);
        }

        if ($period === 'year') {
            $query->whereYear('start_date', now()->year);
        }

        if ($q !== '') {
            $query->whereHas('employee', function (Builder $employeeQuery) use ($q) {
                $employeeQuery
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('role', 'like', "%{$q}%");
            });
        }

        return [
            'status' => $status,
            'q' => $q,
            'type' => $type,
            'period' => $period,
            'employeeId' => $employeeId,
            'employeeOptions' => $this->employeeOptions(),
            'typeLabels' => $this->leaveTypeLabels(),
            'statusLabels' => $this->leaveStatusLabels(),
            'summary' => $this->leaveHistorySummary($employeeId),
            'leaves' => $query
                ->latest('start_date')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
        ];
    }

    public function employeeOptions(?int $depotId = null): Collection
    {
        $query = $this->employeesBaseQuery()
            ->select(['id', 'name', 'role', 'status'])
            ->orderBy('name');

        if ($depotId) {
            $query->whereHas('depots', fn (Builder $builder) => $builder->where('depots.id', $depotId));
        }

        return $query->get();
    }

    public function updateDriverDocumentStatus(DriverDocument $document, string $status, ?string $notes = null): void
    {
        $document->update([
            'status' => $status,
            'notes' => $notes,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);
    }

    public function createLeaveRequest(array $validated): HrLeaveRequest
    {
        $employee = $this->findEligibleEmployee((int) $validated['user_id']);

        if ((string) $employee->status !== 'active') {
            throw ValidationException::withMessages([
                'user_id' => 'Le conge ne peut etre saisi que pour un employe actif.',
            ]);
        }

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = Carbon::parse($validated['end_date'])->startOfDay();
        $halfDay = (bool) ($validated['half_day'] ?? false);

        if ($halfDay && !$start->isSameDay($end)) {
            throw ValidationException::withMessages([
                'half_day' => 'Une demi-journee doit tenir sur une seule date.',
            ]);
        }

        $replacementId = isset($validated['replacement_user_id']) && $validated['replacement_user_id'] !== ''
            ? (int) $validated['replacement_user_id']
            : null;

        if ($replacementId !== null) {
            if ($replacementId === (int) $employee->id) {
                throw ValidationException::withMessages([
                    'replacement_user_id' => 'Le remplacant doit etre different de l employe.',
                ]);
            }

            $replacement = $this->findEligibleEmployee($replacementId);

            if ((string) $replacement->status !== 'active') {
                throw ValidationException::withMessages([
                    'replacement_user_id' => 'Le remplacant doit etre actif.',
                ]);
            }
        }

        $this->assertNoOverlappingLeave((int) $employee->id, $start, $end);

        $calendarDays = $halfDay ? 0.5 : $start->diffInDays($end) + 1;
        $workingDays = $halfDay ? 0.5 : $this->countWorkingDays($start, $end);
        $deductedDays = $this->deductedLeaveDays((string) $validated['type'], $workingDays);
        $coefficient = $this->leaveCoefficientFor($employee);

        if ($deductedDays > 0) {
            $this->assertSufficientLeaveBalance($employee, (int) $start->year, $deductedDays);
        }

        $attachmentPath = null;

        if (($validated['attachment'] ?? null) instanceof UploadedFile) {
            $attachmentPath = $validated['attachment']->store('hr/leaves', 'public');
        }

        return DB::transaction(function () use (
            $validated,
            $employee,
            $start,
            $end,
            $halfDay,
            $calendarDays,
            $workingDays,
            $deductedDays,
            $coefficient,
            $attachmentPath,
            $replacementId
        ) {
            $leave = HrLeaveRequest::create([
                'user_id' => $employee->id,
                'type' => $validated['type'],
                'status' => $validated['status'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'half_day' => $halfDay,
                'days_count' => $calendarDays,
                'coefficient' => $coefficient,
                'working_days_count' => $workingDays,
                'deducted_days_count' => $deductedDays,
                'reason' => trim((string) $validated['reason']),
                'notes' => $validated['notes'] ?? null,
                'replacement_user_id' => $replacementId,
                'attachment_path' => $attachmentPath,
                'approved_by' => $validated['status'] === 'approved' ? auth()->id() : null,
                'approved_at' => $validated['status'] === 'approved' ? now() : null,
                'created_by' => auth()->id(),
            ]);

            $this->refreshLeaveBalance((int) $leave->user_id, (int) $start->year);

            return $leave->refresh();
        });
    }

    public function approveLeaveRequest(HrLeaveRequest $leave): void
    {
        if ($leave->status === 'approved') {
            return;
        }

        $leave->loadMissing('employee');
        $employee = $leave->employee;

        if (!$employee instanceof User) {
            throw ValidationException::withMessages([
                'leave' => 'Employe introuvable pour cette demande.',
            ]);
        }

        $this->assertNoOverlappingLeave(
            (int) $employee->id,
            Carbon::parse($leave->start_date),
            Carbon::parse($leave->end_date),
            (int) $leave->id
        );

        if ((float) $leave->deducted_days_count > 0) {
            $this->assertSufficientLeaveBalance($employee, (int) $leave->start_date->year, (float) $leave->deducted_days_count);
        }

        $leave->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $this->refreshLeaveBalance((int) $leave->user_id, (int) $leave->start_date->year);
    }

    public function rejectLeaveRequest(HrLeaveRequest $leave, ?string $notes = null): void
    {
        $leave->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => $notes ?: $leave->notes,
        ]);

        $this->refreshLeaveBalance((int) $leave->user_id, (int) $leave->start_date->year);
    }

    public function updatePayrollProfile(User $employee, array $validated): void
    {
        $employee = $this->findEligibleEmployee((int) $employee->id);
        $profile = $this->ensurePayrollProfile($employee);

        DB::transaction(function () use ($employee, $profile, $validated) {
            $profile->update([
                'base_salary' => $validated['base_salary'],
                'transport_allowance' => $validated['transport_allowance'],
                'attendance_bonus' => $validated['attendance_bonus'],
                'meal_allowance' => $validated['meal_allowance'],
                'phone_allowance' => $validated['phone_allowance'],
                'performance_bonus' => $validated['performance_bonus'],
                'monthly_leave_accrual_rate' => $validated['monthly_leave_accrual_rate'],
                'delivery_rate' => $validated['delivery_rate'],
                'delivery_target' => $validated['delivery_target'],
                'target_bonus' => $validated['target_bonus'],
                'fuel_allowance_per_km' => $validated['fuel_allowance_per_km'],
                'return_penalty_rate' => $validated['return_penalty_rate'],
                'payment_mode' => $validated['payment_mode'],
                'notes' => $validated['notes'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            $employee->update([
                'net_salary' => $validated['net_salary'],
                'delivered_rate' => $validated['delivery_rate'],
                'bank_name' => $validated['bank_name'] ?? null,
                'rib_number' => $validated['rib_number'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
            ]);

            $latestContract = $employee->hrContracts()->first();

            if ($latestContract instanceof HrEmployeeContract) {
                $latestContract->update([
                    'salary_amount' => $validated['net_salary'],
                    'updated_by' => auth()->id(),
                ]);
            }
        });

        $this->refreshLeaveBalance((int) $employee->id, now()->year);
    }

    public function updatePayrollPeriodSettings(array $validated): HrPayrollPeriod
    {
        $periodStart = Carbon::createFromFormat('Y-m', (string) $validated['period_month'])->startOfMonth();
        $period = $this->ensurePayrollPeriod($periodStart);

        if ($period->status === 'closed') {
            throw ValidationException::withMessages([
                'period_month' => 'La periode est cloturee. Reouvrez-la avant toute modification.',
            ]);
        }

        $brackets = json_decode((string) $validated['irpp_brackets_json'], true);

        if (!is_array($brackets) || $brackets === []) {
            throw ValidationException::withMessages([
                'irpp_brackets_json' => 'Le bareme IRPP doit etre un JSON valide.',
            ]);
        }

        $period->update([
            'settings' => [
                'cnss_employee_rate' => round((float) $validated['cnss_employee_rate'], 2),
                'cnss_employer_rate' => round((float) $validated['cnss_employer_rate'], 2),
                'monthly_cnss_ceiling' => round((float) ($validated['monthly_cnss_ceiling'] ?? 0), 2),
                'annual_cnss_ceiling' => round((float) ($validated['annual_cnss_ceiling'] ?? 0), 2),
                'professional_expense_rate' => round((float) $validated['professional_expense_rate'], 2),
                'professional_expense_cap_annual' => round((float) $validated['professional_expense_cap_annual'], 2),
                'family_head_deduction_annual' => round((float) $validated['family_head_deduction_annual'], 2),
                'child_deduction_annual' => round((float) $validated['child_deduction_annual'], 2),
                'max_children_deduction' => (int) $validated['max_children_deduction'],
                'default_transport_allowance' => round((float) ($validated['default_transport_allowance'] ?? 0), 2),
                'default_attendance_bonus' => round((float) ($validated['default_attendance_bonus'] ?? 0), 2),
                'default_meal_allowance' => round((float) ($validated['default_meal_allowance'] ?? 0), 2),
                'default_phone_allowance' => round((float) ($validated['default_phone_allowance'] ?? 0), 2),
                'default_delivery_rate' => round((float) ($validated['default_delivery_rate'] ?? 0), 2),
                'default_payment_mode' => (string) ($validated['default_payment_mode'] ?? 'virement'),
                'currency' => (string) ($validated['currency'] ?? 'DT - Dinar tunisien'),
                'decimal_format' => (string) ($validated['decimal_format'] ?? '1000,00'),
                'payroll_frequency' => (string) ($validated['payroll_frequency'] ?? 'mensuelle'),
                'week_start_day' => (string) ($validated['week_start_day'] ?? 'lundi'),
                'pay_day' => (int) ($validated['pay_day'] ?? 28),
                'rounding_mode' => (string) ($validated['rounding_mode'] ?? 'unite'),
                'auto_overtime' => (bool) ($validated['auto_overtime'] ?? false),
                'auto_absence_deduction' => (bool) ($validated['auto_absence_deduction'] ?? false),
                'auto_penalties' => (bool) ($validated['auto_penalties'] ?? false),
                'pdf_signature_enabled' => (bool) ($validated['pdf_signature_enabled'] ?? false),
                'irpp_brackets' => $this->normalizeIrppBrackets($brackets),
            ],
            'notes' => $validated['notes'] ?? $period->notes,
        ]);

        return $period->refresh();
    }

    public function storePayrollAdjustment(array $validated): HrPayrollAdjustment
    {
        $employee = $this->findEligibleEmployee((int) $validated['user_id']);
        $this->assertPayrollPeriodIsEditable(Carbon::parse($validated['effective_date'])->startOfMonth());
        $amount = round((float) $validated['amount'], 2);
        $monthlyDeduction = isset($validated['monthly_deduction']) && $validated['monthly_deduction'] !== ''
            ? round((float) $validated['monthly_deduction'], 2)
            : null;

        if ($monthlyDeduction !== null && $monthlyDeduction > $amount) {
            throw ValidationException::withMessages([
                'monthly_deduction' => 'La mensualite ne peut pas depasser le montant total.',
            ]);
        }

        return HrPayrollAdjustment::create([
            'user_id' => $employee->id,
            'type' => $validated['type'],
            'label' => trim((string) $validated['label']),
            'description' => $validated['description'] ?? null,
            'amount' => $amount,
            'remaining_amount' => $amount,
            'monthly_deduction' => $monthlyDeduction,
            'status' => 'open',
            'effective_date' => Carbon::parse($validated['effective_date'])->toDateString(),
            'created_by' => auth()->id(),
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);
    }

    public function generatePayrollSlip(array $validated): HrPayrollSlip
    {
        $employee = $this->findEligibleEmployee((int) $validated['user_id']);
        $periodStart = Carbon::createFromFormat('Y-m', (string) $validated['period_month'])->startOfMonth();
        $period = $this->ensurePayrollPeriod($periodStart);
        $this->assertPayrollPeriodIsEditable($periodStart);
        $preview = $this->previewPayrollSlip($employee, $periodStart, $period, $this->payrollRules($period));
        $existing = HrPayrollSlip::where('user_id', $employee->id)
            ->whereDate('period_month', $periodStart->toDateString())
            ->first();

        if ($existing instanceof HrPayrollSlip && in_array($existing->status, ['paid', 'archived'], true)) {
            throw ValidationException::withMessages([
                'period_month' => 'La paie de cette periode est deja finalisee.',
            ]);
        }

        return DB::transaction(function () use ($employee, $periodStart, $validated, $preview, $existing) {
            $slip = $existing ?? new HrPayrollSlip([
                'user_id' => $employee->id,
                'period_month' => $periodStart->toDateString(),
            ]);

            if (!$slip->exists) {
                $slip->reference = $this->payrollReference($employee, $periodStart);
            }

            $slip->fill([
                'status' => 'calculated',
                'base_salary' => $preview['base_salary'],
                'net_reference_salary' => $preview['net_reference_salary'],
                'delivery_rate' => $preview['delivery_rate'],
                'delivered_orders_count' => $preview['delivered_orders_count'],
                'returned_orders_count' => $preview['returned_orders_count'],
                'cancelled_orders_count' => $preview['cancelled_orders_count'],
                'worked_runsheets_count' => $preview['worked_runsheets_count'],
                'delivery_bonus' => $preview['delivery_bonus'],
                'delivery_target' => $preview['delivery_target'],
                'target_bonus' => $preview['target_bonus'],
                'return_rate' => $preview['return_rate'],
                'return_penalty_total' => $preview['return_penalty_total'],
                'late_penalty_total' => $preview['late_penalty_total'],
                'overtime_total' => $preview['overtime_total'],
                'transport_allowance' => $preview['transport_allowance'],
                'attendance_bonus' => $preview['attendance_bonus'],
                'meal_allowance' => $preview['meal_allowance'],
                'phone_allowance' => $preview['phone_allowance'],
                'performance_bonus' => $preview['performance_bonus'],
                'fuel_allowance' => $preview['fuel_allowance'],
                'distance_km' => $preview['distance_km'],
                'cash_collected_total' => $preview['cash_collected_total'],
                'presence_days' => $preview['presence_days'],
                'absence_days' => $preview['absence_days'],
                'bonus_total' => $preview['bonus_total'],
                'allowance_total' => $preview['allowance_total'],
                'advance_total' => $preview['advance_total'],
                'loan_total' => $preview['loan_total'],
                'penalty_total' => $preview['penalty_total'],
                'shortage_total' => $preview['shortage_total'],
                'gross_salary' => $preview['gross_salary'],
                'cnss_employee_rate' => $preview['cnss_employee_rate'],
                'cnss_employee_amount' => $preview['cnss_employee_amount'],
                'cnss_employer_rate' => $preview['cnss_employer_rate'],
                'cnss_employer_amount' => $preview['cnss_employer_amount'],
                'professional_expense_amount' => $preview['professional_expense_amount'],
                'family_deduction_amount' => $preview['family_deduction_amount'],
                'taxable_gross' => $preview['taxable_gross'],
                'irpp_amount' => $preview['irpp_amount'],
                'net_taxable' => $preview['net_taxable'],
                'activity_breakdown' => $preview['activity_breakdown'],
                'net_salary' => $preview['net_salary'],
                'adjustments_breakdown' => $preview['adjustments_breakdown'],
                'notes' => $validated['notes'] ?? null,
                'generated_by' => auth()->id(),
            ]);

            $slip->save();

            return $slip->refresh();
        });
    }

    public function generatePayrollMass(string $period, ?int $depotId = null): int
    {
        $periodStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $this->assertPayrollPeriodIsEditable($periodStart);

        $employees = $this->employeesBaseQuery()
            ->where('status', 'active')
            ->when($depotId, function (Builder $builder) use ($depotId) {
                $builder->whereHas('depots', fn (Builder $depotQuery) => $depotQuery->where('depots.id', $depotId));
            })
            ->select(['id'])
            ->orderBy('id')
            ->get();

        $generated = 0;

        foreach ($employees as $employee) {
            $isFinalized = HrPayrollSlip::query()
                ->where('user_id', $employee->id)
                ->whereDate('period_month', $periodStart->toDateString())
                ->whereIn('status', ['paid', 'archived'])
                ->exists();

            if ($isFinalized) {
                continue;
            }

            $this->generatePayrollSlip([
                'user_id' => $employee->id,
                'period_month' => $periodStart->format('Y-m'),
            ]);

            $generated++;
        }

        return $generated;
    }

    public function transitionPayrollSlipStatus(HrPayrollSlip $slip, string $targetStatus): void
    {
        $allowedTransitions = [
            'draft' => ['calculated'],
            'calculated' => ['draft', 'verified_hr'],
            'verified_hr' => ['calculated', 'validated_direction'],
            'validated_direction' => ['verified_hr', 'paid', 'archived'],
            'validated' => ['paid', 'archived'],
            'paid' => ['archived'],
            'archived' => [],
        ];

        if ($slip->status === $targetStatus) {
            return;
        }

        if (!in_array($targetStatus, $allowedTransitions[$slip->status] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => 'Transition de statut non autorisee.',
            ]);
        }

        $periodStart = $slip->period_month ? $slip->period_month->copy()->startOfMonth() : null;

        if ($periodStart instanceof Carbon && !in_array($targetStatus, ['paid', 'archived'], true)) {
            $this->assertPayrollPeriodIsEditable($periodStart);
        }

        DB::transaction(function () use ($slip, $targetStatus) {
            if ($targetStatus === 'paid') {
                $this->settlePayrollAdjustments($slip);
            }

            $slip->update([
                'status' => $targetStatus,
                'validated_by' => in_array($targetStatus, ['verified_hr', 'validated_direction', 'paid', 'archived'], true)
                    ? auth()->id()
                    : $slip->validated_by,
                'paid_at' => $targetStatus === 'paid' ? now() : $slip->paid_at,
            ]);
        });
    }

    public function closePayrollPeriod(string $period, ?string $notes = null): HrPayrollPeriod
    {
        $periodStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $periodModel = $this->ensurePayrollPeriod($periodStart);
        $blockingSlips = HrPayrollSlip::query()
            ->whereDate('period_month', $periodStart->toDateString())
            ->whereIn('status', ['draft', 'calculated', 'verified_hr'])
            ->count();

        if ($blockingSlips > 0) {
            throw ValidationException::withMessages([
                'period_month' => 'Impossible de cloturer: certains bulletins ne sont pas encore valides direction.',
            ]);
        }

        $periodModel->update([
            'status' => 'closed',
            'notes' => $notes ?: $periodModel->notes,
            'closed_at' => now(),
            'closed_by' => auth()->id(),
        ]);

        return $periodModel->refresh();
    }

    public function reopenPayrollPeriod(string $period, ?string $notes = null): HrPayrollPeriod
    {
        $periodStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $periodModel = $this->ensurePayrollPeriod($periodStart);

        $periodModel->update([
            'status' => 'open',
            'notes' => $notes ?: $periodModel->notes,
            'reopened_at' => now(),
            'reopened_by' => auth()->id(),
        ]);

        return $periodModel->refresh();
    }

    private function advancedDashboardStats(): array
    {
        $employees = $this->employeesBaseQuery();

        return [
            'active_employees' => (clone $employees)->where('status', 'active')->count(),
            'inactive_employees' => (clone $employees)->where('status', 'inactive')->count(),
            'monthly_payroll' => (float) HrPayrollProfile::sum('base_salary'),
            'average_salary' => (float) round(HrPayrollProfile::avg('base_salary') ?? 0, 2),
            'pending_leaves' => HrLeaveRequest::where('status', 'pending')->count(),
            'approved_leaves_today' => HrLeaveRequest::where('status', 'approved')
                ->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today())
                ->count(),
            'expired_contracts' => HrEmployeeContract::where('status', 'expired')->count(),
            'expiring_contracts' => HrEmployeeContract::where('status', 'expiring_soon')->count(),
        ];
    }

    private function contractAlerts(): Collection
    {
        return HrEmployeeContract::with('employee:id,name,role,phone,profile_photo_path')
            ->whereIn('status', ['expired', 'expiring_soon'])
            ->orderBy('end_date')
            ->limit(8)
            ->get();
    }

    private function companyPayrollStats(Carbon $periodStart, Carbon $periodEnd): array
    {
        $periodSlips = HrPayrollSlip::query()
            ->whereDate('period_month', $periodStart->toDateString());

        return [
            'base_payroll' => round((float) HrPayrollProfile::sum('base_salary'), 2),
            'net_reference' => round((float) $this->employeesBaseQuery()->sum('net_salary'), 2),
            'gross_projected' => round((float) (clone $periodSlips)->sum('gross_salary'), 2),
            'net_projected' => round((float) (clone $periodSlips)->sum('net_salary'), 2),
            'outstanding_loans' => round((float) HrPayrollAdjustment::whereIn('type', ['loan', 'advance'])
                ->where('status', 'open')
                ->sum('remaining_amount'), 2),
            'monthly_penalties' => round((float) HrPayrollAdjustment::whereIn('type', ['penalty', 'shortage', 'lateness'])
                ->whereDate('effective_date', '>=', $periodStart->toDateString())
                ->whereDate('effective_date', '<=', $periodEnd->toDateString())
                ->sum('amount'), 2),
            'monthly_advances' => round((float) HrPayrollAdjustment::whereIn('type', ['advance', 'loan'])
                ->whereDate('effective_date', '>=', $periodStart->toDateString())
                ->whereDate('effective_date', '<=', $periodEnd->toDateString())
                ->sum('amount'), 2),
            'monthly_shortages' => round((float) HrPayrollAdjustment::where('type', 'shortage')
                ->whereDate('effective_date', '>=', $periodStart->toDateString())
                ->whereDate('effective_date', '<=', $periodEnd->toDateString())
                ->sum('amount'), 2),
            'recent_paid_slips' => HrPayrollSlip::where('status', 'paid')
                ->whereDate('period_month', $periodStart->toDateString())
                ->count(),
            'validated_slips' => HrPayrollSlip::where('status', 'validated_direction')
                ->whereDate('period_month', $periodStart->toDateString())
                ->count(),
            'employees_count' => $this->employeesBaseQuery()->count(),
            'closed_payment_operations' => round((float) PaymentOperation::where('status', 'closed')->sum('shipper_payment'), 2),
        ];
    }

    private function leaveCalendar(): Collection
    {
        return HrLeaveRequest::with('employee:id,name,role,profile_photo_path')
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('end_date', '>=', today())
            ->orderBy('start_date')
            ->limit(10)
            ->get();
    }

    private function employeesBaseQuery(): Builder
    {
        return User::query()
            ->whereIn('role', $this->employeeRoles)
            ->whereNotIn('role', ['shipper', 'expediteur']);
    }

    private function driversQuery(): Builder
    {
        return User::query()->whereIn('role', $this->driverRoles);
    }

    private function applyUserSearch(Builder $query, string $q): void
    {
        if ($q === '') {
            return;
        }

        $query->where(function (Builder $builder) use ($q) {
            $builder->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('role', 'like', "%{$q}%");
        });
    }

    private function employeeBreakdown(int $total): array
    {
        $rows = [
            ['key' => 'drivers', 'label' => 'Livreurs', 'count' => $this->driversQuery()->count(), 'color' => '#6C4CFF'],
            ['key' => 'managers', 'label' => 'Managers', 'count' => $this->employeesBaseQuery()->whereIn('role', $this->managerRoles)->count(), 'color' => '#3B82F6'],
            ['key' => 'support', 'label' => 'Support', 'count' => $this->employeesBaseQuery()->whereIn('role', ['service_client', 'agent_stock', 'chef_stock'])->count(), 'color' => '#22C55E'],
            ['key' => 'finance', 'label' => 'Finance / RH', 'count' => $this->employeesBaseQuery()->whereIn('role', ['rh', 'financier'])->count(), 'color' => '#F59E0B'],
            [
                'key' => 'other',
                'label' => 'Autres',
                'count' => $this->employeesBaseQuery()
                    ->whereNotIn('role', array_merge(
                        $this->driverRoles,
                        $this->managerRoles,
                        ['service_client', 'agent_stock', 'chef_stock', 'rh', 'financier']
                    ))
                    ->count(),
                'color' => '#A0AEC0',
            ],
        ];

        return collect($rows)
            ->map(fn (array $row) => [
                ...$row,
                'percentage' => $total > 0 ? round(($row['count'] / $total) * 100) : 0,
            ])
            ->values()
            ->all();
    }

    private function contractBreakdown(): array
    {
        $total = max(HrEmployeeContract::count(), 1);

        $rows = [
            ['key' => 'active', 'label' => 'Actifs', 'count' => HrEmployeeContract::where('status', 'active')->count(), 'color' => '#5AC878'],
            ['key' => 'expiring_soon', 'label' => 'Expiration proche', 'count' => HrEmployeeContract::where('status', 'expiring_soon')->count(), 'color' => '#F59E0B'],
            ['key' => 'expired', 'label' => 'Expires', 'count' => HrEmployeeContract::where('status', 'expired')->count(), 'color' => '#EF4444'],
        ];

        return collect($rows)
            ->map(fn (array $row) => [
                ...$row,
                'percentage' => round(($row['count'] / $total) * 100),
            ])
            ->values()
            ->all();
    }

    private function employeeTrend(): array
    {
        return collect(range(5, 0))
            ->map(function (int $monthsAgo) {
                $date = now()->copy()->subMonths($monthsAgo)->endOfMonth();

                return [
                    'label' => $date->format('M'),
                    'total' => $this->employeesBaseQuery()
                        ->whereDate('created_at', '<=', $date)
                        ->count(),
                ];
            })
            ->values()
            ->all();
    }

    private function leaveSummary(): array
    {
        $pending = HrLeaveRequest::where('status', 'pending')->count();

        $onLeaveToday = HrLeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->count();

        $thisMonth = HrLeaveRequest::whereMonth('start_date', now()->month)
            ->whereYear('start_date', now()->year)
            ->count();

        $upcomingLeaves = HrLeaveRequest::with('employee:id,name,role,profile_photo_path')
            ->where('status', 'approved')
            ->whereDate('start_date', '>', today())
            ->orderBy('start_date')
            ->limit(5)
            ->get();

        return [
            'pending' => $pending,
            'today' => $onLeaveToday,
            'on_leave_today' => $onLeaveToday,
            'month' => $thisMonth,
            'this_month' => $thisMonth,
            'upcoming' => $upcomingLeaves,
        ];
    }

    private function monthBirthdays(): array
    {
        return $this->employeesBaseQuery()
            ->whereNotNull('date_of_birth')
            ->whereMonth('date_of_birth', now()->month)
            ->orderByRaw("substr(date_of_birth, 6, 5)")
            ->limit(5)
            ->get()
            ->map(fn (User $user) => [
                'name' => $user->name,
                'role_label' => $this->roleLabel($user->role),
                'date_label' => optional($user->date_of_birth)->format('d/m'),
                'avatar' => $user->profile_photo_path ? asset('storage/' . $user->profile_photo_path) : null,
                'initials' => collect(explode(' ', $user->name))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                    ->implode(''),
            ])
            ->values()
            ->all();
    }

    private function alerts(): array
    {
        return [
            [
                'title' => 'Contrats expires',
                'count' => HrEmployeeContract::where('status', 'expired')->count(),
                'description' => 'contrat(s) a regulariser',
                'tone' => 'danger',
                'link' => route('hr.contracts.index', ['status' => 'expired']),
            ],
            [
                'title' => 'Documents a valider',
                'count' => DriverDocument::where('status', 'pending')->count(),
                'description' => 'piece(s) en attente RH',
                'tone' => 'warning',
                'link' => route('hr.documents.index', ['status' => 'pending']),
            ],
            [
                'title' => 'Conges en attente',
                'count' => HrLeaveRequest::where('status', 'pending')->count(),
                'description' => 'demande(s) a traiter',
                'tone' => 'info',
                'link' => route('hr.leaves.index', ['status' => 'pending']),
            ],
        ];
    }

    private function resolvePayrollPeriod(string $period = ''): array
    {
        $current = now()->startOfMonth();

        if ($period !== '' && preg_match('/^\d{4}-\d{2}$/', $period) === 1) {
            $current = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        }

        return [
            'start' => $current,
            'end' => $current->copy()->endOfMonth(),
            'label' => $current->format('m/Y'),
        ];
    }

    private function depotOptions(): Collection
    {
        return Depot::query()
            ->select(['id', 'code', 'name', 'status'])
            ->where('status', 'active')
            ->orderBy('code')
            ->orderBy('name')
            ->get();
    }

    private function ensurePayrollPeriod(Carbon $periodStart): HrPayrollPeriod
    {
        $existing = HrPayrollPeriod::query()
            ->whereDate('period_month', $periodStart->toDateString())
            ->first();

        if ($existing instanceof HrPayrollPeriod) {
            return $existing;
        }

        return HrPayrollPeriod::create([
            'period_month' => $periodStart->toDateString(),
            'status' => 'open',
            'settings' => $this->defaultPayrollRules(),
        ]);
    }

    private function payrollRules(HrPayrollPeriod $period): array
    {
        return array_replace_recursive($this->defaultPayrollRules(), $period->settings ?? []);
    }

    private function defaultPayrollRules(): array
    {
        return [
            'cnss_employee_rate' => 9.18,
            'cnss_employer_rate' => 16.57,
            'monthly_cnss_ceiling' => 6000.0,
            'annual_cnss_ceiling' => 72000.0,
            'professional_expense_rate' => 10.0,
            'professional_expense_cap_annual' => 2000.0,
            'family_head_deduction_annual' => 300.0,
            'child_deduction_annual' => 100.0,
            'max_children_deduction' => 4,
            'default_transport_allowance' => 150.0,
            'default_attendance_bonus' => 50.0,
            'default_meal_allowance' => 0.0,
            'default_phone_allowance' => 0.0,
            'default_delivery_rate' => 8.0,
            'default_payment_mode' => 'virement',
            'currency' => 'DT - Dinar tunisien',
            'decimal_format' => '1000,00',
            'payroll_frequency' => 'mensuelle',
            'week_start_day' => 'lundi',
            'pay_day' => 28,
            'rounding_mode' => 'unite',
            'auto_overtime' => true,
            'auto_absence_deduction' => true,
            'auto_penalties' => true,
            'pdf_signature_enabled' => true,
            'irpp_brackets' => [
                ['up_to' => 5000, 'rate' => 0],
                ['up_to' => 10000, 'rate' => 26],
                ['up_to' => 20000, 'rate' => 28],
                ['up_to' => 30000, 'rate' => 32],
                ['up_to' => 50000, 'rate' => 35],
                ['up_to' => null, 'rate' => 40],
            ],
        ];
    }

    private function normalizeIrppBrackets(array $brackets): array
    {
        return collect($brackets)
            ->map(function ($row) {
                if (!is_array($row) || !array_key_exists('rate', $row)) {
                    throw ValidationException::withMessages([
                        'irpp_brackets_json' => 'Chaque tranche IRPP doit contenir les cles up_to et rate.',
                    ]);
                }

                return [
                    'up_to' => isset($row['up_to']) && $row['up_to'] !== '' ? round((float) $row['up_to'], 2) : null,
                    'rate' => round((float) $row['rate'], 2),
                ];
            })
            ->values()
            ->all();
    }

    private function resolveSelectedEmployee(?int $employeeId, ?int $depotId = null): ?User
    {
        $query = $this->employeesBaseQuery();

        if ($depotId) {
            $query->whereHas('depots', fn (Builder $builder) => $builder->where('depots.id', $depotId));
        }

        if (!$employeeId) {
            return $query->orderBy('name')->first();
        }

        return $query->find($employeeId) ?? $this->employeesBaseQuery()->find($employeeId);
    }

    private function ensurePayrollProfile(User $employee, ?array $rules = null): HrPayrollProfile
    {
        $profile = $employee->hrPayrollProfile;

        if ($profile instanceof HrPayrollProfile) {
            return $profile;
        }

        $latestContract = $employee->hrContracts()->first();
        $rules ??= $this->payrollRules($this->ensurePayrollPeriod(now()->startOfMonth()));

        $profile = HrPayrollProfile::create([
            'user_id' => $employee->id,
            'base_salary' => (float) ($latestContract?->salary_amount ?? $employee->net_salary ?? 0),
            'transport_allowance' => (float) ($rules['default_transport_allowance'] ?? 0),
            'attendance_bonus' => (float) ($rules['default_attendance_bonus'] ?? 0),
            'meal_allowance' => (float) ($rules['default_meal_allowance'] ?? 0),
            'phone_allowance' => (float) ($rules['default_phone_allowance'] ?? 0),
            'performance_bonus' => 0,
            'monthly_leave_accrual_rate' => 1.75,
            'delivery_rate' => (float) (($employee->delivered_rate ?? 0) ?: ($rules['default_delivery_rate'] ?? 0)),
            'delivery_target' => 0,
            'target_bonus' => 0,
            'fuel_allowance_per_km' => 0,
            'return_penalty_rate' => 0,
            'payment_mode' => (string) ($rules['default_payment_mode'] ?? 'virement'),
            'notes' => 'Profil salaire cree automatiquement.',
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        $employee->setRelation('hrPayrollProfile', $profile);

        return $profile;
    }

    private function previewPayrollSlip(
        User $employee,
        Carbon $periodStart,
        ?HrPayrollPeriod $period = null,
        ?array $rules = null
    ): array
    {
        $period ??= $this->ensurePayrollPeriod($periodStart);
        $rules ??= $this->payrollRules($period);
        $profile = $this->ensurePayrollProfile($employee, $rules);
        $periodEnd = $periodStart->copy()->endOfMonth();
        $contract = $employee->hrContracts()->latest('start_date')->first();
        $isIndependent = $this->isIndependentContract($contract);

        $baseSalary = round((float) $profile->base_salary, 2);
        $netReferenceSalary = round((float) ($employee->net_salary ?? $baseSalary), 2);
        $deliveryRate = round((float) $profile->delivery_rate, 2);
        $transportAllowance = round((float) $profile->transport_allowance, 2);
        $mealAllowance = round((float) $profile->meal_allowance, 2);
        $phoneAllowance = round((float) $profile->phone_allowance, 2);
        $performanceBonus = round((float) $profile->performance_bonus, 2);
        $deliveryTarget = (int) ($profile->delivery_target ?? 0);
        $targetBonus = 0.0;

        $activity = $this->driverActivityForPayroll($employee, $periodStart, $periodEnd);
        $leaveImpact = $this->leaveImpactForPayroll($employee, $periodStart, $periodEnd);
        $attendanceBonus = $this->attendanceBonusFor($profile, $leaveImpact);
        $deliveredOrdersCount = (int) $activity['delivered_orders_count'];
        $workedRunsheetsCount = (int) $activity['worked_runsheets_count'];
        $returnedOrdersCount = (int) $activity['returned_orders_count'];
        $cancelledOrdersCount = (int) $activity['cancelled_orders_count'];
        $deliveryBonus = round($deliveryRate * $deliveredOrdersCount, 2);
        $targetBonus = $deliveryTarget > 0 && $deliveredOrdersCount >= $deliveryTarget
            ? round((float) $profile->target_bonus, 2)
            : 0.0;
        $fuelAllowance = round((float) $profile->fuel_allowance_per_km * (float) $activity['distance_km'], 2);
        $returnRate = $deliveredOrdersCount + $returnedOrdersCount > 0
            ? round(($returnedOrdersCount / ($deliveredOrdersCount + $returnedOrdersCount)) * 100, 2)
            : 0.0;
        $returnPenaltyTotal = round((float) $profile->return_penalty_rate * $returnedOrdersCount, 2);

        $adjustments = $employee->hrPayrollAdjustments()
            ->where('status', 'open')
            ->whereDate('effective_date', '<=', $periodEnd->toDateString())
            ->get();

        $totals = [
            'bonus_total' => 0.0,
            'allowance_total' => 0.0,
            'advance_total' => 0.0,
            'loan_total' => 0.0,
            'penalty_total' => 0.0,
            'shortage_total' => 0.0,
            'overtime_total' => 0.0,
            'late_penalty_total' => 0.0,
        ];

        $breakdown = [];

        foreach ($adjustments as $adjustment) {
            $appliedAmount = $this->appliedAdjustmentAmount($adjustment);

            if ($appliedAmount <= 0) {
                continue;
            }

            $breakdown[] = [
                'id' => $adjustment->id,
                'type' => $adjustment->type,
                'label' => $adjustment->label,
                'applied_amount' => $appliedAmount,
            ];

            match ($adjustment->type) {
                'bonus' => $totals['bonus_total'] += $appliedAmount,
                'allowance' => $totals['allowance_total'] += $appliedAmount,
                'advance' => $totals['advance_total'] += $appliedAmount,
                'loan' => $totals['loan_total'] += $appliedAmount,
                'penalty' => $totals['penalty_total'] += $appliedAmount,
                'shortage' => $totals['shortage_total'] += $appliedAmount,
                'overtime' => $totals['overtime_total'] += $appliedAmount,
                'lateness' => $totals['late_penalty_total'] += $appliedAmount,
                default => null,
            };
        }

        $absenceDeduction = (bool) ($rules['auto_absence_deduction'] ?? true)
            ? round((float) $leaveImpact['unpaid_absence_deduction'], 2)
            : 0.0;
        $overtimeTotal = (bool) ($rules['auto_overtime'] ?? true)
            ? round((float) $totals['overtime_total'], 2)
            : 0.0;
        $returnPenaltyTotal = (bool) ($rules['auto_penalties'] ?? true) ? $returnPenaltyTotal : 0.0;
        $latePenaltyTotal = (bool) ($rules['auto_penalties'] ?? true)
            ? round((float) $totals['late_penalty_total'], 2)
            : 0.0;
        $penaltyTotal = (bool) ($rules['auto_penalties'] ?? true)
            ? round((float) $totals['penalty_total'], 2)
            : 0.0;
        $shortageTotal = (bool) ($rules['auto_penalties'] ?? true)
            ? round((float) $totals['shortage_total'], 2)
            : 0.0;

        $earningsSubtotal = round(
            $baseSalary
            + $deliveryBonus
            + $targetBonus
            + $transportAllowance
            + $attendanceBonus
            + $mealAllowance
            + $phoneAllowance
            + $performanceBonus
            + $fuelAllowance
            + $totals['bonus_total']
            + $totals['allowance_total'],
            2
        );

        $grossSalary = max(0, round(
            $earningsSubtotal
            + $overtimeTotal
            - $absenceDeduction
            - $returnPenaltyTotal
            - $latePenaltyTotal,
            2
        ));

        $cnssEmployeeRate = $isIndependent ? 0.0 : round((float) ($rules['cnss_employee_rate'] ?? 0), 2);
        $cnssEmployerRate = $isIndependent ? 0.0 : round((float) ($rules['cnss_employer_rate'] ?? 0), 2);
        $cnssBase = $grossSalary;
        $monthlyCnssCeiling = round((float) ($rules['monthly_cnss_ceiling'] ?? 0), 2);

        if ($monthlyCnssCeiling > 0) {
            $cnssBase = min($grossSalary, $monthlyCnssCeiling);
        }

        $cnssEmployeeAmount = round($cnssBase * ($cnssEmployeeRate / 100), 2);
        $cnssEmployerAmount = round($cnssBase * ($cnssEmployerRate / 100), 2);
        $taxableGross = max(0, round($grossSalary - $cnssEmployeeAmount, 2));
        $professionalExpenseAmount = $isIndependent
            ? 0.0
            : $this->professionalExpenseForPeriod($taxableGross, $rules);
        $familyDeductionAmount = $isIndependent
            ? 0.0
            : $this->familyDeductionForEmployee($employee, $rules);
        $netTaxable = max(0, round($taxableGross - $professionalExpenseAmount - $familyDeductionAmount, 2));
        $irppAmount = $isIndependent
            ? 0.0
            : $this->monthlyIrpp($netTaxable, $rules);

        $netSalary = round(
            $grossSalary
            - $cnssEmployeeAmount
            - $irppAmount
            - $totals['advance_total']
            - $totals['loan_total']
            - $penaltyTotal
            - $shortageTotal,
            2
        );

        $rows = $this->payrollRows([
            'base_salary' => $baseSalary,
            'transport_allowance' => $transportAllowance,
            'attendance_bonus' => $attendanceBonus,
            'meal_allowance' => $mealAllowance,
            'phone_allowance' => $phoneAllowance,
            'performance_bonus' => $performanceBonus,
            'delivery_bonus' => $deliveryBonus,
            'target_bonus' => $targetBonus,
            'fuel_allowance' => $fuelAllowance,
            'overtime_total' => $overtimeTotal,
            'bonus_total' => round($totals['bonus_total'], 2),
            'allowance_total' => round($totals['allowance_total'], 2),
            'absence_deduction' => $absenceDeduction,
            'return_penalty_total' => $returnPenaltyTotal,
            'late_penalty_total' => $latePenaltyTotal,
            'cnss_employee_amount' => $cnssEmployeeAmount,
            'irpp_amount' => $irppAmount,
            'advance_total' => round($totals['advance_total'], 2),
            'loan_total' => round($totals['loan_total'], 2),
            'penalty_total' => $penaltyTotal,
            'shortage_total' => $shortageTotal,
        ]);

        return [
            'period' => $period,
            'period_status' => $period->status,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'period_label' => $periodStart->format('m/Y'),
            'base_salary' => $baseSalary,
            'net_reference_salary' => $netReferenceSalary,
            'delivery_rate' => $deliveryRate,
            'delivered_orders_count' => $deliveredOrdersCount,
            'returned_orders_count' => $returnedOrdersCount,
            'cancelled_orders_count' => $cancelledOrdersCount,
            'worked_runsheets_count' => $workedRunsheetsCount,
            'delivery_bonus' => $deliveryBonus,
            'delivery_target' => $deliveryTarget,
            'target_bonus' => $targetBonus,
            'return_rate' => $returnRate,
            'return_penalty_total' => $returnPenaltyTotal,
            'late_penalty_total' => $latePenaltyTotal,
            'overtime_total' => $overtimeTotal,
            'transport_allowance' => $transportAllowance,
            'attendance_bonus' => $attendanceBonus,
            'meal_allowance' => $mealAllowance,
            'phone_allowance' => $phoneAllowance,
            'performance_bonus' => $performanceBonus,
            'fuel_allowance' => $fuelAllowance,
            'distance_km' => round((float) $activity['distance_km'], 2),
            'cash_collected_total' => round((float) $activity['cash_collected_total'], 2),
            'presence_days' => round((float) $leaveImpact['presence_days'], 2),
            'absence_days' => round((float) $leaveImpact['absence_days'], 2),
            'bonus_total' => round($totals['bonus_total'], 2),
            'allowance_total' => round($totals['allowance_total'], 2),
            'advance_total' => round($totals['advance_total'], 2),
            'loan_total' => round($totals['loan_total'], 2),
            'penalty_total' => $penaltyTotal,
            'shortage_total' => $shortageTotal,
            'cnss_employee_rate' => $cnssEmployeeRate,
            'cnss_employee_amount' => $cnssEmployeeAmount,
            'cnss_employer_rate' => $cnssEmployerRate,
            'cnss_employer_amount' => $cnssEmployerAmount,
            'professional_expense_amount' => $professionalExpenseAmount,
            'family_deduction_amount' => $familyDeductionAmount,
            'taxable_gross' => $taxableGross,
            'irpp_amount' => $irppAmount,
            'net_taxable' => $netTaxable,
            'gross_salary' => $grossSalary,
            'net_salary' => max(0, $netSalary),
            'earning_rows' => $rows['earnings'],
            'deduction_rows' => $rows['deductions'],
            'activity_breakdown' => $activity,
            'adjustments_breakdown' => $breakdown,
        ];
    }

    private function attendanceBonusFor(HrPayrollProfile $profile, array $leaveImpact): float
    {
        $bonus = round((float) $profile->attendance_bonus, 2);

        if ($bonus <= 0) {
            return 0.0;
        }

        $workingDays = max((float) ($leaveImpact['working_days_in_month'] ?? 0), 1.0);
        $unpaidDays = max((float) ($leaveImpact['unpaid_absence_days'] ?? 0), 0.0);
        $ratio = max(0, min(1, ($workingDays - $unpaidDays) / $workingDays));

        return round($bonus * $ratio, 2);
    }

    private function leaveImpactForPayroll(User $employee, Carbon $periodStart, Carbon $periodEnd): array
    {
        $attendanceImpact = app(AttendanceService::class)
            ->attendanceImpactForPayroll($employee, $periodStart, $periodEnd);

        if (is_array($attendanceImpact)) {
            return $attendanceImpact;
        }

        $workingDays = $this->countWorkingDays($periodStart, $periodEnd);
        $approvedLeaves = HrLeaveRequest::query()
            ->where('user_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $periodEnd->toDateString())
            ->whereDate('end_date', '>=', $periodStart->toDateString())
            ->get();

        $absenceDays = 0.0;
        $unpaidAbsenceDays = 0.0;

        foreach ($approvedLeaves as $leave) {
            $intersectionStart = $leave->start_date->copy()->startOfDay()->max($periodStart);
            $intersectionEnd = $leave->end_date->copy()->startOfDay()->min($periodEnd);

            if ($intersectionStart->gt($intersectionEnd)) {
                continue;
            }

            $overlapWorkingDays = $this->countWorkingDays($intersectionStart, $intersectionEnd);
            $absenceDays += $overlapWorkingDays;

            if ($leave->type === 'unpaid') {
                $unpaidAbsenceDays += $overlapWorkingDays;
            }
        }

        $dailyBase = $workingDays > 0 ? round((float) $employee->hrPayrollProfile?->base_salary / $workingDays, 4) : 0.0;

        return [
            'working_days_in_month' => round($workingDays, 2),
            'absence_days' => round($absenceDays, 2),
            'unpaid_absence_days' => round($unpaidAbsenceDays, 2),
            'presence_days' => round(max($workingDays - $absenceDays, 0), 2),
            'unpaid_absence_deduction' => round($dailyBase * $unpaidAbsenceDays, 2),
        ];
    }

    private function driverActivityForPayroll(User $employee, Carbon $periodStart, Carbon $periodEnd): array
    {
        $empty = [
            'worked_runsheets_count' => 0,
            'delivered_orders_count' => 0,
            'returned_orders_count' => 0,
            'cancelled_orders_count' => 0,
            'distance_km' => 0.0,
            'cash_collected_total' => 0.0,
            'return_rate' => 0.0,
        ];

        if (!in_array((string) $employee->role, $this->driverRoles, true)) {
            return $empty;
        }

        $runsheets = Runsheet::query()
            ->where('driver_id', $employee->id)
            ->where(function (Builder $builder) use ($periodStart, $periodEnd) {
                $builder->whereBetween('opened_at', [$periodStart->toDateTimeString(), $periodEnd->toDateTimeString()])
                    ->orWhereBetween('closed_at', [$periodStart->toDateTimeString(), $periodEnd->toDateTimeString()]);
            })
            ->with(['orders'])
            ->get();

        $orders = $runsheets
            ->flatMap(fn (Runsheet $runsheet) => $runsheet->orders)
            ->unique('id')
            ->values();

        $delivered = $orders->filter(fn (Order $order) => in_array((string) $order->order_status, $this->deliveredStatuses(), true));
        $returned = $orders->filter(fn (Order $order) => in_array((string) $order->order_status, $this->returnedStatuses(), true));
        $cancelled = $orders->filter(fn (Order $order) => $this->isCancelledStatus((string) $order->order_status, (string) ($order->sub_status ?? '')));

        return [
            'worked_runsheets_count' => $runsheets->count(),
            'delivered_orders_count' => $delivered->count(),
            'returned_orders_count' => $returned->count(),
            'cancelled_orders_count' => $cancelled->count(),
            'distance_km' => round($this->approximateRunsheetDistanceKm($employee, $orders), 2),
            'cash_collected_total' => round((float) $delivered->sum('total'), 2),
            'return_rate' => ($delivered->count() + $returned->count()) > 0
                ? round(($returned->count() / ($delivered->count() + $returned->count())) * 100, 2)
                : 0.0,
        ];
    }

    private function approximateRunsheetDistanceKm(User $employee, Collection $orders): float
    {
        $points = $orders
            ->filter(fn (Order $order) => filled($order->latitude ?? null) && filled($order->longitude ?? null))
            ->map(fn (Order $order) => ['lat' => (float) $order->latitude, 'lng' => (float) $order->longitude])
            ->values();

        if ($points->isEmpty()) {
            return 0.0;
        }

        $employee->loadMissing('depots:id,location,code,name');
        $origin = $this->parseCoordinates((string) optional($employee->depots->first())->location);
        $distance = 0.0;
        $previous = $origin ?? $points->first();

        foreach ($points as $point) {
            $distance += $this->haversineKm($previous['lat'], $previous['lng'], $point['lat'], $point['lng']);
            $previous = $point;
        }

        if ($origin) {
            $distance += $this->haversineKm($previous['lat'], $previous['lng'], $origin['lat'], $origin['lng']);
        }

        return $distance;
    }

    private function parseCoordinates(?string $location): ?array
    {
        $raw = trim((string) $location);

        if ($raw === '') {
            return null;
        }

        if (!preg_match('/(-?\d+(?:\.\d+)?)\s*[,;\/]\s*(-?\d+(?:\.\d+)?)/', $raw, $matches)) {
            return null;
        }

        return [
            'lat' => (float) $matches[1],
            'lng' => (float) $matches[2],
        ];
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadius * asin(min(1, sqrt($a)));
    }

    private function professionalExpenseForPeriod(float $taxableGross, array $rules): float
    {
        $annualBase = max($taxableGross, 0) * 12;
        $expenseRate = max((float) ($rules['professional_expense_rate'] ?? 0), 0) / 100;
        $cap = max((float) ($rules['professional_expense_cap_annual'] ?? 0), 0);
        $annualExpense = min($annualBase * $expenseRate, $cap);

        return round($annualExpense / 12, 2);
    }

    private function familyDeductionForEmployee(User $employee, array $rules): float
    {
        $headDeduction = (bool) $employee->is_head_of_family
            ? max((float) ($rules['family_head_deduction_annual'] ?? 0), 0)
            : 0.0;
        $childDeduction = min(
            max((int) ($employee->children_count ?? 0), 0),
            max((int) ($rules['max_children_deduction'] ?? 0), 0)
        ) * max((float) ($rules['child_deduction_annual'] ?? 0), 0);

        return round(($headDeduction + $childDeduction) / 12, 2);
    }

    private function monthlyIrpp(float $monthlyNetTaxable, array $rules): float
    {
        $annualTaxable = max($monthlyNetTaxable, 0) * 12;
        $annualTax = 0.0;
        $previousCap = 0.0;

        foreach ($rules['irpp_brackets'] ?? [] as $bracket) {
            $cap = isset($bracket['up_to']) ? (float) $bracket['up_to'] : null;
            $rate = max((float) ($bracket['rate'] ?? 0), 0) / 100;

            if ($cap === null) {
                $annualTax += max($annualTaxable - $previousCap, 0) * $rate;
                break;
            }

            if ($annualTaxable <= $previousCap) {
                break;
            }

            $taxableSlice = min($annualTaxable, $cap) - $previousCap;
            $annualTax += max($taxableSlice, 0) * $rate;
            $previousCap = $cap;
        }

        return round($annualTax / 12, 2);
    }

    private function payrollRows(array $values): array
    {
        $earnings = [
            ['label' => 'Salaire de base', 'amount' => $values['base_salary'] ?? 0],
            ['label' => 'Indemnite transport', 'amount' => $values['transport_allowance'] ?? 0],
            ['label' => 'Prime presence', 'amount' => $values['attendance_bonus'] ?? 0],
            ['label' => 'Prime panier', 'amount' => $values['meal_allowance'] ?? 0],
            ['label' => 'Prime telephone', 'amount' => $values['phone_allowance'] ?? 0],
            ['label' => 'Prime rendement', 'amount' => $values['performance_bonus'] ?? 0],
            ['label' => 'Variable livraison', 'amount' => $values['delivery_bonus'] ?? 0],
            ['label' => 'Bonus objectif', 'amount' => $values['target_bonus'] ?? 0],
            ['label' => 'Carburant / kilometre', 'amount' => $values['fuel_allowance'] ?? 0],
            ['label' => 'Heures supplementaires', 'amount' => $values['overtime_total'] ?? 0],
            ['label' => 'Primes diverses', 'amount' => $values['bonus_total'] ?? 0],
            ['label' => 'Indemnites diverses', 'amount' => $values['allowance_total'] ?? 0],
        ];

        $deductions = [
            ['label' => 'Absence sans solde', 'amount' => $values['absence_deduction'] ?? 0],
            ['label' => 'Penalite retours', 'amount' => $values['return_penalty_total'] ?? 0],
            ['label' => 'Penalite retard', 'amount' => $values['late_penalty_total'] ?? 0],
            ['label' => 'CNSS salarie', 'amount' => $values['cnss_employee_amount'] ?? 0],
            ['label' => 'IRPP', 'amount' => $values['irpp_amount'] ?? 0],
            ['label' => 'Avance', 'amount' => $values['advance_total'] ?? 0],
            ['label' => 'Pret', 'amount' => $values['loan_total'] ?? 0],
            ['label' => 'Penalite disciplinaire', 'amount' => $values['penalty_total'] ?? 0],
            ['label' => 'Manque caisse', 'amount' => $values['shortage_total'] ?? 0],
        ];

        return [
            'earnings' => collect($earnings)->filter(fn (array $row) => round((float) $row['amount'], 2) > 0 || $row['label'] === 'Salaire de base')->values()->all(),
            'deductions' => collect($deductions)->filter(fn (array $row) => round((float) $row['amount'], 2) > 0)->values()->all(),
        ];
    }

    private function isIndependentContract(?HrEmployeeContract $contract): bool
    {
        return in_array((string) ($contract?->contract_type ?? ''), ['prestataire', 'freelance', 'independant', 'livreur_independant'], true);
    }

    private function assertPayrollPeriodIsEditable(Carbon $periodStart): void
    {
        $period = $this->ensurePayrollPeriod($periodStart);

        if ($period->status === 'closed') {
            throw ValidationException::withMessages([
                'period_month' => 'La periode est cloturee et ne peut plus etre modifiee.',
            ]);
        }
    }

    private function settlePayrollAdjustments(HrPayrollSlip $slip): void
    {
        foreach ($slip->adjustments_breakdown ?? [] as $row) {
            $adjustmentId = (int) ($row['id'] ?? 0);
            $appliedAmount = round((float) ($row['applied_amount'] ?? 0), 2);

            if ($adjustmentId <= 0 || $appliedAmount <= 0) {
                continue;
            }

            $adjustment = HrPayrollAdjustment::find($adjustmentId);

            if (!$adjustment instanceof HrPayrollAdjustment || $adjustment->status !== 'open') {
                continue;
            }

            $remaining = max(0, round((float) $adjustment->remaining_amount - $appliedAmount, 2));

            $adjustment->update([
                'remaining_amount' => $remaining,
                'status' => $remaining <= 0 ? 'closed' : 'open',
                'settled_at' => $remaining <= 0 ? now() : null,
            ]);
        }
    }

    private function returnedStatuses(): array
    {
        return [
            'Retour',
            'Retour depot',
            'Retour expéditeur',
            'Retourné',
            'Retourne',
            'Refusé',
            'Refuse',
        ];
    }

    private function isCancelledStatus(string $status, string $subStatus = ''): bool
    {
        $normalized = mb_strtolower($status . ' ' . $subStatus);

        return str_contains($normalized, 'annul')
            || str_contains($normalized, 'echec')
            || str_contains($normalized, 'refus')
            || str_contains($normalized, 'cancel');
    }

    private function appliedAdjustmentAmount(HrPayrollAdjustment $adjustment): float
    {
        $remaining = round((float) $adjustment->remaining_amount, 2);

        if ($remaining <= 0) {
            return 0.0;
        }

        $monthlyDeduction = round((float) ($adjustment->monthly_deduction ?? 0), 2);

        if ($monthlyDeduction > 0) {
            return min($remaining, $monthlyDeduction);
        }

        return $remaining;
    }

    private function adjustmentSummaryFor(User $employee): array
    {
        $summary = [
            'loan' => 0.0,
            'advance' => 0.0,
            'penalty' => 0.0,
            'shortage' => 0.0,
            'bonus' => 0.0,
            'allowance' => 0.0,
            'overtime' => 0.0,
            'lateness' => 0.0,
        ];

        $employee->hrPayrollAdjustments()
            ->where('status', 'open')
            ->get()
            ->each(function (HrPayrollAdjustment $adjustment) use (&$summary) {
                $summary[$adjustment->type] = round(
                    ($summary[$adjustment->type] ?? 0) + (float) $adjustment->remaining_amount,
                    2
                );
            });

        return $summary;
    }

    private function leaveCoefficientFor(User $employee): float
    {
        return round((float) ($employee->hrPayrollProfile?->monthly_leave_accrual_rate ?? 1.75), 2);
    }

    private function countWorkingDays(Carbon $start, Carbon $end): float
    {
        $days = 0;
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            if (!$cursor->isSunday()) {
                $days++;
            }

            $cursor->addDay();
        }

        return (float) $days;
    }

    private function deductedLeaveDays(string $type, float $workingDays): float
    {
        return match ($type) {
            'annual', 'exceptional' => round($workingDays, 2),
            'sick', 'unpaid', 'maternity', 'paternity', 'accident', 'recovery' => 0.0,
            default => round($workingDays, 2),
        };
    }

    private function refreshLeaveBalance(int $userId, int $year): void
    {
        $employee = $this->employeesBaseQuery()->find($userId);

        if (!$employee instanceof User) {
            return;
        }

        $snapshot = $this->leaveBalanceSnapshot($employee, $year);
        $existing = HrLeaveBalance::firstOrNew([
            'user_id' => $userId,
            'year' => $year,
        ]);

        if (!$existing->exists) {
            $existing->opening_balance = $snapshot['opening_balance'];
        }

        $existing->fill([
            'acquired_days' => $snapshot['acquired_days'],
            'used_days' => $snapshot['used_days'],
            'pending_days' => $snapshot['pending_days'],
            'remaining_days' => $snapshot['remaining_days'],
        ]);

        $existing->save();
    }

    private function leaveBalanceSnapshot(User $employee, int $year): array
    {
        $openingBalance = $this->openingBalanceFor((int) $employee->id, $year);
        $monthlyRate = $this->leaveCoefficientFor($employee);
        $acquiredMonths = $this->accruedMonthsForYear($employee, $year);
        $acquiredDays = round($monthlyRate * $acquiredMonths, 2);

        $usedDays = round((float) HrLeaveRequest::where('user_id', $employee->id)
            ->where('status', 'approved')
            ->whereYear('start_date', $year)
            ->sum('deducted_days_count'), 2);

        $pendingDays = round((float) HrLeaveRequest::where('user_id', $employee->id)
            ->where('status', 'pending')
            ->whereYear('start_date', $year)
            ->sum('deducted_days_count'), 2);

        $remainingDays = round(($openingBalance + $acquiredDays) - $usedDays, 2);

        return [
            'opening_balance' => round($openingBalance, 2),
            'acquired_days' => $acquiredDays,
            'used_days' => $usedDays,
            'pending_days' => $pendingDays,
            'remaining_days' => $remainingDays,
            'available_after_pending' => round($remainingDays - $pendingDays, 2),
            'monthly_rate' => $monthlyRate,
            'acquired_months' => $acquiredMonths,
        ];
    }

    private function openingBalanceFor(int $userId, int $year): float
    {
        $existing = HrLeaveBalance::where('user_id', $userId)
            ->where('year', $year)
            ->first();

        if ($existing instanceof HrLeaveBalance && $existing->exists) {
            return round((float) $existing->opening_balance, 2);
        }

        $previous = HrLeaveBalance::where('user_id', $userId)
            ->where('year', $year - 1)
            ->first();

        return $previous instanceof HrLeaveBalance
            ? max(0, round((float) $previous->remaining_days, 2))
            : 0.0;
    }

    private function accruedMonthsForYear(User $employee, int $year): int
    {
        $employmentStart = $this->employmentStartDate($employee)->startOfMonth();
        $yearStart = Carbon::create($year, 1, 1)->startOfMonth();
        $yearEnd = Carbon::create($year, 12, 31)->endOfMonth();
        $todayEnd = now()->endOfMonth();

        $from = $employmentStart->greaterThan($yearStart) ? $employmentStart : $yearStart;
        $to = $year < (int) now()->year ? $yearEnd : ($todayEnd->lessThan($yearEnd) ? $todayEnd : $yearEnd);

        if ($from->greaterThan($to)) {
            return 0;
        }

        return $from->diffInMonths($to) + 1;
    }

    private function employmentStartDate(User $employee): Carbon
    {
        $contractStart = $employee->hrContracts()->orderBy('start_date')->value('start_date');

        return Carbon::parse($contractStart ?? $employee->activated_at ?? $employee->created_at ?? now());
    }

    private function assertNoOverlappingLeave(int $userId, Carbon $start, Carbon $end, ?int $ignoreId = null): void
    {
        $query = HrLeaveRequest::where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString());

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'start_date' => 'Une autre demande de conge couvre deja cette periode.',
            ]);
        }
    }

    private function assertSufficientLeaveBalance(User $employee, int $year, float $deductedDays): void
    {
        $balance = $this->leaveBalanceSnapshot($employee, $year);

        if (($balance['available_after_pending'] + 0.0001) < $deductedDays) {
            throw ValidationException::withMessages([
                'type' => 'Le solde de conges annuels est insuffisant pour cette demande.',
            ]);
        }
    }

    private function findEligibleEmployee(int $userId): User
    {
        $employee = $this->employeesBaseQuery()->find($userId);

        if (!$employee instanceof User) {
            throw ValidationException::withMessages([
                'user_id' => 'Ce compte n est pas eligible dans le module RH.',
            ]);
        }

        return $employee;
    }

    private function leaveHistorySummary(?int $employeeId = null): array
    {
        $year = now()->year;
        $leaves = HrLeaveRequest::query();
        $balances = HrLeaveBalance::where('year', $year);

        if ($employeeId) {
            $leaves->where('user_id', $employeeId);
            $balances->where('user_id', $employeeId);
        }

        return [
            'average_balance' => round((float) $balances->avg('remaining_days'), 2),
            'total_used' => round((float) (clone $leaves)->where('status', 'approved')->sum('deducted_days_count'), 2),
            'approved' => (clone $leaves)->where('status', 'approved')->count(),
            'pending' => (clone $leaves)->where('status', 'pending')->count(),
            'rejected' => (clone $leaves)->where('status', 'rejected')->count(),
            'today' => (clone $leaves)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today())
                ->count(),
        ];
    }

    private function payrollStatusSummary(Carbon $periodStart, ?int $depotId = null): array
    {
        $employeesQuery = $this->employeesBaseQuery()->where('status', 'active');
        $slipsQuery = HrPayrollSlip::query()->whereDate('period_month', $periodStart->toDateString());

        if ($depotId) {
            $employeesQuery->whereHas('depots', fn (Builder $builder) => $builder->where('depots.id', $depotId));
            $slipsQuery->whereHas('employee.depots', fn (Builder $builder) => $builder->where('depots.id', $depotId));
        }

        $statusCounts = [
            'draft' => (clone $slipsQuery)->where('status', 'draft')->count(),
            'calculated' => (clone $slipsQuery)->where('status', 'calculated')->count(),
            'verified_hr' => (clone $slipsQuery)->where('status', 'verified_hr')->count(),
            'validated_direction' => (clone $slipsQuery)->where('status', 'validated_direction')->count(),
            'validated' => (clone $slipsQuery)->where('status', 'validated')->count(),
            'paid' => (clone $slipsQuery)->where('status', 'paid')->count(),
            'archived' => (clone $slipsQuery)->where('status', 'archived')->count(),
        ];

        $generated = array_sum($statusCounts);
        $employeesCount = (clone $employeesQuery)->count();
        $validatedCount = $statusCounts['validated_direction'] + $statusCounts['validated'];
        $paidCount = $statusCounts['paid'] + $statusCounts['archived'];

        return [
            'employees_count' => $employeesCount,
            'generated_count' => $generated,
            'pending_hr_count' => $statusCounts['draft'] + $statusCounts['calculated'],
            'validated_count' => $validatedCount,
            'paid_count' => $paidCount,
            'verification_count' => $statusCounts['verified_hr'],
            'generation_rate' => $employeesCount > 0 ? round(($generated / $employeesCount) * 100, 1) : 0.0,
            'validation_rate' => $generated > 0 ? round(($validatedCount / $generated) * 100, 1) : 0.0,
            'paid_rate' => $generated > 0 ? round(($paidCount / $generated) * 100, 1) : 0.0,
            'status_breakdown' => [
                ['key' => 'draft', 'label' => 'Brouillon', 'count' => $statusCounts['draft'], 'color' => '#c084fc'],
                ['key' => 'calculated', 'label' => 'Calcule', 'count' => $statusCounts['calculated'], 'color' => '#60a5fa'],
                ['key' => 'verified_hr', 'label' => 'Verifie RH', 'count' => $statusCounts['verified_hr'], 'color' => '#f59e0b'],
                ['key' => 'validated_direction', 'label' => 'Valide direction', 'count' => $statusCounts['validated_direction'], 'color' => '#22c55e'],
                ['key' => 'paid', 'label' => 'Paye', 'count' => $statusCounts['paid'], 'color' => '#2563eb'],
            ],
        ];
    }

    private function payrollAlerts(Carbon $periodStart, Carbon $periodEnd, ?int $depotId = null): array
    {
        $unpaidLeaves = HrLeaveRequest::query()
            ->whereIn('status', ['pending', 'approved'])
            ->where('type', 'unpaid')
            ->whereDate('start_date', '<=', $periodEnd->toDateString())
            ->whereDate('end_date', '>=', $periodStart->toDateString());

        if ($depotId) {
            $unpaidLeaves->whereHas('employee.depots', fn (Builder $builder) => $builder->where('depots.id', $depotId));
        }

        $highAdvanceCount = HrPayrollAdjustment::query()
            ->whereIn('type', ['advance', 'loan'])
            ->where('status', 'open')
            ->where('remaining_amount', '>', 500)
            ->when($depotId, function (Builder $builder) use ($depotId) {
                $builder->whereHas('employee.depots', fn (Builder $depotQuery) => $depotQuery->where('depots.id', $depotId));
            })
            ->count();

        $draftSlipsCount = HrPayrollSlip::query()
            ->whereDate('period_month', $periodStart->toDateString())
            ->whereIn('status', ['draft', 'calculated'])
            ->when($depotId, function (Builder $builder) use ($depotId) {
                $builder->whereHas('employee.depots', fn (Builder $depotQuery) => $depotQuery->where('depots.id', $depotId));
            })
            ->count();

        $returnAlerts = $this->driversQuery()
            ->when($depotId, function (Builder $builder) use ($depotId) {
                $builder->whereHas('depots', fn (Builder $depotQuery) => $depotQuery->where('depots.id', $depotId));
            })
            ->get()
            ->filter(function (User $driver) use ($periodStart, $periodEnd) {
                $activity = $this->driverActivityForPayroll($driver, $periodStart, $periodEnd);
                $totalHandled = (int) $activity['delivered_orders_count'] + (int) $activity['returned_orders_count'];

                if ($totalHandled === 0) {
                    return false;
                }

                $returnRate = ((int) $activity['returned_orders_count'] / $totalHandled) * 100;

                return $returnRate >= 25;
            })
            ->count();

        return [
            [
                'title' => 'Absences non justifiees',
                'count' => $unpaidLeaves->count(),
                'description' => 'conges sans solde ou absences a revoir',
                'tone' => 'warning',
            ],
            [
                'title' => 'Taux de retour eleve',
                'count' => $returnAlerts,
                'description' => 'livreur(s) a surveiller sur la periode',
                'tone' => 'danger',
            ],
            [
                'title' => 'Avances depassant la limite',
                'count' => $highAdvanceCount,
                'description' => 'dossiers ouverts avec reste > 500 DT',
                'tone' => 'info',
            ],
            [
                'title' => 'Bulletins en brouillon',
                'count' => $draftSlipsCount,
                'description' => 'bulletin(s) a calculer ou verifier',
                'tone' => 'warning',
            ],
        ];
    }

    private function leaveTypeLabels(): array
    {
        return [
            'annual' => 'Conge annuel',
            'sick' => 'Conge maladie',
            'unpaid' => 'Conge sans solde',
            'exceptional' => 'Conge exceptionnel',
            'maternity' => 'Conge maternite',
            'paternity' => 'Conge paternite',
            'accident' => 'Accident de travail',
            'recovery' => 'Recuperation',
        ];
    }

    private function leaveStatusLabels(): array
    {
        return [
            'pending' => 'En attente',
            'approved' => 'Approuvee',
            'rejected' => 'Refusee',
        ];
    }

    private function adjustmentTypeLabels(): array
    {
        return [
            'loan' => 'Pret',
            'advance' => 'Avance',
            'penalty' => 'Penalite',
            'shortage' => 'Manque caisse',
            'bonus' => 'Prime exceptionnelle',
            'allowance' => 'Indemnite',
            'overtime' => 'Heures supplementaires',
            'lateness' => 'Retard / discipline',
        ];
    }

    private function adjustmentTypeDirections(): array
    {
        return [
            'loan' => 'debit',
            'advance' => 'debit',
            'penalty' => 'debit',
            'shortage' => 'debit',
            'bonus' => 'credit',
            'allowance' => 'credit',
            'overtime' => 'credit',
            'lateness' => 'debit',
        ];
    }

    private function adjustmentStatusLabels(): array
    {
        return [
            'open' => 'Ouvert',
            'closed' => 'Cloture',
            'cancelled' => 'Annule',
        ];
    }

    private function payrollStatusLabels(): array
    {
        return [
            'draft' => 'Brouillon',
            'calculated' => 'Calcule',
            'verified_hr' => 'Verifie RH',
            'validated_direction' => 'Valide Direction',
            'validated' => 'Valide',
            'paid' => 'Paye',
            'archived' => 'Archive',
        ];
    }

    private function paymentModeLabels(): array
    {
        return [
            'virement' => 'Virement',
            'especes' => 'Especes',
            'cheque' => 'Cheque',
            'wallet' => 'Wallet',
        ];
    }

    private function payrollReference(User $employee, Carbon $periodStart): string
    {
        return sprintf('PAY-%s-%04d', $periodStart->format('Ym'), $employee->id);
    }

    private function deliveredStatuses(): array
    {
        return [
            'Livre',
            'Livree',
            'Livré',
            'Livree finale',
            IntegrationCatalogService::STATUS_DELIVERED,
        ];
    }

    private function roleLabel(?string $role): string
    {
        return match ((string) $role) {
            'admin' => 'Administration',
            'rh' => 'Ressources humaines',
            'financier' => 'Finance',
            'manager' => 'Manager',
            'chef_stock' => 'Responsable depot',
            'agent_stock' => 'Agent stock',
            'service_client' => 'Service client',
            'livreur', 'livreur_prive', 'driver' => 'Livreur',
            default => Str::headline((string) $role ?: 'Employe'),
        };
    }
}
