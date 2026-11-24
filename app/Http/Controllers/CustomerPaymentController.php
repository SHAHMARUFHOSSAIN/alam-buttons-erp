<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\AllocatePaymentAction;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\SalesInvoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerPaymentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Accounts/Payments/Index', [
            'payments' => CustomerPayment::query()
                ->with(['customer:id,company_name', 'allocations.invoice:id,invoice_number'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Accounts/Payments/Form', [
            'customers' => Customer::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'buyer_code', 'currency']),
            'openInvoices' => SalesInvoice::query()
                ->whereNotIn('status', ['paid', 'cancelled', 'draft'])
                ->where('outstanding_amount', '>', 0)
                ->orderBy('due_date')
                ->get(['id', 'invoice_number', 'customer_id', 'due_date', 'total_amount', 'outstanding_amount']),
        ]);
    }

    public function store(Request $request, AllocatePaymentAction $action)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'max:10'],
            'method' => ['required', 'in:cash,bank_transfer,cheque,lc,other'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'invoice_ids' => ['nullable', 'array'],
            'invoice_ids.*' => ['exists:sales_invoices,id'],
        ]);

        $customer = Customer::query()->findOrFail($data['customer_id']);
        $payment = $action->execute($customer, $data, $request->user());

        return redirect()->route('payments.index')
            ->with('success', 'Payment '.$payment->payment_number.' recorded and allocated.');
    }
}
