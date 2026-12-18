<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MedicineCategoryController;
use App\Http\Controllers\ManufacturerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PatientCustomerController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\StockReceiptController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryBatchController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\ExpiryManagementController;
use App\Http\Controllers\DispensingController;
use App\Http\Controllers\StockReconciliationController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SupplierInvoiceController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\SupplierReturnController;
use App\Http\Controllers\PosRegisterController;
use App\Http\Controllers\PosSessionController;
use App\Http\Controllers\PosSaleController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpensePaymentController;
use App\Http\Controllers\RecurringExpenseController;
use App\Http\Controllers\OutstandingExpenseController;
use App\Http\Controllers\ProfitAndLossReportController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\JournalEntryController;
use App\Http\Controllers\GeneralLedgerController;
use App\Http\Controllers\TrialBalanceReportController;
use App\Http\Controllers\Accounting\BalanceSheetReportController;
use App\Http\Controllers\Accounting\CashFlowStatementReportController;
use App\Http\Controllers\Accounting\FinancialPeriodController;
use App\Http\Controllers\MpesaC2bController;
use App\Http\Controllers\MpesaC2bReconciliationController;


/*
|--------------------------------------------------------------------------
| Guest Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');

});


/*
|--------------------------------------------------------------------------
| Authenticated Application Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Global Search
    |--------------------------------------------------------------------------
    */

    Route::get('/global-search', [GlobalSearchController::class, 'search'])
        ->name('global-search');


    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::patch('/notifications/{notification}/read', [
        NotificationController::class,
        'markRead',
    ])->name('notifications.read');

    Route::patch('/notifications/read-all', [
        NotificationController::class,
        'markAllRead',
    ])->name('notifications.read-all');


    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');


    /*
    |--------------------------------------------------------------------------
    | User Management
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:Administrator')->group(function () {

        Route::resource('users', UserController::class)
            ->except(['show', 'destroy']);

        Route::patch('/users/{user}/toggle-status', [
            UserController::class,
            'toggleStatus',
        ])->name('users.toggle-status');

        Route::patch('/users/{user}/reset-password', [
            UserController::class,
            'resetPassword',
        ])->name('users.reset-password');

    });


    /*
    |--------------------------------------------------------------------------
    | Roles and Permissions Management
    |--------------------------------------------------------------------------
    */

    Route::prefix('roles')
        ->name('roles.')
        ->group(function () {

            Route::get('/', [RoleController::class, 'index'])
                ->middleware('permission:roles.view')
                ->name('index');

            Route::get('/create', [RoleController::class, 'create'])
                ->middleware('permission:roles.create')
                ->name('create');

            Route::post('/', [RoleController::class, 'store'])
                ->middleware('permission:roles.create')
                ->name('store');

            Route::get('/{role}/edit', [RoleController::class, 'edit'])
                ->middleware('permission:roles.update')
                ->name('edit');

            Route::put('/{role}', [RoleController::class, 'update'])
                ->middleware('permission:roles.update')
                ->name('update');

            Route::delete('/{role}', [RoleController::class, 'destroy'])
                ->middleware('permission:roles.delete')
                ->name('destroy');

        });


    /*
    |--------------------------------------------------------------------------
    | Medicine Register
    |--------------------------------------------------------------------------
    */

    Route::prefix('medicines')
        ->name('medicines.')
        ->group(function () {

            Route::get('/', [MedicineController::class, 'index'])
                ->middleware('permission:medicines.view')
                ->name('index');

            Route::get('/create', [MedicineController::class, 'create'])
                ->middleware('permission:medicines.create')
                ->name('create');

            Route::post('/', [MedicineController::class, 'store'])
                ->middleware('permission:medicines.create')
                ->name('store');

            Route::patch('/{medicine}/toggle-status', [
                MedicineController::class,
                'toggleStatus',
            ])
                ->whereNumber('medicine')
                ->middleware('permission:medicines.update')
                ->name('toggle-status');

            Route::get('/{medicine}', [MedicineController::class, 'show'])
                ->whereNumber('medicine')
                ->middleware('permission:medicines.view')
                ->name('show');

            Route::get('/{medicine}/edit', [MedicineController::class, 'edit'])
                ->whereNumber('medicine')
                ->middleware('permission:medicines.update')
                ->name('edit');

            Route::put('/{medicine}', [MedicineController::class, 'update'])
                ->whereNumber('medicine')
                ->middleware('permission:medicines.update')
                ->name('update');

        });


    /*
    |--------------------------------------------------------------------------
    | Medicine Categories
    |--------------------------------------------------------------------------
    */

    Route::prefix('medicine-categories')
        ->name('medicine-categories.')
        ->group(function () {

            Route::get('/', [MedicineCategoryController::class, 'index'])
                ->middleware('permission:medicine-categories.view')
                ->name('index');

            Route::get('/create', [MedicineCategoryController::class, 'create'])
                ->middleware('permission:medicine-categories.create')
                ->name('create');

            Route::post('/', [MedicineCategoryController::class, 'store'])
                ->middleware('permission:medicine-categories.create')
                ->name('store');

            Route::get('/{medicineCategory}', [
                MedicineCategoryController::class,
                'show',
            ])
                ->whereNumber('medicineCategory')
                ->middleware('permission:medicine-categories.view')
                ->name('show');

            Route::get('/{medicineCategory}/edit', [
                MedicineCategoryController::class,
                'edit',
            ])
                ->whereNumber('medicineCategory')
                ->middleware('permission:medicine-categories.update')
                ->name('edit');

            Route::put('/{medicineCategory}', [
                MedicineCategoryController::class,
                'update',
            ])
                ->whereNumber('medicineCategory')
                ->middleware('permission:medicine-categories.update')
                ->name('update');

            Route::patch('/{medicineCategory}/toggle-status', [
                MedicineCategoryController::class,
                'toggleStatus',
            ])
                ->whereNumber('medicineCategory')
                ->middleware('permission:medicine-categories.update')
                ->name('toggle-status');

        });


    /*
    |--------------------------------------------------------------------------
    | Manufacturers
    |--------------------------------------------------------------------------
    */

    Route::prefix('manufacturers')
        ->name('manufacturers.')
        ->group(function () {

            Route::get('/', [ManufacturerController::class, 'index'])
                ->middleware('permission:manufacturers.view')
                ->name('index');

            Route::get('/create', [ManufacturerController::class, 'create'])
                ->middleware('permission:manufacturers.create')
                ->name('create');

            Route::post('/', [ManufacturerController::class, 'store'])
                ->middleware('permission:manufacturers.create')
                ->name('store');

            Route::get('/{manufacturer}', [ManufacturerController::class, 'show'])
                ->whereNumber('manufacturer')
                ->middleware('permission:manufacturers.view')
                ->name('show');

            Route::get('/{manufacturer}/edit', [ManufacturerController::class, 'edit'])
                ->whereNumber('manufacturer')
                ->middleware('permission:manufacturers.update')
                ->name('edit');

            Route::put('/{manufacturer}', [ManufacturerController::class, 'update'])
                ->whereNumber('manufacturer')
                ->middleware('permission:manufacturers.update')
                ->name('update');

            Route::patch('/{manufacturer}/toggle-status', [
                ManufacturerController::class,
                'toggleStatus',
            ])
                ->whereNumber('manufacturer')
                ->middleware('permission:manufacturers.update')
                ->name('toggle-status');

        });


    /*
    |--------------------------------------------------------------------------
    | Suppliers
    |--------------------------------------------------------------------------
    */

    Route::prefix('suppliers')
        ->name('suppliers.')
        ->group(function () {

            Route::get('/', [SupplierController::class, 'index'])
                ->middleware('permission:suppliers.view')
                ->name('index');

            Route::get('/create', [SupplierController::class, 'create'])
                ->middleware('permission:suppliers.create')
                ->name('create');

            Route::post('/', [SupplierController::class, 'store'])
                ->middleware('permission:suppliers.create')
                ->name('store');

            Route::get('/{supplier}', [SupplierController::class, 'show'])
                ->whereNumber('supplier')
                ->middleware('permission:suppliers.view')
                ->name('show');

            Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])
                ->whereNumber('supplier')
                ->middleware('permission:suppliers.update')
                ->name('edit');

            Route::put('/{supplier}', [SupplierController::class, 'update'])
                ->whereNumber('supplier')
                ->middleware('permission:suppliers.update')
                ->name('update');

            Route::patch('/{supplier}/toggle-status', [
                SupplierController::class,
                'toggleStatus',
            ])
                ->whereNumber('supplier')
                ->middleware('permission:suppliers.update')
                ->name('toggle-status');

        });


    /*
    |--------------------------------------------------------------------------
    | Patients and Customers
    |--------------------------------------------------------------------------
    */

    Route::prefix('patients-customers')
        ->name('patients-customers.')
        ->group(function () {

            Route::get('/', [PatientCustomerController::class, 'index'])
                ->middleware('permission:patients-customers.view')
                ->name('index');

            Route::get('/create', [PatientCustomerController::class, 'create'])
                ->middleware('permission:patients-customers.create')
                ->name('create');

            Route::post('/', [PatientCustomerController::class, 'store'])
                ->middleware('permission:patients-customers.create')
                ->name('store');

            Route::get('/{patients_customer}', [
                PatientCustomerController::class,
                'show',
            ])
                ->whereNumber('patients_customer')
                ->middleware('permission:patients-customers.view')
                ->name('show');

            Route::get('/{patients_customer}/edit', [
                PatientCustomerController::class,
                'edit',
            ])
                ->whereNumber('patients_customer')
                ->middleware('permission:patients-customers.update')
                ->name('edit');

            Route::put('/{patients_customer}', [
                PatientCustomerController::class,
                'update',
            ])
                ->whereNumber('patients_customer')
                ->middleware('permission:patients-customers.update')
                ->name('update');

            Route::patch('/{patients_customer}/toggle-status', [
                PatientCustomerController::class,
                'toggleStatus',
            ])
                ->whereNumber('patients_customer')
                ->middleware('permission:patients-customers.update')
                ->name('toggle-status');

        });


    /*
    |--------------------------------------------------------------------------
    | Prescriptions
    |--------------------------------------------------------------------------
    */

    Route::prefix('prescriptions')
        ->name('prescriptions.')
        ->group(function () {

            Route::get('/', [PrescriptionController::class, 'index'])
                ->middleware('permission:prescriptions.view')
                ->name('index');

            Route::get('/create', [PrescriptionController::class, 'create'])
                ->middleware('permission:prescriptions.create')
                ->name('create');

            Route::post('/', [PrescriptionController::class, 'store'])
                ->middleware('permission:prescriptions.create')
                ->name('store');

            Route::get('/{prescription}', [PrescriptionController::class, 'show'])
                ->whereNumber('prescription')
                ->middleware('permission:prescriptions.view')
                ->name('show');

            Route::get('/{prescription}/edit', [PrescriptionController::class, 'edit'])
                ->whereNumber('prescription')
                ->middleware('permission:prescriptions.update')
                ->name('edit');

            Route::put('/{prescription}', [PrescriptionController::class, 'update'])
                ->whereNumber('prescription')
                ->middleware('permission:prescriptions.update')
                ->name('update');

            Route::patch('/{prescription}/approve', [
                PrescriptionController::class,
                'approve',
            ])
                ->whereNumber('prescription')
                ->middleware('permission:prescriptions.review')
                ->name('approve');

            Route::patch('/{prescription}/reject', [
                PrescriptionController::class,
                'reject',
            ])
                ->whereNumber('prescription')
                ->middleware('permission:prescriptions.review')
                ->name('reject');

            Route::patch('/{prescription}/cancel', [
                PrescriptionController::class,
                'cancel',
            ])
                ->whereNumber('prescription')
                ->middleware('permission:prescriptions.cancel')
                ->name('cancel');

        });


    /*
    |--------------------------------------------------------------------------
    | Inventory Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/inventory', [InventoryController::class, 'index'])
        ->middleware('permission:inventory.view')
        ->name('inventory.index');


    /*
    |--------------------------------------------------------------------------
    | Stock Receipts
    |--------------------------------------------------------------------------
    */

    Route::prefix('stock-receipts')
        ->name('stock-receipts.')
        ->group(function () {

            Route::get('/', [StockReceiptController::class, 'index'])
                ->middleware('permission:stock-receipts.view')
                ->name('index');

            Route::get('/create', [StockReceiptController::class, 'create'])
                ->middleware('permission:stock-receipts.create')
                ->name('create');

            Route::post('/', [StockReceiptController::class, 'store'])
                ->middleware('permission:stock-receipts.create')
                ->name('store');

            Route::get('/{stockReceipt}', [StockReceiptController::class, 'show'])
                ->whereNumber('stockReceipt')
                ->middleware('permission:stock-receipts.view')
                ->name('show');

            Route::get('/{stockReceipt}/edit', [StockReceiptController::class, 'edit'])
                ->whereNumber('stockReceipt')
                ->middleware('permission:stock-receipts.update')
                ->name('edit');

            Route::put('/{stockReceipt}', [StockReceiptController::class, 'update'])
                ->whereNumber('stockReceipt')
                ->middleware('permission:stock-receipts.update')
                ->name('update');

            Route::patch('/{stockReceipt}/confirm', [
                StockReceiptController::class,
                'confirm',
            ])
                ->whereNumber('stockReceipt')
                ->middleware('permission:stock-receipts.confirm')
                ->name('confirm');

        });


    /*
    |--------------------------------------------------------------------------
    | Stock Adjustments
    |--------------------------------------------------------------------------
    */

    Route::prefix('stock-adjustments')
        ->name('stock-adjustments.')
        ->group(function () {

            Route::get('/', [StockAdjustmentController::class, 'index'])
                ->middleware('permission:stock-adjustments.view')
                ->name('index');

            Route::get('/create', [StockAdjustmentController::class, 'create'])
                ->middleware('permission:stock-adjustments.create')
                ->name('create');

            Route::post('/', [StockAdjustmentController::class, 'store'])
                ->middleware('permission:stock-adjustments.create')
                ->name('store');

            Route::get('/{stockAdjustment}', [
                StockAdjustmentController::class,
                'show',
            ])
                ->whereNumber('stockAdjustment')
                ->middleware('permission:stock-adjustments.view')
                ->name('show');

            Route::get('/{stockAdjustment}/edit', [
                StockAdjustmentController::class,
                'edit',
            ])
                ->whereNumber('stockAdjustment')
                ->middleware('permission:stock-adjustments.update')
                ->name('edit');

            Route::put('/{stockAdjustment}', [
                StockAdjustmentController::class,
                'update',
            ])
                ->whereNumber('stockAdjustment')
                ->middleware('permission:stock-adjustments.update')
                ->name('update');

            Route::patch('/{stockAdjustment}/submit', [
                StockAdjustmentController::class,
                'submit',
            ])
                ->whereNumber('stockAdjustment')
                ->middleware('permission:stock-adjustments.submit')
                ->name('submit');

            Route::patch('/{stockAdjustment}/approve', [
                StockAdjustmentController::class,
                'approve',
            ])
                ->whereNumber('stockAdjustment')
                ->middleware('permission:stock-adjustments.approve')
                ->name('approve');

            Route::patch('/{stockAdjustment}/reject', [
                StockAdjustmentController::class,
                'reject',
            ])
                ->whereNumber('stockAdjustment')
                ->middleware('permission:stock-adjustments.reject')
                ->name('reject');

        });


    /*
    |--------------------------------------------------------------------------
    | Medicine Batches
    |--------------------------------------------------------------------------
    */

    Route::prefix('inventory-batches')
        ->name('inventory-batches.')
        ->middleware('permission:inventory.view')
        ->group(function () {

            Route::get('/', [InventoryBatchController::class, 'index'])
                ->name('index');

            Route::get('/{inventoryBatch}', [InventoryBatchController::class, 'show'])
                ->whereNumber('inventoryBatch')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | Stock Movements
    |--------------------------------------------------------------------------
    */

    Route::prefix('stock-movements')
        ->name('stock-movements.')
        ->middleware('permission:inventory.view')
        ->group(function () {

            Route::get('/', [StockMovementController::class, 'index'])
                ->name('index');

            Route::get('/{stockMovement}', [StockMovementController::class, 'show'])
                ->whereNumber('stockMovement')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | Expiry Management
    |--------------------------------------------------------------------------
    */

    Route::prefix('expiry-management')
        ->name('expiry-management.')
        ->middleware('permission:inventory.view')
        ->group(function () {

            Route::get('/', [ExpiryManagementController::class, 'index'])
                ->name('index');

            Route::post('/refresh', [ExpiryManagementController::class, 'refresh'])
                ->name('refresh');

            Route::get('/{expiryAlert}', [ExpiryManagementController::class, 'show'])
                ->whereNumber('expiryAlert')
                ->name('show');

            Route::patch('/{expiryAlert}/acknowledge', [
                ExpiryManagementController::class,
                'acknowledge',
            ])
                ->whereNumber('expiryAlert')
                ->name('acknowledge');

            Route::patch('/{expiryAlert}/resolve', [
                ExpiryManagementController::class,
                'resolve',
            ])
                ->whereNumber('expiryAlert')
                ->name('resolve');

        });


    /*
    |--------------------------------------------------------------------------
    | Dispensing
    |--------------------------------------------------------------------------
    */

    Route::prefix('dispensings')
        ->name('dispensings.')
        ->middleware('permission:dispensings.view')
        ->group(function () {

            Route::get('/', [DispensingController::class, 'index'])
                ->name('index');

            Route::get('/create', [DispensingController::class, 'create'])
                ->middleware('permission:dispensings.create')
                ->name('create');

            Route::post('/', [DispensingController::class, 'store'])
                ->middleware('permission:dispensings.create')
                ->name('store');

            Route::get('/{dispensing}', [DispensingController::class, 'show'])
                ->whereNumber('dispensing')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | Stock Reconciliation
    |--------------------------------------------------------------------------
    */

    Route::prefix('stock-reconciliations')
        ->name('stock-reconciliations.')
        ->group(function () {

            Route::get('/', [StockReconciliationController::class, 'index'])
                ->middleware('permission:inventory.view')
                ->name('index');

            Route::get('/create', [StockReconciliationController::class, 'create'])
                ->middleware('permission:inventory.create')
                ->name('create');

            Route::post('/', [StockReconciliationController::class, 'store'])
                ->middleware('permission:inventory.create')
                ->name('store');

            Route::get('/{stockReconciliation}', [
                StockReconciliationController::class,
                'show',
            ])
                ->whereNumber('stockReconciliation')
                ->middleware('permission:inventory.view')
                ->name('show');

            Route::post('/{stockReconciliation}/start', [
                StockReconciliationController::class,
                'start',
            ])
                ->whereNumber('stockReconciliation')
                ->middleware('permission:inventory.update')
                ->name('start');

            Route::post('/{stockReconciliation}/items/{item}/count', [
                StockReconciliationController::class,
                'recordCount',
            ])
                ->whereNumber('stockReconciliation')
                ->whereNumber('item')
                ->middleware('permission:inventory.update')
                ->name('items.count');

            Route::post('/{stockReconciliation}/items/{item}/request-recount', [
                StockReconciliationController::class,
                'requestRecount',
            ])
                ->whereNumber('stockReconciliation')
                ->whereNumber('item')
                ->middleware('permission:inventory.update')
                ->name('items.request-recount');

            Route::post('/{stockReconciliation}/items/{item}/recount', [
                StockReconciliationController::class,
                'recordRecount',
            ])
                ->whereNumber('stockReconciliation')
                ->whereNumber('item')
                ->middleware('permission:inventory.update')
                ->name('items.recount');

            Route::post('/{stockReconciliation}/submit', [
                StockReconciliationController::class,
                'submit',
            ])
                ->whereNumber('stockReconciliation')
                ->middleware('permission:inventory.update')
                ->name('submit');

            Route::post('/{stockReconciliation}/begin-review', [
                StockReconciliationController::class,
                'beginReview',
            ])
                ->whereNumber('stockReconciliation')
                ->middleware('permission:inventory.update')
                ->name('begin-review');

            Route::post('/{stockReconciliation}/approve', [
                StockReconciliationController::class,
                'approve',
            ])
                ->whereNumber('stockReconciliation')
                ->middleware('permission:inventory.update')
                ->name('approve');

            Route::post('/{stockReconciliation}/reject', [
                StockReconciliationController::class,
                'reject',
            ])
                ->whereNumber('stockReconciliation')
                ->middleware('permission:inventory.update')
                ->name('reject');

            Route::post('/{stockReconciliation}/cancel', [
                StockReconciliationController::class,
                'cancel',
            ])
                ->whereNumber('stockReconciliation')
                ->middleware('permission:inventory.update')
                ->name('cancel');

        });


    /*
    |--------------------------------------------------------------------------
    | Purchase Orders
    |--------------------------------------------------------------------------
    */

    Route::prefix('purchase-orders')
        ->name('purchase-orders.')
        ->group(function () {

            Route::get('/', [PurchaseOrderController::class, 'index'])
                ->middleware('permission:purchase-orders.view')
                ->name('index');

            Route::get('/create', [PurchaseOrderController::class, 'create'])
                ->middleware('permission:purchase-orders.create')
                ->name('create');

            Route::post('/', [PurchaseOrderController::class, 'store'])
                ->middleware('permission:purchase-orders.create')
                ->name('store');

            Route::get('/{purchaseOrder}/edit', [
                PurchaseOrderController::class,
                'edit',
            ])
                ->whereNumber('purchaseOrder')
                ->middleware('permission:purchase-orders.update')
                ->name('edit');

            Route::put('/{purchaseOrder}', [
                PurchaseOrderController::class,
                'update',
            ])
                ->whereNumber('purchaseOrder')
                ->middleware('permission:purchase-orders.update')
                ->name('update');

            Route::post('/{purchaseOrder}/submit', [
                PurchaseOrderController::class,
                'submit',
            ])
                ->whereNumber('purchaseOrder')
                ->middleware('permission:purchase-orders.submit')
                ->name('submit');

            Route::post('/{purchaseOrder}/approve', [
                PurchaseOrderController::class,
                'approve',
            ])
                ->whereNumber('purchaseOrder')
                ->middleware('permission:purchase-orders.approve')
                ->name('approve');

            Route::post('/{purchaseOrder}/reject', [
                PurchaseOrderController::class,
                'reject',
            ])
                ->whereNumber('purchaseOrder')
                ->middleware('permission:purchase-orders.reject')
                ->name('reject');

            Route::post('/{purchaseOrder}/mark-sent', [
                PurchaseOrderController::class,
                'markSent',
            ])
                ->whereNumber('purchaseOrder')
                ->middleware('permission:purchase-orders.send')
                ->name('mark-sent');

            Route::post('/{purchaseOrder}/cancel', [
                PurchaseOrderController::class,
                'cancel',
            ])
                ->whereNumber('purchaseOrder')
                ->middleware('permission:purchase-orders.cancel')
                ->name('cancel');

            Route::get('/{purchaseOrder}', [
                PurchaseOrderController::class,
                'show',
            ])
                ->whereNumber('purchaseOrder')
                ->middleware('permission:purchase-orders.view')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | Supplier Invoices
    |--------------------------------------------------------------------------
    */

    Route::prefix('supplier-invoices')
        ->name('supplier-invoices.')
        ->group(function () {

            Route::get('/', [SupplierInvoiceController::class, 'index'])
                ->middleware('permission:supplier-invoices.view')
                ->name('index');

            Route::get('/create', [SupplierInvoiceController::class, 'create'])
                ->middleware('permission:supplier-invoices.create')
                ->name('create');

            Route::post('/', [SupplierInvoiceController::class, 'store'])
                ->middleware('permission:supplier-invoices.create')
                ->name('store');

            Route::post('/{supplierInvoice}/submit', [
                SupplierInvoiceController::class,
                'submit',
            ])
                ->whereNumber('supplierInvoice')
                ->middleware('permission:supplier-invoices.submit')
                ->name('submit');

            Route::post('/{supplierInvoice}/approve', [
                SupplierInvoiceController::class,
                'approve',
            ])
                ->whereNumber('supplierInvoice')
                ->middleware('permission:supplier-invoices.approve')
                ->name('approve');

            Route::post('/{supplierInvoice}/reject', [
                SupplierInvoiceController::class,
                'reject',
            ])
                ->whereNumber('supplierInvoice')
                ->middleware('permission:supplier-invoices.reject')
                ->name('reject');

            Route::post('/{supplierInvoice}/cancel', [
                SupplierInvoiceController::class,
                'cancel',
            ])
                ->whereNumber('supplierInvoice')
                ->middleware('permission:supplier-invoices.cancel')
                ->name('cancel');

            Route::get('/{supplierInvoice}/attachment', [
                SupplierInvoiceController::class,
                'downloadAttachment',
            ])
                ->whereNumber('supplierInvoice')
                ->middleware('permission:supplier-invoices.attachment.download')
                ->name('attachment');

            Route::get('/{supplierInvoice}/edit', [
                SupplierInvoiceController::class,
                'edit',
            ])
                ->whereNumber('supplierInvoice')
                ->middleware('permission:supplier-invoices.update')
                ->name('edit');

            Route::put('/{supplierInvoice}', [
                SupplierInvoiceController::class,
                'update',
            ])
                ->whereNumber('supplierInvoice')
                ->middleware('permission:supplier-invoices.update')
                ->name('update');

            Route::get('/{supplierInvoice}', [
                SupplierInvoiceController::class,
                'show',
            ])
                ->whereNumber('supplierInvoice')
                ->middleware('permission:supplier-invoices.view')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | Supplier Payments
    |--------------------------------------------------------------------------
    */

    Route::prefix('supplier-payments')
        ->name('supplier-payments.')
        ->group(function () {

            Route::get('/', [SupplierPaymentController::class, 'index'])
                ->middleware('permission:supplier-payments.view')
                ->name('index');

            Route::get('/create', [SupplierPaymentController::class, 'create'])
                ->middleware('permission:supplier-payments.create')
                ->name('create');

            Route::post('/', [SupplierPaymentController::class, 'store'])
                ->middleware('permission:supplier-payments.create')
                ->name('store');

            Route::get('/{supplierPayment}', [
                SupplierPaymentController::class,
                'show',
            ])
                ->whereNumber('supplierPayment')
                ->middleware('permission:supplier-payments.view')
                ->name('show');

            Route::get('/{supplierPayment}/edit', [
                SupplierPaymentController::class,
                'edit',
            ])
                ->whereNumber('supplierPayment')
                ->middleware('permission:supplier-payments.update')
                ->name('edit');

            Route::put('/{supplierPayment}', [
                SupplierPaymentController::class,
                'update',
            ])
                ->whereNumber('supplierPayment')
                ->middleware('permission:supplier-payments.update')
                ->name('update');

            Route::post('/{supplierPayment}/post', [
                SupplierPaymentController::class,
                'post',
            ])
                ->whereNumber('supplierPayment')
                ->middleware('permission:supplier-payments.post')
                ->name('post');

            Route::post('/{supplierPayment}/void', [
                SupplierPaymentController::class,
                'void',
            ])
                ->whereNumber('supplierPayment')
                ->middleware('permission:supplier-payments.void')
                ->name('void');

        });


    /*
    |--------------------------------------------------------------------------
    | Supplier Returns
    |--------------------------------------------------------------------------
    */

    Route::prefix('supplier-returns')
        ->name('supplier-returns.')
        ->group(function () {

            Route::get('/', [SupplierReturnController::class, 'index'])
                ->middleware('permission:supplier-returns.view')
                ->name('index');

            Route::get('/create', [SupplierReturnController::class, 'create'])
                ->middleware('permission:supplier-returns.create')
                ->name('create');

            Route::post('/', [SupplierReturnController::class, 'store'])
                ->middleware('permission:supplier-returns.create')
                ->name('store');

            Route::get('/{supplierReturn}/edit', [
                SupplierReturnController::class,
                'edit',
            ])
                ->whereNumber('supplierReturn')
                ->middleware('permission:supplier-returns.update')
                ->name('edit');

            Route::put('/{supplierReturn}', [
                SupplierReturnController::class,
                'update',
            ])
                ->whereNumber('supplierReturn')
                ->middleware('permission:supplier-returns.update')
                ->name('update');

            Route::post('/{supplierReturn}/submit', [
                SupplierReturnController::class,
                'submit',
            ])
                ->whereNumber('supplierReturn')
                ->middleware('permission:supplier-returns.submit')
                ->name('submit');

            Route::post('/{supplierReturn}/approve', [
                SupplierReturnController::class,
                'approve',
            ])
                ->whereNumber('supplierReturn')
                ->middleware('permission:supplier-returns.approve')
                ->name('approve');

            Route::post('/{supplierReturn}/reject', [
                SupplierReturnController::class,
                'reject',
            ])
                ->whereNumber('supplierReturn')
                ->middleware('permission:supplier-returns.reject')
                ->name('reject');

            Route::post('/{supplierReturn}/process', [
                SupplierReturnController::class,
                'process',
            ])
                ->whereNumber('supplierReturn')
                ->middleware('permission:supplier-returns.process')
                ->name('process');

            Route::post('/{supplierReturn}/cancel', [
                SupplierReturnController::class,
                'cancel',
            ])
                ->whereNumber('supplierReturn')
                ->middleware('permission:supplier-returns.cancel')
                ->name('cancel');

            Route::get('/{supplierReturn}', [
                SupplierReturnController::class,
                'show',
            ])
                ->whereNumber('supplierReturn')
                ->middleware('permission:supplier-returns.view')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | POS Register Management
    |--------------------------------------------------------------------------
    */

    Route::prefix('pos/registers')
        ->name('pos.registers.')
        ->group(function () {

            Route::get('/', [PosRegisterController::class, 'index'])
                ->middleware('permission:pos.registers.view')
                ->name('index');

            Route::get('/create', [PosRegisterController::class, 'create'])
                ->middleware('permission:pos.registers.create')
                ->name('create');

            Route::post('/', [PosRegisterController::class, 'store'])
                ->middleware('permission:pos.registers.create')
                ->name('store');

            Route::get('/{register}', [PosRegisterController::class, 'show'])
                ->whereNumber('register')
                ->middleware('permission:pos.registers.view')
                ->name('show');

            Route::get('/{register}/edit', [PosRegisterController::class, 'edit'])
                ->whereNumber('register')
                ->middleware('permission:pos.registers.update')
                ->name('edit');

            Route::put('/{register}', [PosRegisterController::class, 'update'])
                ->whereNumber('register')
                ->middleware('permission:pos.registers.update')
                ->name('update');

            Route::post('/{register}/toggle-status', [
                PosRegisterController::class,
                'toggleStatus',
            ])
                ->whereNumber('register')
                ->middleware('permission:pos.registers.update')
                ->name('toggle-status');

        });


    /*
    |--------------------------------------------------------------------------
    | POS Operating Sessions
    |--------------------------------------------------------------------------
    */

    Route::prefix('pos/sessions')
        ->name('pos.sessions.')
        ->group(function () {

            Route::get('/', [PosSessionController::class, 'index'])
                ->middleware('permission:pos.sessions.view')
                ->name('index');

            Route::get('/{session}', [PosSessionController::class, 'show'])
                ->whereNumber('session')
                ->middleware('permission:pos.sessions.view')
                ->name('show');

            Route::post('/{session}/cash-movements', [
                PosSessionController::class,
                'storeCashMovement',
            ])
                ->whereNumber('session')
                ->middleware('permission:pos.cash-movements.create')
                ->name('cash-movements.store');

            Route::get('/{session}/close', [
                PosSessionController::class,
                'createClose',
            ])
                ->whereNumber('session')
                ->middleware('permission:pos.sessions.close')
                ->name('close.create');

            Route::post('/{session}/close', [
                PosSessionController::class,
                'close',
            ])
                ->whereNumber('session')
                ->middleware('permission:pos.sessions.close')
                ->name('close');

        });


    /*
    |--------------------------------------------------------------------------
    | POS Register Session Opening
    |--------------------------------------------------------------------------
    */

    Route::prefix('pos/registers/{register}')
        ->name('pos.registers.sessions.')
        ->group(function () {

            Route::get('/open-session', [PosSessionController::class, 'create'])
                ->whereNumber('register')
                ->middleware('permission:pos.sessions.open')
                ->name('create');

            Route::post('/open-session', [PosSessionController::class, 'store'])
                ->whereNumber('register')
                ->middleware('permission:pos.sessions.open')
                ->name('store');

        });


    /*
    |--------------------------------------------------------------------------
    | POS Sales
    |--------------------------------------------------------------------------
    */

    Route::prefix('pos/sales')
        ->name('pos.sales.')
        ->group(function () {

            Route::get('/', [PosSaleController::class, 'index'])
                ->middleware('permission:pos.sales.view')
                ->name('index');

            Route::get('/create', [PosSaleController::class, 'create'])
                ->middleware('permission:pos.sales.create')
                ->name('create');

            Route::post('/', [PosSaleController::class, 'store'])
                ->middleware('permission:pos.sales.create')
                ->name('store');

            Route::get('/medicines/search', [
                PosSaleController::class,
                'searchMedicines',
            ])
                ->middleware('permission:pos.sales.create')
                ->name('medicines.search');

            Route::get('/{sale}', [PosSaleController::class, 'show'])
                ->whereNumber('sale')
                ->middleware('permission:pos.sales.view')
                ->name('show');

            Route::patch('/{sale}/details', [
                PosSaleController::class,
                'updateDetails',
            ])
                ->whereNumber('sale')
                ->middleware('permission:pos.sales.create')
                ->name('details.update');

            Route::post('/{sale}/items', [
                PosSaleController::class,
                'addItem',
            ])
                ->whereNumber('sale')
                ->middleware('permission:pos.sales.create')
                ->name('items.store');

            Route::put('/{sale}/items/{item}', [
                PosSaleController::class,
                'updateItem',
            ])
                ->whereNumber('sale')
                ->whereNumber('item')
                ->middleware('permission:pos.sales.create')
                ->name('items.update');

            Route::delete('/{sale}/items/{item}', [
                PosSaleController::class,
                'removeItem',
            ])
                ->whereNumber('sale')
                ->whereNumber('item')
                ->middleware('permission:pos.sales.create')
                ->name('items.destroy');

            Route::post('/{sale}/mpesa/initiate', [
                PosSaleController::class,
                'initiateMpesaPayment',
            ])
                ->whereNumber('sale')
                ->middleware('permission:pos.sales.create')
                ->name('mpesa.initiate');

            Route::post('/{sale}/complete', [
                PosSaleController::class,
                'complete',
            ])
                ->whereNumber('sale')
                ->middleware('permission:pos.sales.complete')
                ->name('complete');

            Route::post('/{sale}/payments', [
                PosSaleController::class,
                'recordPayment',
            ])
                ->whereNumber('sale')
                ->middleware('permission:pos.sales.complete')
                ->name('payments.store');

        });


    /*
    |--------------------------------------------------------------------------
    | Customer Account Payments
    |--------------------------------------------------------------------------
    */

    Route::prefix('customer-account-payments')
        ->name('customer-account-payments.')
        ->controller(\App\Http\Controllers\CustomerAccountPaymentController::class)
        ->group(function () {

            Route::get('/', 'index')
                ->middleware('permission:pos.sales.view')
                ->name('index');

            Route::get('/create', 'create')
                ->middleware('permission:pos.sales.create')
                ->name('create');

            Route::post('/', 'store')
                ->middleware('permission:pos.sales.create')
                ->name('store');

            Route::get('/customer/{customer}', 'customer')
                ->whereNumber('customer')
                ->middleware('permission:pos.sales.view')
                ->name('customer');

            Route::get('/{payment}', 'show')
                ->whereNumber('payment')
                ->middleware('permission:pos.sales.view')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | Expense Categories
    |--------------------------------------------------------------------------
    */

    Route::prefix('expense-categories')
        ->name('expense-categories.')
        ->controller(ExpenseCategoryController::class)
        ->group(function () {

            Route::get('/', 'index')
                ->middleware('permission:expense-categories.view')
                ->name('index');

            Route::get('/create', 'create')
                ->middleware('permission:expense-categories.create')
                ->name('create');

            Route::post('/', 'store')
                ->middleware('permission:expense-categories.create')
                ->name('store');

            Route::get('/{expenseCategory}/edit', 'edit')
                ->whereNumber('expenseCategory')
                ->middleware('permission:expense-categories.edit')
                ->name('edit');

            Route::put('/{expenseCategory}', 'update')
                ->whereNumber('expenseCategory')
                ->middleware('permission:expense-categories.edit')
                ->name('update');

            Route::patch('/{expenseCategory}/toggle-status', 'toggleStatus')
                ->whereNumber('expenseCategory')
                ->middleware('permission:expense-categories.edit')
                ->name('toggle-status');

        });


    /*
    |--------------------------------------------------------------------------
    | Outstanding Expenses
    |--------------------------------------------------------------------------
    */

    Route::get('/expenses/outstanding', [
        OutstandingExpenseController::class,
        'index',
    ])
        ->middleware('permission:expenses.outstanding.view')
        ->name('expenses.outstanding');


    /*
    |--------------------------------------------------------------------------
    | Expense Management
    |--------------------------------------------------------------------------
    */

    Route::prefix('expenses')
        ->name('expenses.')
        ->controller(ExpenseController::class)
        ->group(function () {

            Route::get('/', 'index')
                ->middleware('permission:expenses.view')
                ->name('index');

            Route::get('/create', 'create')
                ->middleware('permission:expenses.create')
                ->name('create');

            Route::post('/', 'store')
                ->middleware('permission:expenses.create')
                ->name('store');

            Route::get('/{expense}/edit', 'edit')
                ->whereNumber('expense')
                ->middleware('permission:expenses.edit')
                ->name('edit');

            Route::put('/{expense}', 'update')
                ->whereNumber('expense')
                ->middleware('permission:expenses.edit')
                ->name('update');

            Route::post('/{expense}/post', 'post')
                ->whereNumber('expense')
                ->middleware('permission:expenses.post')
                ->name('post');

            Route::post('/{expense}/void', 'void')
                ->whereNumber('expense')
                ->middleware('permission:expenses.void')
                ->name('void');

            Route::get('/{expense}', 'show')
                ->whereNumber('expense')
                ->middleware('permission:expenses.view')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | Expense Payments
    |--------------------------------------------------------------------------
    */

    Route::prefix('expenses/{expense}/payments')
        ->name('expenses.payments.')
        ->controller(ExpensePaymentController::class)
        ->group(function () {

            Route::get('/create', 'create')
                ->whereNumber('expense')
                ->middleware('permission:expenses.payments.create')
                ->name('create');

            Route::post('/', 'store')
                ->whereNumber('expense')
                ->middleware('permission:expenses.payments.create')
                ->name('store');

            Route::get('/{payment}/edit', 'edit')
                ->whereNumber('expense')
                ->whereNumber('payment')
                ->middleware('permission:expenses.payments.edit')
                ->name('edit');

            Route::put('/{payment}', 'update')
                ->whereNumber('expense')
                ->whereNumber('payment')
                ->middleware('permission:expenses.payments.edit')
                ->name('update');

            Route::post('/{payment}/post', 'post')
                ->whereNumber('expense')
                ->whereNumber('payment')
                ->middleware('permission:expenses.payments.post')
                ->name('post');

            Route::post('/{payment}/void', 'void')
                ->whereNumber('expense')
                ->whereNumber('payment')
                ->middleware('permission:expenses.payments.void')
                ->name('void');

        });


    /*
    |--------------------------------------------------------------------------
    | Recurring Expenses
    |--------------------------------------------------------------------------
    */

    Route::prefix('recurring-expenses')
        ->name('recurring-expenses.')
        ->controller(RecurringExpenseController::class)
        ->group(function () {

            Route::get('/', 'index')
                ->middleware('permission:recurring-expenses.view')
                ->name('index');

            Route::get('/create', 'create')
                ->middleware('permission:recurring-expenses.create')
                ->name('create');

            Route::post('/', 'store')
                ->middleware('permission:recurring-expenses.create')
                ->name('store');

            Route::get('/{recurringExpense}/edit', 'edit')
                ->whereNumber('recurringExpense')
                ->middleware('permission:recurring-expenses.edit')
                ->name('edit');

            Route::put('/{recurringExpense}', 'update')
                ->whereNumber('recurringExpense')
                ->middleware('permission:recurring-expenses.edit')
                ->name('update');

            Route::post('/{recurringExpense}/generate', 'generate')
                ->whereNumber('recurringExpense')
                ->middleware('permission:recurring-expenses.generate')
                ->name('generate');

            Route::patch('/{recurringExpense}/pause', 'pause')
                ->whereNumber('recurringExpense')
                ->middleware('permission:recurring-expenses.manage')
                ->name('pause');

            Route::patch('/{recurringExpense}/resume', 'resume')
                ->whereNumber('recurringExpense')
                ->middleware('permission:recurring-expenses.manage')
                ->name('resume');

            Route::patch('/{recurringExpense}/complete', 'complete')
                ->whereNumber('recurringExpense')
                ->middleware('permission:recurring-expenses.manage')
                ->name('complete');

            Route::get('/{recurringExpense}', 'show')
                ->whereNumber('recurringExpense')
                ->middleware('permission:recurring-expenses.view')
                ->name('show');

        });


    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */

    Route::prefix('reports')
        ->name('reports.')
        ->group(function () {

            Route::prefix('accounting/profit-and-loss')
                ->name('profit-and-loss.')
                ->controller(ProfitAndLossReportController::class)
                ->group(function () {

                    Route::get('/', 'index')
                        ->middleware('permission:accounting.reports.view')
                        ->name('index');

                    Route::get('/print', 'print')
                        ->middleware('permission:accounting.reports.view')
                        ->name('print');

                    Route::get('/csv', 'csv')
                        ->middleware('permission:accounting.reports.view')
                        ->name('csv');

                });

            Route::get('/inventory', [
                InventoryReportController::class,
                'index',
            ])
                ->middleware('permission:inventory.view')
                ->name('inventory.index');

            Route::prefix('sales')
                ->name('sales.')
                ->middleware('permission:pos.sales.view')
                ->controller(SalesReportController::class)
                ->group(function () {

                    Route::get('/', 'index')->name('index');

                    Route::get('/print', 'print')->name('print');

                    Route::get('/export-csv', 'exportCsv')->name('csv');

                });

        });


    /*
    |--------------------------------------------------------------------------
    | Accounting
    |--------------------------------------------------------------------------
    */

    Route::prefix('accounting')
        ->name('accounting.')
        ->group(function () {

            /*
            | General Ledger
            */

            Route::middleware('permission:accounting.ledger.view')
                ->group(function () {

                    Route::get('ledger', [
                        GeneralLedgerController::class,
                        'index',
                    ])->name('ledger.index');

                    Route::get('ledger/accounts/{account}', [
                        GeneralLedgerController::class,
                        'account',
                    ])
                        ->whereNumber('account')
                        ->name('ledger.account');

                });


            /*
            | Chart of Accounts
            */

            Route::resource('accounts', AccountController::class)
                ->except(['show']);

            Route::patch('accounts/{account}/toggle-status', [
                AccountController::class,
                'toggleStatus',
            ])
                ->whereNumber('account')
                ->name('accounts.toggle-status');


            /*
            | Journal Entries
            */

            Route::middleware('permission:accounting.journals.view')
                ->group(function () {

                    Route::get('journals', [
                        JournalEntryController::class,
                        'index',
                    ])->name('journals.index');

                    Route::get('journals/{journal}', [
                        JournalEntryController::class,
                        'show',
                    ])
                        ->whereNumber('journal')
                        ->name('journals.show');

                });

            Route::middleware('permission:accounting.journals.create')
                ->group(function () {

                    Route::get('journals/create', [
                        JournalEntryController::class,
                        'create',
                    ])->name('journals.create');

                    Route::post('journals', [
                        JournalEntryController::class,
                        'store',
                    ])->name('journals.store');

                });

            Route::middleware('permission:accounting.journals.update')
                ->group(function () {

                    Route::get('journals/{journal}/edit', [
                        JournalEntryController::class,
                        'edit',
                    ])
                        ->whereNumber('journal')
                        ->name('journals.edit');

                    Route::put('journals/{journal}', [
                        JournalEntryController::class,
                        'update',
                    ])
                        ->whereNumber('journal')
                        ->name('journals.update');

                    Route::delete('journals/{journal}', [
                        JournalEntryController::class,
                        'destroy',
                    ])
                        ->whereNumber('journal')
                        ->name('journals.destroy');

                });

            Route::post('journals/{journal}/post', [
                JournalEntryController::class,
                'post',
            ])
                ->whereNumber('journal')
                ->middleware('permission:accounting.journals.post')
                ->name('journals.post');

            Route::post('journals/{journal}/reverse', [
                JournalEntryController::class,
                'reverse',
            ])
                ->whereNumber('journal')
                ->middleware('permission:accounting.journals.reverse')
                ->name('journals.reverse');

        });


    /*
    |--------------------------------------------------------------------------
    | Trial Balance Report
    |--------------------------------------------------------------------------
    */

    Route::prefix('reports/trial-balance')
        ->name('reports.trial-balance.')
        ->controller(TrialBalanceReportController::class)
        ->group(function () {

            Route::get('/', 'index')->name('index');

            Route::get('/print', 'print')->name('print');

            Route::get('/export-csv', 'exportCsv')->name('csv');

        });


    /*
    |--------------------------------------------------------------------------
    | Balance Sheet Report
    |--------------------------------------------------------------------------
    */

    Route::prefix('accounting/balance-sheet')
        ->name('reports.balance-sheet.')
        ->controller(BalanceSheetReportController::class)
        ->group(function () {

            Route::get('/', 'index')->name('index');

            Route::get('/print', 'print')->name('print');

            Route::get('/csv', 'csv')->name('csv');

        });


    /*
    |--------------------------------------------------------------------------
    | Cash Flow Statement Report
    |--------------------------------------------------------------------------
    */

    Route::prefix('accounting/cash-flow')
        ->name('reports.cash-flow.')
        ->controller(CashFlowStatementReportController::class)
        ->group(function () {

            Route::get('/', 'index')->name('index');

            Route::get('/print', 'print')->name('print');

            Route::get('/csv', 'csv')->name('csv');

        });


    /*
    |--------------------------------------------------------------------------
    | Financial Period Management
    |--------------------------------------------------------------------------
    */

    Route::prefix('accounting/financial-periods')
        ->name('accounting-periods.')
        ->controller(FinancialPeriodController::class)
        ->group(function () {

            Route::get('/', 'index')->name('index');

            Route::get('/create', 'create')->name('create');

            Route::post('/', 'store')->name('store');

            Route::get('/audit', 'audit')->name('audit');

            Route::get('/{financialYear}', 'show')
                ->whereNumber('financialYear')
                ->name('show');

            Route::post('/{financialYear}/set-current', 'setCurrent')
                ->whereNumber('financialYear')
                ->name('set-current');

            Route::post('/{financialYear}/close', 'closeFinancialYear')
                ->whereNumber('financialYear')
                ->name('financial-year.close');

            Route::post('/{financialYear}/reopen', 'reopenFinancialYear')
                ->whereNumber('financialYear')
                ->name('financial-year.reopen');

            Route::post('/periods/{period}/close', 'closePeriod')
                ->whereNumber('period')
                ->name('period.close');

            Route::post('/periods/{period}/reopen', 'reopenPeriod')
                ->whereNumber('period')
                ->name('period.reopen');

            Route::post('/periods/{period}/lock', 'lockPeriod')
                ->whereNumber('period')
                ->name('period.lock');

            Route::post('/periods/{period}/unlock', 'unlockPeriod')
                ->whereNumber('period')
                ->name('period.unlock');

        });


    /*
    |--------------------------------------------------------------------------
    | Cash Deposits
    |--------------------------------------------------------------------------
    */

    Route::prefix('cash-deposits')
        ->name('cash-deposits.')
        ->controller(\App\Http\Controllers\CashDepositController::class)
        ->group(function () {

            Route::get('/', 'index')
                ->middleware('permission:cash-deposits.view')
                ->name('index');

            Route::get('/create', 'create')
                ->middleware('permission:cash-deposits.create')
                ->name('create');

            Route::post('/', 'store')
                ->middleware('permission:cash-deposits.create')
                ->name('store');

            Route::post('/{cashDeposit}/confirm', 'confirm')
                ->whereNumber('cashDeposit')
                ->middleware('permission:cash-deposits.confirm')
                ->name('confirm');

            Route::post('/{cashDeposit}/cancel', 'cancel')
                ->whereNumber('cashDeposit')
                ->middleware('permission:cash-deposits.cancel')
                ->name('cancel');

            Route::get('/{cashDeposit}', 'show')
                ->whereNumber('cashDeposit')
                ->middleware('permission:cash-deposits.view')
                ->name('show');

        });

});


/*
|--------------------------------------------------------------------------
| Public Safaricom M-Pesa STK Callback
|--------------------------------------------------------------------------
|
| This endpoint must remain outside the auth middleware group.
| Safaricom calls it directly after an STK Push transaction.
|
*/

Route::post('/pos/sales/mpesa/stk/callback', [
    PosSaleController::class,
    'mpesaStkCallback',
])->name('pos.sales.mpesa.callbacks.stk');
/*
|--------------------------------------------------------------------------
| Public M-Pesa C2B Callbacks
|--------------------------------------------------------------------------
|
| These endpoints receive direct Paybill and Buy Goods payment
| notifications from Safaricom.
|
*/

Route::prefix('payments/c2b')
    ->name('payments.c2b.')
    ->controller(MpesaC2bController::class)
    ->group(function () {

        Route::post('/validation', 'validation')
            ->name('validation');

        Route::post('/confirmation', 'confirmation')
            ->name('confirmation');

    });
/*
|--------------------------------------------------------------------------
| M-Pesa C2B Reconciliation
|--------------------------------------------------------------------------
*/

Route::prefix('pos/mpesa-c2b')
    ->name('pos.mpesa-c2b.')
    ->controller(MpesaC2bReconciliationController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');

        Route::post('/{transaction}/reconcile', 'reconcile')
            ->name('reconcile');
    });
