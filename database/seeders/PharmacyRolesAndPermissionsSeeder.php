<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PharmacyRolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);

        // Clear cached permissions before making changes.
        $registrar->forgetCachedPermissions();

        /*
        |--------------------------------------------------------------------------
        | System Permissions
        |--------------------------------------------------------------------------
        */

        $permissions = [

            // Dashboard
            'dashboard.view',

            // User Management
            'users.view',
            'users.create',
            'users.update',
            'users.deactivate',
            'users.reset-password',

            // Roles and Permissions
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'roles.assign-permissions',

            // Medicines
            'medicines.view',
            'medicines.create',
            'medicines.update',
            'medicines.delete',

            // Medicine Categories and Manufacturers
            'medicine-categories.view',
            'medicine-categories.create',
            'medicine-categories.update',
            'medicine-categories.delete',

            'manufacturers.view',
            'manufacturers.create',
            'manufacturers.update',
            'manufacturers.delete',

            // Inventory
            'inventory.view',
            'inventory.receive',
            'inventory.adjust',
            'inventory.stock-count',

            // Inventory Batches and Expiry
            'inventory.batches.view',
            'inventory.batches.create',
            'inventory.batches.update',
            'inventory.batches.delete',
            'inventory.movements.view',
            'inventory.expiry.view',

            // Suppliers
            'suppliers.view',
            'suppliers.create',
            'suppliers.update',
            'suppliers.delete',

            // Purchases
            'purchases.view',
            'purchases.create',
            'purchases.receive',
            'purchases.cancel',

            // Sales and POS
            'sales.view',
            'sales.create',
            'sales.void',
            'sales.apply-discount',

            // Payments
            'payments.view',
            'payments.process',
            'payments.refund',

            // Prescriptions
            'prescriptions.view',
            'prescriptions.create',
            'prescriptions.dispense',

            // Customers and Patients
            'customers.view',
            'customers.create',
            'customers.update',

            // Customer Account Payments
            'customer-account-payments.view',
            'customer-account-payments.create',
            'customer-account-payments.edit',
            'customer-account-payments.void',

            // Expenses
            'expenses.view',
            'expenses.create',
            'expenses.edit',
            'expenses.update',
            'expenses.post',
            'expenses.void',
            'expenses.delete',

            // Expense Categories
            'expense-categories.view',
            'expense-categories.create',
            'expense-categories.edit',

            // Expense Payments
            'expenses.payments.create',
            'expenses.payments.edit',
            'expenses.payments.post',
            'expenses.payments.void',

            // Outstanding Expenses
            'expenses.outstanding.view',

            // Recurring Expenses
            'recurring-expenses.view',
            'recurring-expenses.create',
            'recurring-expenses.edit',
            'recurring-expenses.generate',
            'recurring-expenses.manage',

            // General Reports
            'reports.view',
            'reports.export',
            'reports.print',

            // Accounting Reports
            'accounting.reports.view',
            'accounting.reports.export',

            // Chart of Accounts
            'accounting.accounts.view',
            'accounting.accounts.create',
            'accounting.accounts.update',
            'accounting.accounts.delete',

            // Journal Entries
            'accounting.journals.view',
            'accounting.journals.create',
            'accounting.journals.update',
            'accounting.journals.post',
            'accounting.journals.reverse',

            // General Ledger
            'accounting.ledger.view',

            // Cash Deposits
            'cash-deposits.view',
            'cash-deposits.create',
            'cash-deposits.confirm',
            'cash-deposits.cancel',

            // Settings
            'settings.view',
            'settings.update',
        ];

        /*
        |--------------------------------------------------------------------------
        | Create Permissions
        |--------------------------------------------------------------------------
        */

        foreach (array_unique($permissions) as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Create Roles
        |--------------------------------------------------------------------------
        */

        $roleNames = [
            'Administrator',
            'Pharmacist',
            'Pharmacy Technician',
            'Cashier',
            'Storekeeper',
            'Accountant',
        ];

        foreach ($roleNames as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Administrator
        |--------------------------------------------------------------------------
        | Administrator receives every permission registered under web.
        */

        $administrator = Role::findByName('Administrator', 'web');

        $administrator->syncPermissions(
            Permission::where('guard_name', 'web')->get()
        );

        /*
        |--------------------------------------------------------------------------
        | Role-Specific Permissions
        |--------------------------------------------------------------------------
        */

        $rolePermissions = [

            'Pharmacist' => [

                'dashboard.view',

                'medicines.view',
                'medicines.create',
                'medicines.update',

                'medicine-categories.view',
                'manufacturers.view',

                'inventory.view',
                'inventory.batches.view',
                'inventory.movements.view',
                'inventory.expiry.view',

                'prescriptions.view',
                'prescriptions.create',
                'prescriptions.dispense',

                'sales.view',
                'sales.create',
                'sales.apply-discount',

                'payments.view',
                'payments.process',

                'customers.view',
                'customers.create',
                'customers.update',

                'customer-account-payments.view',
                'customer-account-payments.create',

                'reports.view',
                'reports.print',
            ],

            'Pharmacy Technician' => [

                'dashboard.view',

                'medicines.view',
                'medicine-categories.view',

                'inventory.view',
                'inventory.receive',
                'inventory.stock-count',
                'inventory.batches.view',
                'inventory.movements.view',
                'inventory.expiry.view',

                'prescriptions.view',
                'prescriptions.create',

                'customers.view',

                'reports.view',
            ],

            'Cashier' => [

                'dashboard.view',

                'sales.view',
                'sales.create',

                'payments.view',
                'payments.process',

                'customers.view',
                'customers.create',
                'customers.update',

                'customer-account-payments.view',
                'customer-account-payments.create',

                'reports.view',
                'reports.print',
            ],

            'Storekeeper' => [

                'dashboard.view',

                'medicines.view',
                'medicine-categories.view',
                'manufacturers.view',

                'inventory.view',
                'inventory.receive',
                'inventory.adjust',
                'inventory.stock-count',
                'inventory.batches.view',
                'inventory.batches.create',
                'inventory.batches.update',
                'inventory.movements.view',
                'inventory.expiry.view',

                'suppliers.view',
                'suppliers.create',
                'suppliers.update',

                'purchases.view',
                'purchases.create',
                'purchases.receive',

                'reports.view',
            ],

            'Accountant' => [

                'dashboard.view',

                // Sales and payments
                'sales.view',
                'payments.view',
                'purchases.view',

                // Customers and account payments
                'customers.view',
                'customer-account-payments.view',
                'customer-account-payments.create',

                // Expenses
                'expenses.view',
                'expenses.create',
                'expenses.edit',
                'expenses.update',
                'expenses.post',

                // Expense Categories
                'expense-categories.view',
                'expense-categories.create',
                'expense-categories.edit',

                // Expense Payments
                'expenses.payments.create',
                'expenses.payments.edit',
                'expenses.payments.post',
                'expenses.payments.void',

                // Outstanding and Recurring Expenses
                'expenses.outstanding.view',

                'recurring-expenses.view',
                'recurring-expenses.create',
                'recurring-expenses.edit',
                'recurring-expenses.generate',
                'recurring-expenses.manage',

                // Chart of Accounts
                'accounting.accounts.view',
                'accounting.accounts.create',
                'accounting.accounts.update',

                // Journal Entries
                'accounting.journals.view',
                'accounting.journals.create',
                'accounting.journals.update',
                'accounting.journals.post',
                'accounting.journals.reverse',

                // General Ledger
                'accounting.ledger.view',

                // Accounting Reports
                'accounting.reports.view',
                'accounting.reports.export',

                // Cash Deposits
                'cash-deposits.view',
                'cash-deposits.create',
                'cash-deposits.confirm',
                'cash-deposits.cancel',

                // Reports
                'reports.view',
                'reports.export',
                'reports.print',
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Synchronise Role Permissions
        |--------------------------------------------------------------------------
        */

        foreach ($rolePermissions as $roleName => $assignedPermissions) {
            $role = Role::findByName($roleName, 'web');

            $role->syncPermissions(
                Permission::where('guard_name', 'web')
                    ->whereIn('name', $assignedPermissions)
                    ->get()
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Clear Permission Cache
        |--------------------------------------------------------------------------
        */

        $registrar->forgetCachedPermissions();
    }
}
