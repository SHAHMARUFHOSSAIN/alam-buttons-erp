<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\AccountingPeriod;
use App\Models\AppSetting;
use App\Models\BankAccount;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\FiscalYear;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCurrencies();
        $this->seedFiscalYear();
        $this->seedAccounts();
        $this->seedMappings();
        $this->seedBankAccounts();

        AppSetting::query()->updateOrCreate(
            ['key' => 'base_currency'],
            ['value' => 'BDT', 'group' => 'accounting', 'type' => 'string', 'description' => 'Base reporting currency']
        );
    }

    private function seedCurrencies(): void
    {
        $currencies = [
            ['code' => 'BDT', 'name' => 'Bangladeshi Taka', 'symbol' => '৳', 'is_base' => true],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'is_base' => false],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'is_base' => false],
            ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'is_base' => false],
        ];

        foreach ($currencies as $row) {
            Currency::query()->updateOrCreate(
                ['code' => $row['code']],
                array_merge($row, ['is_active' => true])
            );
        }

        $seedRates = ['USD' => 122.50, 'EUR' => 132.00, 'GBP' => 155.00];
        $today = Carbon::today()->toDateString();

        foreach ($seedRates as $code => $rate) {
            $currency = Currency::query()->where('code', $code)->first();

            if (! $currency) {
                continue;
            }

            ExchangeRate::query()->updateOrCreate(
                ['currency_id' => $currency->id, 'rate_date' => $today],
                ['rate' => $rate, 'note' => 'Seeder rate - update to bank rate']
            );
        }
    }

    private function seedFiscalYear(): void
    {
        $year = (int) Carbon::today()->year;

        $fiscal = FiscalYear::query()->updateOrCreate(
            ['name' => 'FY '.$year],
            [
                'start_date' => $year.'-01-01',
                'end_date' => $year.'-12-31',
                'status' => 'open',
                'is_current' => true,
            ]
        );

        for ($month = 1; $month <= 12; $month++) {
            $start = Carbon::create($year, $month, 1);
            $end = (clone $start)->endOfMonth();

            AccountingPeriod::query()->updateOrCreate(
                ['fiscal_year_id' => $fiscal->id, 'start_date' => $start->toDateString()],
                [
                    'name' => $start->format('M Y'),
                    'end_date' => $end->toDateString(),
                    'status' => 'open',
                ]
            );
        }
    }

    private function seedAccounts(): void
    {
        $accounts = [
            ['1000', 'Current Assets', 'asset', 'current_asset', null, true],
            ['1010', 'Cash in Hand', 'asset', 'cash', '1000', false],
            ['1020', 'Bank Accounts', 'asset', 'bank', '1000', true],
            ['1021', 'Bank - Current A/C', 'asset', 'bank', '1020', false],
            ['1022', 'Bank - Foreign Currency A/C', 'asset', 'bank_foreign', '1020', false],
            ['1030', 'Mobile Banking (bKash/Nagad)', 'asset', 'cash', '1000', false],
            ['1100', 'Accounts Receivable', 'asset', 'receivable', '1000', false],
            ['1110', 'Customer Advance', 'asset', 'receivable', '1000', false],
            ['1200', 'Inventory - Raw Materials', 'asset', 'inventory', '1000', false],
            ['1210', 'Inventory - Work in Progress', 'asset', 'inventory', '1000', false],
            ['1220', 'Inventory - Finished Goods', 'asset', 'inventory', '1000', false],
            ['1230', 'Inventory - Spare Parts', 'asset', 'inventory', '1000', false],
            ['1300', 'Advance to Suppliers', 'asset', 'receivable', '1000', false],
            ['1400', 'VAT Input (Receivable)', 'asset', 'tax', '1000', false],
            ['1500', 'Non-Current Assets', 'asset', 'fixed_asset', null, true],
            ['1510', 'Plant & Machinery', 'asset', 'fixed_asset', '1500', false],
            ['1520', 'Factory Building & Shed', 'asset', 'fixed_asset', '1500', false],
            ['1530', 'Furniture & Fixtures', 'asset', 'fixed_asset', '1500', false],
            ['1540', 'IT & Office Equipment', 'asset', 'fixed_asset', '1500', false],
            ['1590', 'Accumulated Depreciation', 'asset', 'contra_asset', '1500', false, 'credit'],
            ['1600', 'Prepaid Expenses', 'asset', 'prepaid', '1000', false],

            ['2000', 'Current Liabilities', 'liability', 'current_liability', null, true],
            ['2010', 'Accounts Payable', 'liability', 'payable', '2000', false],
            ['2020', 'Supplier Advance', 'liability', 'payable', '2000', false],
            ['2100', 'VAT Payable', 'liability', 'tax', '2000', false],
            ['2110', 'Salary & Wages Payable', 'liability', 'payable', '2000', false],
            ['2120', 'Utility Payable', 'liability', 'payable', '2000', false],
            ['2130', 'Accrued Expenses', 'liability', 'payable', '2000', false],
            ['2200', 'Short-term Loans', 'liability', 'loan', '2000', false],
            ['2500', 'Non-Current Liabilities', 'liability', 'long_term_liability', null, true],
            ['2510', 'Long-term Loans', 'liability', 'long_term_liability', '2500', false],

            ['3000', 'Owner\'s Equity', 'equity', 'capital', null, true],
            ['3010', 'Share Capital', 'equity', 'capital', '3000', false],
            ['3100', 'Retained Earnings', 'equity', 'retained', '3000', false],
            ['3200', 'Drawings', 'equity', 'drawings', '3000', false, 'debit'],

            ['4000', 'Sales - Finished Goods', 'income', 'sales', null, false],
            ['4010', 'Sales Returns & Discounts', 'income', 'sales_return', null, false, 'debit'],
            ['4100', 'Scrap Sales', 'income', 'scrap', null, false],
            ['4200', 'Other Income', 'income', 'other', null, false],
            ['4300', 'Foreign Exchange Gain', 'income', 'fx', null, false],

            ['5000', 'Cost of Goods Sold', 'expense', 'cogs', null, false],
            ['5010', 'Direct Material Cost', 'expense', 'direct_material', null, false],
            ['5020', 'Direct Labor', 'expense', 'direct_labor', null, false],
            ['5030', 'Factory Overhead', 'expense', 'factory_overhead', null, false],
            ['5100', 'Electricity (DESCO/PDB/REB)', 'expense', 'factory_overhead', null, false],
            ['5110', 'Generator Fuel (Diesel/Oil)', 'expense', 'factory_overhead', null, false],
            ['5120', 'Gas / Boiler Utility', 'expense', 'factory_overhead', null, false],
            ['5130', 'Factory Labor & Daily Wages', 'expense', 'factory_overhead', null, false],
            ['5140', 'Worker Overtime (OT)', 'expense', 'factory_overhead', null, false],
            ['5150', 'Factory / Shed Rent', 'expense', 'factory_overhead', null, false],
            ['5160', 'Facility Repairs & Hardware', 'expense', 'factory_overhead', null, false],
            ['5170', 'Transport & Port Logistics', 'expense', 'factory_overhead', null, false],
            ['5180', 'Worker Refreshment & Canteen', 'expense', 'factory_overhead', null, false],
            ['5190', 'General Admin & Municipal Fees', 'expense', 'admin', null, false],
            ['5195', 'Other Operational Expense', 'expense', 'other', null, false],
            ['5200', 'Depreciation', 'expense', 'depreciation', null, false],
            ['5300', 'Foreign Exchange Loss', 'expense', 'fx', null, false],
            ['6000', 'Salaries & Admin Expenses', 'expense', 'admin', null, false],
            ['6100', 'Marketing & Selling Expenses', 'expense', 'marketing', null, false],
            ['6200', 'Bank Charges & Interest', 'expense', 'finance', null, false],
            ['6900', 'Other Expenses', 'expense', 'other', null, false],
        ];

        $byCode = [];

        // Pass one: create/refresh all accounts without parents.
        foreach ($accounts as $row) {
            [$code, $name, $type, $subtype, $parentCode, $isGroup] = $row;
            $normalBalance = $row[6] ?? (in_array($type, ['asset', 'expense'], true) ? 'debit' : 'credit');

            $account = Account::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'type' => $type,
                    'subtype' => $subtype,
                    'is_group' => $isGroup,
                    'normal_balance' => $normalBalance,
                    'is_active' => true,
                ]
            );

            $byCode[$code] = $account;
        }

        // Pass two: attach parents.
        foreach ($accounts as $row) {
            [$code, , , , $parentCode] = $row;

            if ($parentCode && isset($byCode[$parentCode])) {
                $byCode[$code]->update(['parent_id' => $byCode[$parentCode]->id]);
            }
        }
    }

    private function seedMappings(): void
    {
        $map = [
            'accounts_receivable' => '1100',
            'customer_advance' => '1110',
            'accounts_payable' => '2010',
            'supplier_advance' => '1300',
            'inventory_raw' => '1200',
            'inventory_wip' => '1210',
            'inventory_fg' => '1220',
            'inventory_spare' => '1230',
            'vat_input' => '1400',
            'vat_payable' => '2100',
            'sales' => '4000',
            'sales_return' => '4010',
            'scrap_sales' => '4100',
            'cogs' => '5000',
            'direct_material' => '5010',
            'direct_labor' => '5020',
            'factory_overhead' => '5030',
            'cash' => '1010',
            'bank' => '1021',
            'fx_gain' => '4300',
            'fx_loss' => '5300',
            'depreciation' => '5200',
            'retained_earnings' => '3100',
        ];

        $expenseMap = [
            'electricity' => '5100',
            'generator_fuel' => '5110',
            'gas_utility' => '5120',
            'labor_wages' => '5130',
            'overtime' => '5140',
            'rent' => '5150',
            'repair_maintenance' => '5160',
            'transport_logistics' => '5170',
            'canteen_refreshment' => '5180',
            'general_admin' => '5190',
            'other' => '5195',
        ];

        foreach ($expenseMap as $key => $code) {
            $map['factory_expense.'.$key] = $code;
        }

        foreach ($map as $key => $code) {
            $account = Account::query()->where('code', $code)->first();

            AccountMapping::query()->updateOrCreate(
                ['key' => $key],
                ['account_id' => $account?->id, 'description' => 'Auto-posting mapping for '.$key]
            );
        }
    }

    private function seedBankAccounts(): void
    {
        $bankLedger = Account::query()->where('code', '1021')->first();
        $cashLedger = Account::query()->where('code', '1010')->first();

        if ($bankLedger) {
            BankAccount::query()->updateOrCreate(
                ['account_id' => $bankLedger->id, 'name' => 'Main Current Account'],
                [
                    'bank_name' => 'City Bank PLC',
                    'account_number' => '0000000000000',
                    'branch' => 'Head Office',
                    'currency_code' => 'BDT',
                    'is_active' => true,
                ]
            );
        }

        if ($cashLedger) {
            BankAccount::query()->updateOrCreate(
                ['account_id' => $cashLedger->id, 'name' => 'Cash Counter'],
                [
                    'currency_code' => 'BDT',
                    'is_active' => true,
                ]
            );
        }
    }
}
