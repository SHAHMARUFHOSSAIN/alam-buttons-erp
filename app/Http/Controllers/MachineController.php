<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\MachineMaintenanceLog;
use App\Models\SparePart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MachineController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $stageFilter = trim((string) $request->query('stage', ''));
        $search = trim((string) $request->query('search', ''));

        $query = Machine::query()
            ->with(['maintenanceLogs' => function ($q) {
                $q->latest('started_at')->limit(5);
            }, 'sparePartLedgers' => function ($q) {
                $q->with('sparePart')->latest('id')->limit(5);
            }])
            ->where('is_active', true)
            ->latest('id');

        if (! empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        if (! empty($stageFilter)) {
            $query->where('stage', $stageFilter);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model_number', 'like', "%{$search}%")
                    ->orWhere('line_location', 'like', "%{$search}%");
            });
        }

        $machines = $query->get();

        // Summary counts
        $allMachines = Machine::where('is_active', true)->get();
        $stats = [
            'total' => $allMachines->count(),
            'operational' => $allMachines->where('status', 'operational')->count(),
            'idle' => $allMachines->where('status', 'idle')->count(),
            'maintenance' => $allMachines->where('status', 'maintenance')->count(),
            'breakdown' => $allMachines->where('status', 'breakdown')->count(),
        ];

        // Active spare parts for modal linking
        $spareParts = SparePart::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'section', 'uom', 'current_stock', 'unit_price']);

        return Inertia::render('Machines/Index', [
            'machines' => $machines,
            'stats' => $stats,
            'filters' => [
                'status' => $statusFilter,
                'stage' => $stageFilter,
                'search' => $search,
            ],
            'spareParts' => $spareParts,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:machines,code'],
            'name' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model_number' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'stage' => ['required', 'in:PM,DESIGN,QC'],
            'line_location' => ['nullable', 'string', 'max:100'],
            'capacity_per_hour' => ['nullable', 'integer', 'min:0'],
            'purchase_date' => ['nullable', 'date'],
            'status' => ['required', 'in:operational,idle,maintenance,breakdown'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('machines', 'public');
        }
        unset($validated['image']);

        Machine::create($validated);

        return redirect()->back()->with('success', "Machine '{$validated['name']}' ({$validated['code']}) created successfully.");
    }

    public function update(Request $request, Machine $machine)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model_number' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'stage' => ['required', 'in:PM,DESIGN,QC'],
            'line_location' => ['nullable', 'string', 'max:100'],
            'capacity_per_hour' => ['nullable', 'integer', 'min:0'],
            'purchase_date' => ['nullable', 'date'],
            'status' => ['required', 'in:operational,idle,maintenance,breakdown'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            if ($machine->image_path) {
                Storage::disk('public')->delete($machine->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('machines', 'public');
        }
        unset($validated['image']);

        $machine->update($validated);

        return redirect()->back()->with('success', "Machine '{$machine->name}' updated successfully.");
    }

    public function destroy(Machine $machine)
    {
        $hasHistory = $machine->productionJobs()->exists()
            || $machine->maintenanceLogs()->exists()
            || $machine->sparePartLedgers()->exists();

        if ($hasHistory) {
            $machine->update(['is_active' => false]);

            return redirect()->back()->with('success', "Machine '{$machine->name}' has historical logs and was archived.");
        }

        if ($machine->image_path) {
            Storage::disk('public')->delete($machine->image_path);
        }

        $name = $machine->name;
        $machine->delete();

        return redirect()->back()->with('success', "Machine '{$name}' deleted.");
    }

    public function updateStatus(Request $request, Machine $machine)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:operational,idle,maintenance,breakdown'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $machine->update([
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? $machine->notes,
        ]);

        return redirect()->back()->with('success', "Machine '{$machine->name}' status changed to " . strtoupper($validated['status']) . ".");
    }

    public function storeMaintenanceLog(Request $request, Machine $machine)
    {
        $validated = $request->validate([
            'maintenance_type' => ['required', 'in:breakdown,routine_service,preventive,overhaul'],
            'issue_description' => ['required', 'string', 'max:1000'],
            'technician_name' => ['nullable', 'string', 'max:150'],
            'started_at' => ['required', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'spare_parts_used' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'set_status' => ['nullable', 'in:maintenance,breakdown'],
        ]);

        $log = MachineMaintenanceLog::create([
            'machine_id' => $machine->id,
            'maintenance_type' => $validated['maintenance_type'],
            'issue_description' => $validated['issue_description'],
            'technician_name' => $validated['technician_name'] ?? null,
            'started_at' => $validated['started_at'],
            'status' => 'in_progress',
            'cost' => $validated['cost'] ?? 0,
            'spare_parts_used' => $validated['spare_parts_used'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        $targetStatus = $validated['set_status'] ?? ($validated['maintenance_type'] === 'breakdown' ? 'breakdown' : 'maintenance');
        $machine->update(['status' => $targetStatus]);

        return redirect()->back()->with('success', "Service log recorded for machine '{$machine->name}'. Status updated to " . strtoupper($targetStatus) . ".");
    }

    public function completeMaintenanceLog(Request $request, MachineMaintenanceLog $log)
    {
        $validated = $request->validate([
            'completed_at' => ['required', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'spare_parts_used' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $log->update([
            'completed_at' => $validated['completed_at'],
            'status' => 'completed',
            'cost' => isset($validated['cost']) ? (float) $validated['cost'] : $log->cost,
            'spare_parts_used' => $validated['spare_parts_used'] ?? $log->spare_parts_used,
            'notes' => $validated['notes'] ?? $log->notes,
        ]);

        // Restore machine status to operational and set last_serviced_at
        if ($log->machine) {
            $log->machine->update([
                'status' => 'operational',
                'last_serviced_at' => $validated['completed_at'],
            ]);
        }

        return redirect()->back()->with('success', "Service completed for machine '{$log->machine?->name}'. Status restored to OPERATIONAL.");
    }
}
