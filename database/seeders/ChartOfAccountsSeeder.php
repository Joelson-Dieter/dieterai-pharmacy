<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            /*
            |--------------------------------------------------------------------------
            | ASSETS
            |--------------------------------------------------------------------------
            */

            $assets = $this->account(
                '1000',
                'Assets',
                'asset',
                'debit',
                null,
                false
            );

            $currentAssets = $this->account(
                '1100',
                'Current Assets',
                'asset',
                'debit',
                $assets->id,
                false
            );

            $this->account('1110', 'Cash on Hand', 'asset', 'debit', $currentAssets->id);
            $this->account('1120', 'Bank Accounts', 'asset', 'debit', $currentAssets->id);
            $this->account('1130', 'M-Pesa Account', 'asset', 'debit', $currentAssets->id);
            $this->account('1140', 'Accounts Receivable', 'asset', 'debit', $currentAssets->id);
            $this->account('1150', 'Medicine Inventory', 'asset', 'debit', $currentAssets->id);
            $this->account('1160', 'Prepaid Expenses', 'asset', 'debit', $currentAssets->id);
            $this->account('1170', 'VAT Input', 'asset', 'debit', $currentAssets->id, true, false);

            $fixedAssets = $this->account(
                '1200',
                'Fixed Assets',
                'asset',
                'debit',
                $assets->id,
                false
            );

            $this->account('1210', 'Furniture and Fittings', 'asset', 'debit', $fixedAssets->id);
            $this->account('1220', 'Computer Equipment', 'asset', 'debit', $fixedAssets->id);
            $this->account('1230', 'Medical Equipment', 'asset', 'debit', $fixedAssets->id);
            $this->account('1240', 'Accumulated Depreciation', 'asset', 'credit', $fixedAssets->id);

            /*
            |--------------------------------------------------------------------------
            | LIABILITIES
            |--------------------------------------------------------------------------
            */

            $liabilities = $this->account(
                '2000',
                'Liabilities',
                'liability',
                'credit',
                null,
                false
            );

            $currentLiabilities = $this->account(
                '2100',
                'Current Liabilities',
                'liability',
                'credit',
                $liabilities->id,
                false
            );

            $this->account('2110', 'Accounts Payable', 'liability', 'credit', $currentLiabilities->id);
            $this->account('2120', 'Customer Deposits', 'liability', 'credit', $currentLiabilities->id);
            $this->account('2130', 'VAT Output', 'liability', 'credit', $currentLiabilities->id, true, false);
            $this->account('2140', 'Other Tax Payable', 'liability', 'credit', $currentLiabilities->id);
            $this->account('2150', 'Accrued Expenses', 'liability', 'credit', $currentLiabilities->id);
            $this->account('2160', 'Salaries Payable', 'liability', 'credit', $currentLiabilities->id);

            $longTermLiabilities = $this->account(
                '2200',
                'Long Term Liabilities',
                'liability',
                'credit',
                $liabilities->id,
                false
            );

            $this->account('2210', 'Business Loans', 'liability', 'credit', $longTermLiabilities->id);

            /*
            |--------------------------------------------------------------------------
            | EQUITY
            |--------------------------------------------------------------------------
            */

            $equity = $this->account(
                '3000',
                'Equity',
                'equity',
                'credit',
                null,
                false
            );

            $this->account('3010', 'Owner Capital', 'equity', 'credit', $equity->id);
            $this->account('3020', 'Owner Drawings', 'equity', 'debit', $equity->id);
            $this->account('3030', 'Retained Earnings', 'equity', 'credit', $equity->id);
            $this->account('3040', 'Current Year Earnings', 'equity', 'credit', $equity->id);

            /*
            |--------------------------------------------------------------------------
            | INCOME
            |--------------------------------------------------------------------------
            */

            $income = $this->account(
                '4000',
                'Income',
                'income',
                'credit',
                null,
                false
            );

            $sales = $this->account(
                '4100',
                'Sales Revenue',
                'income',
                'credit',
                $income->id,
                false
            );

            $this->account('4110', 'Medicine Sales', 'income', 'credit', $sales->id);
            $this->account('4120', 'Other Product Sales', 'income', 'credit', $sales->id);
            $this->account('4130', 'Dispensing and Service Income', 'income', 'credit', $sales->id);

            $this->account('4200', 'Other Operating Income', 'income', 'credit', $income->id);

            $this->account(
                '4900',
                'Sales Discounts and Returns',
                'income',
                'debit',
                $income->id
            );

            /*
            |--------------------------------------------------------------------------
            | COST OF SALES AND EXPENSES
            |--------------------------------------------------------------------------
            */

            $expenses = $this->account(
                '5000',
                'Expenses',
                'expense',
                'debit',
                null,
                false
            );

            $costOfSales = $this->account(
                '5100',
                'Cost of Goods Sold',
                'expense',
                'debit',
                $expenses->id,
                false
            );

            $this->account('5110', 'Medicine Cost of Sales', 'expense', 'debit', $costOfSales->id);
            $this->account('5120', 'Inventory Loss and Expiry', 'expense', 'debit', $costOfSales->id);
            $this->account('5130', 'Stock Adjustment Loss', 'expense', 'debit', $costOfSales->id);

            $operatingExpenses = $this->account(
                '6000',
                'Operating Expenses',
                'expense',
                'debit',
                $expenses->id,
                false
            );

            $this->account('6010', 'Salaries and Wages', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6020', 'Rent Expense', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6030', 'Electricity and Water', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6040', 'Internet and Telephone', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6050', 'Transport and Delivery', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6060', 'Bank Charges', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6070', 'Repairs and Maintenance', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6080', 'Office Expenses', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6090', 'Cleaning and Sanitation', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6100', 'Licences and Permits', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6110', 'Insurance Expense', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6120', 'Professional Fees', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6130', 'Depreciation Expense', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6140', 'Marketing and Advertising', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6150', 'Miscellaneous Expenses', 'expense', 'debit', $operatingExpenses->id);
            $this->account('6160', 'Staff Welfare', 'expense', 'debit', $operatingExpenses->id);

        });
    }

    /**
     * Create an account without overwriting existing configuration.
     */
    private function account(
        string $code,
        string $name,
        string $type,
        string $normalBalance,
        ?int $parentId = null,
        bool $system = true,
        bool $active = true
    ): Account {

        return Account::firstOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'account_type' => $type,
                'normal_balance' => $normalBalance,
                'parent_id' => $parentId,
                'is_system' => $system,
                'allow_manual_entries' => $parentId !== null && $system,
                'is_active' => $active,
            ]
        );
    }
}
