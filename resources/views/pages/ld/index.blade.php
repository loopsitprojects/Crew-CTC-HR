@extends('layouts.app', ['title' => 'Crew — L&D', 'breadcrumb' => 'L&D'])

@section('header_actions')
    <a href="{{ route('ld.export', ['year' => $year]) }}" class="crew-btn-secondary crew-btn-sm">Export CSV</a>
@endsection

@section('content')
<div class="crew-stack" style="padding-bottom:32px;" x-data="{ showCourse: false, showAssign: false, showCert: false, showReq: false }">
    <div class="crew-row-between">
        <div class="crew-muted">Mandatory training, course catalogue, certifications, and learning paths &middot; {{ $year }}</div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <button type="button" @click="showReq = !showReq" class="crew-btn-secondary crew-btn-sm">Request training</button>
            <button type="button" @click="showCert = !showCert" class="crew-btn-secondary crew-btn-sm">Add certification</button>
            <button type="button" @click="showCourse = !showCourse" class="crew-btn-secondary crew-btn-sm">Add course</button>
            <button type="button" @click="showAssign = !showAssign" class="crew-btn-primary crew-btn-sm">Assign training</button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="crew-grid-4">
        <div class="crew-kpi-card">
            <span class="crew-kpi-label">Mandatory training complete</span>
            <div class="crew-kpi-value">{{ $completionPct }}%</div>
            <div class="crew-kpi-sub">{{ $doneCount }} of {{ $totalAssignments }} assignments</div>
        </div>
        <div class="crew-kpi-card">
            <span class="crew-kpi-label">Overdue</span>
            <div class="crew-kpi-value">{{ $overdueAssignments->count() }}</div>
            <div class="crew-kpi-sub">{{ $overdueAssignments->pluck('employee.display_name')->filter()->unique()->take(3)->implode(', ') ?: 'None overdue' }}</div>
        </div>
        <div class="crew-kpi-card">
            <span class="crew-kpi-label">Due within 14 days</span>
            <div class="crew-kpi-value">{{ $dueSoonCount }}</div>
            <div class="crew-kpi-sub">Reminders go out automatically</div>
        </div>
        <div class="crew-kpi-card">
            <span class="crew-kpi-label">Learning hours ({{ $year }})</span>
            <div class="crew-kpi-value">{{ $learningHours }}</div>
            <div class="crew-kpi-sub">About {{ $avgHours }} hours per person</div>
        </div>
    </div>

    <!-- Inline Action Forms -->
    <div x-show="showCourse" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Add Course to Catalogue</h3>
        <form method="POST" action="{{ route('ld.courses.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Title *</label><input type="text" name="title" class="crew-input" required></div>
            <div class="crew-field"><label>Category</label><select name="category" class="crew-select"><option>Compliance</option><option>Role skill</option><option>Tool or software</option><option>Soft skill</option><option>Leadership</option></select></div>
            <div class="crew-field"><label>Format</label><select name="format" class="crew-select"><option>Online self-paced</option><option>Live online</option><option>In person</option><option>Video + quiz</option></select></div>
            <div class="crew-field"><label>Duration (hrs)</label><input type="number" step="0.5" name="duration_hours" value="2" class="crew-input" required></div>
            <div class="crew-field"><label>Provider</label><select name="provider_type" class="crew-select"><option>Internal</option><option>External</option></select></div>
            <div class="crew-field"><label>Cost</label><input type="number" name="cost" value="0" class="crew-input"></div>
            <div class="crew-field" style="display:flex;align-items:center;gap:8px;padding-top:18px;">
                <input type="checkbox" name="is_mandatory" value="1" class="crew-auth-checkbox">
                <label style="margin:0;">Mandatory annual course</label>
            </div>
            <div class="crew-field" style="display:flex;align-items:flex-end;"><button type="submit" class="crew-btn-primary crew-btn-sm">Save course</button></div>
        </form>
    </div>

    <div x-show="showAssign" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Assign Training</h3>
        <form method="POST" action="{{ route('ld.assign') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Course *</label><select name="course_id" class="crew-select" required>@foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->course_code }} — {{ $c->title }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Assign to</label><select name="employee_id" class="crew-select"><option value="">Everyone</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->display_name }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Due date</label><input type="date" name="due_date" class="crew-input"></div>
            <div class="crew-field" style="display:flex;align-items:flex-end;"><button type="submit" class="crew-btn-primary crew-btn-sm">Assign now</button></div>
        </form>
    </div>

    <div x-show="showCert" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Add Certification</h3>
        <form method="POST" action="{{ route('ld.certifications.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Employee *</label><select name="employee_id" class="crew-select">@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->display_name }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Certification name *</label><input type="text" name="name" placeholder="Xero Advisor Certification" class="crew-input" required></div>
            <div class="crew-field"><label>Issuing body</label><input type="text" name="issuing_body" class="crew-input"></div>
            <div class="crew-field"><label>Expiry date (optional)</label><input type="date" name="expiry_date" class="crew-input"></div>
            <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">Save certification</button></div>
        </form>
    </div>

    <div x-show="showReq" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Submit Training Request</h3>
        <form method="POST" action="{{ route('ld.requests.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Course name *</label><input type="text" name="course_name" class="crew-input" required></div>
            <div class="crew-field"><label>Provider</label><input type="text" name="provider" class="crew-input"></div>
            <div class="crew-field"><label>Estimated Cost</label><input type="number" name="cost" value="0" class="crew-input"></div>
            <div class="crew-field"><label>Reason</label><input type="text" name="reason" class="crew-input"></div>
            <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">Submit request</button></div>
        </form>
    </div>

    <!-- Main Split: Mandatory Matrix + Requests & Certifications -->
    <div class="crew-split-main">
        <div class="crew-card crew-card-pad">
            <div class="crew-row-between" style="margin-bottom:10px;">
                <h3 class="crew-card-title">Mandatory training matrix</h3>
                <span class="crew-muted">Everyone &middot; {{ $year }} requirements</span>
            </div>
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead>
                        <tr>
                            <th>Person</th>
                            @foreach($mandatoryCourses as $mc)
                                <th>{{ $mc->title }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employees as $emp)
                            <tr>
                                <td>
                                    <strong>{{ $emp->display_name }}</strong>
                                    <div class="crew-muted">{{ $emp->designation->name ?? '' }}</div>
                                </td>
                                @foreach($mandatoryCourses as $mc)
                                    @php $as = $matrix[$emp->id][$mc->id] ?? null; @endphp
                                    <td>
                                        @if(!$as)
                                            <span class="crew-pill crew-pill-neutral">Not assigned</span>
                                        @elseif($as->status === 'Done')
                                            <span class="crew-pill crew-pill-success">Done</span>
                                        @elseif($as->status === 'Overdue')
                                            <form method="POST" action="{{ route('ld.assignments.complete', $as->id) }}" style="display:inline;">@csrf<button class="crew-pill crew-pill-danger" style="border:0;cursor:pointer;">Overdue</button></form>
                                        @else
                                            <form method="POST" action="{{ route('ld.assignments.complete', $as->id) }}" style="display:inline;">@csrf<button class="crew-pill crew-pill-warning" style="border:0;cursor:pointer;">{{ $as->due_date ? 'Due ' . $as->due_date->format('j M') : $as->status }}</button></form>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="5" class="crew-muted">No employees found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="crew-stack">
            <div class="crew-card crew-card-pad">
                <h3 class="crew-card-title" style="margin-bottom:10px;">Training requests</h3>
                @forelse($requests as $tr)
                    <div class="crew-list-row" style="display:block;">
                        <div class="crew-row-between">
                            <strong>{{ $tr->course_name }}</strong>
                            <span class="crew-pill crew-pill-{{ $tr->status === 'Approved' ? 'success' : ($tr->status === 'Declined' ? 'danger' : 'warning') }}">{{ $tr->status }}</span>
                        </div>
                        <div class="crew-muted" style="margin:3px 0 8px;">{{ $tr->employee?->display_name }} &middot; {{ $tr->currency }} {{ number_format($tr->cost) }}</div>
                        @if(str_contains($tr->status, 'Waiting'))
                            <div style="display:flex;gap:6px;">
                                <form method="POST" action="{{ route('ld.requests.decide', $tr->id) }}">@csrf<input type="hidden" name="decision" value="Approve"><button class="crew-btn-primary crew-btn-sm">Approve</button></form>
                                <form method="POST" action="{{ route('ld.requests.decide', $tr->id) }}">@csrf<input type="hidden" name="decision" value="Decline"><button class="crew-btn-secondary crew-btn-sm">Decline</button></form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="crew-muted">No training requests pending.</div>
                @endforelse
            </div>

            <div class="crew-card crew-card-pad">
                <h3 class="crew-card-title" style="margin-bottom:10px;">Certifications</h3>
                @forelse($certifications as $cert)
                    @php
                        $daysLeft = $cert->expiry_date ? now()->diffInDays($cert->expiry_date, false) : null;
                        $badge = $daysLeft === null ? 'success' : ($daysLeft < 0 ? 'danger' : ($daysLeft <= 60 ? 'warning' : 'success'));
                        $lbl = $daysLeft === null ? 'Valid' : ($daysLeft < 0 ? 'Expired' : ($daysLeft <= 60 ? 'Renew soon' : 'Valid'));
                    @endphp
                    <div class="crew-list-row">
                        <div>
                            <strong style="font-size:12.5px;">{{ $cert->name }}</strong>
                            <div class="crew-muted">{{ $cert->employee?->display_name }} &middot; {{ $cert->expiry_date ? 'expires ' . $cert->expiry_date->format('j M Y') : 'no expiry' }}</div>
                        </div>
                        <span class="crew-pill crew-pill-{{ $badge }}">{{ $lbl }}</span>
                    </div>
                @empty
                    <div class="crew-muted">No certifications tracked yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
