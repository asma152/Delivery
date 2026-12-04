<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Http\Controllers\Controller;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepotAttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance)
    {
    }

    public function today(Request $request): View
    {
        return view('admin.attendance.presence', $this->attendance->managerPageData(
            $request->user(),
            trim((string) $request->string('date')),
            $request->integer('depot_id') ?: null,
            trim((string) $request->string('q')),
            trim((string) $request->string('status'))
        ));
    }

    public function save(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $saved = $this->attendance->storeManagerAttendance($request->user(), $validated, false);

        return back()->with('success', $saved . ' ligne(s) de presence ont ete enregistrees en brouillon.');
    }

    public function submit(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $saved = $this->attendance->storeManagerAttendance($request->user(), $validated, true);

        return back()->with('success', $saved . ' ligne(s) ont ete envoyees a RH pour validation.');
    }

    public function history(Request $request): View
    {
        return view('admin.attendance.history', $this->attendance->managerHistoryData(
            $request->user(),
            $request->only(['depot_id', 'status', 'workflow_status', 'q', 'from', 'to'])
        ));
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'depot_id' => ['required', 'integer', 'exists:depots,id'],
            'attendance_date' => ['required', 'date'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'entries.*.status' => ['required', Rule::in(['present', 'late', 'absent', 'mission', 'rest_day', 'half_day'])],
            'entries.*.scheduled_start_at' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'entries.*.check_in_at' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'entries.*.check_out_at' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'entries.*.late_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
            'entries.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
