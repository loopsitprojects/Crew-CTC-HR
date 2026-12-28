<?php

namespace App\Services;

use App\Models\Placement;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\Attendance\Models\Attendance;
use Modules\Leave\Models\Holiday;
use Modules\Leave\Models\LeaveRequest;

class ClientCoverService
{
    /**
     * Build the "Client cover right now" rows, grouped by employee with multi-client aggregation.
     */
    public function getClientCoverRows(?int $leadEmployeeId = null): array
    {
        if (!Schema::hasTable('placements')) {
            return [];
        }

        $today = Carbon::now('Asia/Colombo');
        $todayStr = $today->toDateString();
        $todayDay = $today->format('D');
        $windowEnd = $today->copy()->addDays(28)->toDateString();

        $placements = Placement::with(['employee.user', 'employee.designation', 'client'])
            ->whereIn('status', ['Active', 'Pending Client'])
            ->when($leadEmployeeId, function ($q) use ($leadEmployeeId) {
                $q->whereHas('employee', fn ($eq) => $eq->where('reporting_person_id', $leadEmployeeId));
            })
            ->get();

        if ($placements->isEmpty()) {
            return [];
        }

        $empIds = $placements->pluck('employee_id')->unique()->values();
        $todayAtt = Attendance::whereIn('employee_id', $empIds)->whereDate('date', $todayStr)->get()->keyBy('employee_id');
        $leaves = LeaveRequest::whereIn('employee_id', $empIds)
            ->whereNotIn('status', ['Rejected', 'Cancelled'])
            ->where('end_date', '>=', $todayStr)
            ->where('start_date', '<=', $windowEnd)
            ->get();
        $holidays = Holiday::whereBetween('date', [$todayStr, $windowEnd])->get();

        $clashes = $this->detectLeaveClashes($leaves, $placements);

        // Group placements by employee so one person covering multiple clients shows together
        $grouped = $placements->groupBy('employee_id');
        $rows = [];

        foreach ($grouped as $empId => $empPlacements) {
            $first = $empPlacements->first();
            $emp = $first->employee;
            if (!$emp) {
                continue;
            }

            $clientNames = $empPlacements->map(fn ($p) => $p->client?->name ?: '[Client to confirm]')->unique()->values();
            $clientCount = $clientNames->count();
            $roleLabel = $first->role_at_client ?: ($emp->designation->name ?? 'Talent');
            if ($clientCount > 1) {
                $roleLabel .= " ({$clientCount} clients)";
            }

            $workingDays = is_array($first->working_days) && !empty($first->working_days)
                ? $first->working_days
                : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
            $isWorkingDay = in_array($todayDay, $workingDays, true);

            $empLeaves = $leaves->where('employee_id', $empId);
            $onLeaveToday = $empLeaves->first(fn ($lv) => $lv->status === 'Approved' && $lv->start_date <= $todayStr && $lv->end_date >= $todayStr);
            $att = $todayAtt->get($empId);

            // Compute Today Status (text label always, never colour alone)
            if ($onLeaveToday) {
                $todayStatus = 'On leave';
                $todayBadge = 'info';
                $sortRank = 3;
            } elseif (!$isWorkingDay) {
                $todayStatus = 'Not a working day';
                $todayBadge = 'neutral';
                $sortRank = 5;
            } elseif ($att && $att->clock_in) {
                $shiftColombo = TimezoneService::toEmployeeLocal(
                    $todayStr,
                    substr((string) ($first->shift_start ?? '09:00'), 0, 5),
                    $first->client_timezone ?: 'Australia/Melbourne',
                    $emp->timezone ?: 'Asia/Colombo'
                );
                $clockIn = Carbon::parse($att->clock_in)->setTimezone($emp->timezone ?: 'Asia/Colombo');
                $lateMins = $shiftColombo->diffInMinutes($clockIn, false);
                if ($lateMins > 5) {
                    $todayStatus = "Online, late {$lateMins} min";
                    $todayBadge = 'warning';
                    $sortRank = 1;
                } else {
                    $todayStatus = 'Online';
                    $todayBadge = 'success';
                    $sortRank = 4;
                }
            } else {
                $todayStatus = 'Not online';
                $todayBadge = 'danger';
                $sortRank = 0;
            }

            // Compute Next 4 Weeks Risk
            $risk = 'Covered';
            $riskBadge = 'success';
            $clashForEmp = collect($clashes)->first(fn ($c) => in_array($empId, $c['employee_ids'], true));
            $pendingLeave = $empLeaves->first(fn ($lv) => $lv->status !== 'Approved');
            $lkHolidayOpenAu = $holidays->first(fn ($h) => ($h->closure_side ?? 'LK') === 'LK');

            if ($clashForEmp) {
                $risk = 'At risk ' . Carbon::parse($clashForEmp['date'])->format('j M') . ' · leave clash';
                $riskBadge = 'danger';
                $sortRank = min($sortRank, 2);
            } elseif ($pendingLeave) {
                $risk = 'At risk ' . Carbon::parse($pendingLeave->start_date)->format('j M') . ' · leave requested';
                $riskBadge = 'warning';
                $sortRank = min($sortRank, 2);
            } elseif ($first->end_date && Carbon::parse($first->end_date)->between($today, $windowEnd)) {
                $risk = 'At risk ' . Carbon::parse($first->end_date)->format('j M') . ' · placement ending';
                $riskBadge = 'warning';
                $sortRank = min($sortRank, 2);
            } elseif ($lkHolidayOpenAu && ($first->client_country_code ?? 'AU') === 'AU') {
                $risk = 'At risk ' . Carbon::parse($lkHolidayOpenAu->date)->format('j M') . ' · public holiday';
                $riskBadge = 'warning';
                $sortRank = min($sortRank, 2);
            }

            $rows[] = [
                'placement_id' => $first->id,
                'employee_id' => $empId,
                'talent_name' => $emp->display_name,
                'clients' => $clientNames->implode(', '),
                'role' => $roleLabel,
                'today_status' => $todayStatus,
                'today_badge' => $todayBadge,
                'next_4_weeks' => $risk,
                'risk_badge' => $riskBadge,
                'sort_rank' => $sortRank,
            ];
        }

        usort($rows, fn ($a, $b) => $a['sort_rank'] <=> $b['sort_rank'] ?: strcmp($a['clients'], $b['clients']));
        return $rows;
    }

