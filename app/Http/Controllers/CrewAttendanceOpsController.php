<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ShiftPattern;
use App\Models\Timesheet;
use App\Services\AuditLogger;
use App\Services\ClientCoverService;
use App\Services\TimezoneService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Attendance\Models\Attendance;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\LeaveRequest;

class CrewAttendanceOpsController extends Controller
{
    public function index(ClientCoverService $coverService)
    {
        $shifts = ShiftPattern::with('client')->orderBy('name')->get();
        $timesheets = Timesheet::with(['employee.user', 'client'])->latest()->limit(50)->get();
        $clients = Client::orderBy('name')->get();
        $employees = Employee::with('user')->orderBy('employee_id_number')->get();
        $dstNotice = TimezoneService::getUpcomingDstNotice();
        $clashes = $coverService->detectLeaveClashes();

        return view('pages.attendance.ops', compact('shifts', 'timesheets', 'clients', 'employees', 'dstNotice', 'clashes'));
    }

    public function storeShiftPattern(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'client_id' => 'nullable|exists:clients,id',
            'timezone' => 'required|string|max:64',
            'start_time' => 'required|string|max:8',
            'end_time' => 'required|string|max:8',
            'shift_type' => 'required|in:day,evening,night,split,on-call',
            'break_minutes' => 'nullable|integer|min:0|max:180',
            'break_paid' => 'nullable|boolean',
            'grace_minutes' => 'nullable|integer|min:0|max:60',
            'holiday_calendar' => 'required|in:LK,AU,BOTH',
            'is_flexible' => 'nullable|boolean',
            'core_hours' => 'nullable|string|max:100',
        ]);
        $data['working_days'] = $request->input('working_days', ['Mon', 'Tue', 'Wed', 'Thu', 'Fri']);
        $data['break_paid'] = $request->boolean('break_paid');
        $data['is_flexible'] = $request->boolean('is_flexible');

        $shift = ShiftPattern::create($data);
        AuditLogger::log('Attendance', 'created_shift_pattern', $shift, null, $shift->toArray());

        return back()->with('success', "Shift pattern '{$shift->name}' created.");
    }

    public function autoCloseMissedClockOuts()
    {
        $cutoff = Carbon::now('Asia/Colombo')->subDay()->toDateString();
        $missed = Attendance::whereNotNull('clock_in')
            ->whereNull('clock_out')
            ->whereDate('date', '<=', $cutoff)
            ->get();

        foreach ($missed as $att) {
            $autoOut = Carbon::parse($att->date->toDateString() . ' 17:00:00');
            $att->update([
                'clock_out' => $autoOut,
                'missed_clock_out' => true,
                'auto_closed_at' => now(),
                'notes' => trim(($att->notes ? $att->notes . ' | ' : '') . 'Auto-closed at shift end; please verify.'),
            ]);
        }

        AuditLogger::log('Attendance', 'auto_closed_missed_clock_outs', null, null, ['count' => $missed->count()]);
        return back()->with('success', "Auto-closed {$missed->count()} missed clock-out record(s) and flagged for review.");
    }

    public function storeTimesheet(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'client_id' => 'nullable|exists:clients,id',
            'period_type' => 'required|in:weekly,monthly',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
        ]);

        $hours = (float) Attendance::where('employee_id', $data['employee_id'])
            ->whereBetween('date', [$data['period_start'], $data['period_end']])
            ->sum('total_hours');
        $ot = (float) Attendance::where('employee_id', $data['employee_id'])
            ->whereBetween('date', [$data['period_start'], $data['period_end']])
            ->sum('total_ot_hours');

        $ts = Timesheet::create(array_merge($data, [
            'total_hours' => $hours,
            'billable_hours' => max(0, $hours - $ot),
            'overtime_hours' => $ot,
            'status' => 'Submitted',
            'submitted_at' => now(),
        ]));

        AuditLogger::log('Timesheets', 'submitted', $ts, null, $ts->toArray());
        return back()->with('success', 'Timesheet submitted for review.');
    }

    public function lockTimesheet(Request $request, $id)
    {
        $ts = Timesheet::findOrFail($id);
        $ts->update([
            'status' => 'Locked',
            'approved_by_user_id' => Auth::id(),
            'approved_at' => now(),
            'locked_at' => now(),
        ]);
        AuditLogger::log('Timesheets', 'locked', $ts, null, ['status' => 'Locked']);

        return back()->with('success', 'Timesheet approved and locked. Future changes must be adjustments.');
    }

    public function exportLeaveRegister(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $leaves = LeaveRequest::with(['employee.user', 'employee.activePlacements.client', 'leaveType'])
            ->when($from, fn ($q) => $q->whereDate('start_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('end_date', '<=', $to))
            ->latest('start_date')
            ->get();

        return response()->streamDownload(function () use ($leaves) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Employee', 'Client', 'Leave Type', 'Start Date', 'End Date', 'Days Taken', 'Status', 'Document Attached', 'Approved At']);
            foreach ($leaves as $lv) {
                $clientName = $lv->employee?->activePlacements?->first()?->client?->name ?? 'Internal';
                fputcsv($out, [
                    $lv->employee?->display_name ?? '',
                    $clientName,
                    $lv->leaveType?->name ?? '',
                    Carbon::parse($lv->start_date)->format('d/m/Y'),
                    Carbon::parse($lv->end_date)->format('d/m/Y'),
                    $lv->duration,
                    $lv->status,
                    $lv->medical_certificate_path ? 'Yes' : 'No',
                    $lv->approved_at ? Carbon::parse($lv->approved_at)->format('d/m/Y') : '',
                ]);
            }
            fclose($out);
        }, 'crew_leave_register.csv', ['Content-Type' => 'text/csv']);
    }
}
