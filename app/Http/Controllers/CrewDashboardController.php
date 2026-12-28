<?php

namespace App\Http\Controllers;

use App\Models\SnoozedAlert;
use App\Services\AuditLogger;
use App\Services\DashboardAggregationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Models\Employee;

class CrewDashboardController extends Controller
{
    public function __construct(protected DashboardAggregationService $dashboardService) {}

    public function index()
    {
        $user = Auth::user();
        $employee = $user ? Employee::where('user_id', $user->id)->first() : null;
        $rawRole = session('current_role', $employee->system_role ?? 'Employee');
        $role = match ($rawRole) {
            'Manager (Team Approvals)', 'HOD / Manager', 'Reporting Manager' => 'Manager',
            'HR Lead' => 'HR Lead',
            'Payroll' => 'Payroll',
            'Director' => 'Director',
            'Client Manager' => 'Client Manager',
            'Employee' => 'Employee',
            default => 'Super Admin',
        };

        if ($role === 'Client Manager') {
            return redirect()->route('portal.client-view');
        }

        $data = $this->dashboardService->buildDashboard($role, $employee);
        $data['role'] = $role;

        return view('pages.crew_dashboard', $data);
    }

    public function search(Request $request)
    {
        $results = $this->dashboardService->globalSearch((string) $request->query('q', ''));
        return response()->json($results);
    }

    public function snooze(Request $request)
    {
        $validated = $request->validate([
            'alert_key' => 'required|string|max:191',
            'category' => 'nullable|string|max:64',
            'reason' => 'nullable|string|max:255',
            'days' => 'nullable|integer|min:1|max:30',
        ]);

        SnoozedAlert::updateOrCreate(
            ['user_id' => Auth::id(), 'alert_key' => $validated['alert_key']],
            [
                'category' => $validated['category'] ?? null,
                'reason' => $validated['reason'] ?? 'Snoozed from dashboard',
                'snoozed_until' => now()->addDays((int) ($validated['days'] ?? 1)),
            ]
        );

        AuditLogger::log('Dashboard', 'snoozed_alert', null, null, $validated);
        return back()->with('success', 'Alert snoozed.');
    }
}
