<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class DocumentNumberService
{
    public function next(string $prefix, string $modelClass, string $column = 'number'): string
    {
        $year = now()->year;
        $pattern = $prefix.'-'.$year.'-';

        /** @var Model|null $latest */
        $latest = $modelClass::query()
            ->where($column, 'like', $pattern.'%')
            ->orderByDesc('id')
            ->first();

        $sequence = 1;
        if ($latest) {
            $tail = substr((string) $latest->{$column}, strlen($pattern));
            $sequence = (int) preg_replace('/\D/', '', $tail) + 1;
        }

        return $pattern.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function forSalesOrder(): string
    {
        return $this->next('SO', \App\Models\SalesOrder::class, 'order_number');
    }

    public function forProductionOrder(): string
    {
        return $this->next('PO', \App\Models\ProductionOrder::class, 'production_order_number');
    }

    public function forJobCard(): string
    {
        return $this->next('JOB', \App\Models\ProductionJob::class, 'job_card_number');
    }

    public function forChemicalBatch(): string
    {
        return $this->next('BATCH', \App\Models\ChemicalBatch::class, 'batch_number');
    }

    public function forInspection(): string
    {
        return $this->next('QC', \App\Models\QcInspection::class, 'inspection_number');
    }

    public function forPackingOrder(): string
    {
        return $this->next('PACK', \App\Models\PackingOrder::class, 'packing_order_number');
    }

    public function forLot(): string
    {
        return $this->next('LOT', \App\Models\FinishedGoodLot::class, 'lot_number');
    }

    public function forClearance(): string
    {
        return $this->next('CLR', \App\Models\AccountsClearance::class, 'clearance_number');
    }

    public function forChallan(): string
    {
        return $this->next('CH', \App\Models\DeliveryChallan::class, 'challan_number');
    }

    public function forInvoice(): string
    {
        return $this->next('INV', \App\Models\SalesInvoice::class, 'invoice_number');
    }

    public function forPayment(): string
    {
        return $this->next('PAY', \App\Models\CustomerPayment::class, 'payment_number');
    }

    public function forSample(): string
    {
        return $this->next('SMP', \App\Models\SampleRequest::class, 'sample_number');
    }

    public function forRecipe(): string
    {
        return $this->next('RCP', \App\Models\SampleRecipe::class, 'recipe_code');
    }

    public function forScrap(): string
    {
        return $this->next('SCR', \App\Models\ScrapRecord::class, 'scrap_number');
    }

    public function forMaterialIssue(): string
    {
        return $this->next('MI', \App\Models\MaterialIssue::class, 'issue_number');
    }

    public function forChemicalIssue(): string
    {
        return $this->next('CI', \App\Models\ChemicalIssue::class, 'issue_number');
    }

    public function forFactoryExpense(): string
    {
        return $this->next('EXP', \App\Models\FactoryExpense::class, 'voucher_number');
    }

    public function forSupplierBill(): string
    {
        return $this->next('BILL', \App\Models\SupplierBill::class, 'bill_number');
    }

    public function forSupplierPayment(): string
    {
        return $this->next('SPAY', \App\Models\SupplierPayment::class, 'payment_number');
    }
}
