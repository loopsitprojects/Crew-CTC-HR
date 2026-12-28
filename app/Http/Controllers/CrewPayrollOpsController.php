<?php

namespace App\Http\Controllers;

use App\Models\Entity;
use App\Models\StatutoryReturn;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Models\Employee;
use Modules\Payroll\Models\Payroll;
use Modules\Payroll\Models\Payslip;

class CrewPayrollOpsController extends Controller
{
    public function index()
    {
        $payrolls = Payroll::with('entity')->latest()->get();
        $returns = StatutoryReturn::with('entity')->orderBy('due_date')->get();
        $entities = Entity::orderBy('name')->get();

        // Gratuity provisions for Sri Lankan employees (0.5 month basic per year after 5 years eligibility shown)
        $gratuityRows = Employee::with(['user', 'entity', 'costCentre'])->get()->map(function ($emp) {
            $serviceStart = $emp->continuous_service_date ?: $emp->joined_date;
            $years = $serviceStart ? round(Carbon::parse($serviceStart)->diffInMonths(now()) / 12, 2) : 0;
            $basic = (float) ($emp->basic_salary ?? 0);
            $accrued = round(($basic * 0.5) * $years, 2);
            return [
                'employee' => $emp->display_name,
                'employee_id' => $emp->employee_id_number,
                'years_service' => $years,
                'eligible' => $years >= 5,
                'basic' => $basic,
                'accrued_gratuity' => $accrued,
                'cost_centre' => $emp->costCentre?->code ?? '500',
            ];
        });

        return view('pages.payroll.ops', compact('payrolls', 'returns', 'entities', 'gratuityRows'));
    }

    public function approveRun(Request $request, $id)
    {
        $payroll = Payroll::findOrFail($id);

        // Spec rule: Preparer cannot approve their own pay run
        if ($payroll->processed_by_user_id && (int) $payroll->processed_by_user_id === (int) Auth::id()) {
            return back()->with('error', 'Segregation of duties: the person who prepared this pay run cannot approve it.');
        }

        $payroll->update([
            'status' => 'Approved',
            'approved_by_user_id' => Auth::id(),
            'approved_at' => now(),
            'is_locked' => true,
            'variance_reason' => $request->input('variance_reason', $payroll->variance_reason),
        ]);

        Payslip::where('payroll_id', $payroll->id)->update(['published_at' => now()]);
        AuditLogger::log('Payroll', 'approved_and_locked', $payroll, null, ['status' => 'Approved']);

        return back()->with('success', "Pay run '{$payroll->cycle_name}' approved and locked.");
    }

    public function exportSlipsCsv($id)
    {
        $payroll = Payroll::with('payslips.employee.user')->findOrFail($id);

        return response()->streamDownload(function () use ($payroll) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Bank Code', 'Branch Code', 'Account Number', 'Beneficiary Name', 'Amount (LKR)', 'Reference', 'Value Date']);
            foreach ($payroll->payslips as $ps) {
                $emp = $ps->employee;
                fputcsv($out, [
                    '7056',
                    $emp?->branch_code ?? '',
                    $emp?->account_number ?? '',
                    $emp?->account_holder_name ?? $emp?->display_name ?? '',
                    number_format((float) $ps->net_salary, 2, '.', ''),
                    "SALARY-{$payroll->year}-{$payroll->month}",
                    $payroll->pay_date ? Carbon::parse($payroll->pay_date)->format('Ymd') : now()->format('Ymd'),
                ]);
            }
            fclose($out);
        }, "SLIPS_{$payroll->year}_{$payroll->month}.csv", ['Content-Type' => 'text/csv']);
    }

    public function exportAbaFile($id)
    {
        $payroll = Payroll::with('payslips.employee.user')->findOrFail($id);

        return response()->streamDownload(function () use ($payroll) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['BSB', 'Account Number', 'Employee Name', 'Amount (AUD)', 'Lodgement Ref']);
            foreach ($payroll->payslips as $ps) {
                $emp = $ps->employee;
                fputcsv($out, [
                    $emp?->bsb_code ?? '000-000',
                    $emp?->account_number ?? '',
                    $emp?->account_holder_name ?? $emp?->display_name ?? '',
                    number_format((float) $ps->net_salary, 2, '.', ''),
                    "CREW-{$payroll->year}-{$payroll->month}",
                ]);
            }
            fclose($out);
        }, "ABA_{$payroll->year}_{$payroll->month}.csv", ['Content-Type' => 'text/csv']);
    }

    public function storeStatutoryReturn(Request $request)
    {
        $data = $request->validate([
            'entity_id' => 'nullable|exists:entities,id',
            'country_code' => 'required|in:LK,AU',
            'return_type' => 'required|string|max:40',
            'period_label' => 'required|string|max:80',
            'due_date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:8',
            'status' => 'required|in:due,paid,lodged',
            'reference_number' => 'nullable|string|max:100',
        ]);
        if (in_array($data['status'], ['paid', 'lodged'], true)) {
            $data['settled_at'] = now();
        }
        $sr = StatutoryReturn::create($data);
        AuditLogger::log('Payroll', 'recorded_statutory_return', $sr, null, $sr->toArray());

        return back()->with('success', 'Statutory return saved.');
    }

    public function storeOffCycleRun(Request $request)
    {
        $data = $request->validate([
            'cycle_name' => 'required|string|max:255',
            'run_type' => 'required|in:final_pay,correction,bonus',
            'currency' => 'required|in:LKR,AUD',
            'pay_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $pr = Payroll::create([
            'month' => Carbon::parse($data['pay_date'])->month,
            'year' => Carbon::parse($data['pay_date'])->year,
            'cycle_name' => $data['cycle_name'],
            'run_type' => $data['run_type'],
            'currency' => $data['currency'],
            'pay_date' => $data['pay_date'],
            'status' => 'Draft',
            'processed_by_user_id' => Auth::id(),
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::log('Payroll', 'created_off_cycle_run', $pr, null, $pr->toArray());
        return back()->with('success', "Off-cycle run '{$pr->cycle_name}' created.");
    }
}
