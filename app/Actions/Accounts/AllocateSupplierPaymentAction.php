<?php

namespace App\Actions\Accounts;

use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use App\Models\User;
use App\Services\DocumentNumberService;
use App\Services\ModulePostingService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AllocateSupplierPaymentAction
{
    public function __construct(
        private DocumentNumberService $numbers,
        private ModulePostingService $posting,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Supplier $supplier, array $data, ?User $user = null): SupplierPayment
    {
        return DB::transaction(function () use ($supplier, $data, $user) {
            $amount = (float) $data['amount'];

            if ($amount <= 0) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }

            $payment = SupplierPayment::create([
                'payment_number' => $this->numbers->forSupplierPayment(),
                'supplier_id' => $supplier->id,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'currency' => $data['currency'] ?? 'BDT',
                'exchange_rate' => $data['exchange_rate'] ?? 1.0,
                'method' => $data['method'] ?? 'bank_transfer',
                'bank_account_id' => $data['bank_account_id'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user?->id ?? auth()->id(),
            ]);

            $remaining = $amount;
            $billIds = $data['bill_ids'] ?? [];

            $query = SupplierBill::query()
                ->where('supplier_id', $supplier->id)
                ->whereNotIn('status', ['paid', 'void', 'draft'])
                ->where('outstanding_amount', '>', 0);

            if (! empty($billIds)) {
                $query->whereIn('id', $billIds);
            }

            $bills = $query->orderBy('due_date')->orderBy('id')->get();

            foreach ($bills as $bill) {
                if ($remaining <= 0) {
                    break;
                }

                $outstanding = (float) $bill->outstanding_amount;
                $allocated = min($remaining, $outstanding);

                SupplierPaymentAllocation::create([
                    'supplier_payment_id' => $payment->id,
                    'supplier_bill_id' => $bill->id,
                    'amount_allocated' => round($allocated, 2),
                ]);

                $bill->recalculate();
                $remaining = round($remaining - $allocated, 2);
            }

            $this->posting->postSupplierPayment($payment, $user);

            return $payment->fresh(['allocations.bill']);
        });
    }
}
