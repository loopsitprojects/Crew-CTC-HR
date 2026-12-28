@extends('layouts.app', ['title' => 'Crew — Payroll Operations', 'breadcrumb' => 'Payroll Operations'])

@section('content')
<div class="crew-stack" style="padding-bottom:32px;" x-data="{ tab: 'runs' }">
    <div class="crew-tab-group" style="align-self:flex-start;flex-wrap:wrap;">
        <button type="button" @click="tab='runs'" :class="tab==='runs' ? 'is-active' : ''" class="crew-tab-btn">Pay Runs &amp; Bank Files</button>
        <button type="button" @click="tab='statutory'" :class="tab==='statutory' ? 'is-active' : ''" class="crew-tab-btn">Statutory Returns (LK &amp; AU)</button>
        <button type="button" @click="tab='gratuity'" :class="tab==='gratuity' ? 'is-active' : ''" class="crew-tab-btn">Gratuity &amp; Provisions</button>
    </div>

    <div x-show="tab==='runs'" class="crew-stack">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Create Off-Cycle Pay Run (Final Pay, Corrections, Bonus)</h3>
            <form method="POST" action="{{ route('payroll.ops.off-cycle') }}" class="crew-form-grid cols-4">
                @csrf
                <div class="crew-field"><label>Cycle name *</label><input type="text" name="cycle_name" placeholder="Dec Bonus Run" class="crew-input" required></div>
                <div class="crew-field"><label>Type</label><select name="run_type" class="crew-select"><option value="final_pay">Final pay</option><option value="correction">Correction / back pay</option><option value="bonus">Bonus</option></select></div>
                <div class="crew-field"><label>Currency</label><select name="currency" class="crew-select"><option>LKR</option><option>AUD</option></select></div>
                <div class="crew-field"><label>Pay date *</label><input type="date" name="pay_date" class="crew-input" required></div>
                <div class="crew-field"><button type="submit" class="crew-btn-primary crew-btn-sm">+ Create off-cycle run</button></div>
            </form>
        </div>

        <div class="crew-card crew-card-pad">
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Cycle</th><th>Type</th><th>Currency</th><th>Gross</th><th>Status</th><th>Actions (Lock / SLIPS / ABA)</th></tr></thead>
                    <tbody>
                        @forelse($payrolls as $pr)
                            <tr>
                                <td><strong>{{ $pr->cycle_name }}</strong></td>
                                <td>{{ ucfirst(str_replace('_', ' ', $pr->run_type ?? 'regular')) }}</td>
                                <td>{{ $pr->currency ?? 'LKR' }}</td>
                                <td class="crew-mono">{{ number_format((float) $pr->total_gross, 2) }}</td>
                                <td><span class="crew-pill crew-pill-{{ $pr->is_locked ? 'success' : 'warning' }}">{{ $pr->status }} {{ $pr->is_locked ? '(Locked)' : '' }}</span></td>
                                <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                    @if(!$pr->is_locked)
                                        <form method="POST" action="{{ route('payroll.ops.approve', $pr->id) }}">@csrf<button class="crew-btn-primary crew-btn-sm">Approve &amp; Lock</button></form>
                                    @endif
                                    <a href="{{ route('payroll.ops.slips', $pr->id) }}" class="crew-btn-secondary crew-btn-sm">SLIPS CSV</a>
                                    <a href="{{ route('payroll.ops.aba', $pr->id) }}" class="crew-btn-secondary crew-btn-sm">ABA CSV</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="crew-muted">No pay runs created yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div x-show="tab==='statutory'" x-cloak class="crew-stack">
        <div class="crew-card crew-card-pad">
            <h3 class="crew-card-title" style="margin-bottom:10px;">Record Statutory Return / Remittance</h3>
            <form method="POST" action="{{ route('payroll.ops.statutory.store') }}" class="crew-form-grid cols-4">
                @csrf
                <div class="crew-field"><label>Country</label><select name="country_code" class="crew-select"><option value="LK">LK (EPF/ETF/APIT)</option><option value="AU">AU (STP/Super/PAYG)</option></select></div>
                <div class="crew-field"><label>Type</label><select name="return_type" class="crew-select"><option>EPF</option><option>ETF</option><option>APIT</option><option>APIT_ANNUAL</option><option>STP</option><option>SUPER</option><option>PAYG</option><option>EOY_FINAL</option></select></div>
                <div class="crew-field"><label>Period *</label><input type="text" name="period_label" placeholder="Nov 2026" class="crew-input" required></div>
                <div class="crew-field"><label>Due date *</label><input type="date" name="due_date" class="crew-input" required></div>
                <div class="crew-field"><label>Amount *</label><input type="number" step="0.01" name="amount" class="crew-input" required></div>
                <div class="crew-field"><label>Currency</label><select name="currency" class="crew-select"><option>LKR</option><option>AUD</option></select></div>
                <div class="crew-field"><label>Status</label><select name="status" class="crew-select"><option value="due">due</option><option value="paid">paid</option><option value="lodged">lodged</option></select></div>
                <div class="crew-field" style="display:flex;align-items:flex-end;"><button type="submit" class="crew-btn-primary crew-btn-sm">Save return</button></div>
            </form>
        </div>

        <div class="crew-card crew-card-pad">
            <div class="crew-table-wrap">
                <table class="crew-table">
                    <thead><tr><th>Country</th><th>Return</th><th>Period</th><th>Due Date</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($returns as $r)
                            <tr>
                                <td>{{ $r->country_code }}</td>
                                <td><strong>{{ $r->return_type }}</strong></td>
                                <td>{{ $r->period_label }}</td>
                                <td class="crew-mono">{{ $r->due_date->format('d/m/Y') }}</td>
                                <td class="crew-mono">{{ $r->currency }} {{ number_format($r->amount, 2) }}</td>
                                <td><span class="crew-pill crew-pill-{{ $r->status === 'due' ? 'warning' : 'success' }}">{{ ucfirst($r->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="crew-muted">No statutory returns tracked yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div x-show="tab==='gratuity'" x-cloak class="crew-card crew-card-pad">
        <h3 class="crew-card-title" style="margin-bottom:10px;">Sri Lankan Gratuity Accrual &amp; Provision Report</h3>
        <div class="crew-table-wrap">
            <table class="crew-table">
                <thead><tr><th>Employee</th><th>ID</th><th>Cost Centre</th><th>Service (yrs)</th><th>Eligible (5+ yrs)</th><th>Basic</th><th>Accrued Gratuity</th></tr></thead>
                <tbody>
                    @foreach($gratuityRows as $gr)
                        <tr>
                            <td><strong>{{ $gr['employee'] }}</strong></td>
                            <td class="crew-mono">{{ $gr['employee_id'] }}</td>
                            <td class="crew-mono">{{ $gr['cost_centre'] }}</td>
                            <td class="crew-mono">{{ $gr['years_service'] }}</td>
                            <td><span class="crew-pill crew-pill-{{ $gr['eligible'] ? 'success' : 'neutral' }}">{{ $gr['eligible'] ? 'Eligible' : 'Accruing' }}</span></td>
                            <td class="crew-mono">{{ number_format($gr['basic'], 2) }}</td>
                            <td class="crew-mono"><strong>{{ number_format($gr['accrued_gratuity'], 2) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
