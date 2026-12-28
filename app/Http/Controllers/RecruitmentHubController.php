<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\CandidateInterview;
use App\Models\Client;
use App\Models\JobVacancy;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Modules\Employee\Models\Department;

class RecruitmentHubController extends Controller
{
    public function index()
    {
        $vacancies = JobVacancy::with(['client', 'department'])->withCount('candidates')->latest()->get();
        $candidates = Candidate::with('vacancy.client')->latest()->get();
        $interviews = CandidateInterview::with(['candidate', 'vacancy.client'])
            ->where('scheduled_at', '>=', now()->subDay())
            ->orderBy('scheduled_at')
            ->limit(10)
            ->get();

        $readyPool = $candidates->where('stage', 'Ready to place')->values();
        $clients = Client::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        $pipelineStages = [
            'Applied' => $candidates->count(),
            'Screened' => $candidates->whereIn('stage', ['Screened', 'English test passed', 'CTC interview', 'Client interview', 'Offer', 'Placed', 'Ready to place'])->count(),
            'English test passed' => $candidates->whereIn('stage', ['English test passed', 'CTC interview', 'Client interview', 'Offer', 'Placed', 'Ready to place'])->count(),
            'CTC interview' => $candidates->whereIn('stage', ['CTC interview', 'Client interview', 'Offer', 'Placed'])->count(),
            'Client interview' => $candidates->whereIn('stage', ['Client interview', 'Offer', 'Placed'])->count(),
            'Offer' => $candidates->whereIn('stage', ['Offer', 'Placed'])->count(),
            'Placed' => $candidates->where('stage', 'Placed')->count(),
        ];

        $sources = $candidates->whereNotNull('source')->groupBy('source')
            ->map(fn ($grp, $name) => ['source' => $name, 'count' => $grp->count()])
            ->sortByDesc('count')
            ->values();

        return view('pages.recruitment.index', compact(
            'vacancies',
            'candidates',
            'interviews',
            'readyPool',
            'clients',
            'departments',
            'pipelineStages',
            'sources'
        ));
    }

    public function storeVacancy(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'client_id' => 'nullable|exists:clients,id',
            'department_id' => 'nullable|exists:departments,id',
            'employment_type' => 'nullable|string|max:32',
            'arrangement' => 'nullable|string|max:32',
            'target_start_date' => 'nullable|date',
            'description' => 'nullable|string',
        ]);
        $data['opened_date'] = now()->toDateString();
        $data['status'] = 'On track';

        $v = JobVacancy::create($data);
        AuditLogger::log('Recruitment', 'created_vacancy', $v, null, $v->toArray());

        return back()->with('success', "Role '{$v->title}' opened.");
    }

    public function storeCandidate(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:40',
            'job_vacancy_id' => 'nullable|exists:job_vacancies,id',
            'role_applied' => 'nullable|string|max:255',
            'stage' => 'nullable|string|max:32',
            'english_score' => 'nullable|string|max:16',
            'availability' => 'nullable|string|max:64',
            'source' => 'nullable|string|max:40',
        ]);
        $data['stage'] = $data['stage'] ?? 'Applied';

        $c = Candidate::create($data);
        AuditLogger::log('Recruitment', 'created_candidate', $c, null, $c->toArray());

        return back()->with('success', "Candidate '{$c->name}' added.");
    }

    public function updateCandidateStage(Request $request, $id)
    {
        $c = Candidate::findOrFail($id);
        $old = $c->stage;
        $c->update(['stage' => $request->validate(['stage' => 'required|string|max:32'])['stage']]);
        AuditLogger::log('Recruitment', 'updated_stage', $c, ['stage' => $old], ['stage' => $c->stage]);

        return back()->with('success', "Moved {$c->name} to {$c->stage}.");
    }

    public function scheduleInterview(Request $request)
    {
        $data = $request->validate([
            'candidate_id' => 'required|exists:candidates,id',
            'job_vacancy_id' => 'nullable|exists:job_vacancies,id',
            'interview_type' => 'required|string|max:40',
            'scheduled_at' => 'required|date',
            'interviewer_names' => 'nullable|string|max:255',
        ]);
        $i = CandidateInterview::create($data);
        AuditLogger::log('Recruitment', 'scheduled_interview', $i, null, $i->toArray());

        return back()->with('success', 'Interview scheduled.');
    }
}
