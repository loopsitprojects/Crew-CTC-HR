@extends('layouts.app', ['title' => 'Crew — Recruitment', 'breadcrumb' => 'Recruitment'])

@section('content')
<div class="crew-stack" style="padding-bottom:32px;" x-data="{ showRole: false, showCand: false, showInt: false }">
    <div class="crew-row-between">
        <div class="crew-muted">Open roles, candidate pipeline, interviews, and ready-to-place talent pool</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" @click="showInt = !showInt" class="crew-btn-secondary crew-btn-sm">Schedule interview</button>
            <button type="button" @click="showCand = !showCand" class="crew-btn-secondary crew-btn-sm">Add candidate</button>
            <button type="button" @click="showRole = !showRole" class="crew-btn-primary crew-btn-sm">+ New role</button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="crew-grid-5">
        <div class="crew-kpi-card"><span class="crew-kpi-label">Open roles</span><div class="crew-kpi-value">{{ $vacancies->where('status', '!=', 'Closed')->count() }}</div><div class="crew-kpi-sub">Active hiring</div></div>
        <div class="crew-kpi-card"><span class="crew-kpi-label">In pipeline</span><div class="crew-kpi-value">{{ $candidates->whereNotIn('stage', ['Placed', 'Rejected'])->count() }}</div><div class="crew-kpi-sub">Screened to offer</div></div>
        <div class="crew-kpi-card"><span class="crew-kpi-label">Interviews upcoming</span><div class="crew-kpi-value">{{ $interviews->count() }}</div><div class="crew-kpi-sub">Scheduled</div></div>
        <div class="crew-kpi-card"><span class="crew-kpi-label">Offers out</span><div class="crew-kpi-value">{{ $candidates->where('stage', 'Offer')->count() }}</div><div class="crew-kpi-sub">Awaiting response</div></div>
        <div class="crew-kpi-card"><span class="crew-kpi-label">Ready to place</span><div class="crew-kpi-value">{{ $readyPool->count() }}</div><div class="crew-kpi-sub">Vetted talent pool</div></div>
    </div>

    <!-- Inline Forms -->
    <div x-show="showRole" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Open New Role</h3>
        <form method="POST" action="{{ route('recruitment.vacancies.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Role title *</label><input type="text" name="title" class="crew-input" required></div>
            <div class="crew-field"><label>Client</label><select name="client_id" class="crew-select"><option value="">CTC Internal</option>@foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Department</label><select name="department_id" class="crew-select">@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Target start date</label><input type="date" name="target_start_date" class="crew-input"></div>
            <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">Save role</button></div>
        </form>
    </div>

    <div x-show="showCand" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Add Candidate</h3>
        <form method="POST" action="{{ route('recruitment.candidates.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Name *</label><input type="text" name="name" class="crew-input" required></div>
            <div class="crew-field"><label>Role</label><select name="job_vacancy_id" class="crew-select"><option value="">Talent pool</option>@foreach($vacancies as $v)<option value="{{ $v->id }}">{{ $v->title }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Stage</label><select name="stage" class="crew-select"><option>Applied</option><option>Screened</option><option>English test passed</option><option>CTC interview</option><option>Client interview</option><option>Offer</option><option>Ready to place</option><option>Placed</option></select></div>
            <div class="crew-field"><label>English score</label><input type="text" name="english_score" placeholder="C1 / B2+" class="crew-input"></div>
            <div class="crew-field"><label>Source</label><select name="source" class="crew-select"><option>Referrals</option><option>LinkedIn</option><option>topjobs.lk</option><option>CTC website</option></select></div>
            <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">Save candidate</button></div>
        </form>
    </div>

    <div x-show="showInt" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Schedule Interview</h3>
        <form method="POST" action="{{ route('recruitment.interviews.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Candidate *</label><select name="candidate_id" class="crew-select">@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Type</label><select name="interview_type" class="crew-select"><option>Screening</option><option>CTC interview</option><option>Client interview</option><option>Panel</option></select></div>
            <div class="crew-field"><label>Date &amp; time *</label><input type="datetime-local" name="scheduled_at" class="crew-input" required></div>
            <div class="crew-field"><label>Interviewers</label><input type="text" name="interviewer_names" class="crew-input"></div>
            <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">Schedule</button></div>
        </form>
    </div>

    <!-- Pipeline Funnel -->
    <div class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Pipeline, all open roles</h3>
        <div class="crew-grid-4" style="grid-template-columns:repeat(auto-fit,minmax(120px,1fr));">
            @php $baseApp = max(1, (int) ($pipelineStages['Applied'] ?? 1)); @endphp
            @foreach($pipelineStages as $stageName => $count)
                <div style="padding:10px;border-radius:10px;background:var(--crew-surface-subtle);border:1px solid var(--crew-border);">
                    <div class="crew-muted">{{ $stageName }}</div>
                    <div style="font-size:20px;font-weight:800;margin:4px 0;">{{ $count }}</div>
                    <div class="crew-progress-track"><div class="crew-progress-fill" style="width:{{ round(($count / $baseApp) * 100) }}%;"></div></div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Open Roles + Interviews -->
    <div class="crew-split-main">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Open roles</h3>
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Role &amp; client</th><th>Candidates</th><th>Start wanted</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($vacancies as $v)
                            <tr>
                                <td><strong>{{ $v->title }}</strong><div class="crew-muted">{{ $v->client?->name ?? 'CTC Internal' }}</div></td>
                                <td>{{ $v->candidates_count }}</td>
                                <td>{{ $v->target_start_date?->format('D j M') ?? 'TBC' }}</td>
                                <td><span class="crew-pill crew-pill-{{ $v->status === 'At risk' ? 'danger' : ($v->status === 'Filled' ? 'info' : 'success') }}">{{ $v->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="crew-muted">No open roles yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Ready to place</h3>
            @forelse($readyPool as $rp)
                <div class="crew-list-row">
                    <div>
                        <strong style="font-size:12.5px;">{{ $rp->name }}</strong>
                        <div class="crew-muted">{{ $rp->role_applied ?? 'Talent' }} &middot; {{ $rp->availability ?? 'Available' }}</div>
                    </div>
                    <span class="crew-pill crew-pill-info">{{ $rp->english_score ? 'English ' . $rp->english_score : 'Vetted' }}</span>
                </div>
            @empty
                <div class="crew-muted">No candidates in the ready-to-place pool yet.</div>
            @endforelse
        </div>
    </div>

    <!-- Candidates Table -->
    <div class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:10px;">All candidates</h3>
        <div class="crew-table-wrap">
            <table class="crew-table">
                <thead><tr><th>Candidate</th><th>Role</th><th>English</th><th>Source</th><th>Stage</th></tr></thead>
                <tbody>
                    @forelse($candidates as $c)
                        <tr>
                            <td><strong>{{ $c->name }}</strong><div class="crew-muted">{{ $c->email }}</div></td>
                            <td>{{ $c->vacancy?->title ?? $c->role_applied ?? 'Talent pool' }}</td>
                            <td>{{ $c->english_score ?? '—' }}</td>
                            <td>{{ $c->source ?? '—' }}</td>
                            <td>
                                <form method="POST" action="{{ route('recruitment.candidates.stage', $c->id) }}">
                                    @csrf
                                    <select name="stage" onchange="this.form.submit()" class="crew-select" style="width:auto;padding:4px 8px;">
                                        @foreach(['Applied', 'Screened', 'English test passed', 'CTC interview', 'Client interview', 'Offer', 'Ready to place', 'Placed', 'Rejected'] as $st)
                                            <option value="{{ $st }}" {{ $c->stage === $st ? 'selected' : '' }}>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="crew-muted">No candidates yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
