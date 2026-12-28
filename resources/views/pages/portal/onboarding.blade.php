@extends('layouts.app', ['title' => 'Crew — Onboarding Wizard', 'breadcrumb' => 'Onboarding Wizard'])

@section('content')
<div class="crew-stack" style="padding-bottom:32px;" x-data="{ step: {{ $employee?->onboarding_step ?? 1 }} }">
    <div class="crew-card crew-card-pad">
        <div class="crew-row-between" style="margin-bottom:12px;">
            <div>
                <h3 class="crew-card-title">New Starter Onboarding Wizard (10 Steps)</h3>
                <p class="crew-card-sub">Save and continue later — validated for Sri Lankan NIC, Australian TFN, BSB &amp; international phone codes.</p>
            </div>
            <span class="crew-pill crew-pill-info">{{ $employee?->onboarding_status ?? 'In progress' }}</span>
        </div>

        <div class="crew-step-bar" style="margin-bottom:18px;">
            @foreach($steps as $num => $label)
                <button type="button" @click="step={{ $num }}" :class="step==={{ $num }} ? 'is-current' : ({{ $num }} < {{ $employee?->onboarding_step ?? 1 }} ? 'is-done' : '')" class="crew-step-chip" style="cursor:pointer;">
                    {{ $num }}. {{ $label }}
                </button>
            @endforeach
        </div>

        <form method="POST" action="{{ route('portal.onboarding.save') }}" class="crew-stack">
            @csrf
            <input type="hidden" name="step" :value="step">

            <div x-show="step===1" class="crew-form-grid cols-3">
                <div class="crew-field"><label>First name (Required)</label><input type="text" name="first_name" value="{{ $employee?->first_name }}" class="crew-input"></div>
                <div class="crew-field"><label>Last name (Required)</label><input type="text" name="last_name" value="{{ $employee?->last_name }}" class="crew-input"></div>
                <div class="crew-field"><label>Preferred name</label><input type="text" name="preferred_name" value="{{ $employee?->preferred_name }}" class="crew-input"></div>
                <div class="crew-field"><label>Name with initials (LK)</label><input type="text" name="name_with_initials" value="{{ $employee?->name_with_initials }}" class="crew-input"></div>
                <div class="crew-field"><label>Pronouns (Optional)</label><input type="text" name="pronouns" value="{{ $employee?->pronouns }}" class="crew-input"></div>
                <div class="crew-field"><label>Date of birth</label><input type="date" name="date_of_birth" value="{{ $employee?->date_of_birth }}" class="crew-input"></div>
            </div>

            <div x-show="step===2" x-cloak class="crew-form-grid cols-3">
                <div class="crew-field"><label>Mobile with country code (e.g. +94771234567)</label><input type="text" name="phone_number" value="{{ $employee?->phone_number }}" class="crew-input"></div>
                <div class="crew-field"><label>WhatsApp number</label><input type="text" name="whatsapp_number" value="{{ $employee?->whatsapp_number }}" class="crew-input"></div>
                <div class="crew-field"><label>Address line 1</label><input type="text" name="address_line_1" value="{{ $employee?->address_line_1 }}" class="crew-input"></div>
                <div class="crew-field"><label>City</label><input type="text" name="city" value="{{ $employee?->city }}" class="crew-input"></div>
                <div class="crew-field"><label>Postcode</label><input type="text" name="postcode" value="{{ $employee?->postcode }}" class="crew-input"></div>
            </div>

            <div x-show="step===3" x-cloak class="crew-form-grid cols-2">
                <div class="crew-field"><label>Sri Lankan NIC (old 9+V/X or new 12 digits — cross-checked with DOB)</label><input type="text" name="nic_passport" value="{{ $employee?->nic_passport }}" class="crew-input"></div>
            </div>

            <div x-show="step===4" x-cloak class="crew-form-grid cols-3">
                <div class="crew-field"><label>EPF Member No (Sri Lanka)</label><input type="text" name="epf_registration_no" value="{{ $employee?->epf_registration_no }}" class="crew-input"></div>
                <div class="crew-field"><label>Australian TFN (encrypted, check-digit validated)</label><input type="text" name="tfn" class="crew-input" placeholder="Leave blank to keep existing"></div>
                <div class="crew-field"><label>Super fund name (Australia)</label><input type="text" name="super_fund_name" value="{{ $employee?->super_fund_name }}" class="crew-input"></div>
            </div>

            <div x-show="step===5" x-cloak class="crew-form-grid cols-3">
                <div class="crew-field"><label>Bank name</label><input type="text" name="bank_name" value="{{ $employee?->bank_name }}" class="crew-input"></div>
                <div class="crew-field"><label>Account holder name</label><input type="text" name="account_holder_name" value="{{ $employee?->account_holder_name }}" class="crew-input"></div>
                <div class="crew-field"><label>Account number (encrypted, masked after save)</label><input type="text" name="account_number" class="crew-input" placeholder="{{ $employee?->masked_account ?? 'Enter account number' }}"></div>
                <div class="crew-field"><label>BSB (6 digits, Australia only)</label><input type="text" name="bsb_code" value="{{ $employee?->bsb_code }}" placeholder="062-000" class="crew-input"></div>
            </div>

            <div x-show="step >= 6" x-cloak class="crew-muted" style="padding:10px 0;">
                Click <strong>Save &amp; continue</strong> to record step <span x-text="step"></span> progress. On Step 10, submit for HR verification.
            </div>

            <div class="crew-row-between">
                <button type="button" x-show="step > 1" @click="step--" class="crew-btn-secondary crew-btn-sm">&larr; Previous</button>
                <div style="display:flex;gap:8px;margin-left:auto;">
                    <button type="submit" class="crew-btn-primary crew-btn-sm">Save &amp; continue</button>
                    <button type="submit" name="submit_final" value="1" class="crew-btn-secondary crew-btn-sm">Submit to HR</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
