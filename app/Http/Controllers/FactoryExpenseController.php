<?php

namespace App\Http\Controllers;

use App\Models\FactoryExpense;
use App\Services\DocumentNumberService;
use App\Services\ModulePostingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FactoryExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $category = $request->input('category');
        $paymentMethod = $request->input('payment_method');
        $search = $request->input('search');

        $query = FactoryExpense::query()
            ->with(['createdBy:id,name', 'approvedBy:id,name'])
            ->forDateRange($startDate, $endDate);

        if ($category) {
            $query->where('category', $category);
        }

        if ($paymentMethod) {
            $query->where('payment_method', $paymentMethod);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('vendor_recipient', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        // Summary metrics for current date range
        $rangeQuery = FactoryExpense::query()->forDateRange($startDate, $endDate);
        $totalAmount = (float) $rangeQuery->sum('amount');

        $energyAmount = (float) (clone $rangeQuery)
            ->whereIn('category', ['electricity', 'generator_fuel', 'gas_utility'])
            ->sum('amount');

        $laborAmount = (float) (clone $rangeQuery)
            ->whereIn('category', ['labor_wages', 'overtime'])
            ->sum('amount');

        $facilityAmount = (float) (clone $rangeQuery)
            ->whereIn('category', ['rent', 'repair_maintenance'])
            ->sum('amount');

        $adminLogisticsAmount = (float) (clone $rangeQuery)
            ->whereIn('category', ['transport_logistics', 'canteen_refreshment', 'general_admin', 'other'])
            ->sum('amount');

        // Category breakdown
        $categoryBreakdown = [];
        $categorySums = (clone $rangeQuery)
            ->selectRaw('category, sum(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        foreach (FactoryExpense::CATEGORIES as $key => $meta) {
            $amt = (float) ($categorySums[$key] ?? 0);
            if ($amt > 0 || ! $category) {
                $categoryBreakdown[] = [
                    'key' => $key,
                    'label' => $meta['label'],
                    'group' => $meta['group'],
                    'color' => $meta['color'],
                    'amount' => $amt,
                    'percentage' => $totalAmount > 0 ? round(($amt / $totalAmount) * 100, 1) : 0,
                ];
            }
        }

        usort($categoryBreakdown, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        $expenses = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('Accounts/Expenses/Index', [
            'expenses' => $expenses,
            'metrics' => [
                'total_amount' => $totalAmount,
                'energy_amount' => $energyAmount,
                'labor_amount' => $laborAmount,
                'facility_amount' => $facilityAmount,
                'admin_logistics_amount' => $adminLogisticsAmount,
            ],
            'categoryBreakdown' => $categoryBreakdown,
            'categories' => FactoryExpense::CATEGORIES,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'category' => $category,
                'payment_method' => $paymentMethod,
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request, DocumentNumberService $numbers, ModulePostingService $posting): RedirectResponse
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'string', 'in:'.implode(',', array_keys(FactoryExpense::CATEGORIES))],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,cheque,mobile_banking'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'vendor_recipient' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'in:draft,approved,paid'],
        ]);

        $user = $request->user();
        $isApprover = $user && $user->hasAnyRole(['Admin', 'Managing Director', 'Chief Accountant']);

        $data['voucher_number'] = $numbers->forFactoryExpense();
        $data['created_by'] = $user?->id;
        $data['status'] = $data['status'] ?? 'paid';
        if ($isApprover) {
            $data['approved_by'] = $user->id;
        }

        $expense = FactoryExpense::create($data);
        $posting->postFactoryExpense($expense, $user);

        return redirect()->back()->with('success', 'Factory expense voucher '.$data['voucher_number'].' logged successfully.');
    }

    public function update(Request $request, FactoryExpense $expense, ModulePostingService $posting): RedirectResponse
    {
        if ($expense->is_locked) {
            return redirect()->back()->with('error', 'This expense voucher is locked by monthly closing and cannot be edited.');
        }

        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'string', 'in:'.implode(',', array_keys(FactoryExpense::CATEGORIES))],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,cheque,mobile_banking'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'vendor_recipient' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'in:draft,approved,paid'],
        ]);

        $expense->update($data);

        $posting->voidFor(FactoryExpense::class, $expense->id, 'Expense voucher updated', $request->user());
        $posting->postFactoryExpense($expense->fresh(), $request->user());

        return redirect()->back()->with('success', 'Factory expense voucher '.$expense->voucher_number.' updated successfully.');
    }

    public function destroy(Request $request, FactoryExpense $expense, ModulePostingService $posting): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasAnyRole(['Admin', 'Managing Director', 'Chief Accountant'])) {
            abort(403, 'Unauthorized to delete expense vouchers.');
        }

        if ($expense->is_locked) {
            return redirect()->back()->with('error', 'This expense voucher is locked and cannot be deleted.');
        }

        $voucherNo = $expense->voucher_number;
        $posting->voidFor(FactoryExpense::class, $expense->id, 'Expense voucher deleted', $user);
        $expense->delete();

        return redirect()->back()->with('success', "Expense voucher {$voucherNo} deleted successfully.");
    }

    public function printMonthly(Request $request): Response
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $expenses = FactoryExpense::query()
            ->with(['createdBy:id,name', 'approvedBy:id,name'])
            ->forDateRange($startDate, $endDate)
            ->orderBy('expense_date')
            ->get();

        $total = (float) $expenses->sum('amount');

        $byCategory = [];
        foreach ($expenses->groupBy('category') as $cat => $group) {
            $catAmount = (float) $group->sum('amount');
            $byCategory[] = [
                'category' => $cat,
                'label' => FactoryExpense::CATEGORIES[$cat]['label'] ?? $cat,
                'amount' => $catAmount,
                'count' => $group->count(),
                'percentage' => $total > 0 ? round(($catAmount / $total) * 100, 1) : 0,
            ];
        }

        return Inertia::render('Accounts/Expenses/Print', [
            'expenses' => $expenses,
            'summary' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_amount' => $total,
                'total_count' => $expenses->count(),
                'by_category' => $byCategory,
            ],
        ]);
    }
}
