<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HrAttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance)
    {
    }

    public function index(Request $request): View
    {
        return view('hr.attendance.index', $this->attendance->rhIndexData(
            $request->user(),
            trim((string) $request->string('date')),
            $request->integer('depot_id') ?: null,
            trim((string) $request->string('q')),
            trim((string) $request->string('workflow_status'))
        ));
    }

    public function history(Request $request): View
    {
        return view('hr.attendance.history', $this->attendance->rhHistoryData(
            $request->user(),
            $request->only(['depot_id', 'status', 'workflow_status', 'q', 'from', 'to'])
        ));
    }

    public function validateDay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'depot_id' => ['required', 'integer', 'exists:depots,id'],
        ]);

        $count = $this->attendance->validateRhDay(
            $request->user(),
            $validated['attendance_date'],
            (int) $validated['depot_id']
        );

        return back()->with('success', $count . ' ligne(s) de presence ont ete validees par RH.');
    }
}