    /**
     * Detect leave clashes where two or more employees covering the same client/role request the same date.
     */
    public function detectLeaveClashes($leaves = null, $placements = null): array
    {
        if (!Schema::hasTable('placements')) {
            return [];
        }

        $todayStr = Carbon::now('Asia/Colombo')->toDateString();
        $windowEnd = Carbon::now('Asia/Colombo')->addDays(35)->toDateString();

        $placements = $placements ?? Placement::with(['employee.user', 'client'])->whereIn('status', ['Active', 'Pending Client'])->get();
        $leaves = $leaves ?? LeaveRequest::with('employee.user')
            ->whereNotIn('status', ['Rejected', 'Cancelled'])
            ->where('end_date', '>=', $todayStr)
            ->where('start_date', '<=', $windowEnd)
            ->get();

        $empRoleMap = [];
        $empClientMap = [];
        foreach ($placements as $p) {
            $empRoleMap[$p->employee_id] = strtolower(trim($p->role_at_client ?? ''));
            $empClientMap[$p->employee_id][] = $p->client_id;
        }

        $byDate = [];
        foreach ($leaves as $lv) {
            $start = Carbon::parse($lv->start_date);
            $end = Carbon::parse($lv->end_date);
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $ds = $d->toDateString();
                if ($ds < $todayStr || $ds > $windowEnd) {
                    continue;
                }
                $byDate[$ds][] = $lv;
            }
        }

        $clashes = [];
        foreach ($byDate as $dateStr => $dayLeaves) {
            if (count($dayLeaves) < 2) {
                continue;
            }
            $uniqueEmps = collect($dayLeaves)->unique('employee_id')->values();
            if ($uniqueEmps->count() < 2) {
                continue;
            }

            // Same role OR overlapping client
            for ($i = 0; $i < $uniqueEmps->count(); $i++) {
                for ($j = $i + 1; $j < $uniqueEmps->count(); $j++) {
                    $a = $uniqueEmps[$i];
                    $b = $uniqueEmps[$j];
                    $sameRole = !empty($empRoleMap[$a->employee_id]) && $empRoleMap[$a->employee_id] === ($empRoleMap[$b->employee_id] ?? '');
                    $sharedClient = !empty(array_intersect($empClientMap[$a->employee_id] ?? [], $empClientMap[$b->employee_id] ?? []));
                    if ($sameRole || $sharedClient) {
                        $names = [
                            $a->employee?->display_name ?? ('Employee #' . $a->employee_id),
                            $b->employee?->display_name ?? ('Employee #' . $b->employee_id),
                        ];
                        $clashes[] = [
                            'date' => $dateStr,
                            'employee_ids' => [$a->employee_id, $b->employee_id],
                            'names' => $names,
                            'role' => $empRoleMap[$a->employee_id] ?: 'same client',
                        ];
                    }
                }
            }
        }

        return $clashes;
    }
}
