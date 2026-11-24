<?php

namespace App\Services;

use App\Models\AccountsClearance;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\SalesInvoice;
use App\Models\User;
use Illuminate\Support\Carbon;

class AccountsClearanceService
{
    public function __construct(private DocumentNumberService $numbers)
    {
    }

    public function evaluate(SalesOrder $order, ?User $evaluatedBy = null): AccountsClearance
    {
        $order->loadMissing('customer');

        /** @var Customer $customer */
        $customer = $order->customer;

        $totalDue = (float) SalesInvoice::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['paid', 'cancelled', 'draft'])
            ->sum('outstanding_amount');

        $oldestUnpaidAge = $this->oldestOverdueDays($customer->id);

        $orderAmount = (float) $order->total_amount;
        $creditLimit = (float) $customer->credit_limit;
        $graceDays = (int) $customer->grace_period_days;
        $terms = mb_strtolower((string) $order->payment_terms);

        $isAdvance = str_contains($terms, 'advance')
            || str_contains($terms, 'cod')
            || str_contains($terms, 'cash on delivery')
            || str_contains($terms, 'cash');

        $status = 'approved';
        $blockReason = null;
        $advanceOutstanding = 0.0;

        if ($isAdvance) {
            $advanceOutstanding = $totalDue;
            if ($totalDue > 0) {
                $status = 'blocked';
                $blockReason = 'Advance payment not cleared. Outstanding: '.number_format($totalDue, 2);
            }
        } elseif ($creditLimit > 0 && ($totalDue + $orderAmount) > $creditLimit) {
            $status = 'blocked';
            $blockReason = 'Credit Limit Exceeded. Limit: '.number_format($creditLimit, 2)
                .', Due: '.number_format($totalDue, 2)
                .', Order: '.number_format($orderAmount, 2);
        } elseif ($creditLimit <= 0 && $orderAmount > 0) {
            $status = 'blocked';
            $blockReason = 'No credit limit configured for customer.';
        } elseif ($oldestUnpaidAge > $graceDays) {
            $status = 'blocked';
            $blockReason = 'Overdue invoices past grace period. Oldest unpaid invoice: '
                .$oldestUnpaidAge.' days (grace: '.$graceDays.' days).';
        }

        $clearance = AccountsClearance::create([
            'clearance_number' => $this->numbers->forClearance(),
            'sales_order_id' => $order->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'block_reason' => $blockReason,
            'evaluated_by' => $evaluatedBy?->id ?? auth()->id(),
            'order_amount' => $orderAmount,
            'customer_total_due' => $totalDue,
            'customer_outstanding_advance' => $advanceOutstanding,
            'oldest_unpaid_age_days' => $oldestUnpaidAge,
            'cleared_at' => $status === 'approved' ? now() : null,
        ]);

        return $clearance;
    }

    public function override(AccountsClearance $clearance, User $manager, string $reason): AccountsClearance
    {
        $clearance->update([
            'status' => 'overridden',
            'override_reason' => $reason,
            'overridden_by' => $manager->id,
            'cleared_at' => now(),
        ]);

        return $clearance->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(SalesOrder $order): array
    {
        $order->loadMissing('customer');
        $customer = $order->customer;

        $totalDue = (float) SalesInvoice::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['paid', 'cancelled', 'draft'])
            ->sum('outstanding_amount');

        $oldestUnpaidAge = $this->oldestOverdueDays($customer->id);

        return [
            'order_amount' => (float) $order->total_amount,
            'customer_total_due' => $totalDue,
            'credit_limit' => (float) $customer->credit_limit,
            'credit_days' => $customer->credit_days,
            'grace_period_days' => $customer->grace_period_days,
            'oldest_unpaid_age_days' => $oldestUnpaidAge,
            'payment_terms' => $order->payment_terms,
            'projected_exposure' => $totalDue + (float) $order->total_amount,
        ];
    }

    private function oldestOverdueDays(int $customerId): int
    {
        $oldestDue = SalesInvoice::query()
            ->where('customer_id', $customerId)
            ->whereNotIn('status', ['paid', 'cancelled', 'draft'])
            ->where('outstanding_amount', '>', 0)
            ->where('due_date', '<', now()->toDateString())
            ->min('due_date');

        if (! $oldestDue) {
            return 0;
        }

        return (int) Carbon::parse($oldestDue)->startOfDay()->diffInDays(now()->startOfDay());
    }
}
