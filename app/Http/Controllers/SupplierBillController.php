<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Currency;
use App\Models\JournalEntry;
use App\Models\Material;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierBillItem;
use App\Services\DocumentNumberService;
use App\Services\ExchangeRateService;
use App\Services\ModulePostingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SupplierBillController extends Controller
{
    public function index(Request $request, ExchangeRateService $fx): Response
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $category = $request->input('category');
        $supplierId = $request->input('supplier_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = SupplierBill::query()
            ->with(['supplier:id,company_name,code', 'createdBy:id,name']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                    ->orWhere('supplier_invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('company_name', 'like', "%{$search}%"));
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($category) {
            $query->where('category', $category);
        }

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        if ($fromDate) {
            $query->whereDate('bill_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('bill_date', '<=', $toDate);
        }

        $allQuery = SupplierBill::query();
        $totalBilled = (float) (clone $allQuery)->whereNotIn('status', ['draft', 'void'])->sum('total_amount');
        $totalPaid = (float) (clone $allQuery)->whereNotIn('status', ['draft', 'void'])->sum('paid_amount');
        $totalOutstanding = (float) (clone $allQuery)->whereNotIn('status', ['draft', 'void'])->sum('outstanding_amount');
        $today = Carbon::today()->toDateString();
        $overdueCount = (clone $allQuery)->whereNotIn('status', ['paid', 'draft', 'void'])->where('due_date', '<', $today)->count();

        $bills = $query->orderByDesc('bill_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return Inertia::render('Accounts/Bills/Index', [
            'bills' => $bills,
            'metrics' => [
                'total_billed' => round($totalBilled, 2),
                'total_paid' => round($totalPaid, 2),
                'total_outstanding' => round($totalOutstanding, 2),
                'overdue_count' => $overdueCount,
            ],
            'categories' => SupplierBill::CATEGORIES,
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'code']),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'category' => $category,
                'supplier_id' => $supplierId,
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
            'baseCurrency' => $fx->baseCode(),
        ]);
    }

    public function create(ExchangeRateService $fx): Response
    {
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'code', 'payment_terms']);
        $materials = Material::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'uom', 'standard_cost']);

        $accounts = Account::query()
            ->where('is_group', false)
            ->where('is_active', true)
            ->whereIn('type', ['asset', 'expense'])
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type', 'subtype']);

        $currencies = Currency::query()->where('is_active', true)->orderBy('code')->get(['code', 'name', 'symbol', 'is_base']);

        return Inertia::render('Accounts/Bills/Form', [
            'suppliers' => $suppliers,
            'materials' => $materials,
            'accounts' => $accounts,
            'currencies' => $currencies,
            'categories' => SupplierBill::CATEGORIES,
            'baseCurrency' => $fx->baseCode(),
            'defaultDate' => now()->toDateString(),
            'defaultDueDate' => now()->addDays(30)->toDateString(),
        ]);
    }

    public function store(
        Request $request,
        DocumentNumberService $numbers,
        ModulePostingService $posting,
        ExchangeRateService $fx
    ): RedirectResponse {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'bill_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:bill_date'],
            'supplier_invoice_no' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:50'],
            'currency' => ['required', 'string', 'max:10'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['nullable', 'exists:materials,id'],
            'items.*.account_id' => ['nullable', 'exists:accounts,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $currencyCode = strtoupper($data['currency']);
        $rate = $currencyCode === $fx->baseCode() ? 1.0 : (float) $fx->rateFor($currencyCode, $data['bill_date']);

        $bill = DB::transaction(function () use ($data, $numbers, $currencyCode, $rate, $request) {
            $subtotal = 0.0;
            $itemsData = [];

            foreach ($data['items'] as $item) {
                $qty = (float) $item['quantity'];
                $price = (float) $item['unit_price'];
                $lineTotal = round($qty * $price, 2);
                $subtotal += $lineTotal;

                $itemsData[] = [
                    'material_id' => $item['material_id'] ?? null,
                    'account_id' => $item['account_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $qty,
                    'unit' => $item['unit'],
                    'unit_price' => $price,
                    'line_total' => $lineTotal,
                ];
            }

            $tax = (float) ($data['tax_amount'] ?? 0);
            $discount = (float) ($data['discount_amount'] ?? 0);
            $total = max(0, round($subtotal + $tax - $discount, 2));

            $bill = SupplierBill::create([
                'bill_number' => $numbers->forSupplierBill(),
                'supplier_id' => $data['supplier_id'],
                'bill_date' => $data['bill_date'],
                'due_date' => $data['due_date'],
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'category' => $data['category'],
                'currency' => $currencyCode,
                'exchange_rate' => $rate,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($tax, 2),
                'discount_amount' => round($discount, 2),
                'total_amount' => $total,
                'paid_amount' => 0,
                'outstanding_amount' => $total,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => $request->user()?->id,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($itemsData as $row) {
                $row['supplier_bill_id'] = $bill->id;
                SupplierBillItem::create($row);
            }

            return $bill;
        });

        $posting->postSupplierBill($bill, $request->user());

        return redirect()->route('supplier-bills.show', $bill->id)
            ->with('success', 'Supplier bill '.$bill->bill_number.' saved and posted to General Ledger.');
    }

    public function show(SupplierBill $supplierBill, ExchangeRateService $fx): Response
    {
        $supplierBill->load([
            'supplier',
            'items.material:id,code,name,uom',
            'items.account:id,code,name',
            'allocations.payment:id,payment_number,payment_date,amount,method',
            'createdBy:id,name',
            'postedBy:id,name',
        ]);

        $journal = JournalEntry::query()
            ->where('reference_type', SupplierBill::class)
            ->where('reference_id', $supplierBill->id)
            ->with('lines.account:id,code,name')
            ->first();

        return Inertia::render('Accounts/Bills/Show', [
            'bill' => $supplierBill,
            'journal' => $journal,
            'baseCurrency' => $fx->baseCode(),
        ]);
    }

    public function destroy(Request $request, SupplierBill $supplierBill, ModulePostingService $posting): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasAnyRole(['Admin', 'Managing Director', 'Chief Accountant'])) {
            abort(403, 'Unauthorized to delete supplier bills.');
        }

        if ((float) $supplierBill->paid_amount > 0) {
            return redirect()->back()->with('error', 'Cannot delete bill that has payments allocated to it.');
        }

        $billNo = $supplierBill->bill_number;
        $posting->voidFor(SupplierBill::class, $supplierBill->id, 'Bill deleted', $user);
        $supplierBill->delete();

        return redirect()->route('supplier-bills.index')
            ->with('success', "Supplier bill {$billNo} deleted and reversed from General Ledger.");
    }
}
