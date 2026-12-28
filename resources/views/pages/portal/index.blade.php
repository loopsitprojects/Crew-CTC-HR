@extends('layouts.app', ['title' => 'Crew — My Portal & Security', 'breadcrumb' => 'Employee Portal'])

@section('header_actions')
    <a href="{{ route('portal.onboarding') }}" class="crew-btn-secondary crew-btn-sm">Onboarding Wizard</a>
    <a href="{{ route('portal.export-data') }}" class="crew-btn-secondary crew-btn-sm">Download My Data</a>
@endsection

@section('content')
<div class="crew-stack" style="padding-bottom:32px;" x-data="{ tab: 'overview' }">
    <div class="crew-tab-group" style="align-self:flex-start;flex-wrap:wrap;">
        <button type="button" @click="tab='overview'" :class="tab==='overview' ? 'is-active' : ''" class="crew-tab-btn">Overview &amp; Placement</button>
        <button type="button" @click="tab='changes'" :class="tab==='changes' ? 'is-active' : ''" class="crew-tab-btn">Change Requests ({{ $changeRequests->count() }})</button>
        <button type="button" @click="tab='docs'" :class="tab==='docs' ? 'is-active' : ''" class="crew-tab-btn">Documents &amp; Letters</button>
        <button type="button" @click="tab='security'" :class="tab==='security' ? 'is-active' : ''" class="crew-tab-btn">Security &amp; Audit Log</button>
    </div>

    <!-- Overview Tab -->
    <div x-show="tab==='overview'" class="crew-grid-2">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">My Placement &amp; Account</h3>
            @if($employee && $employee->activePlacements->isNotEmpty())
                @foreach($employee->activePlacements as $p)
                    <div class="crew-list-row" style="display:block;">
                        <strong>{{ $p->client?->name ?? '[Client to confirm]' }}</strong> &middot; {{ $p->role_at_client }}
                        <div class="crew-muted">{{ $p->client_timezone }} &middot; {{ substr($p->shift_start, 0, 5) }}–{{ substr($p->shift_end, 0, 5) }}</div>
                    </div>
                @endforeach
            @else
                <div class="crew-muted">Internal CTC team member (no external client placement assigned).</div>
            @endif
            @if($employee)
                <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--crew-border);font-size:12.5px;">
                    <div><strong>Bank Account (masked):</strong> <span class="crew-mono">{{ $employee->masked_account ?? 'Not set' }}</span></div>
                    <div style="margin-top:4px;"><strong>Cost Centre:</strong> {{ $employee->costCentre?->code ?? '—' }} {{ $employee->costCentre?->name ?? '' }}</div>
                </div>
            @endif
        </div>

        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">My Equipment</h3>
            @forelse($myAssets as $a)
                <div class="crew-list-row">
                    <div>
                        <strong style="font-size:12.5px;">{{ $a->model }}</strong>
                        <div class="crew-muted crew-mono">{{ $a->asset_tag }}</div>
                    </div>
                    <span class="crew-pill crew-pill-{{ $a->status === 'Assigned' ? 'success' : 'warning' }}">{{ $a->status }}</span>
                </div>
            @empty
                <div class="crew-muted">No equipment assigned to you yet.</div>
            @endforelse
        </div>

        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Announcements</h3>
            @forelse($announcements as $an)
                <div class="crew-list-row" style="display:block;">
                    <strong>{{ $an->title }}</strong>
                    <div class="crew-muted" style="margin-top:3px;">{{ $an->body }}</div>
                </div>
            @empty
                <div class="crew-muted">No company announcements right now.</div>
            @endforelse
        </div>
    </div>

    <!-- Change Requests Tab (Locked fields) -->
    <div x-show="tab==='changes'" x-cloak class="crew-stack">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Request Change to Locked Field (Legal Name, ID, Tax, Bank, Nominees)</h3>
            <form method="POST" action="{{ route('portal.change-requests.store') }}" class="crew-form-grid cols-4">
                @csrf
                <div class="crew-field"><label>Section</label><select name="section" class="crew-select"><option value="banking">Banking</option><option value="id">ID / NIC</option><option value="tax">Tax / TFN / EPF</option><option value="legal_name">Legal Name</option><option value="nominees">Nominees</option></select></div>
                <div class="crew-field"><label>Field</label><select name="field_name" class="crew-select"><option value="account_number">Account number</option><option value="bsb_code">BSB (6 digits)</option><option value="nic_passport">Sri Lankan NIC</option><option value="tfn">Australian TFN</option><option value="first_name">Legal first name</option></select></div>
                <div class="crew-field"><label>New value *</label><input type="text" name="new_value" class="crew-input" required></div>
                <div class="crew-field"><label>Reason</label><input type="text" name="reason" class="crew-input"></div>
                <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">Submit request</button></div>
            </form>
        </div>

        <div class="crew-card crew-card-pad">
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Employee</th><th>Section / Field</th><th>Old</th><th>New</th><th>Status</th><th>Decision</th></tr></thead>
                    <tbody>
                        @forelse($changeRequests as $cr)
                            <tr>
                                <td><strong>{{ $cr->employee?->display_name }}</strong></td>
                                <td>{{ $cr->section }} &middot; {{ $cr->field_name }}</td>
                                <td class="crew-mono">{{ $cr->old_value ?? '—' }}</td>
                                <td class="crew-mono">{{ $cr->section === 'banking' ? '•••• ' . substr($cr->new_value, -4) : $cr->new_value }}</td>
                                <td><span class="crew-pill crew-pill-{{ $cr->status === 'approved' ? 'success' : ($cr->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($cr->status) }}</span></td>
                                <td>
                                    @if($cr->status === 'submitted' && in_array(session('current_role'), ['Super Admin', 'Super (Admin)', 'HR Lead']))
                                        <form method="POST" action="{{ route('portal.change-requests.decide', $cr->id) }}" style="display:flex;gap:6px;align-items:center;">
                                            @csrf
                                            <label style="font-size:11px;display:flex;align-items:center;gap:4px;"><input type="checkbox" name="phone_verified" value="1"> Phone verified</label>
                                            <button name="decision" value="approved" class="crew-btn-primary crew-btn-sm">Approve</button>
                                            <button name="decision" value="rejected" class="crew-btn-secondary crew-btn-sm">Reject</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="crew-muted">No change requests submitted.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Documents & Letter Requests Tab -->
    <div x-show="tab==='docs'" x-cloak class="crew-stack">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Request Official Letter (Bank Loan / Visa / Confirmation)</h3>
            <form method="POST" action="{{ route('portal.letters.store') }}" class="crew-form-grid cols-4">
                @csrf
                <div class="crew-field"><label>Letter Type</label><select name="letter_type" class="crew-select"><option>Employment confirmation</option><option>Salary certificate</option><option>Visa letter</option><option>Other</option></select></div>
                <div class="crew-field"><label>Addressed to</label><input type="text" name="addressed_to" placeholder="e.g. Commercial Bank" class="crew-input"></div>
                <div class="crew-field"><label>Purpose</label><input type="text" name="purpose" class="crew-input"></div>
                <div class="crew-field" style="display:flex;align-items:flex-end;"><button type="submit" class="crew-btn-primary crew-btn-sm">Request letter</button></div>
            </form>
        </div>

        <div class="crew-card crew-card-pad">
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Letter</th><th>Addressed to</th><th>Purpose</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($letterRequests as $lr)
                            <tr><td><strong>{{ $lr->letter_type }}</strong></td><td>{{ $lr->addressed_to ?? '—' }}</td><td>{{ $lr->purpose ?? '—' }}</td><td><span class="crew-pill crew-pill-warning">{{ $lr->status }}</span></td></tr>
                        @empty
                            <tr><td colspan="4" class="crew-muted">No letter requests yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Security & Audit Log Tab -->
    <div x-show="tab==='security'" x-cloak class="crew-stack">
        <div class="crew-card crew-card-pad">
            <div class="crew-row-between">
                <div>
                    <h3 class="crew-card-title">Multi-Factor Authentication (MFA)</h3>
                    <p class="crew-card-sub">Protect your account with an encrypted recovery key (PDPA / AU Privacy Act).</p>
                </div>
                <form method="POST" action="{{ route('portal.mfa.toggle') }}">
                    @csrf
                    <button type="submit" class="crew-btn-{{ $user?->mfa_enabled ? 'secondary' : 'primary' }} crew-btn-sm">
                        {{ $user?->mfa_enabled ? 'Disable MFA' : 'Enable MFA' }}
                    </button>
                </form>
            </div>
        </div>

        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Audit Log (Latest 40 Events)</h3>
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Time</th><th>User</th><th>Module</th><th>Action</th><th>IP</th></tr></thead>
                    <tbody>
                        @forelse($auditLogs as $log)
                            <tr>
                                <td class="crew-mono">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                <td>{{ $log->user?->name ?? 'System' }}</td>
                                <td>{{ $log->module }}</td>
                                <td><span class="crew-pill crew-pill-info">{{ $log->action }}</span></td>
                                <td class="crew-mono">{{ $log->ip_address }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="crew-muted">No audit events recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
