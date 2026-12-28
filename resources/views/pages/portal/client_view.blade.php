@extends('layouts.app', ['title' => 'Crew — Client Portal View', 'breadcrumb' => 'Client Team View'])

@section('content')
<div class="crew-stack" style="padding-bottom:32px;">
    <div class="crew-card crew-card-pad">
        <h3 class="crew-card-title">{{ $client?->name ?? 'Client Team' }} — Live Team Status</h3>
        <p class="crew-card-sub">Consent-filtered view showing only your placed team members and "On leave" dates (no salary or lateness history unless enabled).</p>
    </div>

    <div class="crew-grid-2">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Your Placed Team</h3>
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Name</th><th>Role</th><th>Working Hours</th><th>Today</th></tr></thead>
                    <tbody>
                        @forelse($placements as $p)
                            @php $isAway = in_array($p->employee_id, $leaveEmpIds, true); @endphp
                            <tr>
                                <td><strong>{{ $p->employee?->display_name }}</strong></td>
                                <td>{{ $p->role_at_client ?? $p->employee?->designation?->name }}</td>
                                <td class="crew-mono">{{ substr($p->shift_start, 0, 5) }}–{{ substr($p->shift_end, 0, 5) }} ({{ $p->client_timezone }})</td>
                                <td><span class="crew-pill crew-pill-{{ $isAway ? 'info' : 'success' }}">{{ $isAway ? 'On leave' : 'Active' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="crew-muted">No active placements for this client.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Upcoming Client Holidays</h3>
            @forelse($clientHolidays as $h)
                <div class="crew-list-row">
                    <strong>{{ $h->title }}</strong>
                    <span class="crew-muted crew-mono">{{ \Carbon\Carbon::parse($h->date)->format('D j M Y') }}</span>
                </div>
            @empty
                <div class="crew-muted">No upcoming holidays recorded.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
