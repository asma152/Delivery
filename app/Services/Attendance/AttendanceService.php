<?php

namespace App\Services\Attendance;

use App\Models\AdminNotification;
use App\Models\Depot;
use App\Models\DriverActivityLog;
use App\Models\HrAttendanceRecord;
use App\Models\HrLeaveRequest;
use App\Models\User;
use App\Services\Notifications\AdminNotificationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    private array $driverRoles = ['livreur', 'livreur_prive', 'driver'];

    public function __construct(private readonly AdminNotificationService $notifications)
    {
    }

    public function managerPageData(
        User $manager,
        string $date = '',
        ?int $depotId = null,
        string $q = '',
        string $status = ''
    ): array {
        $selectedDate = $this->resolveDate($date);
        $depots = $this->accessibleDepotsForManager($manager);
        $depot = $this->resolveDepotForManager($manager, $depots, $depotId, false);
        $rows = $depot ? $this->dailyRowsForDepot($depot, $selectedDate, $q, $status) : collect();
        $summary = $this->summaryFromRows($depot ? $this->dailyRowsForDepot($depot, $selectedDate) : collect());
        $workflowState = $rows->contains(fn (array $row) => in_array($row['workflow_status'], ['submitted', 'validated'], true))
            ? ($rows->every(fn (array $row) => $row['workflow_status'] === 'validated') ? 'validated' : 'submitted')
            : 'draft';

        return [
            'selectedDate' => $selectedDate,
            'dateValue' => $selectedDate->format('Y-m-d'),
            'dateLabel' => $selectedDate->locale('fr')->translatedFormat('d F Y'),
            'selectedDepot' => $depot,
            'depotOptions' => $depots,
            'rows' => $rows,
            'summary' => $summary,
            'statusLabels' => $this->statusLabels(),
            'workflowLabels' => $this->workflowLabels(),
            'statusOptions' => $this->statusOptions(),
            'statusFilter' => $status,
            'q' => $q,
            'workflowState' => $workflowState,
            'isLocked' => $workflowState !== 'draft',
            'recentHistory' => $depot
                ? $this->historyQueryForDepots(collect([$depot->id]))
                    ->whereDate('attendance_date', '<=', $selectedDate->toDateString())
                    ->latest('attendance_date')
                    ->latest('id')
                    ->limit(8)
                    ->get()
                : collect(),
        ];
    }

    public function managerHistoryData(User $manager, array $filters = []): array
    {
        $depots = $this->accessibleDepotsForManager($manager);
        $selectedDepotId = isset($filters['depot_id']) ? (int) $filters['depot_id'] : null;
        $selectedDepot = $this->resolveDepotForManager($manager, $depots, $selectedDepotId, false);
        $query = $this->historyQueryForDepots(
            $selectedDepot ? collect([$selectedDepot->id]) : $depots->pluck('id')
        );

        $status = trim((string) ($filters['status'] ?? ''));
        $workflow = trim((string) ($filters['workflow_status'] ?? ''));
        $q = trim((string) ($filters['q'] ?? ''));
        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($workflow !== '') {
            $query->where('workflow_status', $workflow);
        }

        if ($from !== '') {
            $query->whereDate('attendance_date', '>=', $from);
        }

        if ($to !== '') {
            $query->whereDate('attendance_date', '<=', $to);
        }

        if ($q !== '') {
            $query->where(function (Builder $builder) use ($q) {
                $builder->whereHas('driver', function (Builder $driverQuery) use ($q) {
                    $driverQuery->where('name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('address', 'like', "%{$q}%");
                })->orWhereHas('depot', function (Builder $depotQuery) use ($q) {
                    $depotQuery->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                });
            });
        }

        return [
            'records' => $query->paginate(18)->withQueryString(),
            'statusLabels' => $this->statusLabels(),
            'workflowLabels' => $this->workflowLabels(),
            'statusOptions' => $this->statusOptions(),
            'depotOptions' => $depots,
            'selectedDepot' => $selectedDepot,
            'filters' => [
                'depot_id' => $selectedDepot?->id,
                'status' => $status,
                'workflow_status' => $workflow,
                'q' => $q,
                'from' => $from,
                'to' => $to,
            ],
        ];
    }

    public function storeManagerAttendance(User $manager, array $payload, bool $submit = false): int
    {
        $depots = $this->accessibleDepotsForManager($manager);
        $depot = $this->resolveDepotForManager(
            $manager,
            $depots,
            isset($payload['depot_id']) ? (int) $payload['depot_id'] : null
        );

        if (!$depot) {
            throw ValidationException::withMessages([
                'depot_id' => 'Aucun depot valide n\'est disponible pour ce responsable.',
            ]);
        }

        $selectedDate = $this->resolveDate((string) ($payload['attendance_date'] ?? ''));
        $entries = collect($payload['entries'] ?? [])
            ->filter(fn ($entry) => is_array($entry) && !empty($entry['user_id']))
            ->values();

        if ($entries->isEmpty()) {
            throw ValidationException::withMessages([
                'entries' => 'Aucune ligne de presence n\'a ete transmise.',
            ]);
        }

        $drivers = $this->driverQueryForDepot($depot)
            ->whereIn('id', $entries->pluck('user_id')->map(fn ($id) => (int) $id)->all())
            ->get()
            ->keyBy('id');

        return DB::transaction(function () use ($manager, $depot, $selectedDate, $entries, $drivers, $submit) {
            $saved = 0;

            foreach ($entries as $entry) {
                $driverId = (int) ($entry['user_id'] ?? 0);
                $driver = $drivers->get($driverId);

                if (!$driver instanceof User) {
                    continue;
                }

                $record = HrAttendanceRecord::query()->firstOrNew([
                    'user_id' => $driver->id,
                    'attendance_date' => $selectedDate->toDateString(),
                ]);

                if ($record->exists && in_array((string) $record->workflow_status, ['submitted', 'validated'], true)) {
                    throw ValidationException::withMessages([
                        'attendance_date' => 'Cette journee a deja ete envoyee a RH et ne peut plus etre modifiee.',
                    ]);
                }

                $before = $record->exists ? [
                    'status' => (string) $record->status,
                    'late_minutes' => (int) $record->late_minutes,
                    'check_in_at' => (string) ($record->check_in_at ?? ''),
                    'check_out_at' => (string) ($record->check_out_at ?? ''),
                    'workflow_status' => (string) $record->workflow_status,
                ] : null;

                $status = trim((string) ($entry['status'] ?? 'present'));
                $scheduledStart = $this->normalizeTime((string) ($entry['scheduled_start_at'] ?? $depot->opening_time ?? '08:00'));
                $checkInAt = $this->normalizeTime((string) ($entry['check_in_at'] ?? ''));
                $checkOutAt = $this->normalizeTime((string) ($entry['check_out_at'] ?? ''));
                $lateMinutes = $this->resolveLateMinutes(
                    $status,
                    $scheduledStart,
                    $checkInAt,
                    isset($entry['late_minutes']) ? (int) $entry['late_minutes'] : null
                );

                $record->fill([
                    'depot_id' => $depot->id,
                    'status' => $status,
                    'workflow_status' => $submit ? 'submitted' : 'draft',
                    'scheduled_start_at' => $scheduledStart,
                    'check_in_at' => $checkInAt,
                    'check_out_at' => $checkOutAt,
                    'late_minutes' => $lateMinutes,
                    'notes' => $this->nullableText((string) ($entry['notes'] ?? '')),
                    'marked_by' => $manager->id,
                    'submitted_to_rh_at' => $submit ? now() : null,
                    'validated_by' => null,
                    'validated_at' => null,
                ]);
                $record->save();

                $this->logDriverAttendance($driver, $depot, $record, $submit);
                $this->dispatchRhAlertsIfNeeded($record, $depot, $driver, $before);

                $saved++;
            }

            return $saved;
        });
    }

    public function rhIndexData(
        User $user,
        string $date = '',
        ?int $depotId = null,
        string $q = '',
        string $workflow = ''
    ): array {
        $selectedDate = $this->resolveDate($date);
        $query = HrAttendanceRecord::query()
            ->with([
                'driver:id,name,phone,address,profile_photo_path,role',
                'depot:id,name,code',
                'marker:id,name',
                'validator:id,name',
            ])
            ->whereDate('attendance_date', $selectedDate->toDateString());

        if ($depotId) {
            $query->where('depot_id', $depotId);
        }

        if ($workflow !== '') {
            $query->where('workflow_status', $workflow);
        }

        if ($q !== '') {
            $query->whereHas('driver', function (Builder $builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('address', 'like', "%{$q}%");
            });
        }

        $records = $query
            ->latest('late_minutes')
            ->orderBy('status')
            ->orderBy('id')
            ->paginate(18)
            ->withQueryString();

        $summarySource = HrAttendanceRecord::query()
            ->whereDate('attendance_date', $selectedDate->toDateString())
            ->when($depotId, fn (Builder $builder) => $builder->where('depot_id', $depotId))
            ->get();

        return [
            'records' => $records,
            'summary' => $this->summaryFromRecords($summarySource),
            'statusLabels' => $this->statusLabels(),
            'workflowLabels' => $this->workflowLabels(),
            'statusOptions' => $this->statusOptions(),
            'depotOptions' => $this->allActiveDepots(),
            'selectedDate' => $selectedDate,
            'dateValue' => $selectedDate->format('Y-m-d'),
            'dateLabel' => $selectedDate->locale('fr')->translatedFormat('d F Y'),
            'selectedDepotId' => $depotId,
            'workflowFilter' => $workflow,
            'q' => $q,
            'recentAlerts' => $this->recentAlertsForUser($user, $depotId),
            'pendingValidationCount' => (clone $query->getQuery())
                ->where('workflow_status', 'submitted')
                ->count(),
        ];
    }

    public function rhHistoryData(User $user, array $filters = []): array
    {
        $query = HrAttendanceRecord::query()
            ->with([
                'driver:id,name,phone,address,profile_photo_path,role',
                'depot:id,name,code',
                'marker:id,name',
                'validator:id,name',
            ]);

        $status = trim((string) ($filters['status'] ?? ''));
        $workflow = trim((string) ($filters['workflow_status'] ?? ''));
        $q = trim((string) ($filters['q'] ?? ''));
        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));
        $depotId = isset($filters['depot_id']) ? (int) $filters['depot_id'] : null;

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($workflow !== '') {
            $query->where('workflow_status', $workflow);
        }

        if ($depotId) {
            $query->where('depot_id', $depotId);
        }

        if ($from !== '') {
            $query->whereDate('attendance_date', '>=', $from);
        }

        if ($to !== '') {
            $query->whereDate('attendance_date', '<=', $to);
        }

        if ($q !== '') {
            $query->where(function (Builder $builder) use ($q) {
                $builder->whereHas('driver', function (Builder $driverQuery) use ($q) {
                    $driverQuery->where('name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('address', 'like', "%{$q}%");
                })->orWhereHas('depot', function (Builder $depotQuery) use ($q) {
                    $depotQuery->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                });
            });
        }

        return [
            'records' => $query
                ->latest('attendance_date')
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'statusLabels' => $this->statusLabels(),
            'workflowLabels' => $this->workflowLabels(),
            'statusOptions' => $this->statusOptions(),
            'depotOptions' => $this->allActiveDepots(),
            'filters' => [
                'status' => $status,
                'workflow_status' => $workflow,
                'q' => $q,
                'from' => $from,
                'to' => $to,
                'depot_id' => $depotId,
            ],
            'recentAlerts' => $this->recentAlertsForUser($user, $depotId),
        ];
    }

    public function validateRhDay(User $user, string $date, int $depotId): int
    {
        $selectedDate = $this->resolveDate($date);
        $records = HrAttendanceRecord::query()
            ->with(['driver:id,name'])
            ->where('depot_id', $depotId)
            ->whereDate('attendance_date', $selectedDate->toDateString())
            ->where('workflow_status', 'submitted')
            ->get();

        if ($records->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($records, $user) {
            $count = 0;

            foreach ($records as $record) {
                $record->update([
                    'workflow_status' => 'validated',
                    'validated_by' => $user->id,
                    'validated_at' => now(),
                ]);

                if ($record->driver instanceof User) {
                    DriverActivityLog::create([
                        'driver_id' => $record->driver->id,
                        'actor_id' => $user->id,
                        'type' => 'attendance_validated',
                        'title' => 'Presence validee par RH',
                        'description' => sprintf(
                            'Presence du %s validee par RH.',
                            optional($record->attendance_date)->format('d/m/Y')
                        ),
                        'context' => [
                            'attendance_record_id' => $record->id,
                            'status' => $record->status,
                            'depot_id' => $record->depot_id,
                        ],
                    ]);
                }

                $count++;
            }

            return $count;
        });
    }

    public function attendanceImpactForPayroll(User $employee, Carbon $periodStart, Carbon $periodEnd): ?array
    {
        $records = HrAttendanceRecord::query()
            ->where('user_id', $employee->id)
            ->whereDate('attendance_date', '>=', $periodStart->toDateString())
            ->whereDate('attendance_date', '<=', $periodEnd->toDateString())
            ->whereIn('workflow_status', ['submitted', 'validated'])
            ->get()
            ->keyBy(fn (HrAttendanceRecord $record) => optional($record->attendance_date)->toDateString());

        if ($records->isEmpty()) {
            return null;
        }

        $workingDays = $this->countWorkingDays($periodStart, $periodEnd);
        $leaveMap = $this->leaveMapForPeriod($employee, $periodStart, $periodEnd);
        $absenceDays = 0.0;
        $unpaidAbsenceDays = 0.0;

        foreach ($leaveMap as $leaveDate => $leaveFractions) {
            if ($records->has($leaveDate)) {
                continue;
            }

            $absenceDays += (float) ($leaveFractions['absence_fraction'] ?? 0);
            $unpaidAbsenceDays += (float) ($leaveFractions['unpaid_fraction'] ?? 0);
        }

        foreach ($records as $recordDate => $record) {
            $leaveFractions = $leaveMap[$recordDate] ?? null;

            match ((string) $record->status) {
                'absent' => [
                    $absenceDays += 1.0,
                    $unpaidAbsenceDays += $leaveFractions === null
                        ? 1.0
                        : max((float) ($leaveFractions['unpaid_fraction'] ?? 0.0), 0.0),
                ],
                'half_day' => [
                    $absenceDays += 0.5,
                    $unpaidAbsenceDays += $leaveFractions === null
                        ? 0.5
                        : max((float) ($leaveFractions['unpaid_fraction'] ?? 0.0), 0.0),
                ],
                default => null,
            };
        }

        $dailyBase = $workingDays > 0
            ? round((float) ($employee->hrPayrollProfile?->base_salary ?? 0) / $workingDays, 4)
            : 0.0;

        return [
            'working_days_in_month' => round($workingDays, 2),
            'absence_days' => round($absenceDays, 2),
            'unpaid_absence_days' => round($unpaidAbsenceDays, 2),
            'presence_days' => round(max($workingDays - $absenceDays, 0), 2),
            'unpaid_absence_deduction' => round($dailyBase * $unpaidAbsenceDays, 2),
        ];
    }

    private function accessibleDepotsForManager(User $user): Collection
    {
        $query = Depot::query()
            ->active()
            ->orderBy('code')
            ->orderBy('name');

        if ((string) $user->role === 'admin') {
            return $query->get();
        }

        return $query
            ->where(function (Builder $builder) use ($user) {
                $builder->where('responsible_user_id', $user->id)
                    ->orWhereHas('drivers', fn (Builder $relation) => $relation->where('users.id', $user->id));
            })
            ->get();
    }

    private function resolveDepotForManager(
        User $user,
        Collection $depots,
        ?int $depotId = null,
        bool $strict = true
    ): ?Depot {
        if ($depots->isEmpty()) {
            if ($strict) {
                throw ValidationException::withMessages([
                    'depot_id' => 'Aucun depot n\'est rattache a ce responsable.',
                ]);
            }

            return null;
        }

        if ($depotId) {
            $selected = $depots->firstWhere('id', $depotId);

            if ($selected instanceof Depot) {
                return $selected;
            }

            if ($strict) {
                throw ValidationException::withMessages([
                    'depot_id' => 'Ce depot ne vous est pas attribue.',
                ]);
            }
        }

        return $depots->first();
    }

    private function dailyRowsForDepot(Depot $depot, Carbon $date, string $q = '', string $status = ''): Collection
    {
        $drivers = $this->driverQueryForDepot($depot)
            ->when($q !== '', function (Builder $builder) use ($q) {
                $builder->where(function (Builder $driverQuery) use ($q) {
                    $driverQuery->where('name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('address', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->get();

        $records = HrAttendanceRecord::query()
            ->where('depot_id', $depot->id)
            ->whereDate('attendance_date', $date->toDateString())
            ->whereIn('user_id', $drivers->pluck('id'))
            ->get()
            ->keyBy('user_id');

        return $drivers->map(function (User $driver) use ($records, $depot) {
            /** @var HrAttendanceRecord|null $record */
            $record = $records->get($driver->id);
            $status = (string) ($record?->status ?? 'present');
            $workflowStatus = (string) ($record?->workflow_status ?? 'draft');
            $lateMinutes = (int) ($record?->late_minutes ?? 0);

            return [
                'driver' => $driver,
                'driver_code' => $this->driverCode($driver),
                'depot' => $depot,
                'status' => $status,
                'status_label' => $this->statusLabels()[$status] ?? $status,
                'workflow_status' => $workflowStatus,
                'workflow_label' => $this->workflowLabels()[$workflowStatus] ?? $workflowStatus,
                'scheduled_start_at' => (string) ($record?->scheduled_start_at ?? $depot->opening_time ?? '08:00'),
                'check_in_at' => (string) ($record?->check_in_at ?? ''),
                'check_out_at' => (string) ($record?->check_out_at ?? ''),
                'late_minutes' => $lateMinutes,
                'late_label' => $lateMinutes > 0 ? $lateMinutes . ' min' : '--',
                'notes' => (string) ($record?->notes ?? ''),
                'avatar_url' => $driver->profilePhotoUrl(),
                'initials' => $this->initials($driver->name),
                'record_id' => $record?->id,
            ];
        })->filter(function (array $row) use ($status) {
            return $status === '' || $row['status'] === $status;
        })->values();
    }

    private function driverQueryForDepot(Depot $depot): Builder
    {
        return User::query()
            ->whereIn('role', $this->driverRoles)
            ->where('status', 'active')
            ->whereHas('depots', fn (Builder $builder) => $builder->where('depots.id', $depot->id));
    }

    private function historyQueryForDepots(Collection $depotIds): Builder
    {
        return HrAttendanceRecord::query()
            ->with([
                'driver:id,name,phone,address,profile_photo_path,role',
                'depot:id,name,code',
                'marker:id,name',
                'validator:id,name',
            ])
            ->whereIn('depot_id', $depotIds->map(fn ($id) => (int) $id)->filter()->values()->all())
            ->latest('attendance_date')
            ->latest('id');
    }

    private function recentAlertsForUser(User $user, ?int $depotId = null): Collection
    {
        $query = AdminNotification::query()
            ->whereIn('type', ['attendance_absence', 'attendance_late'])
            ->latest('created_at')
            ->latest('id');

        $role = (string) ($user->role ?? '');

        if (in_array($role, ['rh', 'financier'], true)) {
            $query->where(function (Builder $builder) use ($user, $role) {
                $builder->where('audience_user_id', $user->id)
                    ->orWhere('audience_role', $role);
            });
        } else {
            $query->where(function (Builder $builder) use ($user) {
                $builder->whereNull('audience_user_id')
                    ->orWhere('audience_user_id', $user->id);
            });
        }

        if ($depotId) {
            $query->where('action_url', 'like', '%depot_id=' . $depotId . '%');
        }

        return $query->limit(10)->get();
    }

    private function dispatchRhAlertsIfNeeded(HrAttendanceRecord $record, Depot $depot, User $driver, ?array $before): void
    {
        if (!$this->shouldNotifyRh($record, $before)) {
            return;
        }

        $recipients = User::query()
            ->whereIn('role', ['rh', 'financier'])
            ->where('status', 'active')
            ->get();

        foreach ($recipients as $recipient) {
            $this->notifications->forAttendanceAlert($record, $depot, $driver, $recipient);
        }
    }

    private function shouldNotifyRh(HrAttendanceRecord $record, ?array $before): bool
    {
        if (!in_array((string) $record->status, ['absent', 'late'], true)) {
            return false;
        }

        if ($before === null) {
            return true;
        }

        if ((string) $before['status'] !== (string) $record->status) {
            return true;
        }

        if ((int) ($before['late_minutes'] ?? 0) !== (int) $record->late_minutes) {
            return true;
        }

        return (string) ($before['check_in_at'] ?? '') !== (string) ($record->check_in_at ?? '');
    }

    private function logDriverAttendance(User $driver, Depot $depot, HrAttendanceRecord $record, bool $submit): void
    {
        $dateLabel = optional($record->attendance_date)->format('d/m/Y');
        $statusLabel = $this->statusLabels()[$record->status] ?? $record->status;

        DriverActivityLog::create([
            'driver_id' => $driver->id,
            'actor_id' => auth()->id(),
            'type' => $submit ? 'attendance_submitted' : 'attendance_recorded',
            'title' => $submit ? 'Presence envoyee a RH' : 'Presence enregistree',
            'description' => sprintf(
                '%s du %s: %s (%s).',
                $submit ? 'Presence soumise a RH' : 'Presence enregistree',
                $dateLabel,
                $statusLabel,
                $depot->displayLabel()
            ),
            'context' => [
                'attendance_record_id' => $record->id,
                'attendance_date' => optional($record->attendance_date)->toDateString(),
                'status' => $record->status,
                'workflow_status' => $record->workflow_status,
                'late_minutes' => (int) $record->late_minutes,
                'depot_id' => $depot->id,
            ],
        ]);
    }

    private function leaveMapForPeriod(User $employee, Carbon $periodStart, Carbon $periodEnd): array
    {
        $leaves = HrLeaveRequest::query()
            ->where('user_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $periodEnd->toDateString())
            ->whereDate('end_date', '>=', $periodStart->toDateString())
            ->get();

        $map = [];

        foreach ($leaves as $leave) {
            $cursor = $leave->start_date->copy()->max($periodStart)->startOfDay();
            $end = $leave->end_date->copy()->min($periodEnd)->startOfDay();

            while ($cursor->lte($end)) {
                if (!$cursor->isWeekend()) {
                    $dateKey = $cursor->toDateString();
                    $fraction = $leave->half_day ? 0.5 : 1.0;

                    $map[$dateKey] = [
                        'absence_fraction' => $fraction,
                        'unpaid_fraction' => $leave->type === 'unpaid' ? $fraction : 0.0,
                    ];
                }

                $cursor->addDay();
            }
        }

        return $map;
    }

    private function countWorkingDays(Carbon $periodStart, Carbon $periodEnd): int
    {
        $cursor = $periodStart->copy()->startOfDay();
        $count = 0;

        while ($cursor->lte($periodEnd)) {
            if (!$cursor->isWeekend()) {
                $count++;
            }

            $cursor->addDay();
        }

        return $count;
    }

    private function resolveDate(string $date = ''): Carbon
    {
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            return Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        }

        return now()->startOfDay();
    }

    private function resolveLateMinutes(
        string $status,
        ?string $scheduledStartAt,
        ?string $checkInAt,
        ?int $providedLateMinutes
    ): int {
        if ($status !== 'late') {
            return 0;
        }

        if ($providedLateMinutes !== null && $providedLateMinutes > 0) {
            return $providedLateMinutes;
        }

        if (!$scheduledStartAt || !$checkInAt) {
            return 0;
        }

        $scheduled = Carbon::createFromFormat('H:i', $scheduledStartAt);
        $checkIn = Carbon::createFromFormat('H:i', $checkInAt);

        return max($scheduled->diffInMinutes($checkIn, false), 0);
    }

    private function normalizeTime(string $time): ?string
    {
        $time = trim($time);

        if ($time === '') {
            return null;
        }

        return preg_match('/^\d{2}:\d{2}$/', $time) === 1 ? $time : null;
    }

    private function nullableText(string $value): ?string
    {
        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    private function allActiveDepots(): Collection
    {
        return Depot::query()
            ->active()
            ->orderBy('code')
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
    }

    private function summaryFromRows(Collection $rows): array
    {
        $total = max($rows->count(), 1);
        $counts = [
            'present' => 0,
            'late' => 0,
            'absent' => 0,
            'mission' => 0,
            'rest_day' => 0,
            'half_day' => 0,
        ];

        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? 'present');

            if (array_key_exists($status, $counts)) {
                $counts[$status]++;
            }
        }

        return collect($counts)
            ->mapWithKeys(fn (int $count, string $status) => [
                $status => [
                    'count' => $count,
                    'percentage' => round(($count / $total) * 100, 1),
                    'label' => $this->statusLabels()[$status] ?? $status,
                ],
            ])
            ->all();
    }

    private function summaryFromRecords(Collection $records): array
    {
        return $this->summaryFromRows($records->map(fn (HrAttendanceRecord $record) => ['status' => $record->status]));
    }

    private function statusOptions(): array
    {
        return [
            ['value' => 'present', 'label' => 'Present'],
            ['value' => 'late', 'label' => 'Retard'],
            ['value' => 'absent', 'label' => 'Absent'],
            ['value' => 'mission', 'label' => 'En mission'],
            ['value' => 'half_day', 'label' => 'Demi-journee'],
            ['value' => 'rest_day', 'label' => 'Repos'],
        ];
    }

    private function statusLabels(): array
    {
        return [
            'present' => 'Present',
            'late' => 'Retard',
            'absent' => 'Absent',
            'mission' => 'En mission',
            'rest_day' => 'Repos',
            'half_day' => 'Demi-journee',
        ];
    }

    private function workflowLabels(): array
    {
        return [
            'draft' => 'Brouillon',
            'submitted' => 'Soumis a RH',
            'validated' => 'Valide RH',
        ];
    }

    private function driverCode(User $driver): string
    {
        return sprintf('LIV-%04d', (int) $driver->id);
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }
}
