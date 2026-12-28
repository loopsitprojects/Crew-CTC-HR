<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CostCentre;
use App\Models\Entity;
use App\Models\Placement;
use App\Services\AuditLogger;
use App\Services\ClientCoverService;
use Illuminate\Http\Request;
use Modules\Employee\Models\Employee;

class ClientPlacementController extends Controller
{
    public function index(ClientCoverService $coverService)
    {
        $entities = Entity::orderBy('name')->get();
        $costCentres = CostCentre::orderBy('code')->get();
        $clients = Client::withCount('activePlacements')->orderBy('name')->get();
        $placements = Placement::with(['employee.user', 'client', 'costCentre'])->orderBy('status')->latest()->get();
        $employees = Employee::with('user')->orderBy('employee_id_number')->get();
        $coverRows = $coverService->getClientCoverRows();

        return view('pages.clients.index', compact('entities', 'costCentres', 'clients', 'placements', 'employees', 'coverRows'));
    }

    public function storeClient(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:32|unique:clients,code',
            'country_code' => 'required|string|max:4',
            'state_region' => 'nullable|string|max:100',
            'timezone' => 'required|string|max:64',
            'industry' => 'nullable|string|max:100',
            'primary_contact_name' => 'nullable|string|max:255',
            'primary_contact_email' => 'nullable|email|max:255',
            'share_lateness_history' => 'nullable|boolean',
        ]);
        $data['share_lateness_history'] = (bool) ($data['share_lateness_history'] ?? false);

        $client = Client::create($data);
        AuditLogger::log('Clients', 'created', $client, null, $client->toArray());

        return back()->with('success', "Client '{$client->name}' created.");
    }

    public function storePlacement(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'client_id' => 'nullable|exists:clients,id',
            'role_at_client' => 'nullable|string|max:255',
            'client_manager_name' => 'nullable|string|max:255',
            'client_manager_email' => 'nullable|email|max:255',
            'client_country_code' => 'required|string|max:4',
            'client_timezone' => 'required|string|max:64',
            'working_days' => 'nullable|array',
            'shift_start' => 'required|string|max:8',
            'shift_end' => 'required|string|max:8',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'cost_centre_id' => 'nullable|exists:cost_centres,id',
            'status' => 'nullable|string|max:32',
            'is_billable' => 'nullable|boolean',
        ]);

        $data['working_days'] = $data['working_days'] ?? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
        $data['status'] = $data['status'] ?? (empty($data['client_id']) ? 'Pending Client' : 'Active');
        $data['is_billable'] = $request->boolean('is_billable', true);

        $placement = Placement::create($data);
        AuditLogger::log('Placements', 'created', $placement, null, $placement->toArray());

        return back()->with('success', 'Placement saved successfully.');
    }

    public function storeCostCentre(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:16|unique:cost_centres,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'classification' => 'required|in:Direct,Indirect',
        ]);
        $cc = CostCentre::create($data);
        AuditLogger::log('CostCentres', 'created', $cc, null, $cc->toArray());

        return back()->with('success', "Cost centre {$cc->code} created.");
    }

    public function storeEntity(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:16|unique:entities,code',
            'country_code' => 'required|string|max:4',
            'country_name' => 'required|string|max:100',
            'currency' => 'required|string|max:8',
            'timezone' => 'required|string|max:64',
            'pay_frequency' => 'required|string|max:24',
        ]);
        $entity = Entity::create($data);
        AuditLogger::log('Entities', 'created', $entity, null, $entity->toArray());

        return back()->with('success', "Entity '{$entity->name}' created.");
    }
}
