<?php

namespace App\Services;

use App\Models\AccountMapping;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\FactoryExpense;
use App\Models\JournalEntry;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class ModulePostingService
{
    public function __construct(private JournalService $journals)
    {
    }

    public function postSalesInvoice(SalesInvoice $invoice, ?User $user = null): ?JournalEntry
    {
        if ($this->journals->alreadyPosted(SalesInvoice::class, $invoice->id)) {
            return null;
        }

        $accounts = $this->mapped([
            'accounts_receivable' => 'ar',
            'sales' => 'sales',
            'vat_payable' => 'vat',
            'sales_return' => 'discount',
        ]);

        if (! $accounts) {
            return null;
        }

        $total = (float) $invoice->total_amount;
        $subtotal = (float) $invoice->subtotal;
        $discount = (float) $invoice->discount_amount;
        $tax = (float) $invoice->tax_vat_amount;

        if ($total <= 0 && $subtotal <= 0) {
            return null;
        }

        $lines = [
            [
                'account_id' => $accounts['ar'],
                'debit' => $total,
                'party_type' => Customer::class,
                'party_id' => $invoice->customer_id,
                'description' => 'Invoice '.$invoice->invoice_number,
            ],
            [
                'account_id' => $accounts['sales'],
                'credit' => $subtotal,
                'description' => 'Sales invoice '.$invoice->invoice_number,
            ],
        ];

        if ($discount > 0) {
            $lines[] = [
                'account_id' => $accounts['discount'],
                'debit' => $discount,
                'description' => 'Discount on '.$invoice->invoice_number,
            ];
        }

        if ($tax > 0) {
            $lines[] = [
                'account_id' => $accounts['vat'],
                'credit' => $tax,
                'description' => 'VAT on '.$invoice->invoice_number,
            ];
        }

        return $this->safePost(fn () => $this->journals->postSimple(
            'sales',
            $this->date($invoice->invoice_date),
            $lines,
            'Sales invoice '.$invoice->invoice_number,
            [
                'currency_code' => $invoice->currency ?: null,
                'reference_type' => SalesInvoice::class,
                'reference_id' => $invoice->id,
            ],
            $user
        ), 'sales invoice '.$invoice->invoice_number);
    }

    public function postCustomerPayment(CustomerPayment $payment, ?User $user = null): ?JournalEntry
    {
        if ($this->journals->alreadyPosted(CustomerPayment::class, $payment->id)) {
            return null;
        }

        $isCash = in_array($payment->method, ['cash', 'mobile_banking'], true);
        $accounts = $this->mapped([
            $isCash ? 'cash' : 'bank' => 'fund',
            'accounts_receivable' => 'ar',
        ]);

        if (! $accounts || (float) $payment->amount <= 0) {
            return null;
        }

        $lines = [
            [
                'account_id' => $accounts['fund'],
                'debit' => (float) $payment->amount,
                'description' => 'Receipt '.$payment->payment_number,
            ],
            [
                'account_id' => $accounts['ar'],
                'credit' => (float) $payment->amount,
                'party_type' => Customer::class,
                'party_id' => $payment->customer_id,
                'description' => 'Receipt '.$payment->payment_number,
            ],
        ];

        return $this->safePost(fn () => $this->journals->postSimple(
            'receipt',
            $this->date($payment->payment_date),
            $lines,
            'Customer receipt '.$payment->payment_number,
            [
                'currency_code' => $payment->currency ?: null,
                'reference_type' => CustomerPayment::class,
                'reference_id' => $payment->id,
            ],
            $user
        ), 'customer payment '.$payment->payment_number);
    }

    public function postFactoryExpense(FactoryExpense $expense, ?User $user = null): ?JournalEntry
    {
        if ($expense->status === 'draft') {
            return null;
        }

        if ($this->journals->alreadyPosted(FactoryExpense::class, $expense->id)) {
            return null;
        }

        $expenseAccount = AccountMapping::accountId('factory_expense.'.$expense->category)
            ?? AccountMapping::accountId('factory_overhead')
            ?? AccountMapping::accountId('other');

        $fundAccount = AccountMapping::accountId(
            in_array($expense->payment_method, ['cash', 'mobile_banking'], true) ? 'cash' : 'bank'
        );

        if (! $expenseAccount || ! $fundAccount || (float) $expense->amount <= 0) {
            return null;
        }

        $lines = [
            [
                'account_id' => $expenseAccount,
                'debit' => (float) $expense->amount,
                'description' => $expense->title,
            ],
            [
                'account_id' => $fundAccount,
                'credit' => (float) $expense->amount,
                'description' => 'Paid '.$expense->voucher_number,
            ],
        ];

        return $this->safePost(fn () => $this->journals->postSimple(
            'expense',
            $this->date($expense->expense_date),
            $lines,
            'Factory expense '.$expense->voucher_number.' — '.$expense->title,
            [
                'reference_type' => FactoryExpense::class,
                'reference_id' => $expense->id,
            ],
            $user
        ), 'factory expense '.$expense->voucher_number);
    }

    public function postSupplierBill(SupplierBill $bill, ?User $user = null): ?JournalEntry
    {
        if ($this->journals->alreadyPosted(SupplierBill::class, $bill->id)) {
            return null;
        }

        $apAccount = AccountMapping::accountId('accounts_payable');
        if (! $apAccount || (float) $bill->total_amount <= 0) {
            return null;
        }

        $bill->loadMissing(['items', 'supplier']);
        $rawAccount = AccountMapping::accountId('inventory_raw') ?? AccountMapping::accountId('factory_overhead');

        $lines = [];

        foreach ($bill->items as $item) {
            $debitAcc = $item->account_id ?? $rawAccount;
            if ($debitAcc && (float) $item->line_total > 0) {
                $lines[] = [
                    'account_id' => $debitAcc,
                    'debit' => (float) $item->line_total,
                    'description' => $item->description ?: 'Bill line',
                ];
            }
        }

        if (empty($lines)) {
            $lines[] = [
                'account_id' => $rawAccount,
                'debit' => (float) $bill->subtotal,
                'description' => 'Supplier bill '.$bill->bill_number,
            ];
        }

        if ((float) $bill->tax_amount > 0) {
            $vatInput = AccountMapping::accountId('vat_input');
            if ($vatInput) {
                $lines[] = [
                    'account_id' => $vatInput,
                    'debit' => (float) $bill->tax_amount,
                    'description' => 'VAT on bill '.$bill->bill_number,
                ];
            }
        }

        if ((float) $bill->discount_amount > 0) {
            $discountAcc = AccountMapping::accountId('direct_material') ?? $rawAccount;
            if ($discountAcc) {
                $lines[] = [
                    'account_id' => $discountAcc,
                    'credit' => (float) $bill->discount_amount,
                    'description' => 'Discount on bill '.$bill->bill_number,
                ];
            }
        }

        $lines[] = [
            'account_id' => $apAccount,
            'credit' => (float) $bill->total_amount,
            'party_type' => Supplier::class,
            'party_id' => $bill->supplier_id,
            'description' => 'Bill '.$bill->bill_number.($bill->supplier_invoice_no ? ' / '.$bill->supplier_invoice_no : ''),
        ];

        return $this->safePost(fn () => $this->journals->postSimple(
            'purchase',
            $this->date($bill->bill_date),
            $lines,
            'Supplier bill '.$bill->bill_number.' ('.($bill->supplier?->company_name ?? 'Vendor').')',
            [
                'currency_code' => $bill->currency ?: null,
                'reference_type' => SupplierBill::class,
                'reference_id' => $bill->id,
            ],
            $user
        ), 'supplier bill '.$bill->bill_number);
    }

    public function postSupplierPayment(SupplierPayment $payment, ?User $user = null): ?JournalEntry
    {
        if ($this->journals->alreadyPosted(SupplierPayment::class, $payment->id)) {
            return null;
        }

        $isCash = in_array($payment->method, ['cash', 'mobile_banking'], true);
        $fundAccount = null;

        if ($payment->bank_account_id) {
            $bankAcc = BankAccount::query()->find($payment->bank_account_id);
            $fundAccount = $bankAcc?->account_id;
        }

        if (! $fundAccount) {
            $fundAccount = AccountMapping::accountId($isCash ? 'cash' : 'bank');
        }

        $apAccount = AccountMapping::accountId('accounts_payable');

        if (! $fundAccount || ! $apAccount || (float) $payment->amount <= 0) {
            return null;
        }

        $payment->loadMissing('supplier');

        $lines = [
            [
                'account_id' => $apAccount,
                'debit' => (float) $payment->amount,
                'party_type' => Supplier::class,
                'party_id' => $payment->supplier_id,
                'description' => 'Supplier payment '.$payment->payment_number,
            ],
            [
                'account_id' => $fundAccount,
                'credit' => (float) $payment->amount,
                'description' => 'Payment '.$payment->payment_number.' via '.$payment->method,
            ],
        ];

        return $this->safePost(fn () => $this->journals->postSimple(
            'payment',
            $this->date($payment->payment_date),
            $lines,
            'Supplier payment '.$payment->payment_number.' ('.($payment->supplier?->company_name ?? 'Vendor').')',
            [
                'currency_code' => $payment->currency ?: null,
                'reference_type' => SupplierPayment::class,
                'reference_id' => $payment->id,
            ],
            $user
        ), 'supplier payment '.$payment->payment_number);
    }

    public function voidFor(string $referenceType, int $referenceId, string $reason, ?User $user = null): void
    {
        $this->journals->voidByReference($referenceType, $referenceId, $reason, $user);
    }

    /**
     * @param  array<string, string>  $keys  mapping key => alias
     * @return array<string, int>|null
     */
    private function mapped(array $keys): ?array
    {
        $resolved = [];

        foreach ($keys as $key => $alias) {
            $accountId = AccountMapping::accountId($key);

            if (! $accountId) {
                Log::warning('Accounting mapping missing; auto-posting skipped.', ['mapping' => $key]);

                return null;
            }

            $resolved[$alias] = $accountId;
        }

        return $resolved;
    }

    private function date(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return $value ? (string) $value : now()->toDateString();
    }

    private function safePost(callable $callback, string $context): ?JournalEntry
    {
        try {
            return $callback();
        } catch (Throwable $exception) {
            Log::error('Auto-posting failed for '.$context.': '.$exception->getMessage());

            return null;
        }
    }
}
