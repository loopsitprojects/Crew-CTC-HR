<?php

namespace App\Http\Controllers;

use App\Models\Certification;
use App\Models\Course;
use App\Models\CourseAssignment;
use App\Models\LearningPath;
use App\Models\TrainingBudget;
use App\Models\TrainingRequest;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Models\Employee;

class LearningDevelopmentController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->query('year', Carbon::now('Asia/Colombo')->year);
        $statusFilter = $request->query('status');
        $today = Carbon::now('Asia/Colombo')->toDateString();

        $courses = Course::orderBy('course_code')->get();
        $mandatoryCourses = $courses->where('is_mandatory', true)->values();
        $employees = Employee::with(['user', 'designation'])->orderBy('employee_id_number')->get();

        $assignmentsQuery = CourseAssignment::with(['course', 'employee.user'])->where('requirement_year', $year);
        $allAssignments = (clone $assignmentsQuery)->get();
        $assignments = $statusFilter ? (clone $assignmentsQuery)->where('status', $statusFilter)->get() : $allAssignments;

        $totalAssignments = $allAssignments->count();
        $doneCount = $allAssignments->where('status', 'Done')->count();
        $overdueAssignments = $allAssignments->filter(fn ($a) => $a->status === 'Overdue' || (in_array($a->status, ['Not started', 'In progress'], true) && $a->due_date && $a->due_date->toDateString() < $today));
        $completionPct = $totalAssignments > 0 ? round(($doneCount / $totalAssignments) * 100) : 0;

        $nextDeadline = Carbon::now('Asia/Colombo')->addDays(14)->toDateString();
        $dueSoonCount = $allAssignments->filter(fn ($a) => in_array($a->status, ['Not started', 'In progress'], true) && $a->due_date && $a->due_date->toDateString() >= $today && $a->due_date->toDateString() <= $nextDeadline)->count();

        $learningHours = round((float) $allAssignments->where('status', 'Done')->sum('hours_logged'), 1);
        $avgHours = $employees->count() > 0 ? round($learningHours / $employees->count(), 1) : 0;

        $requests = TrainingRequest::with('employee.user')->latest()->get();
        $budgets = TrainingBudget::with('entity')->where('year', $year)->get();
        $certifications = Certification::with('employee.user')->orderBy('expiry_date')->get();
        $paths = LearningPath::with('client')->orderBy('role_name')->get();

        // Build matrix lookup [employee_id][course_id] => assignment
        $matrix = [];
        foreach ($allAssignments as $a) {
            $matrix[$a->employee_id][$a->course_id] = $a;
        }

        return view('pages.ld.index', compact(
            'year',
            'courses',
            'mandatoryCourses',
            'employees',
            'assignments',
            'matrix',
            'totalAssignments',
            'doneCount',
            'overdueAssignments',
            'completionPct',
            'dueSoonCount',
            'learningHours',
            'avgHours',
            'requests',
            'budgets',
            'certifications',
            'paths'
        ));
    }

    public function storeCourse(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'provider_type' => 'required|in:Internal,External',
            'provider_name' => 'nullable|string|max:255',
            'format' => 'required|string|max:40',
            'duration_hours' => 'required|numeric|min:0.5',
            'category' => 'required|string|max:40',
            'is_mandatory' => 'nullable|boolean',
            'applies_to' => 'nullable|string|max:32',
            'recurrence' => 'nullable|string|max:24',
            'cost' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:8',
            'content_url' => 'nullable|url|max:500',
        ]);

        $nextNum = (Course::max('id') ?? 0) + 1;
        $data['course_code'] = 'CRS' . str_pad((string) $nextNum, 5, '0', STR_PAD_LEFT);
        $data['is_mandatory'] = $request->boolean('is_mandatory');
        $data['requirement_year'] = Carbon::now('Asia/Colombo')->year;

        $course = Course::create($data);
        AuditLogger::log('LD', 'created_course', $course, null, $course->toArray());

        return back()->with('success', "Course {$course->course_code} added.");
    }

    public function assignCourse(Request $request)
    {
        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'employee_id' => 'nullable|exists:employees,id',
            'due_date' => 'nullable|date',
            'reason' => 'nullable|string|max:40',
        ]);

        $course = Course::findOrFail($data['course_id']);
        $year = Carbon::now('Asia/Colombo')->year;
        $targets = !empty($data['employee_id']) ? collect([$data['employee_id']]) : Employee::pluck('id');

        $count = 0;
        foreach ($targets as $empId) {
            CourseAssignment::firstOrCreate(
                ['course_id' => $course->id, 'employee_id' => $empId, 'requirement_year' => $year],
                [
                    'due_date' => $data['due_date'] ?? Carbon::now('Asia/Colombo')->addDays(14)->toDateString(),
                    'assigned_by_user_id' => Auth::id(),
                    'reason' => $data['reason'] ?? ($course->is_mandatory ? 'Mandatory' : 'Role path'),
                    'status' => 'Not started',
                ]
            );
            $count++;
        }

        AuditLogger::log('LD', 'assigned_course', $course, null, ['count' => $count]);
        return back()->with('success', "Training assigned to {$count} employee(s).");
    }

    public function completeAssignment(Request $request, $id)
    {
        $assignment = CourseAssignment::with('course')->findOrFail($id);
        $old = $assignment->status;
        $assignment->update([
            'status' => 'Done',
            'completed_at' => now()->toDateString(),
            'hours_logged' => $assignment->course->duration_hours ?? 1,
            'hr_verified' => true,
            'verified_by_user_id' => Auth::id(),
            'verified_at' => now(),
        ]);

        AuditLogger::log('LD', 'completed_assignment', $assignment, ['status' => $old], ['status' => 'Done']);
        return back()->with('success', 'Assignment marked Done and verified.');
    }

    public function storeRequest(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'nullable|exists:employees,id',
            'course_name' => 'required|string|max:255',
            'provider' => 'nullable|string|max:255',
            'format' => 'nullable|string|max:40',
            'dates_label' => 'nullable|string|max:120',
            'duration_hours' => 'nullable|numeric|min:0.5',
            'cost' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:8',
            'reason' => 'nullable|string',
        ]);

        $empId = $data['employee_id'] ?? Employee::where('user_id', Auth::id())->value('id');
        if (!$empId) {
            return back()->with('error', 'No employee profile found for training request.');
        }
        $data['employee_id'] = $empId;
        $data['requested_by_user_id'] = Auth::id();
        $data['status'] = 'Waiting on HR';

        $req = TrainingRequest::create($data);
        AuditLogger::log('LD', 'created_training_request', $req, null, $req->toArray());

        return back()->with('success', 'Training request submitted.');
    }

    public function decideRequest(Request $request, $id)
    {
        $tr = TrainingRequest::findOrFail($id);
        $decision = $request->input('decision') === 'Approve' ? 'Approved' : 'Declined';
        $tr->update([
            'status' => $decision,
            'decided_by_user_id' => Auth::id(),
            'decision_reason' => $request->input('reason'),
            'decided_at' => now(),
        ]);

        AuditLogger::log('LD', 'decided_training_request', $tr, null, ['status' => $decision]);
        return back()->with('success', "Training request {$decision}.");
    }

    public function storeCertification(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'name' => 'required|string|max:255',
            'issuing_body' => 'nullable|string|max:255',
            'credential_id' => 'nullable|string|max:120',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'required_for_role' => 'nullable|boolean',
        ]);
        $data['required_for_role'] = $request->boolean('required_for_role');

        $cert = Certification::create($data);
        AuditLogger::log('LD', 'created_certification', $cert, null, $cert->toArray());

        return back()->with('success', 'Certification recorded.');
    }

    public function exportCsv(Request $request)
    {
        $year = (int) $request->query('year', Carbon::now('Asia/Colombo')->year);
        $rows = CourseAssignment::with(['course', 'employee.user'])->where('requirement_year', $year)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Employee', 'Course Code', 'Course', 'Due Date', 'Status', 'Completed At', 'Hours', 'HR Verified']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->employee?->display_name ?? '',
                    $r->course?->course_code ?? '',
                    $r->course?->title ?? '',
                    $r->due_date?->format('d/m/Y') ?? '',
                    $r->status,
                    $r->completed_at?->format('d/m/Y') ?? '',
                    $r->hours_logged,
                    $r->hr_verified ? 'Yes' : 'No',
                ]);
            }
            fclose($out);
        }, "crew_ld_matrix_{$year}.csv", ['Content-Type' => 'text/csv']);
    }
}
