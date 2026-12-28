<?php

use App\Http\Controllers\AccountsClearanceController;
use App\Http\Controllers\AccountsDashboardController;
use App\Http\Controllers\AccountingReportController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryChallanController;
use App\Http\Controllers\ExecutiveReportController;
use App\Http\Controllers\FactoryExpenseController;
use App\Http\Controllers\FinishedGoodsController;
use App\Http\Controllers\ItAssetController;
use App\Http\Controllers\JournalEntryController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MonthlyPartsStatementController;
use App\Http\Controllers\MonthlyStoreStatementController;
use App\Http\Controllers\PackingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionJobController;
use App\Http\Controllers\ProductionOrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QcInspectionController;
use App\Http\Controllers\SalesInvoiceController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SampleRequestController;
use App\Http\Controllers\SupplierBillController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('storage/{path}', function (string $path) {
    $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');
    $filePath = storage_path('app/public/'.$clean);

    if (! file_exists($filePath) || ! is_file($filePath)) {
        abort(404);
    }

    return response()->file($filePath);
})->where('path', '.*');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // -------------------------------------------------------------
    // Commercial / Marketing Exclusive Actions
    // -------------------------------------------------------------
    Route::middleware(['role:Admin|Managing Director|Marketing|Merchandiser'])->group(function () {
        Route::resource('customers', CustomerController::class);
        Route::get('sales-orders/create', [SalesOrderController::class, 'create'])->name('sales-orders.create');
        Route::post('sales-orders', [SalesOrderController::class, 'store'])->name('sales-orders.store');
        Route::get('sales-orders/{salesOrder}/edit', [SalesOrderController::class, 'edit'])->name('sales-orders.edit');
        Route::match(['put', 'patch'], 'sales-orders/{salesOrder}', [SalesOrderController::class, 'update'])->name('sales-orders.update');
        Route::delete('sales-orders/{salesOrder}', [SalesOrderController::class, 'destroy'])->name('sales-orders.destroy');
        Route::post('sales-orders/{salesOrder}/cancel', [SalesOrderController::class, 'cancel'])->name('sales-orders.cancel');

        Route::get('samples/create', [SampleRequestController::class, 'create'])->name('samples.create');
        Route::post('samples', [SampleRequestController::class, 'store'])->name('samples.store');
        Route::get('samples/{sample}/edit', [SampleRequestController::class, 'edit'])->name('samples.edit');
        Route::match(['put', 'patch'], 'samples/{sample}', [SampleRequestController::class, 'update'])->name('samples.update');
        Route::delete('samples/{sample}', [SampleRequestController::class, 'destroy'])->name('samples.destroy');
        Route::post('recipes/{recipe}/approve', [SampleRequestController::class, 'approveRecipe'])->name('recipes.approve');
    });

    // Sample Process & Status Updates (Marketing & Production floor teams)
    Route::middleware(['role:Admin|Managing Director|Marketing|Merchandiser|Production|Production Manager'])->group(function () {
        Route::post('samples/{sample}/status', [SampleRequestController::class, 'updateStatus'])->name('samples.status');
    });

    // Orders, Samples & Products viewing (Commercial & Floor teams)
    Route::middleware(['role:Admin|Managing Director|Marketing|Merchandiser|Production|Production Manager|Designer|QC Inspector|QC|Chief Accountant'])->group(function () {
        Route::get('sales-orders', [SalesOrderController::class, 'index'])->name('sales-orders.index');
        Route::get('sales-orders/{salesOrder}', [SalesOrderController::class, 'show'])->name('sales-orders.show');
        Route::get('samples', [SampleRequestController::class, 'index'])->name('samples.index');
        Route::get('samples/{sample}', [SampleRequestController::class, 'show'])->name('samples.show');
        Route::get('samples/recipes/{recipe}/print', [SampleRequestController::class, 'printRecipe'])->name('samples.recipes.print');
        Route::resource('products', ProductController::class)->except(['show']);
    });

    // -------------------------------------------------------------
    // Production Floor Preparation & Launch (Production Team & Admin)
    // -------------------------------------------------------------
    Route::middleware(['role:Admin|Managing Director|Production|Production Manager'])->group(function () {
        Route::post('sales-orders/{salesOrder}/confirm', [SalesOrderController::class, 'confirm'])->name('sales-orders.confirm');
        Route::post('sales-orders/{salesOrder}/start-production', [SalesOrderController::class, 'startProduction'])->name('sales-orders.start-production');
        Route::post('samples/{sample}/recipes', [SampleRequestController::class, 'storeRecipe'])->name('samples.recipes.store');
    });

    // -------------------------------------------------------------
    // Factory Raw Materials & Chemicals Store (Store Keeper, Production & Admin)
    // -------------------------------------------------------------
    Route::middleware(['role:Admin|Managing Director|Store Keeper|Warehouse Manager|Production|Production Manager'])->group(function () {
        Route::resource('materials', MaterialController::class)->except(['show']);
        Route::post('materials/{material}/stock-in', [MaterialController::class, 'stockIn'])->name('materials.stock-in');
        Route::post('materials/{material}/stock-out', [MaterialController::class, 'stockOut'])->name('materials.stock-out');
        Route::get('monthly-store-statements', [MonthlyStoreStatementController::class, 'index'])->name('monthly-statements.index');
        Route::get('monthly-store-statements/print', [MonthlyStoreStatementController::class, 'print'])->name('monthly-statements.print');
        Route::get('monthly-store-statements/daily-print', [MonthlyStoreStatementController::class, 'printDaily'])->name('monthly-statements.daily-print');
        Route::post('monthly-store-statements/save-snapshot', [MonthlyStoreStatementController::class, 'saveSnapshot'])->name('monthly-statements.save-snapshot');
        Route::get('monthly-store-statements/{statement}', [MonthlyStoreStatementController::class, 'show'])->name('monthly-statements.show');

        // Spare Parts & Maintenance Store (Parts, Belts, Bearings, Consumables, Elastic Parts, Documents)
        Route::get('monthly-parts-statements', [MonthlyPartsStatementController::class, 'index'])->name('monthly-parts-statements.index');
        Route::get('monthly-parts-statements/print', [MonthlyPartsStatementController::class, 'print'])->name('monthly-parts-statements.print');
        Route::get('monthly-parts-statements/daily-print', [MonthlyPartsStatementController::class, 'printDaily'])->name('monthly-parts-statements.daily-print');
        Route::post('monthly-parts-statements/parts', [MonthlyPartsStatementController::class, 'storePart'])->name('monthly-parts-statements.parts.store');
        Route::patch('monthly-parts-statements/parts/{sparePart}', [MonthlyPartsStatementController::class, 'updatePart'])->name('monthly-parts-statements.parts.update');
        Route::delete('monthly-parts-statements/parts/{sparePart}', [MonthlyPartsStatementController::class, 'destroyPart'])->name('monthly-parts-statements.parts.destroy');
        Route::post('monthly-parts-statements/save-snapshot', [MonthlyPartsStatementController::class, 'saveSnapshot'])->name('monthly-parts-statements.save-snapshot');
        Route::post('monthly-parts-statements/stock-in', [MonthlyPartsStatementController::class, 'stockIn'])->name('monthly-parts-statements.stock-in');
        Route::post('monthly-parts-statements/issue', [MonthlyPartsStatementController::class, 'issue'])->name('monthly-parts-statements.issue');
        Route::post('monthly-parts-statements/items/{item}/price', [MonthlyPartsStatementController::class, 'updatePrice'])->name('monthly-parts-statements.update-price');
        Route::patch('monthly-parts-statements/items/{item}', [MonthlyPartsStatementController::class, 'updateItem'])->name('monthly-parts-statements.update-item');
        Route::post('monthly-parts-statements/bulk-price', [MonthlyPartsStatementController::class, 'bulkUpdatePrices'])->name('monthly-parts-statements.bulk-price');
        Route::get('monthly-parts-statements/{statement}', [MonthlyPartsStatementController::class, 'show'])->name('monthly-parts-statements.show');

        // Factory Machines Health, Status & Maintenance
        Route::get('machines', [MachineController::class, 'index'])->name('machines.index');
        Route::post('machines', [MachineController::class, 'store'])->name('machines.store');
        Route::patch('machines/{machine}', [MachineController::class, 'update'])->name('machines.update');
        Route::delete('machines/{machine}', [MachineController::class, 'destroy'])->name('machines.destroy');
        Route::post('machines/{machine}/status', [MachineController::class, 'updateStatus'])->name('machines.update-status');
        Route::post('machines/{machine}/maintenance-logs', [MachineController::class, 'storeMaintenanceLog'])->name('machines.maintenance-logs.store');
        Route::post('machine-maintenance-logs/{log}/complete', [MachineController::class, 'completeMaintenanceLog'])->name('machines.maintenance-logs.complete');

        // IT & Office Devices / Fixed Assets Store
        Route::get('assets', [ItAssetController::class, 'index'])->name('assets.index');
        Route::post('assets', [ItAssetController::class, 'store'])->name('assets.store');
        Route::patch('assets/{itAsset}', [ItAssetController::class, 'update'])->name('assets.update');
        Route::post('assets/{itAsset}/issue', [ItAssetController::class, 'issue'])->name('assets.issue');
        Route::post('assets/{itAsset}/return', [ItAssetController::class, 'returnToStore'])->name('assets.return');
        Route::post('assets/{itAsset}/repair', [ItAssetController::class, 'sendToRepair'])->name('assets.repair');
        Route::post('assets/{itAsset}/repair-complete', [ItAssetController::class, 'returnFromRepair'])->name('assets.repair-complete');
    });

    // -------------------------------------------------------------
    // Factory Floor Execution: Orders, Job Cards & Workflows
    // Stage permissions (Material Prep -> Production, Design & Machining -> Designer, Quality & Packing -> QC)
    // are strictly guarded in ProductionJobController.
    // -------------------------------------------------------------
    Route::middleware(['role:Admin|Managing Director|Production|Production Manager|Designer|QC Inspector|QC|Store Keeper|Warehouse Manager'])->group(function () {
        Route::get('production-orders', [ProductionOrderController::class, 'index'])->name('production-orders.index');
        Route::get('production-orders/{productionOrder}', [ProductionOrderController::class, 'show'])->name('production-orders.show');
        Route::post('production-orders/{productionOrder}/recipe', [ProductionOrderController::class, 'saveRecipe'])->name('production-orders.recipe.save');
        Route::get('production-orders/{productionOrder}/recipe/print', [ProductionOrderController::class, 'printRecipe'])->name('production-orders.recipe.print');

        Route::get('production-jobs/{productionJob}', [ProductionJobController::class, 'show'])->name('production-jobs.show');
        Route::post('production-jobs/{productionJob}/assign', [ProductionJobController::class, 'assign'])->name('production-jobs.assign');
        Route::post('production-jobs/{productionJob}/status', [ProductionJobController::class, 'updateStatus'])->name('production-jobs.status');
        Route::post('production-jobs/{productionJob}/batch', [ProductionJobController::class, 'issueBatch'])->name('production-jobs.batch');
        Route::post('production-jobs/{productionJob}/output', [ProductionJobController::class, 'recordOutput'])->name('production-jobs.output');

        Route::resource('qc-inspections', QcInspectionController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['qc-inspections' => 'qcInspection']);

        Route::get('packing', [PackingController::class, 'index'])->name('packing.index');
        Route::get('packing/create', [PackingController::class, 'create'])->name('packing.create');
        Route::post('packing', [PackingController::class, 'store'])->name('packing.store');

        Route::get('finished-goods', [FinishedGoodsController::class, 'index'])->name('finished-goods.index');
        Route::post('finished-goods/issue-extra-stock', [FinishedGoodsController::class, 'issueExtraStock'])->name('finished-goods.issue');
    });

    // -------------------------------------------------------------
    // Delivery Challans (QC Team, Accounts, Logistics, Store & Admin)
    // -------------------------------------------------------------
    Route::middleware(['role:Admin|Managing Director|Chief Accountant|Accounts Officer|QC Inspector|QC|Store Keeper|Warehouse Manager'])->group(function () {
        Route::get('challans', [DeliveryChallanController::class, 'index'])->name('challans.index');
        Route::get('challans/create', [DeliveryChallanController::class, 'create'])->name('challans.create');
        Route::post('challans', [DeliveryChallanController::class, 'store'])->name('challans.store');
        Route::get('challans/{challan}', [DeliveryChallanController::class, 'show'])->name('challans.show');
        Route::get('challans/{challan}/print', [DeliveryChallanController::class, 'print'])->name('challans.print');
        Route::post('challans/{challan}/dispatch', [DeliveryChallanController::class, 'dispatch'])->name('challans.dispatch');
        Route::post('challans/{challan}/deliver', [DeliveryChallanController::class, 'deliver'])->name('challans.deliver');
    });

    // -------------------------------------------------------------
    // Accounts Clearances, Invoicing & Payments (Accounts & Admin)
    // -------------------------------------------------------------
    Route::middleware(['role:Admin|Managing Director|Chief Accountant|Accounts Officer'])->group(function () {
        Route::post('sales-orders/{salesOrder}/clearance', [AccountsClearanceController::class, 'evaluate'])->name('clearances.evaluate');
        Route::get('clearances', [AccountsClearanceController::class, 'index'])->name('clearances.index');
        Route::post('clearances/{clearance}/override', [AccountsClearanceController::class, 'override'])->name('clearances.override');
        Route::post('challans/{challan}/invoice', [SalesInvoiceController::class, 'storeFromChallan'])->name('challans.invoice');

        Route::get('invoices', [SalesInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [SalesInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/print', [SalesInvoiceController::class, 'print'])->name('invoices.print');
        Route::post('invoices/{invoice}/cancel', [SalesInvoiceController::class, 'cancel'])->name('invoices.cancel');

        Route::get('payments', [CustomerPaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/create', [CustomerPaymentController::class, 'create'])->name('payments.create');
        Route::post('payments', [CustomerPaymentController::class, 'store'])->name('payments.store');

        // Factory Overhead & Operating Expenses (OpEx Ledger)
        Route::get('expenses', [FactoryExpenseController::class, 'index'])->name('expenses.index');
        Route::post('expenses', [FactoryExpenseController::class, 'store'])->name('expenses.store');
        Route::put('expenses/{expense}', [FactoryExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('expenses/{expense}', [FactoryExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('expenses/print/monthly', [FactoryExpenseController::class, 'printMonthly'])->name('expenses.print');
    });

    // -------------------------------------------------------------
    // Accounts & Finance Portal (Double-entry ledger, multi-currency)
    // -------------------------------------------------------------
    Route::middleware(['role:Admin|Managing Director|Chief Accountant|Accounts Officer'])->group(function () {
        Route::get('accounts', AccountsDashboardController::class)->name('accounts.dashboard')->middleware('permission:accounts.view');

        // Universal debit/credit journal voucher
        Route::get('accounts/journal/create', [JournalEntryController::class, 'create'])->name('journal.create')->middleware('permission:journals.create');
        Route::post('accounts/journal', [JournalEntryController::class, 'store'])->name('journal.store')->middleware('permission:journals.create');
        Route::get('accounts/journal', [JournalEntryController::class, 'index'])->name('journal.index')->middleware('permission:journals.view');
        Route::get('accounts/journal/{journal}', [JournalEntryController::class, 'show'])->name('journal.show')->middleware('permission:journals.view');
        Route::post('accounts/journal/{journal}/post', [JournalEntryController::class, 'post'])->name('journal.post')->middleware('permission:journals.update');
        Route::post('accounts/journal/{journal}/void', [JournalEntryController::class, 'void'])->name('journal.void')->middleware('permission:journals.update');
        Route::delete('accounts/journal/{journal}', [JournalEntryController::class, 'destroy'])->name('journal.destroy')->middleware('permission:journals.delete');

        // Chart of accounts + posting rules
        Route::get('accounts/chart', [ChartOfAccountController::class, 'index'])->name('accounts.chart')->middleware('permission:accounts.view');
        Route::post('accounts/chart', [ChartOfAccountController::class, 'store'])->name('accounts.chart.store')->middleware('permission:accounts.create');
        Route::put('accounts/chart/{account}', [ChartOfAccountController::class, 'update'])->name('accounts.chart.update')->middleware('permission:accounts.update');
        Route::delete('accounts/chart/{account}', [ChartOfAccountController::class, 'destroy'])->name('accounts.chart.destroy')->middleware('permission:accounts.delete');
        Route::post('accounts/mappings/{key}', [ChartOfAccountController::class, 'updateMapping'])->name('accounts.mappings.update')->middleware('permission:accounts.update');

        // Currencies + exchange rates
        Route::get('accounts/currencies', [CurrencyController::class, 'index'])->name('accounts.currencies')->middleware('permission:currencies.view');
        Route::post('accounts/currencies', [CurrencyController::class, 'store'])->name('accounts.currencies.store')->middleware('permission:currencies.create');
        Route::put('accounts/currencies/{currency}', [CurrencyController::class, 'update'])->name('accounts.currencies.update')->middleware('permission:currencies.update');
        Route::post('accounts/currencies/{currency}/base', [CurrencyController::class, 'setBase'])->name('accounts.currencies.base')->middleware('permission:currencies.update');
        Route::delete('accounts/currencies/{currency}', [CurrencyController::class, 'destroy'])->name('accounts.currencies.destroy')->middleware('permission:currencies.delete');
        Route::post('accounts/rates', [CurrencyController::class, 'storeRate'])->name('accounts.rates.store')->middleware('permission:currencies.update');

        // Fiscal periods
        Route::get('accounts/periods', [AccountingReportController::class, 'periods'])->name('accounts.periods')->middleware('permission:fiscal_years.view');
        Route::post('accounts/periods/{period}/toggle', [AccountingReportController::class, 'togglePeriod'])->name('accounts.periods.toggle')->middleware('permission:fiscal_years.update');

        // Financial statements & registers
        Route::get('accounts/reports', [AccountingReportController::class, 'index'])->name('accounts.reports.index')->middleware('permission:accounting_reports.view');
        Route::get('accounts/reports/trial-balance', [AccountingReportController::class, 'trialBalance'])->name('accounts.reports.trial-balance')->middleware('permission:accounting_reports.view');
        Route::get('accounts/reports/ledger', [AccountingReportController::class, 'ledger'])->name('accounts.reports.ledger')->middleware('permission:accounting_reports.view');
        Route::get('accounts/reports/profit-loss', [AccountingReportController::class, 'profitLoss'])->name('accounts.reports.profit-loss')->middleware('permission:accounting_reports.view');
        Route::get('accounts/reports/balance-sheet', [AccountingReportController::class, 'balanceSheet'])->name('accounts.reports.balance-sheet')->middleware('permission:accounting_reports.view');
        Route::get('accounts/reports/journal-register', [AccountingReportController::class, 'journalRegister'])->name('accounts.reports.journal-register')->middleware('permission:accounting_reports.view');
        Route::get('accounts/reports/party-ledger', [AccountingReportController::class, 'partyLedger'])->name('accounts.reports.party-ledger')->middleware('permission:accounting_reports.view');

        // Accounts Payable: Supplier Bills & Payments
        Route::get('supplier-bills', [SupplierBillController::class, 'index'])->name('supplier-bills.index')->middleware('permission:supplier_bills.view');
        Route::get('supplier-bills/create', [SupplierBillController::class, 'create'])->name('supplier-bills.create')->middleware('permission:supplier_bills.create');
        Route::post('supplier-bills', [SupplierBillController::class, 'store'])->name('supplier-bills.store')->middleware('permission:supplier_bills.create');
        Route::get('supplier-bills/{supplier_bill}', [SupplierBillController::class, 'show'])->name('supplier-bills.show')->middleware('permission:supplier_bills.view');
        Route::delete('supplier-bills/{supplier_bill}', [SupplierBillController::class, 'destroy'])->name('supplier-bills.destroy')->middleware('permission:supplier_bills.delete');

        Route::get('supplier-payments', [SupplierPaymentController::class, 'index'])->name('supplier-payments.index')->middleware('permission:supplier_payments.view');
        Route::get('supplier-payments/create', [SupplierPaymentController::class, 'create'])->name('supplier-payments.create')->middleware('permission:supplier_payments.create');
        Route::post('supplier-payments', [SupplierPaymentController::class, 'store'])->name('supplier-payments.store')->middleware('permission:supplier_payments.create');
        Route::get('supplier-payments/{supplier_payment}', [SupplierPaymentController::class, 'show'])->name('supplier-payments.show')->middleware('permission:supplier_payments.view');
    });

    // -------------------------------------------------------------
    // Administration & Executive Analytics (Admin & Managing Director Only)
    // -------------------------------------------------------------
    Route::middleware(['role:Admin|Managing Director'])->group(function () {
        Route::get('reports-analytics', [ExecutiveReportController::class, 'index'])->name('reports-analytics.index');
        Route::post('users/departments', [UserController::class, 'storeDepartment'])->name('users.departments.store');
        Route::resource('users', UserController::class);
    });

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
