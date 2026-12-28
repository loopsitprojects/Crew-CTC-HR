<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetEvent;
use App\Models\SoftwareLicence;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Models\Employee;

class AssetManagementController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->query('category', 'All');
        $statusFilter = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $allActive = Asset::with(['employee.user', 'events'])->whereNotIn('status', ['Disposed', 'Lost'])->get();
        $query = Asset::with(['employee.user', 'events'])->whereNotIn('status', ['Disposed', 'Lost']);

        if ($category && $category !== 'All') {
            if ($category === 'Accessories') {
                $query->whereNotIn('category', ['Laptop', 'Phone']);
            } else {
                $query->where('category', rtrim($category, 's'));
            }
        }
        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }
        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('asset_tag', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('assigned_label', 'like', "%{$search}%")
                  ->orWhereHas('employee.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        // Default priority sort: Not returned, Awaiting signature, In repair, In stock, Assigned
        $orderMap = [
            'Not returned' => 1,
            'Awaiting signature' => 2,
            'In repair' => 3,
            'Reserved' => 4,
            'In stock' => 5,
            'Assigned' => 6,
        ];
        $assets = $query->get()->sortBy(fn ($a) => sprintf('%d-%s', $orderMap[$a->status] ?? 9, $a->asset_tag))->values();

        $summary = [
            'total' => $allActive->count(),
            'with_people' => $allActive->whereIn('status', ['Assigned', 'Awaiting signature'])->count(),
            'awaiting_sig' => $allActive->where('status', 'Awaiting signature')->count(),
            'in_stock' => $allActive->whereIn('status', ['In stock', 'Reserved'])->count(),
            'reserved' => $allActive->where('status', 'Reserved')->count(),
            'in_repair' => $allActive->where('status', 'In repair')->count(),
            'not_returned' => $allActive->where('status', 'Not returned')->count(),
        ];

        $licences = SoftwareLicence::with('employees.user')->orderBy('software_name')->get();
        $employees = Employee::with('user')->orderBy('employee_id_number')->get();

        // Needs action feed
        $needsAction = [];
        foreach ($allActive->where('status', 'Not returned') as $a) {
            $days = $a->status_since_date ? Carbon::parse($a->status_since_date)->diffInDays(now()) : 0;
            $needsAction[] = [
                'asset_id' => $a->id,
                'title' => "{$a->model} {$a->asset_tag} not returned",
                'detail' => ($a->assigned_label ?: 'Former employee') . " · {$days} days overdue",
                'action' => 'Start recovery',
                'type' => 'recovery',
            ];
        }
        foreach ($allActive->where('status', 'Awaiting signature') as $a) {
            $needsAction[] = [
                'asset_id' => $a->id,
                'title' => ($a->employee?->display_name ?? 'Employee') . " to sign for {$a->asset_tag}",
                'detail' => $a->model . ' · awaiting digital acknowledgement',
                'action' => 'Send reminder',
                'type' => 'reminder',
            ];
        }
        foreach ($allActive->where('owned_by', 'Employee (BYOD)')->where('byod_checklist_confirmed', false) as $a) {
            $needsAction[] = [
                'asset_id' => $a->id,
                'title' => ($a->employee?->display_name ?? 'Contractor') . ' uses own laptop',
                'detail' => 'BYOD security checklist not confirmed',
                'action' => 'Confirm checklist',
                'type' => 'byod',
            ];
        }

        return view('pages.assets.index', compact('assets', 'summary', 'licences', 'employees', 'needsAction', 'category', 'search'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|string|max:32',
            'make' => 'nullable|string|max:100',
            'model' => 'required|string|max:255',
            'serial_number' => 'nullable|string|max:120',
            'owned_by' => 'required|string|max:32',
            'location' => 'nullable|string|max:120',
            'condition' => 'nullable|string|max:24',
            'cost' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:8',
            'warranty_expiry_date' => 'nullable|date',
            'assigned_employee_id' => 'nullable|exists:employees,id',
            'notes' => 'nullable|string',
        ]);

        $typeCode = match ($data['category']) {
            'Laptop' => 'LT',
            'Phone' => 'PH',
            'Headset' => 'HS',
            'Monitor' => 'MN',
            'Access card' => 'AC',
            default => 'EX',
        };
        $nextNum = (Asset::max('id') ?? 0) + 1;
        $data['type_code'] = $typeCode;
        $data['asset_tag'] = 'CTC-' . $typeCode . '-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        $data['status_since_date'] = now()->toDateString();
        $data['status'] = !empty($data['assigned_employee_id']) ? 'Awaiting signature' : 'In stock';
        $data['location'] = !empty($data['assigned_employee_id']) ? 'With person' : ($data['location'] ?? 'Store room');

        $asset = Asset::create($data);
        AssetEvent::create([
            'asset_id' => $asset->id,
            'employee_id' => $asset->assigned_employee_id,
            'event_type' => 'created',
            'new_status' => $asset->status,
            'notes' => 'Asset registered',
            'created_by_user_id' => Auth::id(),
        ]);
        AuditLogger::log('Assets', 'created', $asset, null, $asset->toArray());

        return back()->with('success', "Asset {$asset->asset_tag} created.");
    }

    public function updateStatus(Request $request, $id)
    {
        $asset = Asset::findOrFail($id);
        $old = $asset->status;
        $newStatus = (string) $request->input('status');

        $allowed = ['In stock', 'Reserved', 'Assigned', 'Awaiting signature', 'In repair', 'Not returned', 'Lost', 'Disposed'];
        if (!in_array($newStatus, $allowed, true)) {
            return back()->with('error', 'Invalid asset status.');
        }

        $updates = [
            'status' => $newStatus,
            'status_since_date' => now()->toDateString(),
            'since_context' => $request->input('notes'),
        ];

        if ($newStatus === 'Assigned' && $request->filled('signature_data')) {
            $updates['signature_data'] = $request->input('signature_data');
            $updates['signed_at'] = now();
        }
        if ($newStatus === 'In stock') {
            $updates['assigned_employee_id'] = null;
            $updates['assigned_label'] = 'Store room';
            $updates['data_wiped'] = $request->boolean('data_wiped');
            $updates['data_wiped_at'] = $request->boolean('data_wiped') ? now()->toDateString() : null;
        }
        if ($request->boolean('byod_confirmed')) {
            $updates['byod_checklist_confirmed'] = true;
            $updates['byod_confirmed_at'] = now();
        }

        $asset->update($updates);
        AssetEvent::create([
            'asset_id' => $asset->id,
            'employee_id' => $asset->assigned_employee_id,
            'event_type' => $request->input('event_type', 'status_change'),
            'old_status' => $old,
            'new_status' => $newStatus,
            'method' => $request->input('method'),
            'notes' => $request->input('notes'),
            'created_by_user_id' => Auth::id(),
        ]);
        AuditLogger::log('Assets', 'status_change', $asset, ['status' => $old], ['status' => $newStatus]);

        return back()->with('success', "Asset {$asset->asset_tag} updated to {$newStatus}.");
    }

    public function storeLicence(Request $request)
    {
        $data = $request->validate([
            'software_name' => 'required|string|max:255',
            'plan' => 'nullable|string|max:255',
            'total_seats' => 'required|integer|min:1',
            'used_seats' => 'nullable|integer|min:0',
            'renewal_date' => 'nullable|date',
            'cost_per_seat' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:8',
            'billing_frequency' => 'nullable|string|max:24',
            'account_owner' => 'nullable|string|max:120',
        ]);
        $data['used_seats'] = $data['used_seats'] ?? 0;

        $lic = SoftwareLicence::create($data);
        AuditLogger::log('Assets', 'created_licence', $lic, null, $lic->toArray());

        return back()->with('success', "Licence '{$lic->software_name}' added.");
    }

    public function exportCsv()
    {
        $rows = Asset::with('employee.user')->orderBy('asset_tag')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tag', 'Category', 'Model', 'Serial', 'Owned By', 'With', 'Location', 'Status', 'Condition', 'Since']);
            foreach ($rows as $a) {
                fputcsv($out, [
                    $a->asset_tag,
                    $a->category,
                    $a->model,
                    $a->serial_number,
                    $a->owned_by,
                    $a->employee?->display_name ?? $a->assigned_label ?? 'Store room',
                    $a->location,
                    $a->status,
                    $a->condition,
                    $a->status_since_date?->format('d/m/Y') ?? '',
                ]);
            }
            fclose($out);
        }, 'crew_assets_register.csv', ['Content-Type' => 'text/csv']);
    }
}
