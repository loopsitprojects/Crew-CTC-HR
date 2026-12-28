<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Certification;
use App\Models\Client;
use App\Models\CourseAssignment;
use App\Models\Entity;
use App\Models\Placement;
use App\Models\SnoozedAlert;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Modules\Attendance\Models\Attendance;
use Modules\Attendance\Models\AttendanceAdjustment;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\Holiday;
use Modules\Leave\Models\LeaveRequest;
use Modules\Payroll\Models\OvertimeRecord;
use Modules\Payroll\Models\Payroll;
use Modules\Performance\Models\Appraisal;

class DashboardAggregationService
{
    public function __construct(protected ClientCoverService $coverService) {}

    public function buildDashboard(string $role, ?Employee $activeEmployee): array
    {
        $now = Carbon::now('Asia/Colombo');
        $todayStr = $now->toDateString();
        $next30 = $now->copy()->addDays(30)->toDateString();
        $next28 = $now->copy()->addDays(28)->toDateString();

        $isLeadOnly = $role === 'Manager';
        $leadId = $isLeadOnly ? $activeEmployee?->id : null;

        // 1. Summary Cards
        $empQuery = Employee::with(['user', 'designation', 'activePlacements']);
        if ($leadId) {
            $empQuery->where('reporting_person_id', $leadId);
        }
        $allEmployees = $empQuery->get()->reject(fn ($e) => ($e->employment_status ?? 'Active') === 'Terminated');

        $totalTeam = $allEmployees->count();
        $contractorsCount = $allEmployees->filter(fn ($e) => strtolower($e->employment_type ?? '') === 'contract')->count();
        $employeesCount = max(0, $totalTeam - $contractorsCount);

        $placedCount = 0;
        $coveredClients = [];
        if (Schema::hasTable('placements')) {
            $activePlacements = Placement::whereIn('status', ['Active', 'Pending Client'])
                ->whereIn('employee_id', $allEmployees->pluck('id'))
                ->get();
            $placedCount = $activePlacements->pluck('employee_id')->unique()->count();
            $coveredClients = $activePlacements->pluck('client_id')->filter()->unique()->values()->all();
        }
        $internalCount = max(0, $totalTeam - $placedCount);

        $expectedStaff = $allEmployees->filter(fn ($e) => ($e->track_attendance ?? true) && ($e->employment_status ?? 'Active') !== 'On leave');
        $todayAtt = Attendance::whereIn('employee_id', $allEmployees->pluck('id'))->whereDate('date', $todayStr)->get();
        $clockedInCount = $todayAtt->whereNotNull('clock_in')->count();
        $lateCount = $todayAtt->where('status', 'Late')->count();
        $onLeaveTodayCount = LeaveRequest::whereIn('employee_id', $allEmployees->pluck('id'))
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $todayStr)
            ->whereDate('end_date', '>=', $todayStr)
            ->distinct('employee_id')
            ->count('employee_id');
        $notInCount = max(0, $expectedStaff->count() - $clockedInCount - $onLeaveTodayCount);

        // 2. Client Cover Right Now
        $coverRows = $this->coverService->getClientCoverRows($leadId);

        // 3. Needs Your Attention (all 9 categories, urgency-sorted, snooze-filtered)
        $snoozedKeys = Schema::hasTable('snoozed_alerts')
            ? SnoozedAlert::where('user_id', Auth::id())->where('snoozed_until', '>', now())->pluck('alert_key')->all()
            : [];

        $attention = [];

        // Client cover no-shows
        foreach ($coverRows as $row) {
            if ($row['today_status'] === 'Not online') {
                $attention[] = [
                    'key' => 'cover-' . $row['employee_id'] . '-' . $todayStr,
                    'category' => 'Client cover',
                    'badge' => 'danger',
                    'urgency' => 1,
                    'title' => "{$row['talent_name']} isn't online and has no leave booked",
                    'detail' => "Client: {$row['clients']} · {$row['role']}",
                    'action_label' => 'Contact',
                    'action_url' => route('attendance.index'),
                ];
            }
        }

        // Leave clashes
        $clashes = $this->coverService->detectLeaveClashes();
        foreach ($clashes as $c) {
            $dLabel = Carbon::parse($c['date'])->format('j M');
            $attention[] = [
                'key' => 'clash-' . implode('-', $c['employee_ids']) . '-' . $c['date'],
                'category' => 'Leave clash',
                'badge' => 'danger',
                'urgency' => 2,
                'title' => implode(' and ', $c['names']) . " both want {$dLabel}",
                'detail' => "Role / client overlap: {$c['role']} · decide before approving either",
                'action_label' => 'Resolve',
                'action_url' => route('approvals.index'),
            ];
        }

