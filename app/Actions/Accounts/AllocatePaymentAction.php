<?php

namespace App\Actions\Accounts;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\CustomerPaymentAllocation;
use App\Models\SalesInvoice;
use App\Models\User;
use App\Services\DocumentNumberService;
use App\Services\ModulePostingService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AllocatePaymentAction
{
    public function __construct(
        private DocumentNumberService $numbers,
        private ModulePostingService $posting,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Customer $customer, array $data, ?User $user = null): CustomerPayment
    {
        return DB::transaction(function () use ($customer, $data, $user) {
            $amount = (float) $data['amount'];

            if ($amount <= 0) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }

            $payment = CustomerPayment::create([
                'payment_number' => $this->numbers->forPayment(),
                'customer_id' => $customer->id,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'currency' => $data['currency'] ?? $customer->currency,
                'method' => $data['method'] ?? 'bank_transfer',
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user?->id ?? auth()->id(),
            ]);

            $remaining = $amount;
            $invoiceIds = $data['invoice_ids'] ?? [];

            $query = SalesInvoice::query()
                ->where('customer_id', $customer->id)
                ->whereNotIn('status', ['paid', 'cancelled', 'draft'])
                ->where('outstanding_amount', '>', 0);

            if (! empty($invoiceIds)) {
                $query->whereIn('id', $invoiceIds);
            }

            $invoices = $query->orderBy('due_date')->orderBy('id')->get();

            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }

                $outstanding = (float) $invoice->outstanding_amount;
                $allocated = min($remaining, $outstanding);

                CustomerPaymentAllocation::create([
                    'customer_payment_id' => $payment->id,
                    'sales_invoice_id' => $invoice->id,
                    'amount_allocated' => round($allocated, 2),
                ]);

                $invoice->recalculate();
                $remaining = round($remaining - $allocated, 2);
            }

            $this->posting->postCustomerPayment($payment, $user);

            return $payment->fresh(['allocations.invoice']);
        });
    }
}
