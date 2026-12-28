<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\LetterRequest;
use App\Models\Placement;
use App\Models\ProfileChangeRequest;
use App\Services\AuditLogger;
use App\Services\FieldValidationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\Holiday;
use Modules\Leave\Models\LeaveRequest;

class EmployeePortalController extends Controller
{
    private function currentEmployee(): ?Employee
    {
        return Employee::with(['user', 'designation', 'department', 'entity', 'costCentre', 'activePlacements.client', 'assets'])
            ->where('user_id', Auth::id())
            ->first();
    }

    public function onboarding()
    {
        $employee = $this->currentEmployee();
        $steps = [
            1 => 'Profile & Identity',
            2 => 'Contact Details',
            3 => 'ID & Right to Work',
            4 => 'Tax & Statutory',
            5 => 'Banking Details',
            6 => 'Emergency Contacts',
            7 => 'Nominees & Dependants',
            8 => 'Education & Qualifications',
            9 => 'Consents & Preferences',
            10 => 'Documents to Sign',
        ];

        $allTrackers = Employee::with('user')->where('onboarding_status', '!=', 'Complete')->limit(20)->get();

        return view('pages.portal.onboarding', compact('employee', 'steps', 'allTrackers'));
    }

    public function saveOnboardingStep(Request $request)
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'No employee record linked to your account.');
        }

        $step = (int) $request->input('step', 1);
        $updates = ['onboarding_step' => min(10, $step + 1), 'onboarding_status' => 'In progress'];

        if ($step === 1) {
            $updates['first_name'] = $request->input('first_name', $employee->first_name);
            $updates['last_name'] = $request->input('last_name', $employee->last_name);
            $updates['preferred_name'] = $request->input('preferred_name', $employee->preferred_name);
            $updates['name_with_initials'] = $request->input('name_with_initials', $employee->name_with_initials);
            $updates['pronouns'] = $request->input('pronouns', $employee->pronouns);
            $updates['date_of_birth'] = $request->input('date_of_birth', $employee->date_of_birth);
        } elseif ($step === 2) {
            $phone = (string) $request->input('phone_number', '');
            if ($phone && !FieldValidationService::validateInternationalPhone($phone)) {
                return back()->with('error', 'Phone number must include country code (e.g. +94771234567).');
            }
            $updates['phone_number'] = $phone ?: $employee->phone_number;
            $updates['whatsapp_number'] = $request->input('whatsapp_number', $employee->whatsapp_number);
            $updates['address_line_1'] = $request->input('address_line_1', $employee->address_line_1);
            $updates['city'] = $request->input('city', $employee->city);
            $updates['postcode'] = $request->input('postcode', $employee->postcode);
        } elseif ($step === 3 && $request->filled('nic_passport')) {
            $check = FieldValidationService::validateSriLankanNic((string) $request->input('nic_passport'), $employee->date_of_birth);
            if (!$check['valid']) {
                return back()->with('error', $check['message']);
            }
            $updates['nic_passport'] = strtoupper(trim((string) $request->input('nic_passport')));
            $updates['id_type'] = $check['format'];
        } elseif ($step === 4) {
            if ($request->filled('tfn')) {
                $tfnCheck = FieldValidationService::validateAustralianTfn((string) $request->input('tfn'));
                if (!$tfnCheck['valid']) {
                    return back()->with('error', $tfnCheck['message']);
                }
                $updates['tfn_encrypted'] = Crypt::encryptString($tfnCheck['normalized']);
            }
            $updates['epf_registration_no'] = $request->input('epf_registration_no', $employee->epf_registration_no);
            $updates['super_fund_name'] = $request->input('super_fund_name', $employee->super_fund_name);
        } elseif ($step === 5) {
            if ($request->filled('bsb_code')) {
                $bsbCheck = FieldValidationService::validateBsb((string) $request->input('bsb_code'));
                if (!$bsbCheck['valid']) {
                    return back()->with('error', $bsbCheck['message']);
                }
                $updates['bsb_code'] = $bsbCheck['normalized'];
            }
            if ($request->filled('account_number')) {
                $acct = preg_replace('/\s+/', '', (string) $request->input('account_number'));
                $updates['bank_account_encrypted'] = Crypt::encryptString($acct);
                $updates['bank_last_four'] = substr($acct, -4);
                $updates['bank_updated_at'] = now();
            }
            $updates['bank_name'] = $request->input('bank_name', $employee->bank_name);
            $updates['account_holder_name'] = $request->input('account_holder_name', $employee->account_holder_name);
        }

        if ($step >= 10 || $request->boolean('submit_final')) {
            $updates['onboarding_status'] = 'Submitted';
            $updates['onboarding_completed_at'] = now();
        }

        $employee->update($updates);
        AuditLogger::log('Portal', 'onboarding_step', $employee, null, ['step' => $step]);

        return back()->with('success', $step >= 10 ? 'Onboarding submitted for HR verification.' : "Step {$step} saved.");
    }

    public function myHub()
    {
        $employee = $this->currentEmployee();
        $changeRequests = ProfileChangeRequest::with('employee.user')
            ->when($employee && !in_array(session('current_role'), ['Super Admin', 'Super (Admin)', 'HR Lead'], true), fn ($q) => $q->where('employee_id', $employee->id))
            ->latest()
            ->get();
        $letterRequests = LetterRequest::with('employee.user')
            ->when($employee && !in_array(session('current_role'), ['Super Admin', 'Super (Admin)', 'HR Lead'], true), fn ($q) => $q->where('employee_id', $employee->id))
            ->latest()
            ->get();
        $announcements = Announcement::latest()->limit(5)->get();
        $myAssets = $employee ? Asset::where('assigned_employee_id', $employee->id)->get() : collect();
        $documents = $employee ? DB::table('employee_documents')->where('employee_id', $employee->id)->latest()->get() : collect();
        $auditLogs = AuditLog::with('user')->latest()->limit(40)->get();
        $user = Auth::user();

        return view('pages.portal.index', compact('employee', 'changeRequests', 'letterRequests', 'announcements', 'myAssets', 'documents', 'auditLogs', 'user'));
    }

    public function storeChangeRequest(Request $request)
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'No employee profile found.');
        }

        $data = $request->validate([
            'section' => 'required|in:legal_name,id,tax,banking,nominees',
            'field_name' => 'required|string|max:64',
            'new_value' => 'required|string|max:500',
            'reason' => 'nullable|string|max:500',
        ]);

        // Format validations for ID / tax / BSB
        if ($data['field_name'] === 'nic_passport') {
            $res = FieldValidationService::validateSriLankanNic($data['new_value'], $employee->date_of_birth);
            if (!$res['valid']) {
                return back()->with('error', $res['message']);
            }
        } elseif ($data['field_name'] === 'tfn') {
            $res = FieldValidationService::validateAustralianTfn($data['new_value']);
            if (!$res['valid']) {
                return back()->with('error', $res['message']);
            }
        } elseif ($data['field_name'] === 'bsb_code') {
            $res = FieldValidationService::validateBsb($data['new_value']);
            if (!$res['valid']) {
                return back()->with('error', $res['message']);
            }
        }

        $oldVal = $employee->{$data['field_name']} ?? null;
        if (in_array($data['field_name'], ['account_number', 'tfn'], true) && $oldVal) {
            $oldVal = '•••• ' . substr((string) $oldVal, -4);
        }

        $pcr = ProfileChangeRequest::create([
            'employee_id' => $employee->id,
            'section' => $data['section'],
            'field_name' => $data['field_name'],
            'old_value' => $oldVal,
            'new_value' => $data['new_value'],
            'reason' => $data['reason'] ?? null,
            'status' => 'submitted',
        ]);

        AuditLogger::log('Portal', 'created_change_request', $pcr, ['old' => $oldVal], ['field' => $data['field_name']]);
        return back()->with('success', 'Change request submitted for HR review.');
    }

    public function decideChangeRequest(Request $request, $id)
    {
        $pcr = ProfileChangeRequest::findOrFail($id);
        $decision = $request->input('decision') === 'approved' ? 'approved' : 'rejected';
        $pcr->update([
            'status' => $decision,
            'phone_verified' => $request->boolean('phone_verified'),
            'reviewed_by_user_id' => Auth::id(),
            'review_comment' => $request->input('comment'),
            'reviewed_at' => now(),
        ]);

        if ($decision === 'approved' && $pcr->employee) {
            if ($pcr->field_name === 'account_number') {
                $pcr->employee->update([
                    'bank_account_encrypted' => Crypt::encryptString($pcr->new_value),
                    'bank_last_four' => substr($pcr->new_value, -4),
                    'bank_updated_at' => now(),
                    'bank_verified_by_phone' => $request->boolean('phone_verified'),
                ]);
            } elseif ($pcr->field_name === 'tfn') {
                $pcr->employee->update(['tfn_encrypted' => Crypt::encryptString($pcr->new_value)]);
            } else {
                $pcr->employee->update([$pcr->field_name => $pcr->new_value]);
            }
        }

        AuditLogger::log('Portal', 'decided_change_request', $pcr, null, ['status' => $decision]);
        return back()->with('success', "Change request {$decision}.");
    }

    public function storeLetterRequest(Request $request)
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'No employee profile found.');
        }

        $data = $request->validate([
            'letter_type' => 'required|string|max:100',
            'addressed_to' => 'nullable|string|max:255',
            'purpose' => 'nullable|string|max:500',
        ]);
        $data['employee_id'] = $employee->id;

        $lr = LetterRequest::create($data);
        AuditLogger::log('Portal', 'requested_letter', $lr, null, $data);

        return back()->with('success', 'Letter request submitted.');
    }

    public function clientView()
    {
        $user = Auth::user();
        $client = $user?->client_id ? Client::find($user->client_id) : Client::first();
        $placements = $client
            ? Placement::with(['employee.user', 'employee.designation'])->where('client_id', $client->id)->whereIn('status', ['Active', 'Pending Client'])->get()
            : collect();

        $todayStr = Carbon::now('Asia/Colombo')->toDateString();
        $leaveEmpIds = LeaveRequest::where('status', 'Approved')
            ->whereDate('start_date', '<=', $todayStr)
            ->whereDate('end_date', '>=', $todayStr)
            ->pluck('employee_id')
            ->all();

        $clientHolidays = $client
            ? Holiday::whereIn('closure_side', [$client->country_code ?? 'AU', 'BOTH'])->whereDate('date', '>=', $todayStr)->orderBy('date')->limit(5)->get()
            : collect();

        return view('pages.portal.client_view', compact('client', 'placements', 'leaveEmpIds', 'clientHolidays'));
    }

    public function exportMyData()
    {
        $employee = $this->currentEmployee();
        if (!$employee) {
            return back()->with('error', 'No employee record found.');
        }

        AuditLogger::log('Privacy', 'exported_personal_data', $employee);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'employee_id' => $employee->employee_id_number,
            'name' => $employee->display_name,
            'email' => $employee->company_email ?? Auth::user()?->email,
            'department' => $employee->department?->name,
            'designation' => $employee->designation?->name,
            'joined_date' => $employee->joined_date,
            'bank_account_masked' => $employee->masked_account,
            'placements' => $employee->activePlacements->map(fn ($p) => [
                'client' => $p->client?->name,
                'role' => $p->role_at_client,
                'timezone' => $p->client_timezone,
            ]),
        ];

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT);
        }, 'my_crew_data_export.json', ['Content-Type' => 'application/json']);
    }

    public function toggleMfa(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return back();
        }

        if ($user->mfa_enabled) {
            $user->forceFill(['mfa_enabled' => false, 'mfa_secret_encrypted' => null])->save();
            AuditLogger::log('Security', 'mfa_disabled', $user);
            return back()->with('success', 'MFA disabled.');
        }

        $secret = strtoupper(Str::random(16));
        $user->forceFill(['mfa_enabled' => true, 'mfa_secret_encrypted' => Crypt::encryptString($secret)])->save();
        AuditLogger::log('Security', 'mfa_enabled', $user);

        return back()->with('success', "MFA enabled. Save your recovery key safely: {$secret}");
    }

    public function generateInvite(Request $request)
    {
        $user = Auth::user();
        $token = Str::random(48);
        if ($request->filled('user_id')) {
            $target = \App\Models\User::findOrFail($request->input('user_id'));
            $target->forceFill(['invite_token' => $token, 'invite_expires_at' => now()->addDays(7)])->save();
            AuditLogger::log('Security', 'generated_invite', $target);
            return back()->with('success', '7-day onboarding invite generated.');
        }
        return back()->with('info', 'Select a user to generate an invite link.');
    }
}
