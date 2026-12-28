@extends('layouts.app', ['title' => 'Crew — Clients, Placements & Cost Centres', 'breadcrumb' => 'Clients & Placements'])

@section('content')
<div class="crew-stack" style="padding-bottom:32px;" x-data="{ tab: 'placements' }">
    <div class="crew-row-between">
        <div class="crew-tab-group">
            <button type="button" @click="tab='placements'" :class="tab==='placements' ? 'is-active' : ''" class="crew-tab-btn">Placements ({{ $placements->count() }})</button>
            <button type="button" @click="tab='clients'" :class="tab==='clients' ? 'is-active' : ''" class="crew-tab-btn">Clients ({{ $clients->count() }})</button>
            <button type="button" @click="tab='cost_centres'" :class="tab==='cost_centres' ? 'is-active' : ''" class="crew-tab-btn">Cost Centres ({{ $costCentres->count() }})</button>
            <button type="button" @click="tab='entities'" :class="tab==='entities' ? 'is-active' : ''" class="crew-tab-btn">Entities ({{ $entities->count() }})</button>
        </div>
    </div>

    <!-- Placements Tab -->
    <div x-show="tab==='placements'" class="crew-stack">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:12px;">Add Placement</h3>
            <form method="POST" action="{{ route('clients.placements.store') }}" class="crew-form-grid cols-4">
                @csrf
                <div class="crew-field">
                    <label>Employee *</label>
                    <select name="employee_id" class="crew-select" required>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->display_name }} ({{ $emp->employee_id_number }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="crew-field">
                    <label>Client (leave blank if TBC)</label>
                    <select name="client_id" class="crew-select">
                        <option value="">[Client to confirm]</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="crew-field">
                    <label>Role at client</label>
                    <input type="text" name="role_at_client" class="crew-input" placeholder="e.g. Receptionist">
                </div>
                <div class="crew-field">
                    <label>Cost centre</label>
                    <select name="cost_centre_id" class="crew-select">
                        <option value="">Default (500)</option>
                        @foreach($costCentres as $cc)
                            <option value="{{ $cc->id }}">{{ $cc->code }} — {{ $cc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="crew-field">
                    <label>Client Country</label>
                    <select name="client_country_code" class="crew-select">
                        <option value="AU">Australia (AU)</option>
                        <option value="LK">Sri Lanka (LK)</option>
                    </select>
                </div>
                <div class="crew-field">
                    <label>Client Timezone</label>
                    <input type="text" name="client_timezone" class="crew-input" value="Australia/Melbourne" required>
                </div>
                <div class="crew-field">
                    <label>Shift Start / End</label>
                    <div style="display:flex;gap:6px;">
                        <input type="time" name="shift_start" value="09:00" class="crew-input" required>
                        <input type="time" name="shift_end" value="17:00" class="crew-input" required>
                    </div>
                </div>
                <div class="crew-field" style="display:flex;align-items:flex-end;">
                    <button type="submit" class="crew-btn-primary crew-btn-sm" style="width:100%;justify-content:center;height:36px;">+ Save placement</button>
                </div>
            </form>
        </div>

        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Active &amp; Historical Placements</h3>
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead>
                        <tr><th>Talent</th><th>Client</th><th>Role</th><th>Client Time</th><th>Cost Centre</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse($placements as $p)
                            <tr>
                                <td><strong>{{ $p->employee?->display_name }}</strong></td>
                                <td>{{ $p->client?->name ?? '[Client to confirm]' }}</td>
                                <td>{{ $p->role_at_client ?? '—' }}</td>
                                <td class="crew-mono">{{ substr($p->shift_start, 0, 5) }}–{{ substr($p->shift_end, 0, 5) }} ({{ $p->client_timezone }})</td>
                                <td>{{ $p->costCentre?->code ?? '—' }}</td>
                                <td><span class="crew-pill crew-pill-{{ $p->status === 'Active' ? 'success' : 'warning' }}">{{ $p->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="crew-muted">No placements recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Clients Tab -->
    <div x-show="tab==='clients'" x-cloak class="crew-stack">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:12px;">Add Client</h3>
            <form method="POST" action="{{ route('clients.store') }}" class="crew-form-grid cols-4">
                @csrf
                <div class="crew-field"><label>Client name *</label><input type="text" name="name" class="crew-input" required></div>
                <div class="crew-field"><label>Country</label><select name="country_code" class="crew-select"><option value="AU">Australia</option><option value="LK">Sri Lanka</option></select></div>
                <div class="crew-field"><label>Timezone *</label><input type="text" name="timezone" class="crew-input" value="Australia/Melbourne" required></div>
                <div class="crew-field"><label>Contact Email</label><input type="email" name="primary_contact_email" class="crew-input"></div>
                <div class="crew-field" style="display:flex;align-items:flex-end;">
                    <button type="submit" class="crew-btn-primary crew-btn-sm">+ Add client</button>
                </div>
            </form>
        </div>

        <div class="crew-card crew-card-pad">
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Client</th><th>Country</th><th>Timezone</th><th>Active Placements</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($clients as $c)
                            <tr>
                                <td><strong>{{ $c->name }}</strong></td>
                                <td>{{ $c->country_code }}</td>
                                <td class="crew-mono">{{ $c->timezone }}</td>
                                <td>{{ $c->active_placements_count }}</td>
                                <td><span class="crew-pill crew-pill-success">{{ $c->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="crew-muted">No clients added yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Cost Centres Tab -->
    <div x-show="tab==='cost_centres'" x-cloak class="crew-stack">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:12px;">Add Cost Centre</h3>
            <form method="POST" action="{{ route('clients.cost-centres.store') }}" class="crew-form-grid cols-4">
                @csrf
                <div class="crew-field"><label>Code *</label><input type="text" name="code" class="crew-input" placeholder="e.g. 500" required></div>
                <div class="crew-field"><label>Name *</label><input type="text" name="name" class="crew-input" required></div>
                <div class="crew-field"><label>Classification</label><select name="classification" class="crew-select"><option value="Direct">Direct</option><option value="Indirect">Indirect</option></select></div>
                <div class="crew-field"><label>Description</label><input type="text" name="description" class="crew-input"></div>
                <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">+ Add cost centre</button></div>
            </form>
        </div>

        <div class="crew-card crew-card-pad">
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Code</th><th>Cost Centre</th><th>Classification</th><th>What gets coded here</th></tr></thead>
                    <tbody>
                        @forelse($costCentres as $cc)
                            <tr>
                                <td class="crew-mono"><strong>{{ $cc->code }}</strong></td>
                                <td><strong>{{ $cc->name }}</strong></td>
                                <td><span class="crew-pill crew-pill-{{ $cc->classification === 'Direct' ? 'info' : 'neutral' }}">{{ $cc->classification }}</span></td>
                                <td class="crew-muted">{{ $cc->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="crew-muted">Run <code>php artisan db:seed --class=CrewFoundationSeeder</code> to load codes 100–900.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Entities Tab -->
    <div x-show="tab==='entities'" x-cloak class="crew-stack">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:12px;">Add Employing Entity</h3>
            <form method="POST" action="{{ route('clients.entities.store') }}" class="crew-form-grid cols-4">
                @csrf
                <div class="crew-field"><label>Entity Name *</label><input type="text" name="name" class="crew-input" placeholder="CTC Lanka (Pvt) Ltd" required></div>
                <div class="crew-field"><label>Code *</label><input type="text" name="code" class="crew-input" placeholder="CTC-LK" required></div>
                <div class="crew-field"><label>Country Code</label><select name="country_code" class="crew-select"><option value="LK">LK</option><option value="AU">AU</option></select></div>
                <div class="crew-field"><label>Country Name</label><input type="text" name="country_name" class="crew-input" value="Sri Lanka" required></div>
                <div class="crew-field"><label>Currency</label><select name="currency" class="crew-select"><option value="LKR">LKR</option><option value="AUD">AUD</option></select></div>
                <div class="crew-field"><label>Timezone</label><input type="text" name="timezone" class="crew-input" value="Asia/Colombo" required></div>
                <div class="crew-field"><label>Pay Frequency</label><select name="pay_frequency" class="crew-select"><option value="monthly">monthly</option><option value="fortnightly">fortnightly</option><option value="weekly">weekly</option></select></div>
                <div class="crew-field" style="display:flex;align-items:flex-end;"><button type="submit" class="crew-btn-primary crew-btn-sm">+ Add entity</button></div>
            </form>
        </div>

        <div class="crew-card crew-card-pad">
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Code</th><th>Entity</th><th>Country</th><th>Currency</th><th>Timezone</th><th>Frequency</th></tr></thead>
                    <tbody>
                        @forelse($entities as $e)
                            <tr>
                                <td class="crew-mono"><strong>{{ $e->code }}</strong></td>
                                <td><strong>{{ $e->name }}</strong></td>
                                <td>{{ $e->country_name }}</td>
                                <td>{{ $e->currency }}</td>
                                <td class="crew-mono">{{ $e->timezone }}</td>
                                <td>{{ ucfirst($e->pay_frequency) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="crew-muted">No entities created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
