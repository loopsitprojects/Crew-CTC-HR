@extends('layouts.app', ['title' => 'Crew — Dashboard', 'breadcrumb' => 'Dashboard'])

@section('content')
<div class="crew-stack" style="padding-bottom: 32px;" x-data="{
    q: '',
    openResults: false,
    results: { employees: [], clients: [], requests: [] },
    async runSearch() {
        if (this.q.trim().length < 2) {
            this.results = { employees: [], clients: [], requests: [] };
            return;
        }
        try {
            const res = await fetch(`{{ route('dashboard.search') }}?q=${encodeURIComponent(this.q)}`);
            this.results = await res.json();
            this.openResults = true;
        } catch (e) {}
    }
}">
    <!-- Greeting, Date Line, Global Search & Quick Actions -->
    <div class="crew-row-between">
        <div>
            <div class="crew-muted tabular-nums">
                {{ $now->format('l, j F Y') }} &middot; {{ $now->format('H:i') }} Colombo &middot; {{ $now->copy()->setTimezone('Australia/Melbourne')->format('H:i') }} Melbourne
            </div>
            <h2 class="crew-page-title" style="margin-top: 4px; font-size: 24px;">
                {{ $greeting }}, {{ explode(' ', trim($preferred_name))[0] }}
            </h2>
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
            <div style="position: relative; width: 250px;" @click.away="openResults = false">
                <input type="text"
                       x-model="q"
                       @input.debounce.250ms="runSearch()"
                       @focus="if (q.length >= 2) openResults = true"
                       placeholder="Search name, CTC ID, client..."
                       class="crew-input"
                       style="border-radius: 9999px; padding-left: 14px;">
                <div x-show="openResults" x-cloak class="crew-search-results">
                    <template x-if="results.employees.length">
                        <div style="margin-bottom: 8px;">
                            <div class="crew-shift-label" style="padding: 2px 10px;">Employees</div>
                            <template x-for="item in results.employees" :key="item.url">
                                <a :href="item.url" class="crew-search-result-link">
                                    <strong x-text="item.label"></strong>
                                    <span class="crew-muted" x-text="item.sub"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="results.clients.length">
                        <div style="margin-bottom: 8px;">
                            <div class="crew-shift-label" style="padding: 2px 10px;">Clients</div>
                            <template x-for="item in results.clients" :key="item.label">
                                <a :href="item.url" class="crew-search-result-link">
                                    <strong x-text="item.label"></strong>
                                    <span class="crew-muted" x-text="item.sub"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="results.requests.length">
                        <div>
                            <div class="crew-shift-label" style="padding: 2px 10px;">Requests</div>
                            <template x-for="item in results.requests" :key="item.label + item.sub">
                                <a :href="item.url" class="crew-search-result-link">
                                    <strong x-text="item.label"></strong>
                                    <span class="crew-muted" x-text="item.sub"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="!results.employees.length && !results.clients.length && !results.requests.length">
                        <div class="crew-muted" style="padding: 8px 10px;">No matching records found.</div>
                    </template>
                </div>
            </div>

            @if(in_array($role, ['Super Admin', 'HR Lead', 'Director', 'Manager']))
                <a href="{{ route('approvals.index') }}" class="crew-btn-secondary crew-btn-sm">
                    Approve requests ({{ $summary['waiting']['leave'] }})
                </a>
            @endif
            @if(in_array($role, ['Super Admin', 'HR Lead', 'Director', 'Payroll']))
                <a href="{{ route('payroll.index') }}" class="crew-btn-primary crew-btn-sm">
                    Open {{ $now->format('F') }} payroll
                </a>
            @endif
        </div>
    </div>

    @if(!empty($dst_notice))
        <div class="crew-info-banner" style="padding: 12px 16px; font-size: 12.5px;">
            <strong>Daylight saving:</strong> {{ $dst_notice['message'] }}
        </div>
    @endif

    <!-- 4 Summary KPI Cards (Clickable) -->
    <div class="crew-grid-4">
        <a href="{{ route('employee.index') }}" class="crew-kpi-card" style="text-decoration: none;">
            <span class="crew-kpi-label">Team</span>
            <div class="crew-kpi-value">{{ $summary['team_total'] }}</div>
            <div class="crew-kpi-sub">{{ $summary['employees'] }} employees &middot; {{ $summary['contractors'] }} contractors</div>
        </a>
        <a href="{{ route('clients.index') }}" class="crew-kpi-card" style="text-decoration: none;">
            <span class="crew-kpi-label">Placed with clients</span>
            <div class="crew-kpi-value">{{ $summary['placed'] }}</div>
            <div class="crew-kpi-sub">Across {{ $summary['clients_covered'] }} clients &middot; {{ $summary['internal'] }} internal team</div>
        </a>
        <a href="{{ route('attendance.index') }}" class="crew-kpi-card" style="text-decoration: none;">
            <span class="crew-kpi-label">Clocked in today</span>
            <div class="crew-kpi-value">{{ $summary['clocked_in'] }} / {{ $summary['expected'] }}</div>
            <div class="crew-kpi-sub">{{ $summary['late'] }} late &middot; {{ $summary['not_in'] }} not in &middot; {{ $summary['on_leave'] }} on leave</div>
        </a>
        <a href="{{ route('approvals.index') }}" class="crew-kpi-card" style="text-decoration: none;">
            <span class="crew-kpi-label">Waiting on you</span>
            <div class="crew-kpi-value">{{ $summary['waiting_total'] }}</div>
            <div class="crew-kpi-sub">{{ $summary['waiting']['leave'] }} leave &middot; {{ $summary['waiting']['overtime'] }} OT &middot; {{ $summary['waiting']['training'] }} training &middot; {{ $summary['waiting']['payroll'] }} payroll</div>
        </a>
    </div>

    <!-- Client Cover Right Now -->
    <div class="crew-card crew-card-pad">
        <div class="crew-row-between" style="margin-bottom: 12px;">
            <div>
                <h3 class="crew-card-title">Client cover right now</h3>
                <p class="crew-card-sub">Is someone online for every client during their working hours?</p>
            </div>
            <a href="{{ route('clients.index') }}" class="crew-auth-link">Manage placements &rarr;</a>
        </div>
        <div class="crew-table-wrap">
            <table class="crew-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>CTC talent</th>
                        <th>Role</th>
                        <th>Today</th>
                        <th>Next 4 weeks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cover_rows as $row)
                        <tr onclick="window.location='{{ route('clients.index') }}'" style="cursor: pointer;">
                            <td><strong>{{ $row['clients'] }}</strong></td>
                            <td>{{ $row['talent_name'] }}</td>
                            <td class="crew-muted">{{ $row['role'] }}</td>
                            <td><span class="crew-pill crew-pill-{{ $row['today_badge'] }}">{{ $row['today_status'] }}</span></td>
                            <td>
                                @if($row['risk_badge'] === 'success')
                                    <span style="color:#15803D;font-weight:600;">{{ $row['next_4_weeks'] }}</span>
                                @else
                                    <span class="crew-pill crew-pill-{{ $row['risk_badge'] }}">{{ $row['next_4_weeks'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="crew-muted" style="padding: 18px 12px;">
                                No active client placements yet. <a href="{{ route('clients.index') }}" class="crew-auth-link">Add your first client &amp; placement</a> to track live cover.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Needs Your Attention + Leave & Holidays Next 4 Weeks -->
    <div class="crew-split-main">
        <div class="crew-card crew-card-pad">
            <div class="crew-row-between" style="margin-bottom: 10px;">
                <h3 class="crew-card-title">Needs your attention</h3>
                <span class="crew-muted">{{ count($attention) }} item(s) &middot; most urgent first</span>
            </div>
            @forelse($attention as $item)
                <div class="crew-list-row">
                    <div style="display:flex;align-items:flex-start;gap:12px;min-width:0;flex:1;">
                        <span class="crew-pill crew-pill-{{ $item['badge'] }}" style="min-width:88px;justify-content:center;flex-shrink:0;">{{ $item['category'] }}</span>
                        <div style="min-width:0;">
                            <div style="font-size:13px;font-weight:700;color:var(--crew-text);">{{ $item['title'] }}</div>
                            <div class="crew-muted">{{ $item['detail'] }}</div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
                        <a href="{{ $item['action_url'] }}" class="crew-btn-secondary crew-btn-sm">{{ $item['action_label'] }}</a>
                        <form method="POST" action="{{ route('dashboard.snooze') }}">
                            @csrf
                            <input type="hidden" name="alert_key" value="{{ $item['key'] }}">
                            <input type="hidden" name="category" value="{{ $item['category'] }}">
                            <button type="submit" class="crew-btn-sm" style="background:transparent;border:0;color:var(--crew-text-muted);" title="Snooze 1 day">Snooze</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="crew-muted" style="padding: 16px 0;">Everything is caught up — no urgent actions right now.</div>
            @endforelse
        </div>

        <div class="crew-card crew-card-pad">
            <div style="margin-bottom: 10px;">
                <h3 class="crew-card-title">Leave and holidays, next 4 weeks</h3>
                <p class="crew-card-sub">Holidays show which side is closed.</p>
            </div>
            @forelse($upcoming_feed as $ev)
                <div class="crew-list-row" style="justify-content:flex-start;">
                    <div class="crew-date-tile">
                        <span class="dt-dow">{{ $ev['date']->format('D') }}</span>
                        <span class="dt-day">{{ $ev['date']->format('j') }}</span>
                    </div>
                    <div style="min-width:0;">
                        <div style="font-size:13px;font-weight:700;color:var(--crew-text);">{{ $ev['title'] }}</div>
                        <div class="crew-muted">{{ $ev['detail'] }}</div>
                    </div>
                </div>
            @empty
                <div class="crew-muted" style="padding: 14px 0;">No upcoming leave or holidays in the next 4 weeks.</div>
            @endforelse
        </div>
    </div>

    <!-- Bottom 3 Cards: Team by Role, Payroll, Deadlines & Expiries -->
    <div class="crew-grid-3">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom: 12px;">Team by role</h3>
            @php $maxRoleCount = max(1, (int) ($team_by_role->max('count') ?? 1)); @endphp
            @forelse($team_by_role as $rb)
                <a href="{{ route('employee.index') }}" style="display:block;margin-bottom:10px;text-decoration:none;">
                    <div class="crew-row-between" style="font-size:12px;margin-bottom:4px;">
                        <strong style="color:var(--crew-text);">{{ $rb['role'] }}</strong>
                        <span class="crew-muted">{{ $rb['count'] }} {{ $rb['count'] === 1 ? 'person' : 'people' }}</span>
                    </div>
                    <div class="crew-progress-track">
                        <div class="crew-progress-fill" style="width: {{ round(($rb['count'] / $maxRoleCount) * 100) }}%;"></div>
                    </div>
                </a>
            @empty
                <div class="crew-muted">No role records yet.</div>
            @endforelse
        </div>

        @if(!empty($payroll_cards))
            <div class="crew-card crew-card-pad">
                <h3 class="crew-card-title" style="margin-bottom: 12px;">Current payroll</h3>
                @foreach($payroll_cards as $pc)
                    <div style="padding: 12px; border-radius: 12px; background: var(--crew-surface-subtle); border: 1px solid var(--crew-border); margin-bottom: 10px;">
                        <div class="crew-row-between">
                            <span style="font-size:12px;font-weight:700;color:var(--crew-text);">{{ $pc['entity_label'] }}</span>
                            <span class="crew-pill crew-pill-warning">{{ $pc['status'] }}</span>
                        </div>
                        <div class="crew-kpi-value" style="font-size:22px;margin-top:8px;">{{ $pc['currency'] }} {{ number_format($pc['total_gross']) }}</div>
                        <div class="crew-kpi-sub">Gross &middot; {{ $pc['employee_count'] }} employees and {{ $pc['contractor_count'] }} contractors &middot; pay date {{ $pc['pay_date'] }}</div>
                    </div>
                @endforeach
                <a href="{{ route('payroll.ops') }}" class="crew-auth-link">Open payroll operations &rarr;</a>
            </div>
        @endif

        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom: 12px;">Deadlines and expiries</h3>
            @forelse($deadlines as $dl)
                <div class="crew-list-row" style="display:block;">
                    <div class="crew-shift-label">{{ $dl['category'] }}</div>
                    <div style="font-size:12.5px;font-weight:600;color:var(--crew-text);margin-top:3px;">{{ $dl['text'] }}</div>
                </div>
            @empty
                <div class="crew-muted">No expiries or deadlines in the next 30 days.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
