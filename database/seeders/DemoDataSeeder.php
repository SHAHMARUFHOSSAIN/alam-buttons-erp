<?php

namespace Database\Seeders;

use App\Actions\Accounts\AllocatePaymentAction;
use App\Actions\Commercial\CreateSalesOrderAction;
use App\Actions\Logistics\PostInvoiceAction;
use App\Actions\Logistics\PrepareChallanAction;
use App\Actions\Packing\CompletePackingAction;
use App\Actions\Production\CreateProductionOrderAction;
use App\Actions\Production\IssueChemicalBatchAction;
use App\Actions\Production\RecordJobOutputAction;
use App\Actions\QC\PerformQcInspectionAction;
use App\Models\Customer;
use App\Models\FinishedGoodLot;
use App\Models\Product;
use App\Models\QcDefectCode;
use App\Models\SalesOrder;
use App\Models\User;
use App\Services\AccountsClearanceService;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $customer = Customer::updateOrCreate(['buyer_code' => 'BUY-001'], [
            'company_name' => 'H&M Global Sourcing',
            'contact_person' => 'Anna Lindqvist',
            'phone' => '+46-8-123456',
            'email' => 'orders@hm.example.com',
            'billing_address' => 'Mäster Samuelsgatan 46, Stockholm, Sweden',
            'delivery_address' => 'Chattogram EPZ, Bangladesh',
            'credit_limit' => 500000,
            'credit_days' => 30,
            'grace_period_days' => 7,
            'currency' => 'USD',
        ]);

        Customer::updateOrCreate(['buyer_code' => 'BUY-002'], [
            'company_name' => 'Zara Manufaktura',
            'contact_person' => 'Carlos Mendez',
            'phone' => '+34-91-123456',
            'email' => 'sourcing@zara.example.com',
            'billing_address' => 'Avenida de la Diputación, Arteixo, Spain',
            'delivery_address' => 'Dhaka, Bangladesh',
            'credit_limit' => 250000,
            'credit_days' => 45,
            'grace_period_days' => 5,
            'currency' => 'USD',
        ]);

        if (SalesOrder::query()->exists()) {
            return;
        }

        $merchandiser = User::query()->where('email', 'merch@alam.com')->first();
        $pm = User::query()->where('email', 'pm@alam.com')->first();
        $qc = User::query()->where('email', 'qc@alam.com')->first();
        $accountant = User::query()->where('email', 'accounts@alam.com')->first();

        $productA = Product::query()->where('style_code', 'AB-POLY-CHALK-01')->first();
        $productB = Product::query()->where('style_code', 'AB-POLY-IVORY-02')->first();

        if (! $productA || ! $productB) {
            return;
        }

        $order = app(CreateSalesOrderAction::class)->execute([
            'customer_id' => $customer->id,
            'customer_po_number' => 'HMPO-2026-7781',
            'order_date' => now()->subDays(20)->toDateString(),
            'delivery_due_date' => now()->addDays(25)->toDateString(),
            'payment_terms' => 'Net 30 Days',
            'currency' => 'USD',
            'discount_amount' => 0,
            'tax_amount' => 0,
            'remarks' => 'Demo order seeded through commercial pipeline.',
        ], [
            [
                'product_id' => $productA->id,
                'button_style_code' => $productA->style_code,
                'button_type' => $productA->button_type,
                'ligne' => $productA->ligne,
                'holes' => $productA->holes,
                'color_code' => 'CHALK',
                'color_name' => 'Chalk White',
                'finish' => $productA->finish,
                'quantity_gg' => 100,
                'unit_price_per_gg' => 12.50,
            ],
            [
                'product_id' => $productB->id,
                'button_style_code' => $productB->style_code,
                'button_type' => $productB->button_type,
                'ligne' => $productB->ligne,
                'holes' => $productB->holes,
                'color_code' => 'IVORY',
                'color_name' => 'Ivory',
                'finish' => $productB->finish,
                'quantity_gg' => 50,
                'unit_price_per_gg' => 11.25,
            ],
        ], $merchandiser);

        $order->update(['status' => 'confirmed']);

        foreach ($order->items()->get() as $item) {
            $productionOrder = app(CreateProductionOrderAction::class)->execute($item, 8.0, $pm);
            $productionOrder->load('jobs');

            foreach ($productionOrder->jobs as $job) {
                if ($job->operation_code === 'QC_INSPECTION') {
                    $defect = QcDefectCode::query()->where('code', 'PINHOLES')->first();

                    app(PerformQcInspectionAction::class)->execute($job, [
                        'inspection_stage' => 'final_finish',
                        'sample_size_pieces' => 200,
                        'rework_pieces' => 0,
                        'remarks' => 'AQL 2.5 inspection - minor pinholes found.',
                    ], $defect ? [[
                        'qc_defect_code_id' => $defect->id,
                        'quantity_pieces' => 4,
                        'notes' => '4 pieces with pinholes in sample of 200.',
                    ]] : [], $qc);

                    continue;
                }

                if ($job->operation_code === 'LAB_FORMULATION') {
                    app(IssueChemicalBatchAction::class)->execute($job, [
                        'resin_kg' => 100,
                        'styrene_pct' => 8,
                        'cobalt_pct' => 0.3,
                        'mekp_pct' => 1.5,
                        'pearl_pct' => $item->finish === 'pearl' ? 2 : 0,
                        'pigment_pct' => 1,
                        'gel_time_minutes' => 18,
                    ], $pm);
                }

                $input = $productionOrder->planned_production_pieces;

                app(RecordJobOutputAction::class)->execute($job, [
                    'input_quantity_pieces' => $input,
                    'good_output_pieces' => $input - 20,
                    'defect_pieces' => 20,
                    'status' => 'completed',
                    'remarks' => 'Demo output posting.',
                ], $job->stage === 'STAGE_DESIGN' ? User::query()->where('email', 'designer@alam.com')->first() : $pm);
            }

            app(CompletePackingAction::class)->execute($productionOrder->fresh(), [
                'total_pieces' => $productionOrder->planned_production_pieces,
                'pieces_per_polybag' => 144,
                'pieces_per_carton' => 1440,
                'remarks' => 'Demo packing completion.',
            ], $qc);
        }

        $clearance = app(AccountsClearanceService::class)->evaluate($order->fresh(), $accountant);

        $challanItems = [];
        foreach ($order->items()->get() as $item) {
            $lot = FinishedGoodLot::query()->where('sales_order_item_id', $item->id)->latest('id')->first();
            $challanItems[] = [
                'sales_order_item_id' => $item->id,
                'quantity_gg' => (float) $item->quantity_gg,
                'unit_price_per_gg' => (float) $item->unit_price_per_gg,
                'finished_good_lot_id' => $lot?->id,
            ];
        }

        $challan = app(PrepareChallanAction::class)->execute($order->fresh(), $clearance, [
            'challan_date' => now()->toDateString(),
            'vehicle_number' => 'DHK-GA-11-2233',
            'driver_name' => 'Md. Rafiq',
            'driver_phone' => '+880-1711-223344',
            'total_cartons' => 12,
            'remarks' => 'Demo dispatch.',
        ], $challanItems, $accountant);

        $challan->update(['status' => 'dispatched', 'dispatched_at' => now()]);

        $invoice = app(PostInvoiceAction::class)->execute($challan->fresh(), [
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'notes' => 'Demo commercial invoice.',
        ], $accountant);

        app(AllocatePaymentAction::class)->execute($customer, [
            'payment_date' => now()->toDateString(),
            'amount' => round((float) $invoice->total_amount * 0.4, 2),
            'currency' => $invoice->currency,
            'method' => 'bank_transfer',
            'reference_number' => 'TT-DEMO-88991',
            'notes' => 'Demo partial payment.',
        ], $accountant);
    }
}
