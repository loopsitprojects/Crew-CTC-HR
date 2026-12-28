@extends('layouts.app', ['title' => 'Crew — Assets', 'breadcrumb' => 'Assets'])

@section('header_actions')
    <a href="{{ route('assets.export') }}" class="crew-btn-secondary crew-btn-sm">Export CSV</a>
@endsection

@section('content')
<div class="crew-stack" style="padding-bottom:32px;" x-data="{ showAdd: false, showLic: false }">
    <div class="crew-row-between">
        <form method="GET" action="{{ route('assets.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search tag, model or person..." class="crew-input" style="width:240px;">
            <button type="submit" class="crew-btn-secondary crew-btn-sm">Search</button>
        </form>
        <div style="display:flex;gap:8px;">
            <button type="button" @click="showLic = !showLic" class="crew-btn-secondary crew-btn-sm">+ Add licence</button>
            <button type="button" @click="showAdd = !showAdd" class="crew-btn-primary crew-btn-sm">+ Add asset</button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="crew-grid-5">
        <div class="crew-kpi-card"><span class="crew-kpi-label">Total assets</span><div class="crew-kpi-value">{{ $summary['total'] }}</div><div class="crew-kpi-sub">Active register (excl. Disposed)</div></div>
        <div class="crew-kpi-card"><span class="crew-kpi-label">With people</span><div class="crew-kpi-value">{{ $summary['with_people'] }}</div><div class="crew-kpi-sub">{{ $summary['awaiting_sig'] }} still to sign for</div></div>
        <div class="crew-kpi-card"><span class="crew-kpi-label">In stock</span><div class="crew-kpi-value">{{ $summary['in_stock'] }}</div><div class="crew-kpi-sub">{{ $summary['reserved'] }} reserved for starters</div></div>
        <div class="crew-kpi-card"><span class="crew-kpi-label">In repair</span><div class="crew-kpi-value">{{ $summary['in_repair'] }}</div><div class="crew-kpi-sub">At repair shop</div></div>
        <div class="crew-kpi-card"><span class="crew-kpi-label">Not returned</span><div class="crew-kpi-value">{{ $summary['not_returned'] }}</div><div class="crew-kpi-sub">Recovery needed</div></div>
    </div>

    <!-- Add Asset Form -->
    <div x-show="showAdd" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Register Asset (auto-generates tag e.g. CTC-LT-0001)</h3>
        <form method="POST" action="{{ route('assets.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Category *</label><select name="category" class="crew-select"><option>Laptop</option><option>Phone</option><option>Headset</option><option>Monitor</option><option>Access card</option><option>Accessory</option></select></div>
            <div class="crew-field"><label>Model *</label><input type="text" name="model" placeholder="Lenovo ThinkPad E14" class="crew-input" required></div>
            <div class="crew-field"><label>Serial / IMEI</label><input type="text" name="serial_number" class="crew-input"></div>
            <div class="crew-field"><label>Owned by</label><select name="owned_by" class="crew-select"><option>CTC</option><option>Client</option><option>Employee (BYOD)</option></select></div>
            <div class="crew-field"><label>Assign to</label><select name="assigned_employee_id" class="crew-select"><option value="">Store room</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->display_name }}</option>@endforeach</select></div>
            <div class="crew-field"><label>Condition</label><select name="condition" class="crew-select"><option>New</option><option>Good</option><option>Fair</option><option>Damaged</option></select></div>
            <div class="crew-field"><label>Warranty expiry</label><input type="date" name="warranty_expiry_date" class="crew-input"></div>
            <div class="crew-field" style="display:flex;align-items:flex-end;"><button type="submit" class="crew-btn-primary crew-btn-sm">Save asset</button></div>
        </form>
    </div>

    <!-- Add Licence Form -->
    <div x-show="showLic" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:12px;">Add Software Licence</h3>
        <form method="POST" action="{{ route('assets.licences.store') }}" class="crew-form-grid cols-4">
            @csrf
            <div class="crew-field"><label>Software *</label><input type="text" name="software_name" class="crew-input" placeholder="Microsoft 365" required></div>
            <div class="crew-field"><label>Total seats *</label><input type="number" name="total_seats" value="10" class="crew-input" required></div>
            <div class="crew-field"><label>Used seats</label><input type="number" name="used_seats" value="0" class="crew-input"></div>
            <div class="crew-field"><label>Renewal date</label><input type="date" name="renewal_date" class="crew-input"></div>
            <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">Save licence</button></div>
        </form>
    </div>

    <div class="crew-split-main">
        <!-- Asset Register -->
        <div class="crew-card crew-card-pad">
            <div class="crew-row-between" style="margin-bottom:12px;">
                <h3 class="crew-card-title">Asset register</h3>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    @foreach(['All', 'Laptops', 'Phones', 'Accessories'] as $cat)
                        <a href="{{ route('assets.index', ['category' => $cat]) }}" class="crew-chip {{ $category === $cat ? 'is-active' : '' }}">{{ $cat }}</a>
                    @endforeach
                </div>
            </div>
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Asset</th><th>Tag</th><th>With</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($assets as $a)
                            @php
                                $badge = match($a->status) {
                                    'Assigned' => 'success',
                                    'Not returned', 'Lost' => 'danger',
                                    'Awaiting signature' => 'warning',
                                    'In stock', 'Reserved' => 'info',
                                    default => 'neutral',
                                };
                            @endphp
                            <tr>
                                <td><strong>{{ $a->model }}</strong><div class="crew-muted">{{ $a->category }} &middot; {{ $a->owned_by }}</div></td>
                                <td class="crew-mono">{{ $a->asset_tag }}</td>
                                <td>{{ $a->employee?->display_name ?? $a->assigned_label ?? 'Store room' }}</td>
                                <td><span class="crew-pill crew-pill-{{ $badge }}">{{ $a->status }}</span></td>
                                <td>
                                    @if($a->status === 'Awaiting signature')
                                        <form method="POST" action="{{ route('assets.status', $a->id) }}">@csrf<input type="hidden" name="status" value="Assigned"><button class="crew-btn-secondary crew-btn-sm">Mark signed</button></form>
                                    @elseif($a->status === 'Not returned' || $a->status === 'Assigned')
                                        <form method="POST" action="{{ route('assets.status', $a->id) }}">@csrf<input type="hidden" name="status" value="In stock"><input type="hidden" name="data_wiped" value="1"><button class="crew-btn-secondary crew-btn-sm">Return</button></form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="crew-muted">No assets registered yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Needs Action + Software Licences -->
        <div class="crew-stack">
            <div class="crew-card-alert crew-card-pad">
                <h3 class="crew-card-title" style="margin-bottom:10px;">Needs action</h3>
                @forelse($needsAction as $na)
                    <div class="crew-list-row" style="display:block;">
                        <strong style="font-size:12.5px;">{{ $na['title'] }}</strong>
                        <div class="crew-muted" style="margin:2px 0 6px;">{{ $na['detail'] }}</div>
                        @if($na['type'] === 'byod')
                            <form method="POST" action="{{ route('assets.status', $na['asset_id']) }}">@csrf<input type="hidden" name="status" value="Assigned"><input type="hidden" name="byod_confirmed" value="1"><button class="crew-auth-link" style="background:none;border:0;padding:0;cursor:pointer;">{{ $na['action'] }}</button></form>
                        @endif
                    </div>
                @empty
                    <div class="crew-muted">All assets accounted for.</div>
                @endforelse
            </div>

            <div class="crew-card crew-card-pad">
                <h3 class="crew-card-title" style="margin-bottom:12px;">Software licences</h3>
                @forelse($licences as $lic)
                    @php $pct = $lic->total_seats > 0 ? min(100, round(($lic->used_seats / $lic->total_seats) * 100)) : 0; $full = $lic->used_seats >= $lic->total_seats; @endphp
                    <div style="margin-bottom:12px;">
                        <div class="crew-row-between" style="font-size:12px;margin-bottom:4px;">
                            <strong>{{ $lic->software_name }}</strong>
                            <span class="crew-muted">{{ $lic->used_seats }} of {{ $lic->total_seats }} seats {{ $full ? '· full' : '' }}</span>
                        </div>
                        <div class="crew-progress-track">
                            <div class="crew-progress-fill {{ $full ? 'is-warn' : '' }}" style="width:{{ $pct }}%;"></div>
                        </div>
                    </div>
                @empty
                    <div class="crew-muted">No software licences added yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
