<?php

namespace Tests\Feature;

use App\Actions\Accounts\AllocatePaymentAction;
use App\Actions\Accounts\AllocateSupplierPaymentAction;
use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\FactoryExpense;
use App\Models\JournalEntry;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierBillItem;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\AccountingReportService;
use App\Services\DocumentNumberService;
use App\Services\ExchangeRateService;
use App\Services\JournalService;
use App\Services\ModulePostingService;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $accountsOfficer;
    private User $chiefAccountant;
    private User $storeKeeper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');

        $this->chiefAccountant = User::factory()->create();
        $this->chiefAccountant->assignRole('Chief Accountant');

        $this->accountsOfficer = User::factory()->create();
        $this->accountsOfficer->assignRole('Accounts Officer');

        $this->storeKeeper = User::factory()->create();
        $this->storeKeeper->assignRole('Store Keeper');
    }

    public function test_accounts_officer_can_view_accounts_dashboard(): void
    {
        $response = $this->actingAs($this->accountsOfficer)->get(route('accounts.dashboard'));
        $response->assertOk();
    }

    public function test_unauthorized_role_gets_403_on_accounts_portal(): void
    {
        $response = $this->actingAs($this->storeKeeper)->get(route('accounts.dashboard'));
        $response->assertForbidden();
    }

    public function test_can_create_balanced_universal_journal_voucher(): void
    {
        $cashAcc = AccountMapping::accountId('cash');
        $capitalAcc = Account::query()->where('code', '3010')->first()->id;

        $response = $this->actingAs($this->accountsOfficer)->post(route('journal.store'), [
            'entry_date' => now()->toDateString(),
            'type' => 'journal',
            'currency_code' => 'BDT',
            'exchange_rate' => 1.0,
            'description' => 'Owner capital infusion in cash',
            'lines' => [
                ['account_id' => $cashAcc, 'debit' => 100000, 'credit' => 0, 'description' => 'Cash in hand'],
                ['account_id' => $capitalAcc, 'debit' => 0, 'credit' => 100000, 'description' => 'Share Capital'],
            ],
        ]);

        $response->assertRedirect();

        $entry = JournalEntry::query()->where('description', 'Owner capital infusion in cash')->first();
        $this->assertNotNull($entry);
        $this->assertEquals('posted', $entry->status);
        $this->assertEquals(100000.0, (float) $entry->total_debit);
        $this->assertEquals(100000.0, (float) $entry->total_credit);
        $this->assertEquals(100000.0, (float) $entry->base_total_debit);
        $this->assertEquals(100000.0, (float) $entry->base_total_credit);
    }

    public function test_journal_fails_if_unbalanced(): void
    {
        $cashAcc = AccountMapping::accountId('cash');
        $capitalAcc = Account::query()->where('code', '3010')->first()->id;

        $response = $this->actingAs($this->accountsOfficer)->post(route('journal.store'), [
            'entry_date' => now()->toDateString(),
            'type' => 'journal',
            'currency_code' => 'BDT',
            'exchange_rate' => 1.0,
            'description' => 'Unbalanced entry test',
            'lines' => [
                ['account_id' => $cashAcc, 'debit' => 50000, 'credit' => 0],
                ['account_id' => $capitalAcc, 'debit' => 0, 'credit' => 40000],
            ],
        ]);

        $response->assertSessionHasErrors(['lines']);
    }

    public function test_sales_invoice_auto_posting(): void
    {
        $customer = Customer::create([
            'company_name' => 'Apex Footwear Ltd',
            'buyer_code' => 'APEX-01',
            'contact_person' => 'Mr. Rahman',
            'currency' => 'USD',
            'credit_days' => 30,
            'credit_limit' => 50000,
        ]);

        $so = SalesOrder::create([
            'order_number' => 'SO-2026-0001',
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'delivery_due_date' => now()->addDays(30)->toDateString(),
            'payment_terms' => 'Net 30 Days',
            'currency' => 'USD',
            'subtotal' => 2000.0,
            'total_amount' => 2000.0,
            'status' => 'confirmed',
        ]);

        $invoice = SalesInvoice::create([
            'invoice_number' => 'INV-2026-0001',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'USD',
            'subtotal' => 2000.0,
            'discount_amount' => 0,
            'tax_vat_amount' => 0,
            'total_amount' => 2000.0,
            'paid_amount' => 0,
            'outstanding_amount' => 2000.0,
            'status' => 'posted',
        ]);

        $posting = app(ModulePostingService::class);
        $journal = $posting->postSalesInvoice($invoice, $this->accountsOfficer);

        $this->assertNotNull($journal);
        $this->assertEquals('sales', $journal->type);
        $this->assertEquals(SalesInvoice::class, $journal->reference_type);
        $this->assertEquals($invoice->id, $journal->reference_id);
        $this->assertEquals(2000.0, (float) $journal->total_debit);

        // USD 2000 converted to base currency BDT (rate ~122)
        $this->assertGreaterThan(2000.0, (float) $journal->base_total_debit);
        $this->assertEquals((float) $journal->base_total_debit, (float) $journal->base_total_credit);
    }

    public function test_customer_payment_auto_posting_and_allocation(): void
    {
        $customer = Customer::create([
            'company_name' => 'Square Fashions Ltd',
            'buyer_code' => 'SQUARE-01',
            'currency' => 'BDT',
        ]);

        $so = SalesOrder::create([
            'order_number' => 'SO-2026-0002',
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'delivery_due_date' => now()->addDays(30)->toDateString(),
            'payment_terms' => 'Net 30 Days',
            'currency' => 'BDT',
            'subtotal' => 50000.0,
            'total_amount' => 50000.0,
            'status' => 'confirmed',
        ]);

        $invoice = SalesInvoice::create([
            'invoice_number' => 'INV-2026-0002',
            'sales_order_id' => $so->id,
            'customer_id' => $customer->id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'BDT',
            'subtotal' => 50000.0,
            'total_amount' => 50000.0,
            'paid_amount' => 0,
            'outstanding_amount' => 50000.0,
            'status' => 'posted',
        ]);

        $action = app(AllocatePaymentAction::class);
        $payment = $action->execute($customer, [
            'amount' => 30000.0,
            'currency' => 'BDT',
            'method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'invoice_ids' => [$invoice->id],
        ], $this->accountsOfficer);

        $this->assertNotNull($payment);
        $invoice->refresh();
        $this->assertEquals(30000.0, (float) $invoice->paid_amount);
        $this->assertEquals(20000.0, (float) $invoice->outstanding_amount);
        $this->assertEquals('partially_paid', $invoice->status);

        // Check journal
        $journal = JournalEntry::query()
            ->where('reference_type', CustomerPayment::class)
            ->where('reference_id', $payment->id)
            ->first();

        $this->assertNotNull($journal);
        $this->assertEquals(30000.0, (float) $journal->total_debit);
        $this->assertEquals(30000.0, (float) $journal->total_credit);
    }

    public function test_factory_expense_auto_posting(): void
    {
        $expense = FactoryExpense::create([
            'voucher_number' => 'EXP-2026-0002',
            'expense_date' => now()->toDateString(),
            'category' => 'generator_fuel',
            'title' => 'Diesel for 500KVA generator',
            'amount' => 15000.0,
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_by' => $this->accountsOfficer->id,
        ]);

        $posting = app(ModulePostingService::class);
        $journal = $posting->postFactoryExpense($expense, $this->accountsOfficer);

        $this->assertNotNull($journal);
        $this->assertEquals(15000.0, (float) $journal->total_debit);
        $this->assertEquals(15000.0, (float) $journal->total_credit);
    }

    public function test_supplier_bill_and_supplier_payment_full_cycle(): void
    {
        $supplier = Supplier::create([
            'code' => 'SUP-RESIN-01',
            'company_name' => 'Meghna Chemical & Resin Ltd',
            'payment_terms' => 'Net 30 Days',
        ]);

        // Verify create form loads without errors
        $this->actingAs($this->accountsOfficer)
            ->get(route('supplier-bills.create'))
            ->assertOk();

        $billData = [
            'supplier_id' => $supplier->id,
            'bill_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'supplier_invoice_no' => 'MCR-7842',
            'category' => 'raw_material',
            'currency' => 'BDT',
            'items' => [
                [
                    'description' => 'Unsaturated Polyester Resin Grade A',
                    'quantity' => 1000,
                    'unit' => 'kg',
                    'unit_price' => 250,
                ],
            ],
        ];

        $response = $this->actingAs($this->accountsOfficer)->post(route('supplier-bills.store'), $billData);
        $response->assertRedirect();

        $bill = SupplierBill::query()->where('supplier_id', $supplier->id)->first();
        $this->assertNotNull($bill);
        $this->assertEquals(250000.0, (float) $bill->total_amount);
        $this->assertEquals(250000.0, (float) $bill->outstanding_amount);
        $this->assertEquals('posted', $bill->status);

        // Verify show page loads without errors
        $this->actingAs($this->accountsOfficer)
            ->get(route('supplier-bills.show', $bill->id))
            ->assertOk();

        // Verify Journal Entry for Bill
        $billJournal = JournalEntry::query()
            ->where('reference_type', SupplierBill::class)
            ->where('reference_id', $bill->id)
            ->first();

        $this->assertNotNull($billJournal);
        $this->assertEquals(250000.0, (float) $billJournal->total_debit);
        $this->assertEquals(250000.0, (float) $billJournal->total_credit);

        // Verify payment create form loads without errors
        $this->actingAs($this->accountsOfficer)
            ->get(route('supplier-payments.create'))
            ->assertOk();

        // Now record Supplier Payment against this bill
        $action = app(AllocateSupplierPaymentAction::class);
        $payment = $action->execute($supplier, [
            'amount' => 100000.0,
            'currency' => 'BDT',
            'method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'bill_ids' => [$bill->id],
        ], $this->accountsOfficer);

        $bill->refresh();
        $this->assertEquals(100000.0, (float) $bill->paid_amount);
        $this->assertEquals(150000.0, (float) $bill->outstanding_amount);
        $this->assertEquals('partially_paid', $bill->status);

        // Verify payment show page loads without errors
        $this->actingAs($this->accountsOfficer)
            ->get(route('supplier-payments.show', $payment->id))
            ->assertOk();

        // Verify Journal Entry for Payment
        $payJournal = JournalEntry::query()
            ->where('reference_type', SupplierPayment::class)
            ->where('reference_id', $payment->id)
            ->first();

        $this->assertNotNull($payJournal);
        $this->assertEquals(100000.0, (float) $payJournal->total_debit);
        $this->assertEquals(100000.0, (float) $payJournal->total_credit);

        // Test Party Ledger for this Supplier
        $reports = app(AccountingReportService::class);
        $ledger = $reports->partyLedger(Supplier::class, $supplier->id, now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString());

        $this->assertNotEmpty($ledger['rows']);
        $this->assertEquals(2, count($ledger['rows'])); // 1 bill credit, 1 payment debit
        $this->assertEquals(100000.0, $ledger['totals']['debit']);
        $this->assertEquals(250000.0, $ledger['totals']['credit']);
    }

    public function test_financial_reports_generation(): void
    {
        $reports = app(AccountingReportService::class);
        $from = now()->startOfMonth()->toDateString();
        $to = now()->endOfMonth()->toDateString();

        $trial = $reports->trialBalance($from, $to);
        $this->assertArrayHasKey('rows', $trial);
        $this->assertArrayHasKey('totals', $trial);

        $pnl = $reports->profitAndLoss($from, $to);
        $this->assertArrayHasKey('income', $pnl);
        $this->assertArrayHasKey('expense', $pnl);
        $this->assertArrayHasKey('totals', $pnl);

        $bs = $reports->balanceSheet($to);
        $this->assertArrayHasKey('assets', $bs);
        $this->assertArrayHasKey('liabilities', $bs);
        $this->assertArrayHasKey('equity', $bs);
        $this->assertArrayHasKey('totals', $bs);
    }
}
