<?php

namespace App\Http\Controllers;

use App\Models\ItAsset;
use App\Models\ItAssetLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ItAssetController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $categoryFilter = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('search', ''));

        $query = ItAsset::query()
            ->with(['logs.performedBy'])
            ->latest('id');

        if (! empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        if (! empty($categoryFilter)) {
            $query->where('category', $categoryFilter);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('asset_tag', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('current_user_name', 'like', "%{$search}%")
                    ->orWhere('current_department', 'like', "%{$search}%")
                    ->orWhere('current_location', 'like', "%{$search}%");
            });
        }

        $assets = $query->get();

        $allAssets = ItAsset::all();
        $stats = [
            'total' => $allAssets->count(),
            'in_use' => $allAssets->where('status', 'in_use')->count(),
            'in_store' => $allAssets->where('status', 'in_store')->count(),
            'under_repair' => $allAssets->where('status', 'under_repair')->count(),
            'scrapped' => $allAssets->where('status', 'scrapped')->count(),
            'total_valuation' => (float) $allAssets->sum('purchase_cost'),
        ];

        $categories = [
            'Computers & Laptops',
            'Printers & Scanners',
            'Network & CCTV',
            'Power & UPS',
            'Factory Instruments',
            'Office Appliances',
        ];

        return Inertia::render('Assets/Index', [
            'assets' => $assets,
            'stats' => $stats,
            'filters' => [
                'status' => $statusFilter,
                'category' => $categoryFilter,
                'search' => $search,
            ],
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'asset_tag' => ['nullable', 'string', 'max:50', 'unique:it_assets,asset_tag'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'warranty_expiry' => ['nullable', 'date'],
            'status' => ['required', 'in:in_store,in_use,under_repair,scrapped'],
            'condition' => ['required', 'in:new,good,fair,damaged'],
            'current_user_name' => ['nullable', 'string', 'max:150'],
            'current_department' => ['nullable', 'string', 'max:100'],
            'current_location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if (empty($validated['asset_tag'])) {
            $nextId = (ItAsset::max('id') ?? 0) + 1;
            $validated['asset_tag'] = 'AST-IT-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
        }

        if ($validated['status'] === 'in_use' && ! empty($validated['current_user_name'])) {
            $validated['issued_at'] = now();
        }

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('assets', 'public');
        }
        unset($validated['image']);

        $validated['created_by'] = auth()->id();

        $asset = ItAsset::create($validated);

        // Record initial Purchase Inward Log
        ItAssetLog::create([
            'it_asset_id' => $asset->id,
            'action_type' => 'purchase_in',
            'action_date' => $validated['purchase_date'] ?? now()->toDateString(),
            'location' => $validated['current_location'] ?? 'Store Receiving Bay',
            'condition_at_time' => $validated['condition'],
            'cost' => $validated['purchase_cost'] ?? 0,
            'notes' => 'New device inward recorded into factory inventory.',
            'performed_by' => auth()->id(),
        ]);

        if ($asset->status === 'in_use') {
            ItAssetLog::create([
                'it_asset_id' => $asset->id,
                'action_type' => 'issue',
                'action_date' => now()->toDateString(),
                'assigned_to' => $asset->current_user_name,
                'department' => $asset->current_department,
                'location' => $asset->current_location,
                'condition_at_time' => $asset->condition,
                'notes' => "Issued for active work in {$asset->current_department}.",
                'performed_by' => auth()->id(),
            ]);
        }

        return redirect()->back()->with('success', "Device '{$asset->name}' ({$asset->asset_tag}) registered into store.");
    }

    public function update(Request $request, ItAsset $itAsset)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'warranty_expiry' => ['nullable', 'date'],
            'condition' => ['required', 'in:new,good,fair,damaged'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            if ($itAsset->image_path) {
                Storage::disk('public')->delete($itAsset->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('assets', 'public');
        }
        unset($validated['image']);

        $itAsset->update($validated);

        return redirect()->back()->with('success', "Device '{$itAsset->name}' details updated.");
    }

    public function issue(Request $request, ItAsset $itAsset)
    {
        $validated = $request->validate([
            'current_user_name' => ['required', 'string', 'max:150'],
            'current_department' => ['required', 'string', 'max:100'],
            'current_location' => ['nullable', 'string', 'max:150'],
            'action_date' => ['required', 'date'],
            'condition' => ['required', 'in:new,good,fair'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $itAsset->update([
            'status' => 'in_use',
            'current_user_name' => $validated['current_user_name'],
            'current_department' => $validated['current_department'],
            'current_location' => $validated['current_location'] ?? null,
            'condition' => $validated['condition'],
            'issued_at' => $validated['action_date'] . ' ' . now()->format('H:i:s'),
        ]);

        ItAssetLog::create([
            'it_asset_id' => $itAsset->id,
            'action_type' => 'issue',
            'action_date' => $validated['action_date'],
            'assigned_to' => $validated['current_user_name'],
            'department' => $validated['current_department'],
            'location' => $validated['current_location'] ?? null,
            'condition_at_time' => $validated['condition'],
            'notes' => $validated['notes'] ?? "Issued to {$validated['current_user_name']} ({$validated['current_department']}).",
            'performed_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', "Device '{$itAsset->name}' issued to {$validated['current_user_name']}.");
    }

    public function returnToStore(Request $request, ItAsset $itAsset)
    {
        $validated = $request->validate([
            'action_date' => ['required', 'date'],
            'condition' => ['required', 'in:new,good,fair,damaged'],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $prevUser = $itAsset->current_user_name;
        $prevDept = $itAsset->current_department;

        $itAsset->update([
            'status' => 'in_store',
            'condition' => $validated['condition'],
            'current_user_name' => null,
            'current_department' => null,
            'current_location' => $validated['location'] ?? 'Factory Store Shelf',
            'issued_at' => null,
        ]);

        ItAssetLog::create([
            'it_asset_id' => $itAsset->id,
            'action_type' => 'return',
            'action_date' => $validated['action_date'],
            'assigned_to' => $prevUser,
            'department' => $prevDept,
            'location' => $validated['location'] ?? 'Factory Store',
            'condition_at_time' => $validated['condition'],
            'notes' => $validated['notes'] ?? "Returned from {$prevUser} ({$prevDept}) to Store.",
            'performed_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', "Device '{$itAsset->name}' returned to store inventory.");
    }

    public function sendToRepair(Request $request, ItAsset $itAsset)
    {
        $validated = $request->validate([
            'action_date' => ['required', 'date'],
            'repair_center' => ['nullable', 'string', 'max:150'],
            'issue_description' => ['required', 'string', 'max:500'],
            'cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $itAsset->update([
            'status' => 'under_repair',
            'condition' => 'damaged',
            'current_location' => $validated['repair_center'] ?? 'External Service Center',
        ]);

        ItAssetLog::create([
            'it_asset_id' => $itAsset->id,
            'action_type' => 'repair_send',
            'action_date' => $validated['action_date'],
            'location' => $validated['repair_center'] ?? 'External Service Center',
            'condition_at_time' => 'damaged',
            'cost' => $validated['cost'] ?? 0,
            'notes' => $validated['issue_description'],
            'performed_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', "Device '{$itAsset->name}' marked as UNDER REPAIR.");
    }

    public function returnFromRepair(Request $request, ItAsset $itAsset)
    {
        $validated = $request->validate([
            'action_date' => ['required', 'date'],
            'condition' => ['required', 'in:new,good,fair'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'return_to' => ['required', 'in:in_store,in_use'],
        ]);

        $newStatus = $validated['return_to'];

        $itAsset->update([
            'status' => $newStatus,
            'condition' => $validated['condition'],
            'current_location' => $newStatus === 'in_store' ? 'Factory Store Shelf' : $itAsset->current_location,
        ]);

        ItAssetLog::create([
            'it_asset_id' => $itAsset->id,
            'action_type' => 'repair_return',
            'action_date' => $validated['action_date'],
            'location' => $itAsset->current_location,
            'condition_at_time' => $validated['condition'],
            'cost' => $validated['cost'] ?? 0,
            'notes' => $validated['notes'] ?? 'Servicing completed and restored to usable state.',
            'performed_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', "Device '{$itAsset->name}' returned from repair and marked as " . strtoupper($newStatus) . ".");
    }
}
