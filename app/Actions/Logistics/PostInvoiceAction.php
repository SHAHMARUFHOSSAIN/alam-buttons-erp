<?php

namespace App\Actions\Logistics;

use App\Models\DeliveryChallan;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\User;
use App\Services\DocumentNumberService;
use App\Services\ModulePostingService;
use Illuminate\Support\Facades\DB;

class PostInvoiceAction
{
    public function __construct(
        private DocumentNumberService $numbers,
        private ModulePostingService $posting,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(DeliveryChallan $challan, array $data = [], ?User $user = null): SalesInvoice
    {
        return DB::transaction(function () use ($challan, $data, $user) {
            $challan->loadMissing('items.salesOrderItem', 'salesOrder', 'customer');

            $subtotal = (float) $challan->items->sum('line_total');
            $discount = (float) ($data['discount_amount'] ?? 0);
            $tax = (float) ($data['tax_vat_amount'] ?? 0);
            $total = max(0, round($subtotal - $discount + $tax, 2));
            $invoiceDate = $data['invoice_date'] ?? now()->toDateString();
            $dueDate = $data['due_date'] ?? now()->addDays((int) ($challan->customer?->credit_days ?? 30))->toDateString();

            $invoice = SalesInvoice::create([
                'invoice_number' => $this->numbers->forInvoice(),
                'sales_order_id' => $challan->sales_order_id,
                'customer_id' => $challan->customer_id,
                'delivery_challan_id' => $challan->id,
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'currency' => $data['currency'] ?? ($challan->salesOrder?->currency ?? 'USD'),
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $discount,
                'tax_vat_amount' => $tax,
                'total_amount' => $total,
                'paid_amount' => 0,
                'outstanding_amount' => $total,
                'status' => 'posted',
                'posted_at' => now(),
                'created_by' => $user?->id ?? auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($challan->items as $line) {
                SalesInvoiceItem::create([
                    'sales_invoice_id' => $invoice->id,
                    'sales_order_item_id' => $line->sales_order_item_id,
                    'description' => $line->salesOrderItem?->button_style_code.' / '
                        .$line->salesOrderItem?->color_code.' / '
                        .$line->salesOrderItem?->ligne.'L',
                    'quantity_gg' => $line->quantity_gg,
                    'unit_price_per_gg' => $line->unit_price_per_gg,
                    'line_total' => $line->line_total,
                ]);
            }

            $this->posting->postSalesInvoice($invoice, $user);

            return $invoice->fresh(['items']);
        });
    }
}