        // Pending Leave Approvals
        $pendingLeaves = LeaveRequest::with(['employee.user', 'leaveType'])
            ->whereNotIn('status', ['Approved', 'Rejected', 'Cancelled'])
            ->orderBy('start_date')
            ->limit(10)
            ->get();
        foreach ($pendingLeaves as $lv) {
            $certText = $lv->medical_certificate_path ? 'Certificate attached' : 'No attachment';
            $attention[] = [
                'key' => 'leave-' . $lv->id,
                'category' => 'Leave',
                'badge' => 'info',
                'urgency' => 3,
                'title' => ($lv->employee?->display_name ?? 'Employee') . ': ' . ($lv->leaveType->name ?? 'Leave') . ', ' . Carbon::parse($lv->start_date)->format('D j M'),
                'detail' => "{$lv->duration} day(s) · {$certText}",
                'action_label' => 'Approve',
                'action_url' => route('approvals.index'),
            ];
        }

        // Pending Overtime
        if (Schema::hasTable('overtime_records')) {
            $pendingOt = OvertimeRecord::with('employee.user')->where('status', 'Pending')->limit(5)->get();
            foreach ($pendingOt as $ot) {
                $attention[] = [
                    'key' => 'ot-' . $ot->id,
                    'category' => 'Overtime',
                    'badge' => 'warning',
                    'urgency' => 4,
                    'title' => ($ot->employee?->display_name ?? 'Employee') . ': ' . ($ot->hours ?? 0) . ' hrs OT',
                    'detail' => ($ot->reason ?? 'Overtime request awaiting approval'),
                    'action_label' => 'Approve',
                    'action_url' => route('payroll.overtime.index'),
                ];
            }
        }

        // Attendance exceptions (missed clock-outs / pending adjustments)
        if (Schema::hasTable('attendance_adjustments')) {
            $pendingAdj = AttendanceAdjustment::with('employee.user')->where('status', 'Pending')->limit(5)->get();
            foreach ($pendingAdj as $adj) {
                $attention[] = [
                    'key' => 'att-adj-' . $adj->id,
                    'category' => 'Attendance',
                    'badge' => 'warning',
                    'urgency' => 5,
                    'title' => ($adj->employee?->display_name ?? 'Employee') . ' attendance adjustment on ' . Carbon::parse($adj->date)->format('D j M'),
                    'detail' => $adj->reason ?? 'Review before locking payroll',
                    'action_label' => 'Fix',
                    'action_url' => route('attendance.index'),
                ];
            }
        }

        // Overdue Mandatory Training (L&D)
        if (Schema::hasTable('course_assignments')) {
            $overdueTraining = CourseAssignment::with('employee.user')
                ->where(function ($q) use ($todayStr) {
                    $q->where('status', 'Overdue')
                      ->orWhere(fn ($sq) => $sq->whereIn('status', ['Not started', 'In progress'])->whereDate('due_date', '<', $todayStr));
                })
                ->get();
            if ($overdueTraining->isNotEmpty()) {
                $names = $overdueTraining->map(fn ($a) => $a->employee?->display_name)->filter()->unique()->take(3)->implode(', ');
                $attention[] = [
                    'key' => 'ld-overdue-' . $overdueTraining->count(),
                    'category' => 'Training',
                    'badge' => 'info',
                    'urgency' => 7,
                    'title' => $overdueTraining->count() . ' mandatory course(s) overdue',
                    'detail' => $names ?: 'Review training matrix',
                    'action_label' => 'Remind',
                    'action_url' => route('ld.index'),
                ];
            }
        }

        // Overdue Performance Self-Evaluations
        if (Schema::hasTable('appraisals')) {
            $pendingPerf = Appraisal::whereIn('status', ['pending_self', 'Draft', 'Not Started'])->count();
            if ($pendingPerf > 0) {
                $attention[] = [
                    'key' => 'perf-overdue-' . $pendingPerf,
                    'category' => 'Performance',
                    'badge' => 'purple',
                    'urgency' => 8,
                    'title' => "{$pendingPerf} appraisal self-evaluation(s) pending",
                    'detail' => 'Managers cannot finalize until submitted',
                    'action_label' => 'Remind',
                    'action_url' => route('appraisal.index'),
                ];
            }
        }

        // Unreturned Assets
        if (Schema::hasTable('assets')) {
            $unreturned = Asset::where('status', 'Not returned')->get();
            foreach ($unreturned as $as) {
                $days = $as->status_since_date ? Carbon::parse($as->status_since_date)->diffInDays($now) : 0;
                $attention[] = [
                    'key' => 'asset-' . $as->id,
                    'category' => 'Assets',
                    'badge' => 'danger',
                    'urgency' => 9,
                    'title' => "{$as->model} ({$as->asset_tag}) not returned",
                    'detail' => ($as->assigned_label ?: 'Former employee') . " · {$days} day(s) overdue",
                    'action_label' => 'Chase',
                    'action_url' => route('assets.index'),
                ];
            }
        }

