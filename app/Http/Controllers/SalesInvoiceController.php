<?php

namespace App\Http\Controllers;

use App\Actions\Logistics\PostInvoiceAction;
use App\Models\DeliveryChallan;
use App\Models\JournalEntry;
use App\Models\SalesInvoice;
use App\Services\ExchangeRateService;
use App\Services\ModulePostingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalesInvoiceController extends Controller
{
    public function index(Request $request, ExchangeRateService $fx): Response
    {
        $status = (string) $request->query('status', '');
        $search = (string) $request->query('search', '');
        $fromDate = (string) $request->query('from_date', '');
        $toDate = (string) $request->query('to_date', '');

        $query = SalesInvoice::query()
            ->with(['customer:id,company_name,buyer_code', 'salesOrder:id,order_number'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('company_name', 'like', "%{$search}%")->orWhere('buyer_code', 'like', "%{$search}%"))
                    ->orWhereHas('salesOrder', fn ($so) => $so->where('order_number', 'like', "%{$search}%"));
            }))
            ->when($fromDate !== '', fn ($q) => $q->whereDate('invoice_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('invoice_date', '<=', $toDate));

        return Inertia::render('Accounts/Invoices/Index', [
            'invoices' => $query->latest('invoice_date')->latest('id')->paginate(15)->withQueryString(),
            'filters' => [
                'status' => $status,
                'search' => $search,
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
            'statuses' => ['draft', 'posted', 'partially_paid', 'paid', 'cancelled'],
            'baseCurrency' => $fx->baseCode(),
            'totals' => [
                'outstanding' => (float) SalesInvoice::query()->whereNotIn('status', ['paid', 'cancelled', 'draft'])->sum('outstanding_amount'),
                'overdue' => (float) SalesInvoice::query()->whereNotIn('status', ['paid', 'cancelled', 'draft'])->where('due_date', '<', now()->toDateString())->sum('outstanding_amount'),
                'paid' => (float) SalesInvoice::query()->where('status', '!=', 'cancelled')->sum('paid_amount'),
            ],
        ]);
    }

    public function storeFromChallan(Request $request, DeliveryChallan $challan, PostInvoiceAction $action)
    {
        if ($challan->invoices()->exists()) {
            return back()->with('error', 'An invoice already exists for this challan.');
        }

        $data = $request->validate([
            'invoice_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_vat_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $invoice = $action->execute($challan, $data, $request->user());

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Commercial invoice '.$invoice->invoice_number.' posted.');
    }

    public function show(SalesInvoice $invoice, ExchangeRateService $fx): Response
    {
        $invoice->load([
            'customer',
            'salesOrder',
            'challan',
            'items.salesOrderItem',
            'allocations.payment',
        ]);

        $journal = JournalEntry::query()
            ->where('reference_type', SalesInvoice::class)
            ->where('reference_id', $invoice->id)
            ->with('lines.account:id,code,name')
            ->first();

        return Inertia::render('Accounts/Invoices/Show', [
            'invoice' => $invoice,
            'journal' => $journal,
            'baseCurrency' => $fx->baseCode(),
        ]);
    }

    public function print(SalesInvoice $invoice): Response
    {
        $invoice->load(['customer', 'salesOrder', 'challan', 'items.salesOrderItem']);

        return Inertia::render('Accounts/Invoices/Print', [
            'invoice' => $invoice,
        ]);
    }

    public function cancel(SalesInvoice $invoice, ModulePostingService $posting)
    {
        if ((float) $invoice->paid_amount > 0) {
            return back()->with('error', 'Cannot cancel an invoice with allocated payments.');
        }

        $invoice->update(['status' => 'cancelled']);
        $posting->voidFor(SalesInvoice::class, $invoice->id, 'Invoice '.$invoice->invoice_number.' cancelled', request()->user());

        return back()->with('success', 'Invoice cancelled.');
    }
}
