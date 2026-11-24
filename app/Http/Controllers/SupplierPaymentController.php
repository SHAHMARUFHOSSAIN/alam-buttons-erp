<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\AllocateSupplierPaymentAction;
use App\Models\BankAccount;
use App\Models\Currency;
use App\Models\JournalEntry;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Services\ExchangeRateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupplierPaymentController extends Controller
{
    public function index(Request $request, ExchangeRateService $fx): Response
    {
        $search = $request->input('search');
        $supplierId = $request->input('supplier_id');
        $method = $request->input('method');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = SupplierPayment::query()
            ->with([
                'supplier:id,company_name,code',
                'bankAccount:id,name,bank_name,account_number',
                'allocations.bill:id,bill_number,total_amount',
                'createdBy:id,name',
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('company_name', 'like', "%{$search}%"));
            });
        }

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        if ($method) {
            $query->where('method', $method);
        }

        if ($fromDate) {
            $query->whereDate('payment_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('payment_date', '<=', $toDate);
        }

        $totalPaid = (float) SupplierPayment::query()->sum('amount');

        $payments = $query->orderByDesc('payment_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return Inertia::render('Accounts/SupplierPayments/Index', [
            'payments' => $payments,
            'totalPaid' => round($totalPaid, 2),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'code']),
            'baseCurrency' => $fx->baseCode(),
            'filters' => [
                'search' => $search,
                'supplier_id' => $supplierId,
                'method' => $method,
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
        ]);
    }

    public function create(Request $request, ExchangeRateService $fx): Response
    {
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'code']);
        $bankAccounts = BankAccount::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'bank_name', 'account_number', 'currency_code']);
        $currencies = Currency::query()->where('is_active', true)->orderBy('code')->get(['code', 'name', 'symbol', 'is_base']);

        $openBills = SupplierBill::query()
            ->whereNotIn('status', ['paid', 'void', 'draft'])
            ->where('outstanding_amount', '>', 0)
            ->orderBy('due_date')
            ->get(['id', 'bill_number', 'supplier_id', 'due_date', 'total_amount', 'outstanding_amount', 'currency']);

        return Inertia::render('Accounts/SupplierPayments/Form', [
            'suppliers' => $suppliers,
            'bankAccounts' => $bankAccounts,
            'currencies' => $currencies,
            'openBills' => $openBills,
            'baseCurrency' => $fx->baseCode(),
            'defaultDate' => now()->toDateString(),
            'preselectedSupplierId' => $request->integer('supplier_id') ?: null,
        ]);
    }

    public function store(Request $request, AllocateSupplierPaymentAction $action): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'max:10'],
            'method' => ['required', 'in:bank_transfer,cheque,cash,mobile_banking,other'],
            'bank_account_id' => ['nullable', 'exists:bank_accounts,id'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'bill_ids' => ['nullable', 'array'],
            'bill_ids.*' => ['exists:supplier_bills,id'],
        ]);

        $supplier = Supplier::query()->findOrFail($data['supplier_id']);
        $payment = $action->execute($supplier, $data, $request->user());

        return redirect()->route('supplier-payments.index')
            ->with('success', 'Supplier payment '.$payment->payment_number.' recorded, allocated, and posted to General Ledger.');
    }

    public function show(SupplierPayment $supplierPayment, ExchangeRateService $fx): Response
    {
        $supplierPayment->load([
            'supplier',
            'bankAccount',
            'allocations.bill',
            'createdBy:id,name',
        ]);

        $journal = JournalEntry::query()
            ->where('reference_type', SupplierPayment::class)
            ->where('reference_id', $supplierPayment->id)
            ->with('lines.account:id,code,name')
            ->first();

        return Inertia::render('Accounts/SupplierPayments/Show', [
            'payment' => $supplierPayment,
            'journal' => $journal,
            'baseCurrency' => $fx->baseCode(),
        ]);
    }
}