        // Payroll run waiting review (not shown to CTC Leads)
        $payrollCards = [];
        if (!$isLeadOnly && Schema::hasTable('payrolls')) {
            $payrolls = Payroll::latest()->take(2)->get();
            foreach ($payrolls as $pr) {
                $payrollCards[] = [
                    'id' => $pr->id,
                    'entity_label' => ($pr->currency ?? 'LKR') === 'AUD' ? 'Australia · ' . ucfirst($pr->pay_frequency ?? 'fortnightly') : 'Sri Lanka · ' . ucfirst($pr->pay_frequency ?? 'monthly'),
                    'cycle_name' => $pr->cycle_name,
                    'status' => $pr->status,
                    'currency' => $pr->currency ?? 'LKR',
                    'total_gross' => (float) $pr->total_gross,
                    'pay_date' => $pr->pay_date ? Carbon::parse($pr->pay_date)->format('D j M') : 'End of month',
                    'send_by' => $pr->send_for_approval_by ? Carbon::parse($pr->send_for_approval_by)->format('D j M') : null,
                    'lock_date' => $pr->attendance_lock_date ? Carbon::parse($pr->attendance_lock_date)->format('D j M') : null,
                    'employee_count' => $employeesCount,
                    'contractor_count' => $contractorsCount,
                ];
                if (in_array($pr->status, ['Draft', 'In review', 'Processed'], true)) {
                    $attention[] = [
                        'key' => 'payroll-' . $pr->id,
                        'category' => 'Payroll',
                        'badge' => 'success',
                        'urgency' => 6,
                        'title' => "{$pr->cycle_name} run: {$pr->status}",
                        'detail' => ($pr->currency ?? 'LKR') . ' ' . number_format((float) $pr->total_gross) . ' gross',
                        'action_label' => 'Open run',
                        'action_url' => route('payroll.index'),
                    ];
                }
            }
        }

        // Filter snoozed & sort by urgency
        $attention = array_values(array_filter($attention, fn ($item) => !in_array($item['key'], $snoozedKeys, true)));
        usort($attention, fn ($a, $b) => $a['urgency'] <=> $b['urgency']);

        // 4. Leave & Holidays next 4 weeks
        $upcomingLeaves = LeaveRequest::with(['employee.user', 'leaveType'])
            ->whereNotIn('status', ['Rejected', 'Cancelled'])
            ->whereDate('end_date', '>=', $todayStr)
            ->whereDate('start_date', '<=', $next28)
            ->orderBy('start_date')
            ->limit(6)
            ->get()
            ->map(fn ($lv) => [
                'date' => Carbon::parse($lv->start_date),
                'title' => $lv->employee?->display_name ?? 'Employee',
                'detail' => ($lv->leaveType->name ?? 'Leave') . ' · ' . $lv->duration . ' day(s) · ' . ($lv->status === 'Approved' ? 'Approved' : 'Waiting on you'),
                'is_holiday' => false,
                'badge' => $lv->status === 'Approved' ? 'success' : 'warning',
            ]);

        $upcomingHolidays = Holiday::whereBetween('date', [$todayStr, $next28])
            ->orderBy('date')
            ->limit(6)
            ->get()
            ->map(function ($h) {
                $side = strtoupper($h->closure_side ?? $h->country_code ?? 'LK');
                $note = match ($side) {
                    'AU' => 'Australian clients closed · Sri Lanka team free',
                    'BOTH' => 'Both closed',
                    default => 'Sri Lanka closed · Australian clients open, arrange cover',
                };
                return [
                    'date' => Carbon::parse($h->date),
                    'title' => $h->title,
                    'detail' => $note,
                    'is_holiday' => true,
                    'badge' => $side === 'BOTH' ? 'info' : 'warning',
                ];
            });

        $upcomingFeed = $upcomingLeaves->concat($upcomingHolidays)->sortBy('date')->values()->take(8);

        // 5. Team by role
        $teamByRole = $allEmployees->groupBy(fn ($e) => $e->designation->name ?? 'Internal')
            ->map(fn ($grp, $roleName) => ['role' => $roleName, 'count' => $grp->count()])
            ->sortByDesc('count')
            ->values()
            ->take(6);

