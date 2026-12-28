@extends('layouts.app', ['title' => 'Crew — Shifts & Timesheets', 'breadcrumb' => 'Shifts & Timesheets'])

@section('header_actions')
    <a href="{{ route('attendance.ops.leave-export') }}" class="crew-btn-secondary crew-btn-sm">Export Leave Register</a>
@endsection

@section('content')
<div class="crew-stack" style="padding-bottom:32px;">
    @if(!empty($dstNotice))
        <div class="crew-info-banner" style="padding:12px 16px;font-size:12.5px;">
            <strong>Daylight saving notice:</strong> {{ $dstNotice['message'] }}
        </div>
    @endif

    <div class="crew-row-between">
        <div class="crew-muted">Client timezone shift patterns, DST notices, weekly/monthly timesheet locking, and missed clock-out auto-close.</div>
        <form method="POST" action="{{ route('attendance.ops.auto-close') }}">
            @csrf
            <button type="submit" class="crew-btn-secondary crew-btn-sm">Auto-close missed clock-outs</button>
        </form>
    </div>

    <!-- Shift Patterns -->
    <div class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Add Client Shift Pattern</h3>
        <form method="POST" action="{{ route('attendance.ops.shifts.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Shift name *</label><input type="text" name="name" placeholder="Melbourne Standard 9–5" class="crew-input" required></div>
            <div class="crew-field"><label>Client</label><select name="client_id" class="crew-select"><option value="">All / Internal</option>@foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Client timezone *</label><input type="text" name="timezone" value="Australia/Melbourne" class="crew-input" required></div>
            <div class="crew-field"><label>Type</label><select name="shift_type" class="crew-select"><option value="day">Day</option><option value="evening">Evening</option><option value="night">Night</option><option value="split">Split</option><option value="on-call">On-call</option></select></div>
            <div class="crew-field"><label>Start / End</label><div style="display:flex;gap:6px;"><input type="time" name="start_time" value="09:00" class="crew-input"><input type="time" name="end_time" value="17:00" class="crew-input"></div></div>
            <div class="crew-field"><label>Break (mins)</label><input type="number" name="break_minutes" value="60" class="crew-input"></div>
            <div class="crew-field"><label>Holiday calendar</label><select name="holiday_calendar" class="crew-select"><option value="BOTH">Both</option><option value="LK">Sri Lanka</option><option value="AU">Australia</option></select></div>
            <div class="crew-field" style="display:flex;align-items:flex-end;"><button type="submit" class="crew-btn-primary crew-btn-sm">+ Save shift</button></div>
        </form>

        <div class="crew-table-wrap" style="margin-top:14px;">
            <table class="crew-table">
                <thead><tr><th>Shift</th><th>Client</th><th>Timezone</th><th>Hours</th><th>Break</th><th>Holiday Calendar</th></tr></thead>
                <tbody>
                    @forelse($shifts as $s)
                        <tr>
                            <td><strong>{{ $s->name }}</strong></td>
                            <td>{{ $s->client?->name ?? 'Internal' }}</td>
                            <td class="crew-mono">{{ $s->timezone }}</td>
                            <td class="crew-mono">{{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }}</td>
                            <td>{{ $s->break_minutes }}m ({{ $s->break_paid ? 'paid' : 'unpaid' }})</td>
                            <td>{{ $s->holiday_calendar }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="crew-muted">No shift patterns created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Timesheets Locking Flow -->
    <div class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Timesheets (Weekly Billing / Monthly Payroll)</h3>
        <form method="POST" action="{{ route('attendance.ops.timesheets.store') }}" class="crew-form-grid cols-4" style="margin-bottom:14px;">
            @csrf
            <div class="crew-field"><label>Employee *</label><select name="employee_id" class="crew-select">@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->display_name }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Period type</label><select name="period_type" class="crew-select"><option value="weekly">Weekly (billing)</option><option value="monthly">Monthly (payroll)</option></select></div>
            <div class="crew-field"><label>Start</label><input type="date" name="period_start" class="crew-input" required></div>
            <div class="crew-field"><label>End</label><input type="date" name="period_end" class="crew-input" required></div>
            <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">Submit timesheet</button></div>
        </form>

        <div class="crew-table-wrap">
            <table class="crew-table">
                <thead><tr><th>Employee</th><th>Type</th><th>Period</th><th>Total hrs</th><th>OT hrs</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($timesheets as $ts)
                        <tr>
                            <td><strong>{{ $ts->employee?->display_name }}</strong></td>
                            <td>{{ ucfirst($ts->period_type) }}</td>
                            <td class="crew-mono">{{ $ts->period_start->format('d/m/Y') }} – {{ $ts->period_end->format('d/m/Y') }}</td>
                            <td class="crew-mono">{{ $ts->total_hours }}</td>
                            <td class="crew-mono">{{ $ts->overtime_hours }}</td>
                            <td><span class="crew-pill crew-pill-{{ $ts->status === 'Locked' ? 'success' : 'warning' }}">{{ $ts->status }}</span></td>
                            <td>
                                @if($ts->status !== 'Locked')
                                    <form method="POST" action="{{ route('attendance.ops.timesheets.lock', $ts->id) }}">@csrf<button class="crew-btn-secondary crew-btn-sm">Approve &amp; Lock</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="crew-muted">No timesheets submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Client Leave Clashes -->
    @if(!empty($clashes))
        <div class="crew-card-alert crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:8px;">Detected Leave Clashes</h3>
            @foreach($clashes as $c)
                <div class="crew-list-row">
                    <span><strong>{{ implode(' & ', $c['names']) }}</strong> overlap on <strong>{{ \Carbon\Carbon::parse($c['date'])->format('D j M Y') }}</strong> ({{ $c['role'] }})</span>
                    <a href="{{ route('approvals.index') }}" class="crew-btn-secondary crew-btn-sm">Resolve</a>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
