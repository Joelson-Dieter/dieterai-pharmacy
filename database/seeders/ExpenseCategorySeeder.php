<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Rent and Premises',
                'code' => 'RENT',
                'classification' => 'operating_expense',
                'description' => 'Shop rent, premises lease and related occupancy costs.',
                'sort_order' => 10,
            ],
            [
                'name' => 'Electricity and Water',
                'code' => 'UTILITIES',
                'classification' => 'operating_expense',
                'description' => 'Electricity, water and other utility bills.',
                'sort_order' => 20,
            ],
            [
                'name' => 'Salaries and Wages',
                'code' => 'SALARIES',
                'classification' => 'operating_expense',
                'description' => 'Employee salaries, wages and related staff costs.',
                'sort_order' => 30,
            ],
            [
                'name' => 'Staff Welfare',
                'code' => 'STAFF-WELFARE',
                'classification' => 'operating_expense',
                'description' => 'Staff welfare, refreshments and employee support.',
                'sort_order' => 40,
            ],
            [
                'name' => 'Transport and Delivery',
                'code' => 'TRANSPORT',
                'classification' => 'operating_expense',
                'description' => 'Business transport, fuel, courier and delivery costs.',
                'sort_order' => 50,
            ],
            [
                'name' => 'Repairs and Maintenance',
                'code' => 'REPAIRS',
                'classification' => 'operating_expense',
                'description' => 'Repairs and maintenance of premises, equipment and facilities.',
                'sort_order' => 60,
            ],
            [
                'name' => 'Licences and Permits',
                'code' => 'LICENCES',
                'classification' => 'operating_expense',
                'description' => 'Business licences, regulatory permits and renewals.',
                'sort_order' => 70,
            ],
            [
                'name' => 'Professional Fees',
                'code' => 'PROFESSIONAL',
                'classification' => 'operating_expense',
                'description' => 'Legal, accounting, consultancy and professional services.',
                'sort_order' => 80,
            ],
            [
                'name' => 'Internet and Communication',
                'code' => 'COMMUNICATION',
                'classification' => 'operating_expense',
                'description' => 'Internet subscriptions, telephone and communication expenses.',
                'sort_order' => 90,
            ],
            [
                'name' => 'Marketing and Advertising',
                'code' => 'MARKETING',
                'classification' => 'operating_expense',
                'description' => 'Advertising, promotions, branding and marketing campaigns.',
                'sort_order' => 100,
            ],
            [
                'name' => 'Office Supplies',
                'code' => 'OFFICE-SUPPLIES',
                'classification' => 'operating_expense',
                'description' => 'Stationery, printing and general office consumables.',
                'sort_order' => 110,
            ],
            [
                'name' => 'Bank Charges',
                'code' => 'BANK-CHARGES',
                'classification' => 'finance_cost',
                'description' => 'Bank transaction fees, account charges and payment processing fees.',
                'sort_order' => 120,
            ],
            [
                'name' => 'Loan Interest',
                'code' => 'LOAN-INTEREST',
                'classification' => 'finance_cost',
                'description' => 'Interest charged on business loans and financing.',
                'sort_order' => 130,
            ],
            [
                'name' => 'Expired Medicines',
                'code' => 'EXPIRED-STOCK',
                'classification' => 'stock_loss',
                'description' => 'Losses arising from medicines and products that have expired.',
                'sort_order' => 140,
            ],
            [
                'name' => 'Damaged Medicines',
                'code' => 'DAMAGED-STOCK',
                'classification' => 'stock_loss',
                'description' => 'Losses arising from damaged, contaminated or unusable stock.',
                'sort_order' => 150,
            ],
            [
                'name' => 'Stolen Stock',
                'code' => 'STOLEN-STOCK',
                'classification' => 'stock_loss',
                'description' => 'Verified losses arising from stolen inventory.',
                'sort_order' => 160,
            ],
            [
                'name' => 'Other Expenses',
                'code' => 'OTHER-EXPENSE',
                'classification' => 'other_expense',
                'description' => 'Other legitimate business expenses not covered by existing categories.',
                'sort_order' => 170,
            ],
        ];

        foreach ($categories as $category) {
            ExpenseCategory::firstOrCreate(
                ['code' => $category['code']],
                $category
            );
        }
    }
}