        // 6. Deadlines & Expiries (next 30 days)
        $deadlines = [];
        if (Schema::hasTable('certifications')) {
            $expCerts = Certification::with('employee.user')->whereBetween('expiry_date', [$todayStr, $next30])->orderBy('expiry_date')->limit(3)->get();
            foreach ($expCerts as $cert) {
                $deadlines[] = [
                    'category' => 'Certification expires',
                    'text' => ($cert->employee?->display_name ?? 'Employee') . ' · ' . $cert->name . ' · ' . Carbon::parse($cert->expiry_date)->format('j M Y'),
                ];
            }
        }
        if (Schema::hasTable('course_assignments')) {
            $dueCourses = CourseAssignment::whereIn('status', ['Not started', 'In progress'])
                ->whereBetween('due_date', [$todayStr, $next30])
                ->orderBy('due_date')
                ->get();
            if ($dueCourses->isNotEmpty()) {
                $firstDue = Carbon::parse($dueCourses->first()->due_date)->format('D j M');
                $people = $dueCourses->pluck('employee_id')->unique()->count();
                $deadlines[] = [
                    'category' => 'Training due',
                    'text' => "{$firstDue} · {$dueCourses->count()} assignment(s) across {$people} people",
                ];
            }
        }
        if (Schema::hasTable('assets')) {
            $unsigned = Asset::with('employee.user')->where('status', 'Awaiting signature')->limit(3)->get();
            foreach ($unsigned as $a) {
                $deadlines[] = [
                    'category' => 'Asset unsigned',
                    'text' => ($a->employee?->display_name ?? 'Employee') . ' · ' . $a->asset_tag,
                ];
            }
        }

        // Greeting by time of day
        $hour = $now->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        $waitingCounts = [
            'leave' => $pendingLeaves->count(),
            'overtime' => Schema::hasTable('overtime_records') ? OvertimeRecord::where('status', 'Pending')->count() : 0,
            'training' => Schema::hasTable('training_requests') ? \App\Models\TrainingRequest::where('status', 'Waiting on HR')->count() : 0,
            'payroll' => count(array_filter($payrollCards, fn ($p) => in_array($p['status'], ['Draft', 'In review', 'Processed'], true))),
        ];

        return [
            'now' => $now,
            'greeting' => $greeting,
            'preferred_name' => $activeEmployee?->display_name ?? (Auth::user()?->name ?? 'User'),
            'summary' => [
                'team_total' => $totalTeam,
                'employees' => $employeesCount,
                'contractors' => $contractorsCount,
                'placed' => $placedCount,
                'clients_covered' => count($coveredClients),
                'internal' => $internalCount,
                'clocked_in' => $clockedInCount,
                'expected' => max($clockedInCount, $expectedStaff->count()),
                'late' => $lateCount,
                'not_in' => $notInCount,
                'on_leave' => $onLeaveTodayCount,
                'waiting_total' => array_sum($waitingCounts),
                'waiting' => $waitingCounts,
            ],
            'cover_rows' => $coverRows,
            'attention' => $attention,
            'upcoming_feed' => $upcomingFeed,
            'team_by_role' => $teamByRole,
            'payroll_cards' => $payrollCards,
            'deadlines' => $deadlines,
            'dst_notice' => TimezoneService::getUpcomingDstNotice(),
        ];
    }

    /**
     * Global search across Employees, Clients, and Leave Requests.
     */
    public function globalSearch(string $query): array
    {
        $q = trim($query);
        if (mb_strlen($q) < 2) {
            return ['employees' => [], 'clients' => [], 'requests' => []];
        }

        $employees = Employee::with(['user', 'designation'])
            ->where(function ($w) use ($q) {
                $w->where('employee_id_number', 'like', "%{$q}%")
                  ->orWhere('preferred_name', 'like', "%{$q}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
            })
            ->limit(6)
            ->get()
            ->map(fn ($e) => [
                'label' => $e->display_name . ' (' . $e->employee_id_number . ')',
                'sub' => $e->designation->name ?? 'Team member',
                'url' => route('employee.show', $e->id),
            ]);

        $clients = Schema::hasTable('clients')
            ? Client::where('name', 'like', "%{$q}%")->limit(5)->get()->map(fn ($c) => [
                'label' => $c->name,
                'sub' => ($c->country_code ?? 'AU') . ' · ' . ($c->timezone ?? ''),
                'url' => route('clients.index'),
            ])
            : collect();

        $requests = LeaveRequest::with(['employee.user', 'leaveType'])
            ->whereHas('employee.user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($lr) => [
                'label' => ($lr->employee?->display_name ?? 'Employee') . ' · ' . ($lr->leaveType->name ?? 'Leave'),
                'sub' => Carbon::parse($lr->start_date)->format('d/m/Y') . ' · ' . $lr->status,
                'url' => route('approvals.index'),
            ]);

        return [
            'employees' => $employees->values()->all(),
            'clients' => $clients->values()->all(),
            'requests' => $requests->values()->all(),
        ];
    }
}
