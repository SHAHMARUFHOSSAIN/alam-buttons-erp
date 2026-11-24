<?php

namespace App\Http\Controllers;

use App\Models\AccountsClearance;
use App\Models\SalesOrder;
use App\Services\AccountsClearanceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountsClearanceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Accounts/Clearances/Index', [
            'clearances' => AccountsClearance::query()
                ->with(['salesOrder:id,order_number,total_amount,payment_terms', 'customer:id,company_name,buyer_code', 'evaluatedBy:id,name', 'overriddenBy:id,name'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function evaluate(Request $request, SalesOrder $salesOrder, AccountsClearanceService $service)
    {
        $clearance = $service->evaluate($salesOrder, $request->user());

        return redirect()->route('sales-orders.show', $salesOrder)
            ->with($clearance->status === 'approved' ? 'success' : 'error', 'Accounts clearance: '.strtoupper($clearance->status).($clearance->block_reason ? ' — '.$clearance->block_reason : ''));
    }

    public function override(Request $request, AccountsClearance $clearance, AccountsClearanceService $service)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['Admin', 'Managing Director', 'Chief Accountant'])) {
            abort(403, 'Only Managing Director or Chief Accountant can override a blocked clearance.');
        }

        $data = $request->validate([
            'override_reason' => ['required', 'string', 'min:10'],
        ]);

        $service->override($clearance, $user, $data['override_reason']);

        return back()->with('success', 'Clearance overridden with signed reason.');
    }
}
