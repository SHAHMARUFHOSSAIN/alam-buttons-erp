<?php

namespace App\Actions\Commercial;

use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SampleRequest;
use App\Models\User;
use App\Services\ButtonUnits;
use App\Services\DocumentNumberService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CreateSalesOrderAction
{
    public function __construct(private DocumentNumberService $numbers)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public function execute(array $data, array $items, ?User $user = null): SalesOrder
    {
        return DB::transaction(function () use ($data, $items, $user) {
            $order = SalesOrder::create([
                'order_number' => $data['order_number'] ?? $this->numbers->forSalesOrder(),
                'customer_id' => $data['customer_id'],
                'customer_po_number' => $data['customer_po_number'] ?? null,
                'order_date' => $data['order_date'],
                'delivery_due_date' => $data['delivery_due_date'],
                'payment_terms' => $data['payment_terms'] ?? 'Net 30 Days',
                'status' => $data['status'] ?? 'draft',
                'currency' => $data['currency'] ?? 'USD',
                'discount_amount' => $data['discount_amount'] ?? 0,
                'tax_amount' => $data['tax_amount'] ?? 0,
                'created_by' => $user?->id ?? auth()->id(),
                'remarks' => $data['remarks'] ?? null,
            ]);

            foreach ($items as $item) {
                $gg = (float) $item['quantity_gg'];
                $price = (float) $item['unit_price_per_gg'];

                $imagePath = null;

                if (($item['image'] ?? null) instanceof UploadedFile) {
                    $imagePath = $item['image']->store('sales-order-items', 'public');
                } elseif (! empty($item['sample_request_id'])) {
                    $imagePath = SampleRequest::query()->whereKey($item['sample_request_id'])->value('image_path');
                }

                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'product_id' => $item['product_id'] ?? null,
                    'sample_request_id' => $item['sample_request_id'] ?? null,
                    'image_path' => $imagePath,
                    'button_style_code' => $item['button_style_code'],
                    'button_type' => $item['button_type'],
                    'ligne' => $item['ligne'],
                    'holes' => $item['holes'],
                    'color_code' => $item['color_code'],
                    'color_name' => $item['color_name'] ?? null,
                    'finish' => $item['finish'] ?? 'glossy',
                    'quantity_gg' => $gg,
                    'unit_price_per_gg' => $price,
                    'line_total' => round(ButtonUnits::ggToPieces($gg) * 0 + $gg * $price, 2),
                    'remarks' => $item['remarks'] ?? null,
                ]);
            }

            $order->recalculateTotals();

            return $order->fresh(['items']);
        });
    }
}
